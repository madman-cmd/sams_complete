<?php
require_once 'db-connect.php';
session_start();


// Redirect if not logged in
if (!isset($_SESSION['user_id'])) {
  exit('User not logged in.');
}

// Fetch user info
$stmt = $pdo->prepare("SELECT full_name, role FROM users WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if ($user) {
  $_SESSION['full_name'] = $user['full_name'];
  $_SESSION['user_role'] = $user['role'];
}

// Fetch metrics
$totalAssets    = $pdo->query("SELECT COUNT(*) FROM inventory")->fetchColumn();
$totalBorrowed  = $pdo->query("SELECT COUNT(*) FROM borrow_requests WHERE status = 'borrowed'")->fetchColumn();
$overdueAssets  = $pdo->query("SELECT COUNT(*) FROM borrow_requests WHERE status = 'borrowed'")->fetchColumn();
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Smart Dashboard</title>
  <!-- Dashboard Styles -->
  <link rel="stylesheet" href="css/dashboard-style.css" />
</head>
<body>
<?php include 'includes/header-dashboard.php'; ?>

<!-- Wrapper Style Toggle -->
<?php
  $wrapperStyle = 'centered'; // Change to 'stretched' to switch style
  $wrapperClass = $wrapperStyle === 'centered' ? 'wrapper-centered' : 'wrapper-stretched';
?>

<div class="dashboard-wrapper <?php echo $wrapperClass; ?>">
 <div class="dashboard-left">
  <div class="metric-card" data-url="inventory.php">
    <span class="icon">📦</span>
    <span class="label">Inventory</span>
  </div>
  <div class="metric-card" data-url="borrow-request.php">
    <span class="icon">📚</span>
    <span class="label">Item Borrowing</span>
  </div>
  <div class="metric-card" data-url="return.php">
    <span class="icon">⏰</span>
    <span class="label">Item Returning</span>
  </div>

  <!-- Campus Info nested inside left panel -->
  <div class="campus-info-box">
    <h3>About us</h3>
    <p>📍 Tanauan City College Campus, Batangas</p>
    <p>📞 +63 912 345 6789</p>
    <p>🕒 Mon–Sat, 7:00 AM – 5:00 PM</p>
  </div>
</div>

  <!-- RIGHT PANEL -->
  <div class="dashboard-right">
    <div class="welcome-block">
  <h2>Welcome <?php echo htmlspecialchars($_SESSION['full_name']); ?></h2>
  <h3><?php echo htmlspecialchars($_SESSION['user_role']); ?></h3>
</div>

    <hr class="separator" />

    <div class="reminder-box warning-card">
      <span class="icon">⚠️</span>
      <div class="reminder-content">
        <h3>Borrowing Reminder</h3>
        <p>
          As a valued member of our academic community, you are kindly reminded to handle all borrowed items with care and return them on or before the due date.
          Timely returns help ensure fair access for others and maintain the integrity of our shared resources.
          Repeated late returns may result in temporary suspension of borrowing privileges.
        </p>
      </div>
    </div>

    <?php include 'includes/dashboard-table-view.php'; ?>
  </div>
</div>


 <script>
  document.addEventListener('DOMContentLoaded', () => {
    function updateTime() {
      const now = new Date();
      const opts = {
        weekday: 'short', month: 'long', day: 'numeric',
        year: 'numeric', hour: '2-digit', minute: '2-digit',
        second: '2-digit', hour12: true
      };
      const formatted = now.toLocaleString('en-US', opts).replace(' at ', ' ').replace(',', ' |');
      const el = document.getElementById('live-time');
      if (el) el.textContent = formatted;
    }
    setInterval(updateTime, 1000);
    updateTime();
  });


document.addEventListener('DOMContentLoaded', () => {
  document.querySelectorAll('.metric-card').forEach(card => {
    card.addEventListener('click', () => {
      const url = card.dataset.url;
      if (url) window.location.href = url;
    });
  });
});

function toggleDropdown() {
  const menu = document.getElementById('dropdownMenu');
  menu.style.display = (menu.style.display === 'block') ? 'none' : 'block';
}

function confirmLogout() {
  return confirm("Are you sure you want to logout?");
}

document.addEventListener('click', function(e) {
  const dropdown = document.querySelector('.user-dropdown');
  if (!dropdown.contains(e.target)) {
    document.getElementById('dropdownMenu').style.display = 'none';
  }
});
</script>

</body>
</html>