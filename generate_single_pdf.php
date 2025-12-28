<?php
// 1. Set Timezone to Philippine Time
date_default_timezone_set('Asia/Manila');

// 2. Point to your manual dompdf folder
require_once 'dompdf/autoload.inc.php'; 
require_once 'db_connect.php'; 
session_start();

use Dompdf\Dompdf;
use Dompdf\Options;

// 3. Security Check
if (!isset($_SESSION['loggedin']) || !isset($_GET['id'])) {
    exit("Unauthorized access or missing ID");
}

$id = $_GET['id'];

// 4. Fetch the specific record
$sql = "SELECT * FROM outgoing_internal WHERE id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $id);
$stmt->execute();
$data = $stmt->get_result()->fetch_assoc();

if (!$data) {
    exit("Record not found");
}

// 5. Build the HTML with the Live Philippine Timestamp
$html = '
<!DOCTYPE html>
<html>
<head>
    <style>
        body { font-family: Arial, sans-serif; font-size: 10px; color: #333; margin: 0; }
        .header { text-align: center; margin-bottom: 20px; border-bottom: 2px solid #004d99; padding-bottom: 10px; }
        .header h2 { color: #004d99; margin: 0; text-transform: uppercase; font-size: 16px; }
        .gen-info { font-size: 10px; color: #d32f2f; margin-top: 5px; font-weight: bold; }
        
        table { width: 100%; border-collapse: collapse; table-layout: fixed; }
        th { background-color: #f1f3f5; color: #333; font-weight: bold; border: 1px solid #ccc; padding: 10px; text-align: left; }
        td { border: 1px solid #ccc; padding: 10px; vertical-align: top; word-wrap: break-word; }
        
        .bold { font-weight: bold; }
    </style>
</head>
<body>
    <div class="header">
        <h2>Department of Migrant Workers</h2>
        <p>Outgoing Internal Document Summary</p>
        <div class="gen-info">
            Generated on: ' . date("F d, Y h:i A") . ' (Philippine Time)
        </div>
    </div>

    <table>
        <thead>
            <tr>
                <th style="width: 15%;">Tracking Number</th>
                <th style="width: 10%;">Office Type</th>
                <th style="width: 25%;">Particulars</th>
                <th style="width: 12%;">Received By</th>
                <th style="width: 13%;">Document Date</th>
                <th style="width: 12%;">Remarks</th>
                <th style="width: 13%;">System Log</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td class="bold">' . htmlspecialchars($data['tracking_number']) . '</td>
                <td>' . htmlspecialchars($data['office_type']) . '</td>
                <td>' . nl2br(htmlspecialchars($data['particulars'])) . '</td>
                <td>' . htmlspecialchars($data['received_by']) . '</td>
                <td>' . date("Y-m-d g:i A", strtotime($data['document_date'])) . '</td>
                <td>' . htmlspecialchars($data['remarks'] ?? 'N/A') . '</td>
                <td>
                    <b>' . htmlspecialchars($data['logged_by']) . '</b><br>
                    ' . date("Y-m-d g:i A", strtotime($data['log_timestamp'])) . '
                </td>
            </tr>
        </tbody>
    </table>
</body>
</html>';

// 6. Setup and Render PDF
$options = new Options();
$options->set('isHtml5ParserEnabled', true);
$dompdf = new Dompdf($options);
$dompdf->loadHtml($html);
$dompdf->setPaper('A4', 'landscape'); 
$dompdf->render();

// 7. Force Download
$filename = "DMW_Report_" . $data['tracking_number'] . ".pdf";
$dompdf->stream($filename, ["Attachment" => 1]);
?>