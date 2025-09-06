<?php
session_start();
require_once 'db-connect.php';

// Admin check
if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
    header('Location: login.php?error=unauthorized');
    exit();
}

$user_id = $_GET['id'] ?? null;

if (!$user_id) {
    header('Location: admin-dashboard.php');
    exit();
}

// Fetch user data
$stmt = $pdo->prepare("SELECT id, username, full_name, role FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    header('Location: admin-dashboard.php?error=user_not_found');
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = $_POST['username'];
    $full_name = $_POST['full_name'];
    $role = $_POST['role'];
    $password = trim($_POST['password']);
    
    try {
        if (!empty($password)) {
            // ✅ Update with new password (NO HASHING)
            $stmt = $pdo->prepare("
                UPDATE users 
                SET username = ?, full_name = ?, role = ?, password = ?
                WHERE id = ?
            ");
            $stmt->execute([$username, $full_name, $role, $password, $user_id]);
        } else {
            // Update without changing password
            $stmt = $pdo->prepare("
                UPDATE users 
                SET username = ?, full_name = ?, role = ?
                WHERE id = ?
            ");
            $stmt->execute([$username, $full_name, $role, $user_id]);
        }

        // ✅ Refresh session if logged-in user edited their own account
        if ($_SESSION['user_id'] == $user_id) {
            $_SESSION['username']  = $username;
            $_SESSION['full_name'] = $full_name;
            $_SESSION['user_role'] = $role;
        }
        
        header('Location: admin-dashboard.php?message=user_updated');
        exit();
    } catch (PDOException $e) {
        $error = "Error updating user: " . $e->getMessage();
    }
}

?>


<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Edit User</title>
    <style>
        .form-container {
            max-width: 500px;
            margin: 2rem auto;
            padding: 2rem;
            background: white;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .form-group {
            margin-bottom: 1rem;
        }
        label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 500;
        }
        input, select {
            width: 100%;
            padding: 0.75rem;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 1rem;
        }
        .btn {
            padding: 0.75rem 1.5rem;
            background: #007bff;
            color: white;
            border: none;
            border-radius: 4px;
            cursor: pointer;
        }
        .error {
            color: #dc3545;
            padding: 10px;
            background: #f8d7da;
            border-radius: 4px;
            margin-bottom: 1rem;
        }
        .password-note {
            color: #6c757d;
            font-size: 0.9rem;
            margin-top: 0.25rem;
        }
    </style>
</head>
<body>
    <?php include 'includes/header-dashboard.php'; ?>
    <link rel="stylesheet" href="css/dashboard-style.css">
    <link rel="stylesheet" href="css/admin-style.css">
    
    <div class="form-container">
        <h2>Edit User: <?= htmlspecialchars($user['username']) ?></h2>
        
        <?php if (isset($error)): ?>
            <div class="error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>
        
        <form method="POST">
            <div class="form-group">
                <label for="username">Username *</label>
                <input type="text" id="username" name="username" 
                       value="<?= htmlspecialchars($user['username']) ?>" required>
            </div>
            
            <div class="form-group">
                <label for="full_name">Full Name *</label>
                <input type="text" id="full_name" name="full_name" 
                       value="<?= htmlspecialchars($user['full_name']) ?>" required>
            </div>
            
            <div class="form-group">
                <label for="password">New Password (leave blank to keep current)</label>
                <input type="text" id="password" name="password">
                <p class="password-note">Only enter a value if you want to change the password</p>
            </div>
            
            <div class="form-group">
                <label for="role">Role *</label>
                <select id="role" name="role" required>
                    <option value="student" <?= $user['role'] === 'student' ? 'selected' : '' ?>>Student</option>
                    <option value="faculty" <?= $user['role'] === 'faculty' ? 'selected' : '' ?>>Faculty</option>
                    <option value="staff" <?= $user['role'] === 'staff' ? 'selected' : '' ?>>Staff</option>
                    <option value="admin" <?= $user['role'] === 'admin' ? 'selected' : '' ?>>Admin</option>
                </select>
            </div>
            
            <button type="submit" class="btn">Update User</button>
            <a href="admin-dashboard.php" style="color: #6c757d; margin-left: 1rem;">Cancel</a>
        </form>
    </div>
</body>
</html>