<?php
/*
    =====================================================
    ReMobile - Database Connection File
    This is the ONLY database connection file in the project.
    Every page includes this file using:
        require_once 'config/database.php';
    =====================================================
*/

// Database credentials (default XAMPP settings)
$host     = "localhost";
$user     = "root";
$password = "";
$database = "remobiles";

// Create connection using MySQLi
$conn = mysqli_connect($host, $user, $password, $database);

// Check connection
if (!$conn) {
    die("Database Connection Failed: " . mysqli_connect_error());
}

// Set charset to avoid encoding issues
mysqli_set_charset($conn, "utf8mb4");
?>
