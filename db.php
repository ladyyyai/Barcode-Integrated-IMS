<?php
$servername = "localhost"; 
$username = "root"; 
$password = ""; 
$dbname = "inventory_db";

try {
    $conn = new PDO("mysql:host=$servername;dbname=$dbname", $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $conn->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}

try {
    $conn->exec("SET time_zone = '+08:00'");
} catch (Exception $e) {
    error_log("Failed to set timezone: " . $e->getMessage());
}
?>