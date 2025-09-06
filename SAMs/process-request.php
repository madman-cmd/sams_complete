<?php
require_once 'db-connect.php';
session_start();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $request_id = $_POST['request_id'] ?? null;
    $action = $_POST['action'] ?? null;

    if ($request_id && in_array($action, ['approve', 'reject'])) {
        $stmt = $pdo->prepare("UPDATE borrow_requests SET status = ? WHERE id = ?");
        $stmt->execute([$action, $request_id]);

        // Optional: if approved, decrement inventory count
        if ($action === 'approve') {
            $update = $pdo->prepare("
                UPDATE inventory 
                SET borrowed_count = borrowed_count + 1 
                WHERE id = (SELECT item_id FROM borrow_requests WHERE id = ?)
            ");
            $update->execute([$request_id]);
        }
    }
    header('Location: staff-dashboard.php');
    exit();
}
?>