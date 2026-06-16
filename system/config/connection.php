<?php
// Database Connection Configuration
$servername = "localhost";
$username = "root";
$password = "";
$database = "edoc";

// Create connection
$database = new mysqli($servername, $username, $password, $database);

// Check connection
if ($database->connect_error) {
    die("Connection Failed: " . $database->connect_error);
}

// Set character set to UTF-8
$database->set_charset("utf8mb4");
?>
