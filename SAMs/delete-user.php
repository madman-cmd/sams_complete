<?php
session_start();
require_once 'db-connect.php';

// Admin check
if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
    header('Location: login.php?error=unauthorized');
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user_id = $_POST['user_id'] ?? null;
    
    if (!$user_id) {
        header('Location: admin-dashboard.php?error=no_user_id');
        exit();
    }
    
    // Prevent admin from deleting themselves
    if ($user_id == $_SESSION['user_id']) {
        header('Location: admin-dashboard.php?error=cannot_delete_self');
        exit();
    }
    
    try {
        // Simple delete - we'll handle constraints at the database level
        $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
        $stmt->execute([$user_id]);
        
        if ($stmt->rowCount() > 0) {
            header('Location: admin-dashboard.php?message=user_deleted');
        } else {
            header('Location: admin-dashboard.php?error=user_not_found');
        }
        exit();
        
    } catch (PDOException $e) {
        // Handle foreign key constraints
        if (strpos($e->getMessage(), 'foreign key constraint') !== false) {
            header('Location: admin-dashboard.php?error=cannot_delete_user_with_records');
        } else {
            header('Location: admin-dashboard.php?error=delete_failed');
        }
        exit();
    }
} else {
    header('Location: admin-dashboard.php');
    exit();
}