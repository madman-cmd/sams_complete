<?php
session_start();

// Check if we have a password reset to show
if (!isset($_SESSION['reset_password'])) {
    header('Location: admin-dashboard.php');
    exit();
}

$temp_password = $_SESSION['reset_password'];
$username = $_SESSION['reset_username'];

// Clear the session immediately after use
unset($_SESSION['reset_password']);
unset($_SESSION['reset_username']);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Password Reset</title>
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
        <h2>✅ Password Reset Successfully</h2>
        
        <p><strong>Username:</strong> <?= htmlspecialchars($username) ?></p>
        
        <div class="password-display">
            <strong>New Temporary Password:</strong> <?= htmlspecialchars($temp_password) ?>
        </div>
        
        <p class="warning">⚠️ This password will not be shown again. Please provide it to the user securely.</p>
        
        <p>The user should change their password after next login.</p>
        
        <div style="margin-top: 2rem;">
            <a href="admin-dashboard.php" class="btn">Back to Dashboard</a>
        </div>
    </div>
</body>
</html>