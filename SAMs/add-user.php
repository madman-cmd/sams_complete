<?php
session_start();
require_once 'db-connect.php';

// Admin check
if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
    header('Location: login.php?error=unauthorized');
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username']);
    $full_name = trim($_POST['full_name']);
    $password = trim($_POST['password']);
    $role = $_POST['role'];

    if (empty($username) || empty($full_name) || empty($password)) {
        $error = "Please fill in all required fields";
    } else {
        try {
            // 🚫 NO HASHING — store plain password
            $stmt = $pdo->prepare("
                INSERT INTO users (username, full_name, password, role) 
                VALUES (?, ?, ?, ?)
            ");
            $stmt->execute([$username, $full_name, $password, $role]);

            header('Location: admin-dashboard.php?message=user_added');
            exit();

        } catch (PDOException $e) {
            $error = "Username already exists. Please choose a different username.";
        }
    }
}
?>


<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Add New User</title>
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
    </style>
</head>
<body>
    <?php include 'includes/header-dashboard.php'; ?>
    <link rel="stylesheet" href="css/dashboard-style.css">
    <link rel="stylesheet" href="css/admin-style.css">
    
    <div class="form-container">
        <h2>Add New User</h2>
        
        <?php if (isset($error)): ?>
            <div class="error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>
        
        <form method="POST">
            <div class="form-group">
                <label for="username">Username *</label>
                <input type="text" id="username" name="username" required 
                       value="<?= isset($_POST['username']) ? htmlspecialchars($_POST['username']) : '' ?>">
            </div>
            
            <div class="form-group">
                <label for="full_name">Full Name *</label>
                <input type="text" id="full_name" name="full_name" required
                       value="<?= isset($_POST['full_name']) ? htmlspecialchars($_POST['full_name']) : '' ?>">
            </div>
            
            <div class="form-group">
                <label for="password">Password *</label>
                <input type="text" id="password" name="password" required
                       value="<?= isset($_POST['password']) ? htmlspecialchars($_POST['password']) : '' ?>">
            </div>
            
            <div class="form-group">
                <label for="role">Role *</label>
                <select id="role" name="role" required>
                    <option value="student" <?= (isset($_POST['role']) && $_POST['role'] === 'student') ? 'selected' : '' ?>>Student</option>
                    <option value="faculty" <?= (isset($_POST['role']) && $_POST['role'] === 'faculty') ? 'selected' : '' ?>>Faculty</option>
                    <option value="staff" <?= (isset($_POST['role']) && $_POST['role'] === 'staff') ? 'selected' : '' ?>>Staff</option>
                    <option value="admin" <?= (isset($_POST['role']) && $_POST['role'] === 'admin') ? 'selected' : '' ?>>Admin</option>
                </select>
            </div>
            
            <button type="submit" class="btn">Create User</button>
            <a href="admin-dashboard.php" style="color: #6c757d; margin-left: 1rem;">Cancel</a>
        </form>
    </div>
</body>
</html>
