<?php
require_once 'db_connect.php';
session_start();

// Protection: Redirect user to login if not authenticated
if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== TRUE) {
    header("location: index.php");
    exit;
}

// Get the ID from the URL
$id = $_GET['id'] ?? null;

if (!$id) {
    die("Error: No document ID provided.");
}

// Fetch the specific record from the database
$stmt = $conn->prepare("SELECT * FROM incoming_external WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();
$data = $result->fetch_assoc();

if (!$data) {
    die("Error: Document not found.");
}

$stmt->close();
$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Document Details - <?php echo htmlspecialchars($data['doc_type']); ?></title>
    <style>
        body { font-family: Arial, sans-serif; background-color: #f4f4f4; padding: 20px; }
        .container { max-width: 800px; margin: 0 auto; background-color: white; padding: 40px; border-radius: 8px; box-shadow: 0 0 15px rgba(0, 0, 0, 0.1); }
        
        .header { border-bottom: 2px solid #0d8327; margin-bottom: 30px; padding-bottom: 10px; display: flex; justify-content: space-between; align-items: center; }
        h2 { color: #0d8327; margin: 0; }
        
        .detail-table { width: 100%; border-collapse: collapse; }
        .detail-table th { 
            width: 35%; 
            text-align: left; 
            padding: 15px; 
            background-color: #f9f9f9; 
            border: 1px solid #ddd; 
            color: #333;
            font-size: 1.1em;
        }
        .detail-table td { 
            padding: 15px; 
            border: 1px solid #ddd; 
            font-size: 1.1em;
            color: #000;
        }

        .btn-group { margin-top: 30px; display: flex; gap: 10px; }
        .btn { padding: 10px 20px; text-decoration: none; font-weight: bold; border-radius: 4px; color: white; border: none; cursor: pointer; }
        .btn-back { background-color: #0056b3; }
        .btn-print { background-color: #0d8327; }
        .btn-edit { background-color: blue; }

        @media print {
            .btn-group, .header-buttons { display: none; }
            body { background-color: white; padding: 0; }
            .container { box-shadow: none; border: none; width: 100%; max-width: 100%; }
        }
    </style>
</head>
<body>

    <div class="container">
        <div class="header">
            <h2>Document Profile</h2>
            <div class="header-buttons">
                <button onclick="window.print()" class="btn btn-print">Print to PDF</button>
            </div>
        </div>

        <table class="detail-table">
            <tr>
                <th>Doc Type</th>
                <td><?php echo htmlspecialchars($data['doc_type']); ?></td>
            </tr>
            <tr>
                <th>Agency</th>
                <td><?php echo htmlspecialchars($data['agency']); ?></td>
            </tr>
            <tr>
                <th>Signatories</th>
                <td><?php echo htmlspecialchars($data['signatories']); ?></td>
            </tr>
            <tr>
                <th>Particulars</th>
                <td><?php echo nl2br(htmlspecialchars($data['particulars'])); ?></td>
            </tr>
            <tr>
                <th>Received By</th>
                <td><?php echo htmlspecialchars($data['received_by']); ?></td>
            </tr>
            <tr>
                <th>Date/Time Received</th>
                <td>
                    <?php 
                        $dt_received = $data['date_received'] . ' ' . $data['time_received'];
                        echo htmlspecialchars(date("Y-m-d g:i A", strtotime($dt_received))); 
                    ?>
                </td>
            </tr>
            <tr>
                <th>Action Taken</th>
                <td><?php echo htmlspecialchars($data['action_taken']); ?></td>
            </tr>
            <tr>
                <th>Remarks</th>
                <td><?php echo htmlspecialchars($data['remarks']); ?></td>
            </tr>
            <tr>
                <th>Logged By</th>
                <td><strong><?php echo htmlspecialchars($data['logged_by']); ?></strong></td>
            </tr>
            <tr>
                <th>Log Timestamp</th>
                <td><?php echo htmlspecialchars(date("Y-m-d g:i A", strtotime($data['log_timestamp']))); ?></td>
            </tr>
        </table>

        <div class="btn-group">
            <a href="view_incoming_external.php" class="btn btn-back">← Back to Table</a>
            <a href="edit_incoming_external.php?id=<?php echo $id; ?>" class="btn btn-edit">Edit This Record</a>
        </div>
    </div>

</body>
</html>