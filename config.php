<?php
session_start();

$host = 'localhost';
$db   = 'community_system';
$user = 'root'; // Default XAMPP user
$pass = '';     // Default XAMPP password
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
     $pdo = new PDO($dsn, $user, $pass, $options);
} catch (\PDOException $e) {
     throw new \PDOException($e->getMessage(), (int)$e->getCode());
}

$allVenues = ['Main Hall', 'Conference Room A', 'Audio Visual Room', 'Study Lounge', 'Gymnasium', 'Room 101', 'Room 102'];
$active_user = $_SESSION['active_user'] ?? null;
?>