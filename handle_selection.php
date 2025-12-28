<?php
session_start();

// Ensure user is logged in
if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== TRUE) {
    header("location: index.php");
    exit;
}

// Check if the form was submitted
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['doc_type'])) {
    
    $doc_type = $_POST['doc_type'];

    // Use a switch statement to handle redirection based on selection
    switch ($doc_type) {
        case 'IncomingInternal':
            // Redirect to the page for Incoming Internal documents
            header("location: incoming_internal.php");
            break;
        case 'IncomingExternal':
            // Redirect to the page for Incoming External documents
            header("location: incoming_external.php");
            break;
        case 'OutgoingInternal':
            // Redirect to the page for Outgoing Internal documents
            header("location: outgoing_internal.php");
            break;
        case 'OutgoingExternal':
            // Redirect to the page for Outgoing External documents
            header("location: outgoing_external.php");
            break;
        default:
            // If the selection is somehow invalid, send them back to the welcome page
            header("location: welcome.php?error=invalid_selection");
            break;
    }
    exit;

} else {
    // If they access this page directly without submitting the form, send them back
    header("location: welcome.php");
    exit;
}
?>