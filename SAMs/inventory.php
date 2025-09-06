
<?php
session_start();
include 'db-connect.php';

// ✅ Define syncReservedCount first
function syncReservedCount(PDO $pdo): void {
    $stmt = $pdo->prepare("
        UPDATE inventory i
        SET i.reserved_count = (
            SELECT COALESCE(SUM(br.quantity), 0)
            FROM borrow_requests br
            WHERE br.item_id = i.id AND br.status = 'Pending'
        )
    ");
    $stmt->execute();
}

// ✅ Then define syncBorrowedCount
function syncBorrowedCount(PDO $pdo): void {
    $stmt = $pdo->prepare("
        UPDATE inventory i
        SET i.borrowed = (
            SELECT COALESCE(SUM(br.quantity), 0)
            FROM borrow_requests br
            WHERE br.item_id = i.id AND br.status = 'Approved'
        )
    ");
    $stmt->execute();
}

// ✅ Now call them
syncReservedCount($pdo);
syncBorrowedCount($pdo);

$limit = 20;
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$offset = ($page - 1) * $limit;

$search = $_GET['search'] ?? '';
$category = $_GET['category'] ?? '';
$availableFilter = $_GET['available'] ?? '';

$where = [];
$params = [];

if ($search !== '') {
    $where[] = "i.item_name LIKE :search";
    $params[':search'] = "%$search%";
}
if ($category !== '') {
    $where[] = "i.item_type = :category";
    $params[':category'] = $category;
}
if ($availableFilter !== '') {
    $where[] = "(i.quantity - i.damaged - i.maintenance - i.borrowed - i.reserved_count) > 0";
}

$whereSQL = $where ? "WHERE " . implode(" AND ", $where) : "";


// Count total items
$countStmt = $pdo->prepare("SELECT COUNT(*) FROM inventory i $whereSQL");
foreach ($params as $key => $value) {
    $countStmt->bindValue($key, $value);
}
$countStmt->execute();
$total = $countStmt->fetchColumn();

// Main inventory query
$stmt = $pdo->prepare("
SELECT 
  i.id,
  i.item_name,
  i.item_type,
  i.quantity,
  i.reserved_count,
  i.damaged,
  i.maintenance,
  i.borrowed,
  i.location,
  i.added_at
FROM inventory i
$whereSQL
ORDER BY i.added_at DESC
LIMIT :limit OFFSET :offset
");

foreach ($params as $key => $value) {
    $stmt->bindValue($key, $value);
}
$stmt->bindValue(':limit', (int)$limit, PDO::PARAM_INT);
$stmt->bindValue(':offset', (int)$offset, PDO::PARAM_INT);

$stmt->execute();
$items = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Reserved counts
$reservedMap = [];
$reservedDetailsMap = [];

$reservedStmt = $pdo->query("
    SELECT item_id, borrower_name, SUM(quantity) AS total_reserved
    FROM borrow_requests
    WHERE status = 'Pending'
    GROUP BY item_id, borrower_name
");

while ($row = $reservedStmt->fetch()) {
    $itemId = $row['item_id'];
    $reservedMap[$itemId] = ($reservedMap[$itemId] ?? 0) + $row['total_reserved'];
    $reservedDetailsMap[$itemId][] = "{$row['borrower_name']}";
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Inventory Table</title>
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <link rel="stylesheet" href="css/inventory-style.css">
</head>
<body>

<?php include 'includes/header-dashboard.php'; ?>

<div class="inventory-container">
  <div class="inventory-header">
    <h2 class="inventory-title">SAMS: Inventory</h2>
    <hr class="inventory-separator">
    <p class="inventory-description">
      This page displays all items currently tracked in the SAMS system. Use the filters above to narrow down by category or availability, and click through pages to browse the full inventory.
    </p>
  </div>

  <!-- Search + Filters -->
  <form method="GET" action="inventory.php" class="inventory-form">
    <input type="text" name="search" placeholder="Search items..." value="<?= htmlspecialchars($search) ?>" class="search-input">

    <select name="category" onchange="this.form.submit()" class="filter-dropdown">
      <option value="">All Categories</option>
      <option value="furniture" <?= $category === 'furniture' ? 'selected' : '' ?>>Furniture</option>
      <option value="electronics" <?= $category === 'electronics' ? 'selected' : '' ?>>Electronics</option>
    </select>

    <select name="available" onchange="this.form.submit()" class="filter-dropdown">
      <option value="">All Availability</option>
      <option value="1" <?= $availableFilter === '1' ? 'selected' : '' ?>>Available</option>
      <option value="0" <?= $availableFilter === '0' ? 'selected' : '' ?>>Not Available</option>
    </select>
  </form>

  <!-- Inventory Table -->
  <div class="table-wrapper">
    <table class="inventory-table">
      <thead>
        <tr>
          <th>Item Name</th>
          <th>Category</th>
          <th>Availability</th>
          <th>Quantity</th>
          <th>Reserved</th>
          <th>Reserved By</th>
          <th>Available Count</th>
          <th>Damaged</th>
          <th>Maintenance</th>
          <th>Borrowed</th>
          <th>Location</th>
          <th>added_at</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($items as $item): ?>
          <?php
            // Always use the DB's reserved_count field (freshly synced before query)
$reserved = (int)$item['reserved_count'];

// If all are zero, available count = quantity
if ($reserved === 0 && (int)$item['damaged'] === 0 && (int)$item['maintenance'] === 0 && (int)$item['borrowed'] === 0) {
    $usable = (int)$item['quantity'];
} else {
    $usable = (int)$item['quantity'] - $reserved - (int)$item['damaged'] - (int)$item['maintenance'] - (int)$item['borrowed'];
}

// Safety: prevent negative
if ($usable < 0) {
    $usable = 0;
}
            $availabilityLabel = $usable > 0 ? 'Available' : 'Not Available';
            $availabilityColor = $availabilityLabel === 'Available' ? 'green' : 'red';
            $tooltip = htmlspecialchars(implode(', ', $reservedDetailsMap[$item['id']] ?? []));
            $reserved = (int)$item['reserved_count'];
$damaged = (int)$item['damaged'];
$maintenance = (int)$item['maintenance'];
$borrowed = (int)$item['borrowed'];
$qty = (int)$item['quantity'];

if ($reserved === 0 && $damaged === 0 && $maintenance === 0 && $borrowed === 0) {
    $availableCount = $qty;
} else {
    $availableCount = $qty - $reserved - $damaged - $maintenance - $borrowed;
}

if ($availableCount < 0) {
    $availableCount = 0; // safety clamp
}

          ?>
          <tr>
            <td><?= htmlspecialchars($item['item_name']) ?></td>
            <td><?= htmlspecialchars($item['item_type']) ?></td>
            <td><span style="color:<?= $availabilityColor ?>"><?= $availabilityLabel ?></span></td>
            <td><?= $item['quantity'] ?></td>
            <td title="<?= $tooltip ?>"><?= $reserved ?></td>
            <td>
              <?php foreach ($reservedDetailsMap[$item['id']] ?? [] as $entry): ?>
                <?= htmlspecialchars($entry) ?><br>
              <?php endforeach; ?>
            </td>
            <td><span style="color:<?= $availableCount <= 5 ? 'red' : 'black' ?>"><?= $availableCount ?></span></td>
            <td><?= htmlspecialchars($item['damaged']) ?></td>
            <td><?= htmlspecialchars($item['maintenance']) ?></td>
            <td><?= htmlspecialchars($item['borrowed']) ?></td>
            <td><?= htmlspecialchars($item['location']) ?></td>
            <td><?= date('Y-m-d H:i', strtotime($item['added_at'])) ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>

  <div class="dashboard-footer">
    <?php if ($total > $limit): ?>
      <div class="pagination-controls">
        <?php for ($i = 1; $i <= ceil($total / $limit); $i++): ?>
          <a href="?<?= http_build_query(array_merge($_GET, ['page' => $i])) ?>" class="<?= $i === $page ? 'active' : '' ?>">
            <?= $i ?>
          </a>
        <?php endfor; ?>
      </div>
    <?php endif; ?>

    <div class="go-back-wrapper">
      <button class="go-back-btn" onclick="history.back()">← Go Back</button>
    </div>
  </div>
</div>

</body>
</html>