<?php
require_once 'db_connect.php';
session_start();

// Protection: Ensure user is logged in
if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== TRUE) {
    header("location: index.php");
    exit;
}

// 1. Check if an ID was provided in the URL
if (isset($_GET['id']) && is_numeric($_GET['id'])) {
    $id = $_GET['id'];

    // 2. Prepare and execute the DELETE query
    $stmt = $conn->prepare("DELETE FROM outgoing_internal WHERE id = ?");
    $stmt->bind_param("i", $id); // 'i' indicates an integer

    if ($stmt->execute()) {
        // Deletion successful, redirect back to the log viewer
        header("location: view_outgoing_internal.php?msg=deleted");
    } else {
        // Deletion failed
        header("location: view_outgoing_internal.php?msg=error");
    }

    $stmt->close();
} else {
    // No ID provided, redirect back
    header("location: view_outgoing_internal.php?msg=no_id");
}

$conn->close();
exit;
?>