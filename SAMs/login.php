<?php
session_start();
require 'db-connect.php';

$error = null;
$usernameInput = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $usernameInput = trim($_POST['username'] ?? '');
    $passwordInput = $_POST['password'] ?? '';

    if ($usernameInput === '' || $passwordInput === '') {
        $error = 'Please fill in both username and password.';
    } else {
        $stmt = $pdo->prepare("SELECT id, username, password, role, full_name FROM users WHERE username = ? LIMIT 1");
        $stmt->execute([$usernameInput]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$user) {
            $error = 'Invalid login. Please check your username.';
        } elseif ($passwordInput !== $user['password']) {   // plain-text compare (as you wanted)
            $error = 'Invalid login. Please check your password.';
        } else {
            /* ---- Fresh, reliable session ---- */

            // 1) Reset the session array & rotate the ID (prevents carry-over + fixation)
            $_SESSION = [];
            session_regenerate_id(true);

            // 2) Set ALL session values
            $_SESSION['user_id']   = (int)$user['id'];
            $_SESSION['username']  = $user['username'];
            $_SESSION['full_name'] = $user['full_name'];
            $_SESSION['user_role'] = $user['role'];   // <— key your app checks elsewhere

            // 3) Safety: ensure role exists before redirecting
            if (empty($_SESSION['user_role'])) {
                // helpful during debugging; remove later if you want
                error_log('Login error: user_role not set. User row: ' . json_encode($user));
                header('Location: login.php?error=session_missing_role');
                exit;
            }

            // 4) Commit session data to storage before redirect
            session_write_close();

            // Redirect based on role (use the session value to be consistent)
            switch ($_SESSION['user_role']) {
                case 'admin':
                    header('Location: admin-dashboard.php');
                    break;
                case 'faculty':
                case 'student':
                    header('Location: user-dashboard.php');
                    break;
                case 'staff':
                    header('Location: staff-dashboard.php');
                    break;
                default:
                    header('Location: login.php?error=invalid_role');
                    break;
            }
            exit;
        }
    }
}
?>





<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Login</title>
  <link rel="stylesheet" href="css/login-style.css">
</head>
<body>

  <div class="page-wrapper">
    <div class="login-container">

      <div class="left-panel">
        <div class="branding">
          <img src="image/logo.png" alt="TCC Logo" class="logo" />
          <h2>Track. Control. Conserve.</h2>
          <p>Welcome to your intelligent asset monitor.</p>
        </div>
      </div>

      <div class="right-panel">
        <div class="login-header">
          <h1>TCC: Secure Asset Monitoring System</h1>
          <hr class="separator">
        </div>

        <?php if (!empty($error)): ?>
          <div class="alert-error">
            <span class="error-icon">⚠️</span>
            <span class="error-text"><?= htmlspecialchars($error) ?></span>
          </div>
        <?php endif; ?>

        <form method="POST" class="login-form">
          <label for="username">Username:</label>
          <input
            type="text"
            id="username"
            name="username"
            placeholder="AO-0001-1234"
            value="<?= htmlspecialchars($usernameInput) ?>"
            required
          />

          <label for="password">Password:</label>
          <input
            type="password"
            id="password"
            name="password"
            placeholder="••••••••"
            required
          />

          <button type="submit">Login</button>
        </form>
      </div>

    </div>
  </div>
</body>
</html>