<?php
require_once 'db_connect.php';
session_start();

// Protection: Ensure user is logged in
if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== TRUE) {
    header("location: index.php");
    exit;
}

// 1. Check if an ID was provided and is valid
if (isset($_GET['id']) && is_numeric($_GET['id'])) {
    $id = $_GET['id'];

    // 2. Prepare the DELETE statement to securely remove the record
    $stmt = $conn->prepare("DELETE FROM incoming_external WHERE id = ?");
    $stmt->bind_param("i", $id); // 'i' indicates the ID is an integer

    if ($stmt->execute()) {
        // Deletion successful, redirect back to the log viewer
        // You can add a success message parameter if you wish
        header("location: view_incoming_external.php?msg=deleted");
    } else {
        // Deletion failed
        header("location: view_incoming_external.php?msg=error&detail=" . urlencode($conn->error));
    }

    $stmt->close();
} else {
    // No valid ID provided, redirect back
    header("location: view_incoming_external.php?msg=no_id");
}

$conn->close();
exit;
?>