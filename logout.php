<?php
session_start();

// Unset all session variables
$_SESSION = array();

// Destroy the session (clears the server-side session data)
session_destroy();

// Redirect to the login page
header("location: index.php");
exit;
?>