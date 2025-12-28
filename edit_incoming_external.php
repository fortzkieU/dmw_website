<?php
require_once 'db_connect.php'; 
session_start();

// Protection: Redirect user to login if not authenticated
if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== TRUE) {
    header("location: index.php");
    exit;
}

$id = $_GET['id'] ?? null;
$message = "";

// Ensure ID is provided and is numeric
if (!$id || !is_numeric($id)) {
    header("location: view_incoming_external.php?msg=invalid_id");
    exit;
}

// ----------------------------------------------------
// A. HANDLE FORM SUBMISSION (UPDATE THE DATABASE)
// ----------------------------------------------------
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    // Capture and sanitize ALL input data
    $doc_type       = trim($_POST['doc_type'] ?? '');
    $agency         = trim($_POST['agency'] ?? '');
    $signatories    = trim($_POST['signatories'] ?? '');
    $particulars    = trim($_POST['particulars'] ?? '');
    $received_by    = trim($_POST['received_by'] ?? '');
    $date_received  = trim($_POST['date_received'] ?? '');
    $time_received  = trim($_POST['time_received'] ?? '');
    $action_taken   = trim($_POST['action_taken'] ?? '');
    $remarks        = trim($_POST['remarks'] ?? '');
    
    // Data Validation
    if (empty($doc_type) || empty($agency) || empty($particulars) || empty($received_by) || empty($date_received) || empty($time_received)) {
        $message = '<div class="error">Please fill in all required fields.</div>';
    } else {
        // Prepare the SQL statement for secure UPDATE
        $stmt = $conn->prepare("UPDATE incoming_external SET 
                                doc_type=?, agency=?, signatories=?, particulars=?, received_by=?, 
                                date_received=?, time_received=?, action_taken=?, remarks=? 
                                WHERE id=?");
        
        // 9 's' for the string fields + 1 'i' for the integer ID
        $stmt->bind_param("sssssssssi", 
                          $doc_type, $agency, $signatories, $particulars, $received_by, 
                          $date_received, $time_received, $action_taken, $remarks, $id);

        if ($stmt->execute()) {
            // Set message and prepare to refresh form data
            $message = '<div class="success">✅ Record updated successfully!</div>';
        } else {
            $message = '<div class="error">Database error occurred: ' . $conn->error . '</div>';
        }
        $stmt->close();
    }
}


// ----------------------------------------------------
// B. FETCH CURRENT DATA TO POPULATE THE FORM (Initial Load or After POST)
// ----------------------------------------------------
// Re-fetch the data to ensure the form shows the latest (updated) values
$stmt = $conn->prepare("SELECT * FROM incoming_external WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    // Record not found
    $conn->close();
    header("location: view_incoming_external.php?msg=not_found");
    exit;
}

$log = $result->fetch_assoc();
$stmt->close();
$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Edit Incoming External Log</title>
    <style>
        body { font-family: Arial, sans-serif; background-color: #f4f4f4; display: flex; flex-direction: column; align-items: center; padding: 40px; }
        .form-container { background-color: white; padding: 30px; border-radius: 8px; box-shadow: 0 0 15px rgba(0, 0, 0, 0.1); width: 500px; margin-bottom: 20px; }
        h2 { color: #0a691e; text-align: center; margin-bottom: 25px; }
        label { display: block; font-weight: bold; margin-bottom: 5px; color: #333; }
        input[type="text"], input[type="date"], input[type="time"], textarea, select { width: 100%; padding: 10px; margin-bottom: 15px; border: 1px solid #ccc; border-radius: 4px; box-sizing: border-box; }
        textarea { resize: vertical; height: 70px; }
        .button-group { display: flex; justify-content: space-between; margin-top: 20px; }
        .button-group input[type="submit"] { background-color: #ffc107; color: black; padding: 12px; border: none; border-radius: 4px; cursor: pointer; font-size: 1em; flex-basis: 48%; }
        .button-group input[type="submit"]:hover { background-color: #e0a800; }
        .button-group a.button { 
            text-align: center; 
            padding: 12px; 
            border: 1px solid #ccc; 
            border-radius: 4px; 
            color: #333; 
            text-decoration: none;
            background-color: #f8f9fa;
            flex-basis: 48%;
        }
        .error { color: red; background-color: #fdd; border: 1px solid #f99; padding: 10px; margin-bottom: 15px; border-radius: 4px; }
        .success { color: green; background-color: #dfd; border: 1px solid #9f9; padding: 15px; margin-bottom: 15px; border-radius: 4px; text-align: center; font-weight: bold;}
        .date-time-group { display: flex; gap: 10px; }
        .date-time-group > div { flex: 1; }
        .nav-links { margin-top: 20px; }
        .nav-links a { margin: 0 10px; text-decoration: none; color: #007bff; }
    </style>
</head>
<body>
    
    <div class="form-container">
        <h2>Edit Incoming External Document (ID: <?php echo htmlspecialchars($id); ?>)</h2>

        <?php echo $message; ?>

        <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]) . '?id=' . $id; ?>" method="POST">
            
            <label for="doc_type">Type of Document:</label>
            <input type="text" name="doc_type" id="doc_type" 
                   value="<?php echo htmlspecialchars($log['doc_type']); ?>" required>

            <label for="agency">Agency/Institution (Sender):</label>
            <input type="text" name="agency" id="agency" 
                   value="<?php echo htmlspecialchars($log['agency']); ?>" required>

            <label for="signatories">Signatories (Name/Title):</label>
            <input type="text" name="signatories" id="signatories" 
                   value="<?php echo htmlspecialchars($log['signatories']); ?>">

            <label for="particulars">Particulars (Brief Description):</label>
            <textarea name="particulars" id="particulars" required><?php echo htmlspecialchars($log['particulars']); ?></textarea>
            
            <hr>
            
            <label for="received_by">Received By (Name of DMW Staff):</label>
            <input type="text" name="received_by" id="received_by" 
                   value="<?php echo htmlspecialchars($log['received_by']); ?>" required>
            
            <div class="date-time-group">
                <div>
                    <label for="date_received">Date Received:</label>
                    <input type="date" name="date_received" id="date_received" 
                           value="<?php echo htmlspecialchars($log['date_received']); ?>" required>
                </div>
                <div>
                    <label for="time_received">Time Received:</label>
                    <input type="time" name="time_received" id="time_received" 
                           value="<?php echo htmlspecialchars($log['time_received']); ?>" required>
                </div>
            </div>

            <label for="action_taken">Action Taken:</label>
            <textarea name="action_taken" id="action_taken"><?php echo htmlspecialchars($log['action_taken']); ?></textarea>

            <label for="remarks">Remarks (Optional Notes):</label>
            <textarea name="remarks" id="remarks"><?php echo htmlspecialchars($log['remarks']); ?></textarea>

            <div class="button-group">
                <input type="submit" value="Save Changes">
                <a href="view_incoming_external.php" class="button">Cancel</a>
            </div>
        </form>
    </div>

    <div class="nav-links">
        <a href="view_incoming_external.php">← Back to Logs</a>
        <span>|</span>
        <a href="logout.php">Log Out</a>
    </div>

</body>
</html>