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
    header("location: view_outgoing_internal.php?msg=invalid_id");
    exit;
}

// ----------------------------------------------------
// A. HANDLE FORM SUBMISSION (UPDATE THE DATABASE)
// ----------------------------------------------------
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    // Capture and sanitize ALL input data
    $tracking_number = trim($_POST['tracking_number'] ?? '');
    $particulars = trim($_POST['particulars'] ?? '');
    $office_type = trim($_POST['office_type'] ?? '');
    $received_by = trim($_POST['received_by'] ?? '');
    $document_date = trim($_POST['document_date'] ?? '');
    $document_time = trim($_POST['document_time'] ?? '');
    $remarks = trim($_POST['remarks'] ?? '');
    
    // Data Validation
    if (empty($tracking_number) || empty($particulars) || empty($office_type) || empty($received_by) || empty($document_date) || empty($document_time)) {
        $message = '<div class="error">Please fill in all required fields.</div>';
    } else {
        // Prepare the SQL statement for secure UPDATE
        $stmt = $conn->prepare("UPDATE outgoing_internal SET tracking_number=?, particulars=?, office_type=?, received_by=?, document_date=?, document_time=?, remarks=? WHERE id=?");
        
        $stmt->bind_param("sssssssi", 
                          $tracking_number, $particulars, $office_type, $received_by, 
                          $document_date, $document_time, $remarks, $id);

        if ($stmt->execute()) {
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
$stmt = $conn->prepare("SELECT * FROM outgoing_internal WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    // Record not found
    $conn->close();
    header("location: view_outgoing_internal.php?msg=not_found");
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
    <title>Edit Outgoing Internal Log</title>
    <style>
        /* CSS styles remain the same as outgoing_internal.php, but include two new buttons */
        body { font-family: Arial, sans-serif; background-color: #f4f4f4; display: flex; flex-direction: column; align-items: center; padding: 40px; }
        .form-container { background-color: white; padding: 30px; border-radius: 8px; box-shadow: 0 0 15px rgba(0, 0, 0, 0.1); width: 450px; margin-bottom: 20px; }
        h2 { color: #004d99; text-align: center; margin-bottom: 25px; }
        label { display: block; font-weight: bold; margin-bottom: 5px; color: #333; }
        input[type="text"], input[type="date"], input[type="time"], textarea, select { width: 100%; padding: 10px; margin-bottom: 15px; border: 1px solid #ccc; border-radius: 4px; box-sizing: border-box; }
        textarea { resize: vertical; height: 70px; }
        .button-group input[type="submit"] { background-color: #ffc107; color: black; padding: 12px; border: none; border-radius: 4px; cursor: pointer; font-size: 1em; margin-right: 10px; }
        .button-group input[type="submit"]:hover { background-color: #e0a800; }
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
        <h2>Edit Outgoing Internal Document (ID: <?php echo htmlspecialchars($log['id']); ?>)</h2>

        <?php echo $message; ?>

        <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]) . '?id=' . $log['id']; ?>" method="POST">
            
            <label for="tracking_number">Tracking Number:</label>
            <input type="text" name="tracking_number" id="tracking_number" 
                   value="<?php echo htmlspecialchars($log['tracking_number']); ?>" required>

            <label for="particulars">Particulars (Brief Description):</label>
            <textarea name="particulars" id="particulars" required><?php echo htmlspecialchars($log['particulars']); ?></textarea>

            <label for="office_type">Office Type (Recipient):</label>
            <select name="office_type" id="office_type" required>
                <option value="" disabled>--- Select DMW Office ---</option>
                <option value="FAD" <?php echo ($log['office_type'] == 'FAD') ? 'selected' : ''; ?>>FAD</option>
                <option value="ORD" <?php echo ($log['office_type'] == 'ORD') ? 'selected' : ''; ?>>ORD</option>
                <option value="MWPSD" <?php echo ($log['office_type'] == 'MWPSD') ? 'selected' : ''; ?>>MWPSD</option>
                <option value="PROTECTION" <?php echo ($log['office_type'] == 'PROTECTION') ? 'selected' : ''; ?>>PROTECTION</option>
                <option value="WELFARE" <?php echo ($log['office_type'] == 'WELFARE') ? 'selected' : ''; ?>>WELFARE</option>
            </select>
            
            <hr>
            
            <label for="received_by">NAME (Received by):</label>
            <input type="text" name="received_by" id="received_by" 
                   value="<?php echo htmlspecialchars($log['received_by']); ?>" required>
            
            <div class="date-time-group">
                <div>
                    <label for="document_date">Date:</label>
                    <input type="date" name="document_date" id="document_date" 
                           value="<?php echo htmlspecialchars($log['document_date']); ?>" required>
                </div>
                <div>
                    <label for="document_time">Time:</label>
                    <input type="time" name="document_time" id="document_time" 
                           value="<?php echo htmlspecialchars($log['document_time']); ?>" required>
                </div>
            </div>

            <label for="remarks">Remarks (Optional):</label>
            <textarea name="remarks" id="remarks"><?php echo htmlspecialchars($log['remarks']); ?></textarea>

            <div class="button-group">
                <input type="submit" value="Save Changes">
                <a href="view_outgoing_internal.php" class="button">Cancel</a>
            </div>
        </form>
    </div>

    <div class="nav-links">
        <a href="view_outgoing_internal.php">← Back to Logs</a>
        <span>|</span>
        <a href="logout.php">Log Out</a>
    </div>

</body>
</html>