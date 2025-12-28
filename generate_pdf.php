<?php
// 1. SET TIMEZONE TO PHILIPPINE TIME (Fixes the 8-hour difference)
date_default_timezone_set('Asia/Manila');

// 2. LOAD LIBRARIES & DATABASE
require_once 'dompdf/autoload.inc.php'; 
require_once 'db_connect.php'; 
session_start();

use Dompdf\Dompdf;
use Dompdf\Options;

// 3. SECURITY CHECK
if (!isset($_SESSION['loggedin'])) {
    exit("Unauthorized access");
}

// 4. CAPTURE FILTER LOGIC FROM THE URL
$search_term = $_GET['search'] ?? '';
$filter_month = $_GET['month'] ?? '';
$filter_date = $_GET['date'] ?? '';

$sql = "SELECT * FROM outgoing_internal";
$where_clauses = [];
$params = [];
$types = "";

if (!empty($search_term)) {
    $where_clauses[] = "(tracking_number LIKE ? OR office_type LIKE ? OR particulars LIKE ? OR received_by LIKE ? OR logged_by LIKE ?)";
    $pattern = "%$search_term%";
    for($i=0; $i<5; $i++) { $params[] = $pattern; $types .= "s"; }
}
if (!empty($filter_month)) {
    $where_clauses[] = "MONTH(document_date) = ?";
    $params[] = $filter_month; $types .= "i";
}
if (!empty($filter_date)) {
    $where_clauses[] = "DATE(document_date) = ?";
    $params[] = $filter_date; $types .= "s";
}

if (!empty($where_clauses)) {
    $sql .= " WHERE " . implode(" AND ", $where_clauses);
}
$sql .= " ORDER BY log_timestamp DESC";

$stmt = $conn->prepare($sql);
if (!empty($params)) { $stmt->bind_param($types, ...$params); }
$stmt->execute();
$logs = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// 5. BUILD THE HTML CONTENT
$html = '
<!DOCTYPE html>
<html>
<head>
    <style>
        body { font-family: Arial, sans-serif; font-size: 9px; color: #333; margin: 0; }
        .header { text-align: center; margin-bottom: 20px; border-bottom: 2px solid #004d99; padding-bottom: 10px; }
        .header h2 { color: #004d99; margin: 0; text-transform: uppercase; font-size: 16px; }
        .gen-info { font-size: 10px; color: #d32f2f; margin-top: 5px; font-weight: bold; }
        
        table { width: 100%; border-collapse: collapse; table-layout: fixed; }
        th { background-color: #f1f3f5; color: #333; font-weight: bold; border: 1px solid #ccc; padding: 8px; text-align: left; }
        td { border: 1px solid #ccc; padding: 8px; vertical-align: top; word-wrap: break-word; }
        
        .bold { font-weight: bold; }
        .sys-user { font-weight: bold; display: block; }
        .sys-time { color: #555; font-size: 8px; }
    </style>
</head>
<body>
    <div class="header">
        <h2>Department of Migrant Workers</h2>
        <p>Outgoing Internal Document Master List</p>
        <div class="gen-info">
            Generated on: ' . date("F d, Y, g:i a") . '
        </div>
    </div>

    <table>
        <thead>
            <tr>
                <th style="width: 14%;">Tracking Number</th>
                <th style="width: 10%;">Office</th>
                <th style="width: 22%;">Particulars</th>
                <th style="width: 12%;">Received By</th>
                <th style="width: 14%;">Document Date</th>
                <th style="width: 14%;">Remarks</th>
                <th style="width: 14%;">System Log</th>
            </tr>
        </thead>
        <tbody>';

if (count($logs) > 0) {
    foreach ($logs as $log) {
        $html .= '<tr>
            <td class="bold">' . htmlspecialchars($log['tracking_number']) . '</td>
            <td>' . htmlspecialchars($log['office_type']) . '</td>
            <td>' . nl2br(htmlspecialchars($log['particulars'])) . '</td>
            <td>' . htmlspecialchars($log['received_by']) . '</td>
            <td>' . date("Y-m-d g:i A", strtotime($log['document_date'])) . '</td>
            <td>' . htmlspecialchars($log['remarks'] ?? 'N/A') . '</td>
            <td>
                <span class="sys-user">' . htmlspecialchars($log['logged_by']) . '</span>
                <span class="sys-time">' . date("Y-m-d g:i A", strtotime($log['log_timestamp'])) . '</span>
            </td>
        </tr>';
    }
} else {
    $html .= '<tr><td colspan="7" style="text-align:center;">No records found.</td></tr>';
}

$html .= '
        </tbody>
    </table>
</body>
</html>';

// 6. INITIALIZE DOMPDF & RENDER
$options = new Options();
$options->set('isHtml5ParserEnabled', true);
$dompdf = new Dompdf($options);
$dompdf->loadHtml($html);

// Set paper to Landscape to fit all columns clearly
$dompdf->setPaper('A4', 'landscape'); 
$dompdf->render();

// 7. STREAM DOWNLOAD
$filename = "DMW_Master_List_" . date("Ymd_His") . ".pdf";
$dompdf->stream($filename, ["Attachment" => 1]);
?>