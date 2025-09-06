<?php
require_once 'db-connect.php';
session_start();

if ($_SESSION['user_role'] !== 'admin') {
    exit('Unauthorized access.');
}

$id = $_GET['id'] ?? 0;

$stmt = $pdo->prepare("DELETE FROM inventory WHERE id = ?");
$stmt->execute([$id]);

header("Location: admin-dashboard.php?success=item_deleted");
exit();
