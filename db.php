<?php
require_once __DIR__ . '/config.php';

$host = "localhost";
$port = "3308";                // your XAMPP MySQL port (from my.ini)
$user = "portfolio_user";      // the user we just created
$pass = "Atelier@2026";
$db   = "portfolio_db";

try {
    $pdo = new PDO("mysql:host=$host;port=$port;dbname=$db;charset=utf8mb4", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die(DEBUG ? "Database connection failed: " . $e->getMessage()
              : "Database connection failed.");
}