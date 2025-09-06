<?php
session_start();
require_once 'db-connect.php';

// --- Role Check ---
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'staff') {
    header('Location: login.php?error=unauthorized');
    exit();
}

/**
 * Check if a column exists in the current DB schema
 */
function colExists(PDO $pdo, string $table, string $column): bool {
    $stmt = $pdo->prepare("
        SELECT 1
        FROM INFORMATION_SCHEMA.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE()
          AND TABLE_NAME = ?
          AND COLUMN_NAME = ?
        LIMIT 1
    ");
    $stmt->execute([$table, $column]);
    return (bool)$stmt->fetchColumn();
}

// Find a usable "request date" column from borrow_requests
$brDateCandidates = ['request_date','created_at','borrow_date','submitted_at','date_requested','date'];
$brDateCol = null;
foreach ($brDateCandidates as $c) {
    if (colExists($pdo, 'borrow_requests', $c)) { $brDateCol = $c; break; }
}

// Return request optional columns
$rrReturnDate    = colExists($pdo, 'return_requests', 'return_date')   ? 'return_date'   : null;
$rrLastUpdated   = colExists($pdo, 'return_requests', 'last_updated')  ? 'last_updated'  : null;
$rrReviewedByCol = colExists($pdo, 'return_requests', 'reviewed_by')   ? 'reviewed_by'   : null;
$usersHasName    = colExists($pdo, 'users', 'full_name');

// Build dynamic SELECT fields safely from whitelisted identifiers
$selectDateRequested     = $brDateCol     ? "br.`$brDateCol` AS date_requested"         : "NULL AS date_requested";
$selectDateReturned      = $rrReturnDate  ? "rr.`$rrReturnDate` AS date_returned"       : "NULL AS date_returned";
$selectReturnLastUpdated = $rrLastUpdated ? "rr.`$rrLastUpdated` AS return_last_updated": "NULL AS return_last_updated";
$selectHandledBy         = ($rrReviewedByCol && $usersHasName) ? "u.full_name AS handled_by" : "NULL AS handled_by";
$joinUsers               = ($rrReviewedByCol && $usersHasName) ? "LEFT JOIN users u ON rr.`$rrReviewedByCol` = u.id" : "";
$orderBy                 = $brDateCol ? "ORDER BY br.`$brDateCol` DESC" : "ORDER BY br.id DESC";

$sql = "
SELECT
    br.id AS borrow_id,
    br.item_name,
    br.item_type,
    br.borrower_name,
    br.borrower_role,
    br.quantity,
    br.status AS borrow_status,
    $selectDateRequested,
    rr.id AS return_id,
    rr.review_status AS return_status,
    $selectDateReturned,
    $selectReturnLastUpdated,
    $selectHandledBy
FROM borrow_requests br
LEFT JOIN return_requests rr ON rr.borrow_request_id = br.id
$joinUsers
$orderBy
";

$stmt = $pdo->prepare($sql);
$stmt->execute();
$transactions = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Transaction History</title>
  <link rel="stylesheet" href="css/dashboard-style.css">
  <link rel="stylesheet" href="css/staff-style.css">
  <link rel="stylesheet" href="css/transaction-style.css">
  <style>
    .transaction-table { width: 100%; border-collapse: collapse; font-size: 14px; }
    .transaction-table th, .transaction-table td { border-bottom: 1px solid #e5e7eb; padding: 10px; text-align: center; }
    .transaction-table thead th { background: #f3f4f6; font-weight: 600; text-transform: none; }

    .status-badge { display:inline-block; padding: 4px 10px; border-radius: 20px; font-size:12px; font-weight:600; min-width:80px; }
    .status-pending { background:#fff3cd; color:#856404; border:1px solid #ffeaa7; }
    .status-approved { background:#d4edda; color:#155724; border:1px solid #c3e6cb; }
    .status-rejected { background:#f8d7da; color:#721c24; border:1px solid #f5c6cb; }
    .status-flagged { background:#fff3cd; color:#856404; border:1px solid #ffeaa7; }
    .status-returned { background:#d1ecf1; color:#0c5460; border:1px solid #bee5eb; }
    .status-terminated { background:#e2e3e5; color:#41464b; border:1px solid #d3d6d8; }
    .status-pending-return { background:#fff3cd; color:#856404; border:1px solid #ffeaa7; }
    .status-force-returned { background:#f8d7da; color:#721c24; border:1px solid #f5c6cb; }
  </style>
</head>
<body>
  <?php include 'includes/header-dashboard.php'; ?>
  
    <div class="dashboard-container">
        <div class="welcome-box">
          <h2>Transaction History</h2>
            
          <hr class="separator">
          <p>Unified view of borrow and return activity.</p>
          
     

        <section class="module-box">
          <table class="transaction-table">
            <thead>
              <tr>
                <th>Transaction ID</th>
                <th>Item Name</th>
                <th>Type</th>
                <th>Borrower</th>
                <th>Role</th>
                <th>Quantity</th>
                <th>Borrow Status</th>
                <th>Return Status</th>
                <th>Date Requested</th>
                <th>Date Returned</th>
                <th>Handled By</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($transactions as $t): ?>
                <?php
                  $borrowClass = 'status-' . strtolower(str_replace(' ', '-', (string)$t['borrow_status']));
                  $returnClass = $t['return_status'] ? 'status-' . strtolower(str_replace(' ', '-', (string)$t['return_status'])) : '';
                ?>
                <tr>
                  <td>#<?= htmlspecialchars($t['borrow_id']) ?></td>
                  <td><?= htmlspecialchars($t['item_name']) ?></td>
                  <td><?= htmlspecialchars($t['item_type'] ?? '—') ?></td>
                  <td><?= htmlspecialchars($t['borrower_name']) ?></td>
                  <td><?= htmlspecialchars($t['borrower_role']) ?></td>
                  <td><?= (int)$t['quantity'] ?></td>
                  <td><span class="status-badge <?= $borrowClass ?>"><?= htmlspecialchars($t['borrow_status']) ?></span></td>
                  <td>
                    <?php if (!empty($t['return_status'])): ?>
                      <span class="status-badge <?= $returnClass ?>"><?= htmlspecialchars($t['return_status']) ?></span>
                    <?php else: ?>—<?php endif; ?>
                  </td>
                  <td><?= htmlspecialchars($t['date_requested'] ?? '—') ?></td>
                  <td><?= htmlspecialchars($t['date_returned'] ?? '—') ?></td>
                  <td><?= htmlspecialchars($t['handled_by'] ?? '—') ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </section>
      </div>
    </div>
  </div>
</body>
</html>
