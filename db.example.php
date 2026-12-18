<?php
require_once __DIR__ . '/config.php';

$host = "localhost";
$port = "3306";                  // XAMPP on your PC may use another port (check my.ini)
$user = "YOUR_DB_USER";
$pass = "YOUR_PASSWORD";
$db   = "portfolio_db";

try {
    $pdo = new PDO("mysql:host=$host;port=$port;dbname=$db;charset=utf8mb4", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die(DEBUG ? "Database connection failed: " . $e->getMessage()
              : "Database connection failed.");
}