<?php
// Database credentials
$servername = "localhost";
$username = "root";  // Default username for MySQL in XAMPP
$password = "";      // Default password for MySQL in XAMPP (empty by default)
$dbname = "Registration"; // The name of the database you created

// Create connection
$conn = new mysqli($servername, $username, $password, $dbname);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}
?>
