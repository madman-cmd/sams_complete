<?php
session_start();
require_once 'db-connect.php';

// --- Role Check ---
// ✅ Use user_role (matches login.php)
if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'staff') {
    header('Location: login.php?error=unauthorized');
    exit();
}

// --- Fetch Staff Identity ---
if (!isset($_SESSION['full_name']) && isset($_SESSION['user_id'])) {
    $stmt = $pdo->prepare("SELECT full_name FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($user) {
        $_SESSION['full_name'] = $user['full_name'];
    }
}

$currentStaff = $_SESSION['full_name'] ?? '';


// --- Fetch Pending and Rejected Return Reviews ---
$stmt = $pdo->prepare("
    SELECT rr.id AS return_id,
           rr.borrow_request_id,
           rr.return_date,
           rr.condition_report,
           rr.review_status,
           rr.remarks,
           rr.created_at,
           br.item_id,
           br.item_name,
           br.item_type,
           br.location,
           br.borrower_name,
           br.borrower_role,
           br.quantity,
           br.status AS borrow_status
    FROM return_requests rr
    JOIN borrow_requests br ON rr.borrow_request_id = br.id
    WHERE rr.review_status IN ('Pending', 'Rejected')  -- Changed to include Rejected
    ORDER BY rr.created_at ASC
");
$stmt->execute();
$returnReviews = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Staff Dashboard</title>
  <link rel="stylesheet" href="css/dashboard-style.css">
  <link rel="stylesheet" href="css/staff-style.css">
  
  <style>
    .rejected-row {
        background-color: #fff3cd;
    }
    .status-badge {
        padding: 3px 8px;
        border-radius: 4px;
        font-size: 12px;
        font-weight: bold;
    }
    .status-badge.pending {
        background-color: #fff3cd;
        color: #856404;
    }
    .status-badge.rejected {
        background-color: #f8d7da;
        color: #721c24;
    }
    .btn-info {
        background-color: #17a2b8;
        border-color: #17a2b8;
    }
  </style>
</head>
<body>
  <?php include 'includes/header-dashboard.php'; ?>
  <div class="outer-wrapper">
    <div class="dashboard-container">
      <div class="left-panel">
        <?php include 'includes/metric-staff.php'; ?>
        <div class="transaction-button">
    <a href="transaction.php" class="btn-transaction">📑 Transaction History</a>
  </div>
</div>
      <link rel="stylesheet" href="css/staff-style.css" />

      <div class="right-panel">
        <div class="welcome-box">
          <h2>Welcome, Staff <?php echo htmlspecialchars($currentStaff); ?></h2>
          <hr class="separator">
          <p>This panel displays all pending return and borrow requests. Review each item carefully and take appropriate action.</p>
        </div>

        <!-- 🔄 Return Review Table -->
        <section class="module-box">
          <h3>Return Reviews (Pending and Flagged)</h3>
          <table class="return-review-table">
            <thead>
              <tr>
                <th>Item Name</th>
                <th>Type</th>
                <th>Location</th>
                <th>Borrower</th>
                <th>Role</th>
                <th>Quantity</th>
                <th>Return Date</th>
                <th>Status</th>
                <th>Action</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($returnReviews as $review): ?>
                <tr class="<?= $review['review_status'] === 'Rejected' ? 'rejected-row' : '' ?>">
                  <td><?php echo htmlspecialchars($review['item_name']); ?></td>
                  <td><?php echo htmlspecialchars($review['item_type'] ?? '—'); ?></td>
                  <td><?php echo htmlspecialchars($review['location'] ?? '—'); ?></td>
                  <td><?php echo htmlspecialchars($review['borrower_name']); ?></td>
                  <td><?php echo htmlspecialchars($review['borrower_role']); ?></td>
                  <td><?php echo (int)$review['quantity']; ?></td>
                  <td><?php echo htmlspecialchars($review['return_date']); ?></td>
                  <td>
                    <span class="status-badge <?= $review['review_status'] === 'Rejected' ? 'rejected' : 'pending' ?>">
                      <?= $review['review_status'] ?>
                    </span>
                  </td>
                  <td>
                    <form method="POST" action="process-return-review.php" style="display:inline;">
                      <input type="hidden" name="return_id" value="<?= $review['return_id']; ?>">
                      <input type="hidden" name="action" value="approve">
                      <button type="submit" class="btn btn-success btn-sm">Approve</button>
                    </form>
                    <?php if ($review['review_status'] === 'Rejected'): ?>
                      <form method="POST" action="process-return-review.php" style="display:inline;">
                        <input type="hidden" name="return_id" value="<?= $review['return_id']; ?>">
                        <input type="hidden" name="action" value="unflag">
                        <button type="submit" class="btn btn-info btn-sm">Unflag</button>
                      </form>
                    <?php else: ?>
                      <form method="POST" action="process-return-review.php" style="display:inline;">
                        <input type="hidden" name="return_id" value="<?= $review['return_id']; ?>">
                        <input type="hidden" name="action" value="flag">
                        <button type="submit" class="btn btn-warning btn-sm">Flag</button>
                      </form>
                    <?php endif; ?>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </section>

        <!-- 📦 Borrow Approval Table -->
        <hr class="separator">
        <section class="module-box">
          <h3>Pending Borrow Requests</h3>
          <?php include 'modules/staff-borrow-review.php'; ?>
        </section>

      </div>
    </div>
  </div>
</body>
</html>