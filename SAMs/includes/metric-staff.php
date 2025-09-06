<?php
// Database connection assumed as $pdo


// Pending borrow requests
$pendingRequests = $pdo->query("
    SELECT COUNT(*) 
    FROM borrow_requests 
    WHERE status = 'Pending'
")->fetchColumn();

// Flagged returns (review_status = 'Rejected')
$pendingReturns = $pdo->query("
    SELECT COUNT(*) 
    FROM return_requests 
    WHERE review_status = 'pending'
")->fetchColumn();

?>

<div class="metrics-container">
  <div class="metric-card">
    <h3>📝 Borrowing</h3>
    <p><?= (int)$pendingRequests ?></p>
  </div>
  <div class="metric-card">
    <h3>📝 Pending Returns </h3>
    <p><?= (int)$pendingReturns ?></p>
  </div>
</div>
