<?php
if (!isset($pageTitle)) $pageTitle = "Admin Panel";
if (!isset($content)) $content = "";
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title><?= htmlspecialchars($pageTitle) ?> - SAMS</title>
    <link rel="stylesheet" href="css/dashboard-style.css">
    <link rel="stylesheet" href="css/admin-style.css">
    <style>
        .form-wrapper {
            max-width: 600px;
            margin: 40px auto;
            padding: 25px;
            background: #fff;
            border-radius: 12px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.08);
        }
        .form-wrapper h2 {
            text-align: center;
            margin-bottom: 20px;
        }
        .form-wrapper label {
            display: block;
            margin-top: 10px;
            font-weight: 600;
        }
        .form-wrapper input, 
        .form-wrapper select {
            width: 90%;
            padding: 10px;
            margin-top: 5px;
            border-radius: 6px;
            border: 1px solid #ccc;
        }
        .form-wrapper button {
            margin-top: 20px;
            width: 92%;
            padding: 12px;
            background: #de1111ff;
            color: #fff;
            border: none;
            border-radius: 6px;
            font-size: 16px;
            cursor: pointer;
        }
        .form-wrapper button:hover {
            background: #0056b3;
        }
        .back-link {
            display: block;
            text-align: center;
            margin-top: 15px;
            text-decoration: none;
            color: #007bff;
        }
        .back-link:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>
    <?php include 'includes/header-dashboard.php'; ?>

    <div class="form-wrapper">
        <?= $content ?>
    </div>
</body>
</html>
