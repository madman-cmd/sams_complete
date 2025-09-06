<?php
require_once 'db-connect.php';

// --- Role Check ---
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'staff') {
    exit(); // Silent fail if unauthorized
}

// --- Fetch Pending Borrow Requests ---
$stmt = $pdo->prepare("
    SELECT id, item_id, item_name, item_type, location, borrower_name, borrower_role,
           quantity, request_date, return_date, status
    FROM borrow_requests
    WHERE status = 'Pending'
    ORDER BY request_date ASC
");
$stmt->execute();
$borrowRequests = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<table class="borrow-review-table">
  <thead>
    <tr>
      <th>Item Name</th>
      <th>Type</th>
      <th>Location</th>
      <th>Borrower</th>
      <th>Role</th>
      <th>Quantity</th>
      <th>Request Date</th>
      <th>Return Date</th>
      <th>Status</th> <!-- Added Status Column -->
      <th>Action</th>
    </tr>
  </thead>
  <tbody>
    <?php foreach ($borrowRequests as $request): ?>
      <tr>
        <td><?php echo htmlspecialchars($request['item_name']); ?></td>
        <td><?php echo htmlspecialchars($request['item_type'] ?? '—'); ?></td>
        <td><?php echo htmlspecialchars($request['location'] ?? '—'); ?></td>
        <td><?php echo htmlspecialchars($request['borrower_name']); ?></td>
        <td><?php echo htmlspecialchars($request['borrower_role']); ?></td>
        <td><?php echo (int)$request['quantity']; ?></td>
        <td><?php echo htmlspecialchars($request['request_date']); ?></td>
        <td><?php echo htmlspecialchars($request['return_date']); ?></td>
        <td>
          <span class="status-badge pending"><?php echo htmlspecialchars($request['status']); ?></span>
        </td>
        <td>
          <form method="POST" action="process-borrow-review.php" style="display:inline;">
            <input type="hidden" name="request_id" value="<?= $request['id']; ?>">
            <input type="hidden" name="action" value="approve">
            <button type="submit" class="btn btn-success btn-sm">Approve</button>
          </form>

          <form method="POST" action="process-borrow-review.php" style="display:inline;">
            <input type="hidden" name="request_id" value="<?= $request['id']; ?>">
            <input type="hidden" name="action" value="reject">
            <button type="submit" class="btn btn-danger btn-sm">Reject</button>
          </form>

          <form method="POST" action="process-borrow-review.php" style="display:inline;">
            <input type="hidden" name="request_id" value="<?= $request['id']; ?>">
            <input type="hidden" name="action" value="flag">
            <button type="submit" class="btn btn-warning btn-sm">Flag</button>
          </form>

          <?php
            // Check if this request was flagged
            $flagCheck = $pdo->prepare("SELECT review_status FROM return_requests WHERE borrow_request_id = ? ORDER BY last_updated DESC LIMIT 1");
            $flagCheck->execute([$request['id']]);
            $reviewStatus = $flagCheck->fetchColumn();

            if ($reviewStatus === 'Rejected'): // Changed from 'Flagged' to 'Rejected'
          ?>
            <form method="POST" action="process-borrow-review.php" style="display:inline;">
              <input type="hidden" name="request_id" value="<?= $request['id']; ?>">
              <input type="hidden" name="action" value="force_return">
              <button type="submit" class="btn btn-dark btn-sm">Force Return</button>
            </form>
          <?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
  </tbody>
</table>