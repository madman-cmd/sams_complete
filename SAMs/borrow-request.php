<?php
session_start();
include 'db-connect.php';

// ✅ Initialize cart once
if (!isset($_SESSION['borrow_cart'])) {
  $_SESSION['borrow_cart'] = [];
}

// 🔍 Fetch items grouped by type
$itemsByType = $pdo->query("SELECT id, item_name, item_type FROM inventory ORDER BY item_type, item_name")->fetchAll(PDO::FETCH_ASSOC);
$itemGroups = [];
foreach ($itemsByType as $item) {
  $itemGroups[$item['item_type']][] = [
    'id' => $item['id'],
    'name' => $item['item_name']
  ];
}

$user_name = $_SESSION['full_name'];
$user_role = $_SESSION['user_role'];

// 🧹 Handle Remove
if (isset($_GET['remove']) && is_numeric($_GET['remove'])) {
  $index = (int) $_GET['remove'];
  unset($_SESSION['borrow_cart'][$index]);
  $_SESSION['borrow_cart'] = array_values($_SESSION['borrow_cart']);
  header("Location: borrow-request.php");
  exit;
}

// ➕ Handle Add to List
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_to_list'])) {
  $item_id = $_POST['item_id'];
  $item_name = $_POST['item_name'];
  $item_type = $_POST['item_type'];
  $location = $_POST['location'];
  $quantity = (int) $_POST['quantity'];
  $request_date = $_POST['request_date'];
  $return_date = $_POST['return_date'];

  if (strtotime($return_date) <= strtotime($request_date)) {
    $_SESSION['error'] = "Return date must be after request date.";
    header("Location: borrow-request.php");
    exit;
  }

  // 🔍 Check stock
// 🔍 Check usable stock from inventory
$stockStmt = $pdo->prepare("
  SELECT quantity, damaged, maintenance, borrowed, reserved_count
  FROM inventory
  WHERE id = ?
");
$stockStmt->execute([$item_id]);
$stock = $stockStmt->fetch(PDO::FETCH_ASSOC);

$usable = $stock['quantity'] - $stock['damaged'] - $stock['maintenance'] - $stock['borrowed'] - $stock['reserved_count'];

if ($quantity > $usable) {
  $quantity = max(0, $usable);
  $_SESSION['error'] = "Requested quantity exceeds usable stock. Adjusted to $quantity.";
}
  // 🧠 Prevent duplicates
  foreach ($_SESSION['borrow_cart'] as $existing) {
    if (
      $existing['item_id'] == $item_id &&
      $existing['request_date'] == $request_date &&
      $existing['return_date'] == $return_date
    ) {
      $_SESSION['error'] = "This item with the same dates is already in your list.";
      header("Location: borrow-request.php");
      exit;
    }
  }

  // ✅ Add to cart
  $_SESSION['borrow_cart'][] = [
    'item_id' => $item_id,
    'item_name' => $item_name,
    'item_type' => $item_type,
    'location' => $location,
    'quantity' => $quantity,
    'request_date' => $request_date,
    'return_date' => $return_date
  ];

  header("Location: borrow-request.php");
  exit;
}

// ✅ Handle Submit All
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_all'])) {
  foreach ($_SESSION['borrow_cart'] as $entry) {
    if (!isset($entry['item_id']) || empty($entry['item_id'])) {
      continue;
    }

    $stmt = $pdo->prepare("
      INSERT INTO borrow_requests (
        item_id, item_name, item_type, quantity, location,
        borrower_name, borrower_role,
        request_date, return_date,
        status, approved_by
      ) VALUES (
        :item_id, :item_name, :item_type, :quantity, :location,
        :borrower_name, :borrower_role,
        :request_date, :return_date,
        'Pending', NULL
      )
    ");

    $stmt->execute([
      ':item_id' => $entry['item_id'],
      ':item_name' => $entry['item_name'],
      ':item_type' => $entry['item_type'],
      ':quantity' => $entry['quantity'],
      ':location' => $entry['location'],
      ':borrower_name' => $user_name,
      ':borrower_role' => $user_role,
      ':request_date' => $entry['request_date'],
      ':return_date' => $entry['return_date']
    ]);
    
    // 🔄 Update reserved_count for this item
    $updateReserved = $pdo->prepare("
      UPDATE inventory i
      SET i.reserved_count = (
        SELECT COALESCE(SUM(br.quantity), 0)
        FROM borrow_requests br
        WHERE br.item_id = i.id
          AND br.status IN ('Pending','Approved')
      )
      WHERE i.id = ?
    ");
    $updateReserved->execute([$entry['item_id']]);
  }

  unset($_SESSION['borrow_cart']);
  header("Location: user-dashboard.php?submitted=1");
  exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Borrow Request</title>
  <link rel="stylesheet" href="css/borrow-style.css">
  <style>
    .wrapper { width: 90%; margin: auto; display: flex; gap: 2rem; }
    .left-panel { width: 30%; }
    .right-panel { width: 60%; max-height: 500px; overflow-y: auto; }
    .go-back { position: fixed; bottom: 20px; right: 20px; }
    table { width: 100%; border-collapse: collapse; }
    th, td { padding: 8px; border: 1px solid #ccc; text-align: center; }
  </style>
</head>
<body>
  <?php include 'includes/header-dashboard.php'; ?>
<div class="borrow-header">
  <h2 class="borrow-title">SAMS: Borrow Requests</h2>
  <hr class="inventory-separator">
  <p class="borrow-description">
    This page allows you to request items through the SAMS system. Fill out the form with accurate details, including item name, quantity, and time range. Once submitted, your request will be reviewed and processed accordingly.
  </p>
</div>
  <div class="container">
  <div class="wrapper">
    <!-- 🔹 Borrow Form -->
    <section class="left-panel">
      <h2>📝 Borrow Form</h2>
      <?php if (isset($_SESSION['error'])): ?>
        <p style="color:red"><?= $_SESSION['error'] ?></p>
        <?php unset($_SESSION['error']); ?>
      <?php endif; ?>
      <form method="POST" action="borrow-request.php">
<!-- Item Type Dropdown -->
<label>Item Type:</label>
<select name="item_type" id="item_type" required>
  <option value="">Select type</option>
  <?php foreach (array_keys($itemGroups) as $type): ?>
    <option value="<?= $type ?>"><?= $type ?></option>
  <?php endforeach; ?>
</select>

<!-- Item Name Dropdown -->
<label>Item Name:</label>
<select name="item_name" id="item_name" required disabled>
  <option value="">Select item</option>
</select>

<!-- Hidden Item ID -->
<input type="hidden" name="item_id" id="item_id">

        <!-- Quantity -->
        <label>Quantity:</label>
        <input type="number" name="quantity" min="1" required>

        <!-- Location -->
        <label>Location:</label>
        <input type="text" name="location" required>

        <!-- Borrower Info -->
        <input type="hidden" name="borrower_name" value="<?= htmlspecialchars($_SESSION['full_name']) ?>">
        <input type="hidden" name="borrower_role" value="<?= htmlspecialchars($_SESSION['user_role']) ?>">

        <!-- Dates -->
        <label>Request Date:</label>
        <input type="date" name="request_date" required>

        <label>Return Date:</label>
        <input type="date" name="return_date" required>

        <!-- Add to List -->
        <button type="submit" name="add_to_list">➕ Add to List</button>
      </form>
    </section>

    <!-- 🔸 Borrow List -->
    <section class="right-panel">
      <h2>📦 Borrow List</h2>
      <?php if (count($_SESSION['borrow_cart']) > 0): ?>
        <form method="POST">
          <table>
            <thead>
              <tr>
                <th>#</th>
                <th>Item ID</th>
                <th>Item Name</th>
                <th>Qty</th>
                <th>Location</th>
                <th>Request Date</th>
                <th>Return Date</th>
                <th>Action</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($_SESSION['borrow_cart'] as $i => $entry): ?>
                <tr>
                  <td><?= $i + 1 ?></td>
                  <td><?= htmlspecialchars($entry['item_id']) ?></td>
                  <td><?= htmlspecialchars($entry['item_name']) ?></td>
                  <td><?= htmlspecialchars($entry['quantity']) ?></td>
                  <td><?= htmlspecialchars($entry['location']) ?></td>
                  <td><?= htmlspecialchars($entry['request_date']) ?></td>
                  <td><?= htmlspecialchars($entry['return_date']) ?></td>
                  <td><a href="?remove=<?= $i ?>">❌ Remove</a></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
          
          <button type="submit" name="submit_all">✅ Submit All Requests</button>
          <div class="borrow-reminder">
  <strong>Reminder:</strong>
  <p>
    Each requested asset is subject to review by the admin. Please ensure requests are made at least <strong>3 days in advance</strong> to allow proper processing.  
    <br><br>
    If any borrowed item is found to be damaged, <strong>immediately notify the admin</strong> to avoid delays in resolution and accountability.
  </p>
</div>
        </form>
      <?php else: ?>
        <p>No items in list.</p>
      <?php endif; ?>
    </section>
  </div>
</div>
  <script>
  const itemGroups = <?= json_encode($itemGroups) ?>;
  const itemTypeSelect = document.getElementById('item_type');
  const itemNameSelect = document.getElementById('item_name');
  const itemIdInput = document.getElementById('item_id');

  itemTypeSelect.addEventListener('change', function () {
    const selectedType = this.value;
    itemNameSelect.innerHTML = '<option value="">Select item</option>';
    itemNameSelect.disabled = true;

    if (itemGroups[selectedType]) {
      itemGroups[selectedType].forEach(item => {
        const option = document.createElement('option');
        option.value = item.name;
        option.textContent = item.name;
        option.dataset.id = item.id;
        itemNameSelect.appendChild(option);
      });
      itemNameSelect.disabled = false;
    }
  });

  itemNameSelect.addEventListener('change', function () {
    const selectedOption = this.options[this.selectedIndex];
    itemIdInput.value = selectedOption.dataset.id || '';
  });
</script>

  <!-- 🔙 Go Back Button -->
  <a href="user-dashboard.php" class="go-back">← Go Back</a>
</body>
</html>