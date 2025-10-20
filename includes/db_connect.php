<?php
// --- Database Connection ---

// 1. Set your database credentials
$servername = "localhost"; // Or your database host
$username = "niki";    // Your database username
$password = "nikiproject";    // Your database password
$dbname = "codequiz_db";   // The name of the database we created

// 2. Create the connection
$conn = new mysqli($servername, $username, $password, $dbname);

// 3. Check the connection for errors
if ($conn->connect_error) {
    // If there is an error, stop the script and display the error message.
    die("Connection failed: " . $conn->connect_error);
}

// Optional: Set the character set to utf8mb4 for full character support
$conn->set_charset("utf8mb4");

?>