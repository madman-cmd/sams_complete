<?php
require_once 'db-connect.php';
session_start();

if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
    exit('Unauthorized access.');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // sanitize inputs
    $item_name      = trim($_POST['item_name'] ?? '');
    $item_type      = trim($_POST['item_type'] ?? '');
    $quantity       = max(0, (int)($_POST['quantity'] ?? 0));
    $reserved_count = max(0, (int)($_POST['reserved_count'] ?? 0));
    $damaged        = max(0, (int)($_POST['damaged'] ?? 0));
    $maintenance    = max(0, (int)($_POST['maintenance'] ?? 0));
    $borrowed       = max(0, (int)($_POST['borrowed'] ?? 0));
    $location       = trim($_POST['location'] ?? '');

    // handle added_at (optional). Accepts datetime-local format or any strtotime parsable string.
    if (!empty($_POST['added_at'])) {
        $addedAt = date('Y-m-d H:i:s', strtotime($_POST['added_at']));
    } else {
        $addedAt = date('Y-m-d H:i:s');
    }

    $stmt = $pdo->prepare("
        INSERT INTO inventory 
            (item_name, item_type, quantity, reserved_count, damaged, maintenance, borrowed, location, added_at)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");
    $stmt->execute([
        $item_name,
        $item_type,
        $quantity,
        $reserved_count,
        $damaged,
        $maintenance,
        $borrowed,
        $location,
        $addedAt
    ]);

    header("Location: admin-dashboard.php?success=item_added");
    exit();
}

$pageTitle = "Add Item";
ob_start();
?>
<h2>Add New Item</h2>
<form method="POST">
    <label>Item Name</label>
    <input type="text" name="item_name" required>

    <label>Type</label>
    <input type="text" name="item_type" required>

    <label>Quantity</label>
    <input type="number" name="quantity" min="0" value="0" required>

    <label>Reserved (reserved_count)</label>
    <input type="number" name="reserved_count" min="0" value="0">

    <label>Damaged</label>
    <input type="number" name="damaged" min="0" value="0">

    <label>Maintenance</label>
    <input type="number" name="maintenance" min="0" value="0">

    <label>Borrowed</label>
    <input type="number" name="borrowed" min="0" value="0">

    <label>Location</label>
    <input type="text" name="location">

    <label>Added At (optional)</label>
    <!-- datetime-local makes UX nicer; browsers send "YYYY-MM-DDTHH:MM" -->
    <input type="datetime-local" name="added_at">

    <button type="submit">Add Item</button>
</form>
<a href="admin-dashboard.php" class="back-link">⬅ Back</a>
<?php
$content = ob_get_clean();
include 'admin-layout.php';
