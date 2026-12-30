<?php
// Connects to MySQL. These are XAMPP's default settings (user "root", no password).
$host     = 'localhost';
$dbName   = 'technest';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbName;charset=utf8mb4", $username, $password, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
} catch (PDOException $e) {
    exit('Cannot connect to the database. Is MySQL running, and did you import schema.sql and seed.sql?');
}
