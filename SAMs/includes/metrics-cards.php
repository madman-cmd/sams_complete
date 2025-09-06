<?php

// Shared view for all roles
$urls = [
  'assets'   => 'inventory-view.php',
  'borrowed' => ($role === 'admin') ? 'borrow-requests.php' : 'borrow.php',
  'overdue'  => ($role === 'admin') ? 'borrowed-overdue.php' : 'return.php'
];
?>


<section class="metrics-cards">
  <div class="card--square" id="card-total" data-url="<?= $urls['assets'] ?>">
    <div class="card-title">Total Assets</div>
  </div>

  <div class="card--square" id="card-borrowed" data-url="<?= $urls['borrowed'] ?>">
    <div class="card-title">Items You Borrowed</div>
  </div>

  <div class="card--square" id="card-overdue" data-url="<?= $urls['overdue'] ?>">
    <div class="card-title">Overdue Assets</div>
  </div>
</section>
