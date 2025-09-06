<?php
require_once 'db-connect.php';

$borrower_name = $_SESSION['full_name'] ?? '';
$borrower_role = $_SESSION['user_role'] ?? '';

// Only show active borrows (not returned, not rejected, not cancelled)
$query = "SELECT item_name, item_type, request_date, return_date, status
          FROM borrow_requests
          WHERE borrower_name = ? 
          AND borrower_role = ?
          AND status IN ('Pending', 'Approved', 'Pending Return')";

$stmt = $pdo->prepare($query);
$stmt->execute([$borrower_name, $borrower_role]);
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<div class="dashboard-section">
  <h2>📋 Borrowed Assets</h2>
  <p class="info-note">This table is for viewing purposes only. For returns or extensions, please use the appropriate request form.</p>
  <table class="borrowed-table">
    <thead>
      <tr>
        <th>Item Name</th>
        <th>Item Type</th>
        <th>Request Date</th>
        <th>Return Date</th>
        <th>Status</th>
      </tr>
    </thead>
    <tbody>
      <?php if (!empty($rows)): ?>
        <?php foreach ($rows as $row): ?>
          <?php
            $currentDate = date('Y-m-d');
            $isOverdue = strtotime($row['return_date']) < strtotime($currentDate) && $row['status'] !== 'Returned';
            $rowClass = '';

            if ($row['status'] === 'Returned') {
              $rowClass = 'returned';
            } elseif ($row['status'] === 'Rejected') {
              $rowClass = 'rejected';
            }

            if ($isOverdue) {
              $rowClass .= ' overdue';
            }
          ?>
          <tr class="<?= $rowClass ?>">
            <td><?= htmlspecialchars($row['item_name']) ?></td>
            <td><?= htmlspecialchars($row['item_type']) ?></td>
            <td><?= htmlspecialchars($row['request_date']) ?></td>
            <td class="<?= $isOverdue ? 'overdue-date' : '' ?>">
              <?= htmlspecialchars($row['return_date']) ?>
              <?= $isOverdue ? ' ⚠️ Overdue' : '' ?>
            </td>
            <td>
              <?= htmlspecialchars($row['status']) ?>
              <?= $isOverdue ? ' (Overdue)' : '' ?>
            </td>
          </tr>
        <?php endforeach; ?>
      <?php else: ?>
        <tr><td colspan="5">No current borrowed assets found.</td></tr>
      <?php endif; ?>
    </tbody>
  </table>
</div>

<style>
.returned {
    background-color: #d4edda;
}
.rejected {
    background-color: #f8d7da;
}
.overdue {
    background-color: #fff3cd;
}
.overdue-date {
    color: #dc3545;
    font-weight: bold;
}
</style>