<?php
require_once 'db-connect.php';
session_start();

if (!isset($_SESSION['user_id'])) {
    exit('User not logged in.');
}

// Fetch current user info
$stmt = $pdo->prepare("SELECT full_name, role FROM users WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if ($user) {
    $_SESSION['full_name'] = $user['full_name'];
    $_SESSION['user_role'] = $user['role'];
}

// Fetch inventory data
$inventoryQuery = "SELECT * FROM inventory";
$inventoryStmt = $pdo->prepare($inventoryQuery);
$inventoryStmt->execute();
$inventoryRows = $inventoryStmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch all users
$userQuery = "SELECT id, username, full_name, role, created_at FROM users";
$userStmt = $pdo->prepare($userQuery);
$userStmt->execute();
$userRows = $userStmt->fetchAll(PDO::FETCH_ASSOC);

// Get statistics
$statsStmt = $pdo->prepare("
    SELECT 
        (SELECT COUNT(*) FROM inventory) as total_items,
        (SELECT COUNT(*) FROM users) as total_users,
        (SELECT COUNT(*) FROM borrow_requests WHERE status = 'Approved') as active_borrows,
        (SELECT COUNT(*) FROM return_requests WHERE review_status = 'Pending') as pending_returns
");
$statsStmt->execute();
$stats = $statsStmt->fetch(PDO::FETCH_ASSOC);



if (isset($_GET['error'])) {
    $error = htmlspecialchars($_GET['error']);
    echo "<div class='alert alert-error'>";
    if ($error === 'cannot_delete_self') {
        echo "You cannot delete your own account.";
    } elseif ($error === 'cannot_delete_user_with_records') {
        $count = isset($_GET['count']) ? (int)$_GET['count'] : 0;
        echo "Cannot delete user with $count associated records. Consider deactivating instead.";
    } elseif ($error === 'user_not_found') {
        echo "User not found.";
    } elseif ($error === 'delete_failed') {
        echo "Failed to delete user. Please try again.";
    } else {
        echo "An error occurred: $error";
    }
    echo "</div>";
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Admin Dashboard - SAMS</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="css/dashboard-style.css">
    <link rel="stylesheet" href="css/admin-style.css">

</head>
<body>

<?php include 'includes/header-dashboard.php'; ?>

<div class="admin-dashboard">
    <div class="welcome-box">
        <h2>Welcome, Admin <?= htmlspecialchars($_SESSION['full_name']) ?></h2>
        <p>This panel provides full administrative access to inventory and user records. Review entries carefully before making changes.</p>
    </div>

    <!-- Statistics Overview -->
    <div class="stats-grid">
        <div class="stat-card">
            <h3><?= $stats['total_items'] ?></h3>
            <p>Total Items</p>
        </div>
        <div class="stat-card">
            <h3><?= $stats['total_users'] ?></h3>
            <p>Registered Users</p>
        </div>
        <div class="stat-card">
            <h3><?= $stats['active_borrows'] ?></h3>
            <p>Active Borrows</p>
        </div>
        <div class="stat-card">
            <h3><?= $stats['pending_returns'] ?></h3>
            <p>Pending Returns</p>
        </div>
    </div>

    <!-- Inventory Section -->
    <div class="dashboard-section">
        <div class="section-header">
            <h2>Inventory Management</h2>
            <div class="action-buttons">
                <button class="btn btn-primary" onclick="showAddItemForm()">
                    <span>➕</span> Add Item
                </button>
            <button class="btn btn-success" onclick="window.location.href='export-csv.php'">
                    <span>📤</span> Export to CSV
            </button>
            </div>
        </div>

        <div class="search-bar">
            <input type="text" id="inventorySearch" placeholder="🔍 Search inventory..." onkeyup="filterInventory()">
        </div>

        <table id="inventoryTable">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Item Name</th>
                    <th>Type</th>
                    <th>Quantity</th>
                    <th>Reserved</th>
                    <th>Damaged</th>
                    <th>Maintenance</th>
                    <th>Borrowed</th>
                    <th>Location</th>
                    <th>Added At</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($inventoryRows as $row): ?>
                <tr>
                    <td><?= $row['id'] ?></td>
                    <td><?= htmlspecialchars($row['item_name']) ?></td>
                    <td><?= htmlspecialchars($row['item_type']) ?></td>
                    <td><?= $row['quantity'] ?></td>
                    <td><?= $row['reserved_count'] ?></td>
                    <td><?= $row['damaged'] ?></td>
                    <td><?= $row['maintenance'] ?></td>
                    <td><?= $row['borrowed'] ?></td>
                    <td><?= htmlspecialchars($row['location']) ?></td>
                    <td><?= date('M j, Y', strtotime($row['added_at'])) ?></td>
                    <td class="action-cell">
                        <button class="action-btn edit-btn" onclick="editItem(<?= $row['id'] ?>)">Edit</button>
                        <button class="action-btn delete-btn" onclick="deleteItem(<?= $row['id'] ?>)">Delete</button>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <!-- User Management Section -->
    <div class="dashboard-section">
        <div class="section-header">
            <h2>User Management</h2>
            <div class="action-buttons">
                <button class="btn btn-primary" onclick="showAddUserForm()">
                    <span>➕</span> Add User
                </button>
            </div>
        </div>

        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Username</th>
                    <th>Full Name</th>
                    <th>Role</th>
                    <th>Created At</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($userRows as $user): ?>
                <tr>
                    <td><?= $user['id'] ?></td>
                    <td><?= htmlspecialchars($user['username']) ?></td>
                    <td><?= htmlspecialchars($user['full_name']) ?></td>
                    <td>
                        <span class="status-badge role-<?= $user['role'] ?>">
                            <?= ucfirst($user['role']) ?>
                        </span>
                    </td>
                    <td><?= date('M j, Y', strtotime($user['created_at'])) ?></td>
                    <td class="action-cell">
                        <button class="action-btn edit-btn" onclick="editUser(<?= $user['id'] ?>)">Edit</button>
                        <button class="action-btn delete-btn" onclick="deleteUser(<?= $user['id'] ?>)">Delete</button>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
    function showAddItemForm() {
        // Redirect to add item page or show modal
        window.location.href = 'add-item.php';
    }
    
    function showAddUserForm() {
        // Redirect to add user page or show modal
        window.location.href = 'add-user.php';
    }
    
    function editItem(id) {
        // Redirect to edit item page
        window.location.href = 'edit-item.php?id=' + id;
    }
    
    function deleteItem(id) {
        if(confirm('Are you sure you want to delete this item?')) {
            window.location.href = 'delete-item.php?id=' + id;
        }
    }
    
    function editUser(id) {
        // Redirect to edit user page
        window.location.href = 'edit-user.php?id=' + id;
    }
    
    function deleteUser(id) {
        if(confirm('Are you sure you want to delete this user?')) {
            window.location.href = 'delete-user.php?id=' + id;
        }
    }
    
    function exportToCSV() {
        // This would generate and download a CSV file
        alert('Export to CSV functionality would be implemented here');
    }
    
    function filterInventory() {
        // Basic search/filter functionality
        const input = document.getElementById('inventorySearch');
        const filter = input.value.toLowerCase();
        const table = document.getElementById('inventoryTable');
        const tr = table.getElementsByTagName('tr');
        
        for (let i = 1; i < tr.length; i++) {
            const td = tr[i].getElementsByTagName('td');
            let found = false;
            
            for (let j = 0; j < td.length; j++) {
                if (td[j] && td[j].textContent.toLowerCase().indexOf(filter) > -1) {
                    found = true;
                    break;
                }
            }
            
            tr[i].style.display = found ? '' : 'none';
        }
    }
</script>

</body>
</html>