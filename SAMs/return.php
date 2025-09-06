<?php
session_start();
require_once 'db-connect.php';

function syncReservedCount(PDO $pdo): void {
    $pdo->prepare("
        UPDATE inventory i
        SET reserved_count = (
            SELECT COALESCE(SUM(br.quantity), 0)
            FROM borrow_requests br
            WHERE br.item_id = i.id AND br.status = 'Pending'
        )
    ")->execute();
}

function syncBorrowedCount(PDO $pdo): void {
    $pdo->prepare("
        UPDATE inventory i
        SET borrowed = (
            SELECT COALESCE(SUM(br.quantity), 0)
            FROM borrow_requests br
            WHERE br.item_id = i.id AND br.status = 'Approved'
        )
    ")->execute();
}

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$currentUserName = $_SESSION['full_name'];
$currentUserRole = $_SESSION['role'];

// --- Handle Return Action ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['id'])) {
    $requestId = (int) $_POST['id'];

    $stmt = $pdo->prepare("SELECT * FROM borrow_requests WHERE id = ? AND borrower_name = ?");
    $stmt->execute([$requestId, $currentUserName]);
    $borrow = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($borrow && in_array($borrow['status'], ['Approved', 'Pending Return'])) {
        // Get the latest return request status for this borrow
        $flagCheck = $pdo->prepare("
            SELECT review_status, created_at FROM return_requests 
            WHERE borrow_request_id = ? 
            ORDER BY created_at DESC LIMIT 1
        ");
        $flagCheck->execute([$requestId]);
        $returnRequest = $flagCheck->fetch(PDO::FETCH_ASSOC);
        
        $reviewStatus = $returnRequest['review_status'] ?? null;
        $lastCreated = $returnRequest['created_at'] ?? null;

        if ($reviewStatus === 'Rejected') {
            $error = "This return has been rejected. Please report to the admin office.";
        } else if ($reviewStatus === 'Pending') {
            $error = "Return request already submitted and pending review.";
        } else {
            // Check cooldown only if there's a previous return request
            if ($lastCreated && strtotime($lastCreated) > strtotime('-10 minutes')) {
                $error = "Return already submitted recently at " . date('Y-m-d H:i', strtotime($lastCreated));
            } else {
                $insert = $pdo->prepare("
                    INSERT INTO return_requests (
                        borrow_request_id,
                        condition_report,
                        review_status,
                        created_at,
                        last_updated
                    ) VALUES (
                        :borrow_request_id,
                        NULL,
                        'Pending',
                        NOW(),
                        NOW()
                    )
                ");
                $insert->execute([
                    ':borrow_request_id' => $requestId
                ]);

                // Update borrow request status to Pending Return
                $updateBorrow = $pdo->prepare("
                    UPDATE borrow_requests 
                    SET status = 'Pending Return' 
                    WHERE id = ?
                ");
                $updateBorrow->execute([$requestId]);

                syncReservedCount($pdo);
                syncBorrowedCount($pdo);

                header("Location: return.php?success=1");
                exit();
            }
        }
    } else {
        $error = "Unable to process return — invalid request or status.";
    }
}

// --- Fetch Borrowed Items ---
$sql = "
  SELECT br.id, br.item_id, br.quantity, br.return_date, br.request_date,
         br.status, br.borrower_name, br.borrower_role,
         i.item_name AS item_name, i.item_type, i.location,
         rr.review_status, rr.last_updated, rr.created_at as return_requested_at
  FROM borrow_requests br
  JOIN inventory i ON br.item_id = i.id
  LEFT JOIN (
      SELECT borrow_request_id, review_status, last_updated, created_at,
             ROW_NUMBER() OVER (PARTITION BY borrow_request_id ORDER BY created_at DESC) as rn
      FROM return_requests
  ) rr ON br.id = rr.borrow_request_id AND rr.rn = 1
  WHERE br.borrower_name = ?
    AND br.status IN ('Approved', 'Pending Return')
  ORDER BY br.return_date ASC
";

$stmt = $pdo->prepare($sql);
$stmt->execute([$currentUserName]);
$borrowedItems = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>SAMS: Return</title>
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <link rel="stylesheet" href="css/inventory-style.css">
  <link rel="stylesheet" href="css/dashboard-style.css">
  <link rel="stylesheet" href="css/return-style.css">
</head>
<body>

<?php include 'includes/header-dashboard.php'; ?>

<div class="page-header">
  <h2>SAMS: Return</h2>
  <hr class="section-divider">
  <p class="instruction-text">
    View your current borrowed items and request a return.<br>
    Returned items are inspected before clearance.
  </p>
</div>

<div class="borrowed-items-container">
  <div class="reminder-box">
    <ul>
      <li>If an item is damaged during your use, notify the admin immediately.</li>
    </ul>
  </div>

  <?php if (isset($_GET['success'])): ?>
    <div class="alert success">✅ Return request submitted. Awaiting staff review.</div>
  <?php endif; ?>
  <?php if (!empty($error)): ?>
    <div class="alert error"><?= htmlspecialchars($error) ?></div>
  <?php endif; ?>

  <div class="table-wrapper">
    <table class="inventory-table">
      <thead>
        <tr>
          <th>#</th>
          <th>Item</th>
          <th>Qty</th>
          <th>Borrow Date</th>
          <th>Due Date</th>
          <th>Status</th>
          <th>Last Updated</th>
          <th>Action</th>
        </tr>
      </thead>
      <tbody>
        <?php if (!empty($borrowedItems)): ?>
          <?php foreach ($borrowedItems as $i => $item): ?>
            <?php
            // Determine return eligibility
            $can_return = true;
            $return_message = '';
            $is_rejected = false;
            
            if (!empty($item['review_status'])) {
                if ($item['review_status'] === 'Pending') {
                    $can_return = false;
                    $return_message = 'Return Requested';
                } elseif ($item['review_status'] === 'Rejected') {
                    $can_return = false;
                    $is_rejected = true;
                    $return_message = 'Rejected - Contact Admin';
                } elseif ($item['review_status'] === 'Approved') {
                    $can_return = false;
                    $return_message = 'Return Completed';
                }
            }
            
            // Check 10-minute cooldown for non-rejected items that had previous requests
            if ($can_return && !empty($item['return_requested_at']) && empty($item['review_status'])) {
                $lastRequest = strtotime($item['return_requested_at']);
                if (time() - $lastRequest < 600) { // 10 minutes in seconds
                    $can_return = false;
                    $return_message = 'Cooldown Active';
                }
            }
            ?>
            
            <tr class="<?= $is_rejected ? 'rejected-row' : '' ?>">
              <td><?= $i + 1 ?></td>
              <td><?= htmlspecialchars($item['item_name'] ?? $item['item_id']) ?></td>
              <td><?= (int)$item['quantity'] ?></td>
              <td><?= date('Y-m-d', strtotime($item['request_date'])) ?></td>
              <td><?= date('Y-m-d', strtotime($item['return_date'])) ?></td>
              <td>
                <?php
                if (!empty($item['review_status'])) {
                    if ($item['review_status'] === 'Pending') {
                        echo "Return Requested";
                    } elseif ($item['review_status'] === 'Rejected') {
                        echo "⚠️ Rejected - Contact Admin";
                    } elseif ($item['review_status'] === 'Approved') {
                        echo "Return Completed";
                    } else {
                        echo htmlspecialchars($item['status']);
                    }
                } else {
                    echo htmlspecialchars($item['status']);
                }
                ?>
              </td>
              <td>
                <?= $item['last_updated'] ? date('Y-m-d H:i', strtotime($item['last_updated'])) : '—' ?>
              </td>
              <td>
                <?php if ($can_return): ?>
                  <form method="POST" onsubmit="this.querySelector('button').disabled = true;">
                    <input type="hidden" name="id" value="<?= $item['id'] ?>">
                    <button type="submit" class="btn-return">Return</button>
                  </form>
                <?php else: ?>
                  <span class="return-status"><?= $return_message ?></span>
                <?php endif; ?>
              </td>
            </tr>
            
            <?php if ($is_rejected): ?>
              <tr class="rejected-message">
                <td colspan="8" class="alert warning">
                  <strong>Notice:</strong> This return has been rejected. Please report to the admin office for resolution.
                </td>
              </tr>
            <?php endif; ?>
          <?php endforeach; ?>
        <?php else: ?>
          <tr>
            <td colspan="8" class="empty-message">
              You have no borrowed items to return.
            </td>
          </tr>
        <?php endif; ?>
      </tbody>
    </table>
    <a href="user-dashboard.php" class="btn-back">← Go Back</a>
  </div>
</div>

<style>
.rejected-row {
    background-color: #fff3cd !important;
    border-left: 4px solid #ffc107;
}
.rejected-message td {
    background-color: #fff3cd;
    color: #856404;
    padding: 1rem;
    border: 1px solid #ffeeba;
}
.return-status {
    color: #6c757d;
    font-style: italic;
}
</style>

</body>
</html>