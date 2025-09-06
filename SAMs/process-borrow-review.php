<?php
session_start();
require_once 'db-connect.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $requestId = intval($_POST['request_id']);
    $action = $_POST['action'];

    $status = match($action) {
        'approve' => 'Approved',
        'reject' => 'Cancelled',
        default => null
    };

    if ($status) {
        $stmt = $pdo->prepare("UPDATE borrow_requests SET status = ?, approved_by = ? WHERE id = ?");
        $stmt->execute([$status, $_SESSION['full_name'] ?? 'Staff', $requestId]);
    }

    header('Location: staff-dashboard.php');
    exit();
}
?>