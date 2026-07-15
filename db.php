<?php
$host = '127.0.0.1';
$user = 'root';
$pass = '';
$database = 'wavechat';

$adminConn = new mysqli($host, $user, $pass);
if ($adminConn->connect_error) {
    die('MySQL connection failed: ' . $adminConn->connect_error);
}

$adminConn->query("CREATE DATABASE IF NOT EXISTS $database");
$adminConn->close();

$conn = new mysqli($host, $user, $pass, $database);
if ($conn->connect_error) {
    die('Database connection failed: ' . $conn->connect_error);
}

$conn->query("CREATE TABLE IF NOT EXISTS servers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");

$conn->query("CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(30) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");
?>
