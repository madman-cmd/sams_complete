<?php
require_once 'db-connect.php';
session_start();

if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
    exit('Unauthorized access.');
}

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id <= 0) exit('Invalid item ID.');

// fetch item
$stmt = $pdo->prepare("SELECT * FROM inventory WHERE id = ?");
$stmt->execute([$id]);
$item = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$item) exit("Item not found.");

// convert DB added_at to datetime-local value for form (if present)
$addedAtForm = '';
if (!empty($item['added_at'])) {
    $ts = strtotime($item['added_at']);
    if ($ts !== false) {
        $addedAtForm = date('Y-m-d\TH:i', $ts); // format for datetime-local
    }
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

    if (!empty($_POST['added_at'])) {
        $addedAt = date('Y-m-d H:i:s', strtotime($_POST['added_at']));
    } else {
        // keep existing if not provided
        $addedAt = $item['added_at'] ?? date('Y-m-d H:i:s');
    }

    $stmt = $pdo->prepare("
        UPDATE inventory
        SET item_name = ?, item_type = ?, quantity = ?, reserved_count = ?, damaged = ?, maintenance = ?, borrowed = ?, location = ?, added_at = ?
        WHERE id = ?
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
        $addedAt,
        $id
    ]);

    header("Location: admin-dashboard.php?success=item_updated");
    exit();
}

$pageTitle = "Edit Item";
ob_start();
?>
<h2>Edit Item</h2>
<form method="POST">
    <label>Item ID</label>
    <input type="text" value="<?= htmlspecialchars($item['id']) ?>" disabled>

    <label>Item Name</label>
    <input type="text" name="item_name" required value="<?= htmlspecialchars($item['item_name']) ?>">

    <label>Type</label>
    <input type="text" name="item_type" required value="<?= htmlspecialchars($item['item_type']) ?>">

    <label>Quantity</label>
    <input type="number" name="quantity" min="0" value="<?= (int)$item['quantity'] ?>" required>

    <label>Reserved (reserved_count)</label>
    <input type="number" name="reserved_count" min="0" value="<?= (int)($item['reserved_count'] ?? 0) ?>">

    <label>Damaged</label>
    <input type="number" name="damaged" min="0" value="<?= (int)($item['damaged'] ?? 0) ?>">

    <label>Maintenance</label>
    <input type="number" name="maintenance" min="0" value="<?= (int)($item['maintenance'] ?? 0) ?>">

    <label>Borrowed</label>
    <input type="number" name="borrowed" min="0" value="<?= (int)($item['borrowed'] ?? 0) ?>">

    <label>Location</label>
    <input type="text" name="location" value="<?= htmlspecialchars($item['location'] ?? '') ?>">

    <label>Added At</label>
    <input type="datetime-local" name="added_at" value="<?= $addedAtForm ?>">

    <button type="submit">Update Item</button>
</form>
<a href="admin-dashboard.php" class="back-link">⬅ Back</a>
<?php
$content = ob_get_clean();
include 'admin-layout.php';
