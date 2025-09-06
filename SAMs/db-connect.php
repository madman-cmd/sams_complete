<?php
$host = 'localhost';        // or your server IP
$db   = 'sams';             // your database name
$user = 'root';             // your DB username
$pass = '';                 // your DB password (leave blank if default)
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION, // errors show up clearly
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,       // cleaner results
    PDO::ATTR_EMULATE_PREPARES   => false,                  // more secure
];

try {
    $pdo = new PDO($dsn, $user, $pass, $options);
} catch (\PDOException $e) {
    die("DB connection failed: " . $e->getMessage());
}
?>