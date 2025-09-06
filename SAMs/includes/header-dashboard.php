<?php
// includes/header-dashboard.ph

// Ensure user is logged in
if (!isset($_SESSION['user_role'])) {
  exit('Session missing role.');
}

// Display header only if full_name and user_role are set
$fullName = htmlspecialchars($_SESSION['full_name'] ?? 'Guest');
$userRole = strtoupper($_SESSION['user_role'] ?? 'UNKNOWN');
?>

<header class="dashboard-header" role="banner">
  <div class="header-left">
    <img src="image/logo.png" alt="TCC Logo" class="site-logo" />
    <h1 class="site-title">
      Smart Asset Monitoring System: <strong>SAMS</strong>
    </h1>
  </div>
  <div class="header-right">
    <div id="live-time"></div>
<div class="user-dropdown" onclick="toggleDropdown()">
  <div class="user-info">
    <img src="image/user.png" alt="User Icon" class="user-avatar" />
    <div class="user-details">
      <span class="user-name"><?= $fullName ?></span>
      <span class="user-role"><?= $userRole ?></span>
    </div>
    <span class="dropdown-icon">&#9662;</span>
  </div>

  <div class="dropdown-menu" id="dropdownMenu">
    <a href="login.php" onclick="return confirmLogout()">Logout</a>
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

  function toggleDropdown() {
    const menu = document.getElementById('dropdownMenu');
    if (menu) {
      menu.style.display = (menu.style.display === 'block') ? 'none' : 'block';
    }
  }

  function confirmLogout() {
    return confirm("Are you sure you want to logout?");
  }

  document.addEventListener('click', function(e) {
    const dropdown = document.querySelector('.user-dropdown');
    const menu = document.getElementById('dropdownMenu');
    if (dropdown && menu && !dropdown.contains(e.target)) {
      menu.style.display = 'none';
    }
  });
</script>
</div>
</header>
