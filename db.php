<?php
// Database connection settings
$host = "localhost";
$dbname = "absher_clone"; // make sure this DB exists
$username = "root";       // change if your MySQL user is different
$password = "";           // add password if you have one

try {
    $conn = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("DB Error: " . $e->getMessage());
}
?>