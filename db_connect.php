<?php
// Database connection parameters
$servername = "localhost";
$username = "root"; // Default WAMPServer user
$password = "";     // Default WAMPServer password (blank)
$dbname = "dmw_db"; // The database name you created

// Create connection
$conn = new mysqli($servername, $username, $password, $dbname);

// Check connection
if ($conn->connect_error) {
    // Stop script execution and display error if connection fails
    die("Connection failed: " . $conn->connect_error);
}
// If connection is successful, the script continues.
?>