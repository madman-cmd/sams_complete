<?php
session_start();

// Check if we have a new user to show
if (!isset($_SESSION['new_user_password'])) {
    header('Location: add-user.php');
    exit();
}

$temp_password = $_SESSION['new_user_password'];
$username = $_SESSION['new_user_username'];

// Clear the session immediately after use
unset($_SESSION['new_user_password']);
unset($_SESSION['new_user_username']);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>User Created Successfully</title>
    <style>
        .success-container {
            max-width: 600px;
            margin: 2rem auto;
            padding: 2rem;
            background: white;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            text-align: center;
        }
        .password-display {
            background: #f8f9fa;
            padding: 1rem;
            border-radius: 4px;
            margin: 1rem 0;
            font-family: monospace;
            font-size: 1.2rem;
        }
        .warning {
            color: #dc3545;
            font-weight: 500;
        }
    </style>
</head>
<body>
    <?php include 'includes/header-dashboard.php'; ?>
    <link rel="stylesheet" href="css/dashboard-style.css">
    
    <div class="success-container">
        <h2>✅ User Created Successfully</h2>
        
        <p><strong>Username:</strong> <?= htmlspecialchars($username) ?></p>
        
        <div class="password-display">
            <strong>Temporary Password:</strong> <?= htmlspecialchars($temp_password) ?>
        </div>
        
        <p class="warning">⚠️ This password will not be shown again. Please provide it to the user securely.</p>
        
        <p>The user should change their password after first login.</p>
        
        <div style="margin-top: 2rem;">
            <a href="add-user.php" class="btn">Add Another User</a>
            <a href="admin-dashboard.php" style="margin-left: 1rem;">Back to Dashboard</a>
        </div>
    </div>
</body>
</html>