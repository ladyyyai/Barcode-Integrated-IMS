<?php
session_start();
if (!isset($_SESSION['role'])) {
    header('Location: login.php');
    exit();
}
$role = $_SESSION['role']; // 'admin' or 'staff'

try {
    $pdo = new PDO("mysql:host=localhost;dbname=inventory_db", "root", "");
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}

$activePage = basename($_SERVER['PHP_SELF'], ".php");
$isCategory = in_array($activePage, ['medicines','supplies','equipment']);


require_once 'notifications.php';

$notificationSystem = new InventoryNotifications($pdo);
$allNotifications = $notificationSystem->getAllNotifications();
$notificationCount = $notificationSystem->getNotificationCount();
?>


<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Dashboard | Inventory Management System</title>
  <link rel="stylesheet" href="styles/output.css">
  <!-- Chart.js CDN -->
  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body class="bg-gray-50 min-h-screen">
  <!-- Mobile Sidebar Overlay -->
  <div id="mobileSidebar" class="fixed inset-0 z-[9999] hidden flex">
    <div class="absolute inset-0 custom-overlay-gray z-[10000]"></div>
    <aside class="relative sidebar-c text-white w-64 h-[100vh] overflow-y-auto z-[10001]">
      <div class="flex items-center py-4 px-6 sidebar-c border-b-[0.5px] border-[#265aab]">
        <img src="media/logo.png" alt="Admin" class="w-10 h-10 rounded-full mr-3">
        <div>
          <div class="font-semibold"><?php echo ucfirst($role); ?></div>
          <div class="text-xs text-green-300">online</div>
        </div>  
      </div>
     <nav class="space-y-2 py-4 px-4">
        <ul>
          <!-- Dashboard -->
          <li>
            <a href="dashboard.php" class="flex items-center px-4 py-2 sidebar-item rounded font-semibold transition-all duration-200 mb-2">
              <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="bi bi-ui-checks-grid mr-3" viewBox="0 0 16 16">
                <path d="M2 10h3a1 1 0 0 1 1 1v3a1 1 0 0 1-1 1H2a1 1 0 0 1-1-1v-3a1 1 0 0 1 1-1m9-9h3a1 1 0 0 1 1 1v3a1 1 0 0 1-1 1h-3a1 1 0 0 1-1-1V2a1 1 0 0 1 1-1m0 9a1 1 0 0 0-1 1v3a1 1 0 0 0 1 1h3a1 1 0 0 0 1-1v-3a1 1 0 0 0-1-1zm0-10a2 2 0 0 0-2 2v3a2 2 0 0 0 2 2h3a2 2 0 0 0 2-2V2a2 2 0 0 0-2-2zM2 9a2 2 0 0 0-2 2v3a2 2 0 0 0 2 2h3a2 2 0 0 0 2-2v-3a2 2 0 0 0-2-2zm7 2a2 2 0 0 1 2-2h3a2 2 0 0 1 2 2v3a2 2 0 0 1-2 2h-3a2 2 0 0 1-2-2zM0 2a2 2 0 0 1 2-2h3a2 2 0 0 1 2 2v3a2 2 0 0 1-2 2H2a2 2 0 0 1-2-2zm5.354.854a.5.5 0 1 0-.708-.708L3 3.793l-.646-.647a.5.5 0 1 0-.708.708l1 1a.5.5 0 0 0 .708 0z"/>
              </svg>
              <span>Dashboard</span>
            </a>
          </li>

          <!-- Inventory -->
          <li>
            <a href="inventory.php" class="flex items-center px-4 py-2 rounded sidebar-item font-semibold transition-all duration-200 mb-2">
              <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="bi bi-inboxes mr-3" viewBox="0 0 16 16">
                <path d="M4.98 1a.5.5 0 0 0-.39.188L1.54 5H6a.5.5 0 0 1 .5.5 1.5 1.5 0 0 0 3 0A.5.5 0 0 1 10 5h4.46l-3.05-3.812A.5.5 0 0 0 11.02 1zm9.954 5H10.45a2.5 2.5 0 0 1-4.9 0H1.066l.32 2.562A.5.5 0 0 0 1.884 9h12.234a.5.5 0 0 0 .496-.438zM3.809.563A1.5 1.5 0 0 1 4.981 0h6.038a1.5 1.5 0 0 1 1.172.563l3.7 4.625a.5.5 0 0 1 .105.374l-.39 3.124A1.5 1.5 0 0 1 14.117 10H1.883A1.5 1.5 0 0 1 .394 8.686l-.39-3.124a.5.5 0 0 1 .106-.374zM.125 11.17A.5.5 0 0 1 .5 11H6a.5.5 0 0 1 .5.5 1.5 1.5 0 0 0 3 0 .5.5 0 0 1 .5-.5h5.5a.5.5 0 0 1 .496.562l-.39 3.124A1.5 1.5 0 0 1 14.117 16H1.883a1.5 1.5 0 0 1-1.489-1.314l-.39-3.124a.5.5 0 0 1 .121-.393zm.941.83.32 2.562a.5.5 0 0 0 .497.438h12.234a.5.5 0 0 0 .496-.438l.32-2.562H10.45a2.5 2.5 0 0 1-4.9 0z"/>
              </svg>
              <span>Inventory</span>
            </a>
          </li>

          <!-- Category -->
          <li class="relative">
            <button id="mcategoryToggle"
              class="w-full flex justify-between items-center px-4 py-2 rounded font-semibold mb-2 focus:outline-none transition-all duration-200 sidebar-item">
              <div class="flex items-center space-x-3">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="bi bi-list-task" viewBox="0 0 16 16">
                  <path fill-rule="evenodd" d="M2 2.5a.5.5 0 0 0-.5.5v1a.5.5 0 0 0 .5.5h1a.5.5 0 0 0 .5-.5V3a.5.5 0 0 0-.5-.5zM3 3H2v1h1z"/>
                  <path d="M5 3.5a.5.5 0 0 1 .5-.5h9a.5.5 0 0 1 0 1h-9a.5.5 0 0 1-.5-.5M5.5 7a.5.5 0 0 0 0 1h9a.5.5 0 0 0 0-1zm0 4a.5.5 0 0 0 0 1h9a.5.5 0 0 0 0-1z"/>
                  <path fill-rule="evenodd" d="M1.5 7a.5.5 0 0 1 .5-.5h1a.5.5 0 0 1 .5.5v1a.5.5 0 0 1-.5.5H2a.5.5 0 0 1-.5-.5zM2 7h1v1H2zm0 3.5a.5.5 0 0 0-.5.5v1a.5.5 0 0 0 .5.5h1a.5.5 0 0 0 .5-.5v-1a.5.5 0 0 0-.5-.5zm1 .5H2v1h1z"/>
                </svg>
                <span>Category</span>
              </div>
              <svg id="mcategoryArrow" xmlns="http://www.w3.org/2000/svg" width="12" height="12" fill="currentColor"
                class="bi bi-caret-down-fill transform transition-transform duration-200"
                viewBox="0 0 16 16">
                <path
                  d="M7.247 11.14 2.451 5.658C1.885 5.013 2.345 4 3.204 4h9.592a1 1 0 0 1 .753 1.659l-4.796 5.48a1 1 0 0 1-1.506 0z" />
              </svg>
            </button>

            <ul id="mcategoryMenu" class="ml-6 mt-1 space-y-1 hidden">
              <li>
                <a href="medicines.php" class="flex items-center px-4 py-2 text-sm rounded sidebar-item mb-1">
                  <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="bi bi-capsule-pill mr-3" viewBox="0 0 16 16">
                    <path d="M11.02 5.364a3 3 0 0 0-4.242-4.243L1.121 6.778a3 3 0 1 0 4.243 4.243l5.657-5.657Zm-6.413-.657 2.878-2.879a2 2 0 1 1 2.829 2.829L7.435 7.536zM12 8a4 4 0 1 1 0 8 4 4 0 0 1 0-8m-.5 1.042a3 3 0 0 0 0 5.917zm1 5.917a3 3 0 0 0 0-5.917z"/>
                  </svg>
                  Medicines
                </a>
              </li>
              <li>
                <a href="supplies.php" class="flex items-center px-4 py-2 text-sm rounded sidebar-item mb-1">
                  <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="bi bi-bandaid mr-3" viewBox="0 0 16 16">
                    <path d="M14.121 1.879a3 3 0 0 0-4.242 0L8.733 3.026l4.261 4.26 1.127-1.165a3 3 0 0 0 0-4.242M12.293 8 8.027 3.734 3.738 8.031 8 12.293zm-5.006 4.994L3.03 8.737 1.879 9.88a3 3 0 0 0 4.241 4.24l.006-.006 1.16-1.121ZM2.679 7.676l6.492-6.504a4 4 0 0 1 5.66 5.653l-1.477 1.529-5.006 5.006-1.523 1.472a4 4 0 0 1-5.653-5.66l.001-.002 1.505-1.492z"/>
                  </svg>
                  Medical Supply
                </a>
              </li>
              <li>
                <a href="equipment.php" class="flex items-center px-4 py-2 text-sm rounded sidebar-item mb-1">
                  <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="bi bi-prescription2 mr-3" viewBox="0 0 16 16">
                    <path d="M7 6h2v2h2v2H9v2H7v-2H5V8h2z"/>
                    <path d="M2 1a1 1 0 0 1 1-1h10a1 1 0 0 1 1 1v2a1 1 0 0 1-1 1v10.5a1.5 1.5 0 0 1-1.5 1.5h-7A1.5 1.5 0 0 1 3 14.5V4a1 1 0 0 1-1-1zm2 3v10.5a.5.5 0 0 0 .5.5h7a.5.5 0 0 0 .5-.5V4zM3 3h10V1H3z"/>
                  </svg>
                  Equipment
                </a>
              </li>
            </ul>
          </li>

          <!-- Stocks -->
          <li>
            <a href="stock_management.php" class="flex items-center px-4 py-2 rounded sidebar-item font-semibold transition-all duration-200 mb-2">
              <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="bi bi-arrow-down-up mr-3" viewBox="0 0 16 16">
                <path fill-rule="evenodd" d="M11.5 15a.5.5 0 0 0 .5-.5V2.707l3.146 3.147a.5.5 0 0 0 .708-.708l-4-4a.5.5 0 0 0-.708 0l-4 4a.5.5 0 1 0 .708.708L11 2.707V14.5a.5.5 0 0 0 .5.5m-7-14a.5.5 0 0 1 .5.5v11.793l3.146-3.147a.5.5 0 0 1 .708.708l-4 4a.5.5 0 0 1-.708 0l-4-4a.5.5 0 0 1 .708-.708L4 13.293V1.5a.5.5 0 0 1 .5-.5"/>
              </svg>
              <span>Stocks</span>
            </a>
          </li>

          <!-- Reports -->
          <li>
            <?php if ($_SESSION['role'] === 'admin'): ?>
            <a href="reports.php" class="flex items-center px-4 py-2 rounded sidebar-item font-semibold transition-all duration-200 mb-2">
              <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 mr-3" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3v18h18M9 17V9m4 8V5m4 12v-6" />
              </svg>
              <span>Reports</span>
              <?php endif; ?>
            </a>
          </li>

          <!-- Archive (Admin only) -->
          <li>
            <?php if ($_SESSION['role'] === 'admin'): ?>
            <a href="archive.php" class="flex items-center px-4 py-2 rounded sidebar-item font-semibold transition-all duration-200 mb-2">
              <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="bi bi-archive mr-3" viewBox="0 0 16 16">
                <path d="M0 2a1 1 0 0 1 1-1h14a1 1 0 0 1 1 1v2a1 1 0 0 1-1 1v7.5a2.5 2.5 0 0 1-2.5 2.5h-9A2.5 2.5 0 0 1 1 12.5V5a1 1 0 0 1-1-1zm2 3v7.5A1.5 1.5 0 0 0 3.5 14h9a1.5 1.5 0 0 0 1.5-1.5V5zm13-3H1v2h14zM5 7.5a.5.5 0 0 1 .5-.5h5a.5.5 0 0 1 0 1h-5a.5.5 0 0 1-.5-.5"/>
              </svg>
              <span>Archive</span>
            </a>
            <?php endif; ?>
          </li>

          <!-- Activity Logs -->
          <li>
            <?php if ($_SESSION['role'] === 'admin'): ?>
            <a href="activity_log.php" class="flex items-center px-4 py-2 rounded sidebar-item font-semibold transition-all duration-200 mb-2">
              <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="bi bi-person-lines-fill mr-3" viewBox="0 0 16 16">
                <path d="M6 8a3 3 0 1 0 0-6 3 3 0 0 0 0 6m-5 6s-1 0-1-1 1-4 6-4 6 3 6 4-1 1-1 1zM11 3.5a.5.5 0 0 1 .5-.5h4a.5.5 0 0 1 0 1h-4a.5.5 0 0 1-.5-.5m.5 2.5a.5.5 0 0 0 0 1h4a.5.5 0 0 0 0-1zm2 3a.5.5 0 0 0 0 1h2a.5.5 0 0 0 0-1zm0 3a.5.5 0 0 0 0 1h2a.5.5 0 0 0 0-1z"/>
              </svg>
              <span>Activity Logs</span>
            </a>
            <?php endif; ?>
          </li>
        </ul>
      </nav>
    </aside>
  </div>

  <div class="flex min-h-screen">
    <!-- Desktop Sidebar -->
    <aside class="hidden md:block sidebar-c text-white w-64 flex-shrink-0">
      <header class="flex items-center py-4 px-6 sidebar-c border-b-[0.5px] border-[#265aab]">
        <img src="media/logo.png" alt="Admin" class="w-10 h-10 rounded-full mr-3">
        <div>
          <div class="font-semibold"><?php echo ucfirst($role); ?></div>
          <div class="text-xs text-green-300">online</div>
        </div>  
      </header>

      <nav class="space-y-2 py-4 px-4">
        <ul>
          <!-- Dashboard -->
          <li>
            <a href="dashboard.php" class="flex items-center px-4 py-2 sidebar-item rounded font-semibold transition-all duration-200 mb-2
              <?php echo ($current_page == 'dashboard.php') ? 'active' : ''; ?>">
              <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="bi bi-ui-checks-grid mr-3" viewBox="0 0 16 16">
                <path d="M2 10h3a1 1 0 0 1 1 1v3a1 1 0 0 1-1 1H2a1 1 0 0 1-1-1v-3a1 1 0 0 1 1-1m9-9h3a1 1 0 0 1 1 1v3a1 1 0 0 1-1 1h-3a1 1 0 0 1-1-1V2a1 1 0 0 1 1-1m0 9a1 1 0 0 0-1 1v3a1 1 0 0 0 1 1h3a1 1 0 0 0 1-1v-3a1 1 0 0 0-1-1zm0-10a2 2 0 0 0-2 2v3a2 2 0 0 0 2 2h3a2 2 0 0 0 2-2V2a2 2 0 0 0-2-2zM2 9a2 2 0 0 0-2 2v3a2 2 0 0 0 2 2h3a2 2 0 0 0 2-2v-3a2 2 0 0 0-2-2zm7 2a2 2 0 0 1 2-2h3a2 2 0 0 1 2 2v3a2 2 0 0 1-2 2h-3a2 2 0 0 1-2-2zM0 2a2 2 0 0 1 2-2h3a2 2 0 0 1 2 2v3a2 2 0 0 1-2 2H2a2 2 0 0 1-2-2zm5.354.854a.5.5 0 1 0-.708-.708L3 3.793l-.646-.647a.5.5 0 1 0-.708.708l1 1a.5.5 0 0 0 .708 0z"/>
              </svg>
              <span>Dashboard</span>
            </a>
          </li>

          <!-- Inventory -->
          <li>
            <a href="inventory.php" class="flex items-center px-4 py-2 rounded sidebar-item font-semibold transition-all duration-200 mb-2
              <?php echo ($activePage == 'inventory') ? 'active' : ''; ?>">
              <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="bi bi-inboxes mr-3" viewBox="0 0 16 16">
                <path d="M4.98 1a.5.5 0 0 0-.39.188L1.54 5H6a.5.5 0 0 1 .5.5 1.5 1.5 0 0 0 3 0A.5.5 0 0 1 10 5h4.46l-3.05-3.812A.5.5 0 0 0 11.02 1zm9.954 5H10.45a2.5 2.5 0 0 1-4.9 0H1.066l.32 2.562A.5.5 0 0 0 1.884 9h12.234a.5.5 0 0 0 .496-.438zM3.809.563A1.5 1.5 0 0 1 4.981 0h6.038a1.5 1.5 0 0 1 1.172.563l3.7 4.625a.5.5 0 0 1 .105.374l-.39 3.124A1.5 1.5 0 0 1 14.117 10H1.883A1.5 1.5 0 0 1 .394 8.686l-.39-3.124a.5.5 0 0 1 .106-.374zM.125 11.17A.5.5 0 0 1 .5 11H6a.5.5 0 0 1 .5.5 1.5 1.5 0 0 0 3 0 .5.5 0 0 1 .5-.5h5.5a.5.5 0 0 1 .496.562l-.39 3.124A1.5 1.5 0 0 1 14.117 16H1.883a1.5 1.5 0 0 1-1.489-1.314l-.39-3.124a.5.5 0 0 1 .121-.393zm.941.83.32 2.562a.5.5 0 0 0 .497.438h12.234a.5.5 0 0 0 .496-.438l.32-2.562H10.45a2.5 2.5 0 0 1-4.9 0z"/>
              </svg>
              <span>Inventory</span>
            </a>
          </li>

          <!-- Category -->
          <li class="relative">
            <button id="categoryToggle"
              class="w-full flex justify-between items-center px-4 py-2 rounded font-semibold mb-2 focus:outline-none transition-all duration-200 sidebar-item">
              <div class="flex items-center space-x-3">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="bi bi-list-task" viewBox="0 0 16 16">
                  <path fill-rule="evenodd" d="M2 2.5a.5.5 0 0 0-.5.5v1a.5.5 0 0 0 .5.5h1a.5.5 0 0 0 .5-.5V3a.5.5 0 0 0-.5-.5zM3 3H2v1h1z"/>
                  <path d="M5 3.5a.5.5 0 0 1 .5-.5h9a.5.5 0 0 1 0 1h-9a.5.5 0 0 1-.5-.5M5.5 7a.5.5 0 0 0 0 1h9a.5.5 0 0 0 0-1zm0 4a.5.5 0 0 0 0 1h9a.5.5 0 0 0 0-1z"/>
                  <path fill-rule="evenodd" d="M1.5 7a.5.5 0 0 1 .5-.5h1a.5.5 0 0 1 .5.5v1a.5.5 0 0 1-.5.5H2a.5.5 0 0 1-.5-.5zM2 7h1v1H2zm0 3.5a.5.5 0 0 0-.5.5v1a.5.5 0 0 0 .5.5h1a.5.5 0 0 0 .5-.5v-1a.5.5 0 0 0-.5-.5zm1 .5H2v1h1z"/>
                </svg>
                <span>Category</span>
              </div>
              <svg id="categoryArrow" xmlns="http://www.w3.org/2000/svg" width="12" height="12" fill="currentColor"
                class="bi bi-caret-down-fill transform transition-transform duration-200"
                viewBox="0 0 16 16">
                <path
                  d="M7.247 11.14 2.451 5.658C1.885 5.013 2.345 4 3.204 4h9.592a1 1 0 0 1 .753 1.659l-4.796 5.48a1 1 0 0 1-1.506 0z" />
              </svg>
            </button>

            <ul id="categoryMenu" class="ml-6 mt-1 space-y-1 <?php echo $isCategory ? '' : 'hidden'; ?>">
              <li>
                <a href="medicines.php" class="flex items-center px-4 py-2 text-sm rounded sidebar-item mb-1">
                  <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="bi bi-capsule-pill mr-3" viewBox="0 0 16 16">
                    <path d="M11.02 5.364a3 3 0 0 0-4.242-4.243L1.121 6.778a3 3 0 1 0 4.243 4.243l5.657-5.657Zm-6.413-.657 2.878-2.879a2 2 0 1 1 2.829 2.829L7.435 7.536zM12 8a4 4 0 1 1 0 8 4 4 0 0 1 0-8m-.5 1.042a3 3 0 0 0 0 5.917zm1 5.917a3 3 0 0 0 0-5.917z"/>
                  </svg>
                  Medicines
                </a>
              </li>
              <li>
                <a href="supplies.php" class="flex items-center px-4 py-2 text-sm rounded sidebar-item mb-1">
                  <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="bi bi-bandaid mr-3" viewBox="0 0 16 16">
                    <path d="M14.121 1.879a3 3 0 0 0-4.242 0L8.733 3.026l4.261 4.26 1.127-1.165a3 3 0 0 0 0-4.242M12.293 8 8.027 3.734 3.738 8.031 8 12.293zm-5.006 4.994L3.03 8.737 1.879 9.88a3 3 0 0 0 4.241 4.24l.006-.006 1.16-1.121ZM2.679 7.676l6.492-6.504a4 4 0 0 1 5.66 5.653l-1.477 1.529-5.006 5.006-1.523 1.472a4 4 0 0 1-5.653-5.66l.001-.002 1.505-1.492z"/>
                  </svg>
                  Medical Supply
                </a>
              </li>
              <li>
                <a href="equipment.php" class="flex items-center px-4 py-2 text-sm rounded sidebar-item mb-1">
                  <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="bi bi-prescription2 mr-3" viewBox="0 0 16 16">
                    <path d="M7 6h2v2h2v2H9v2H7v-2H5V8h2z"/>
                    <path d="M2 1a1 1 0 0 1 1-1h10a1 1 0 0 1 1 1v2a1 1 0 0 1-1 1v10.5a1.5 1.5 0 0 1-1.5 1.5h-7A1.5 1.5 0 0 1 3 14.5V4a1 1 0 0 1-1-1zm2 3v10.5a.5.5 0 0 0 .5.5h7a.5.5 0 0 0 .5-.5V4zM3 3h10V1H3z"/>
                  </svg>
                  Equipment
                </a>
              </li>
            </ul>
          </li>

          <!-- Stocks -->
          <li>
            <a href="stock_management.php" class="flex items-center px-4 py-2 rounded sidebar-item font-semibold transition-all duration-200 mb-2">
              <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="bi bi-arrow-down-up mr-3" viewBox="0 0 16 16">
                <path fill-rule="evenodd" d="M11.5 15a.5.5 0 0 0 .5-.5V2.707l3.146 3.147a.5.5 0 0 0 .708-.708l-4-4a.5.5 0 0 0-.708 0l-4 4a.5.5 0 1 0 .708.708L11 2.707V14.5a.5.5 0 0 0 .5.5m-7-14a.5.5 0 0 1 .5.5v11.793l3.146-3.147a.5.5 0 0 1 .708.708l-4 4a.5.5 0 0 1-.708 0l-4-4a.5.5 0 0 1 .708-.708L4 13.293V1.5a.5.5 0 0 1 .5-.5"/>
              </svg>
              <span>Stocks</span>
            </a>
          </li>

          <!-- Reports -->
          <li>
            <?php if ($_SESSION['role'] === 'admin'): ?>
            <a href="reports.php" class="flex items-center px-4 py-2 rounded sidebar-item font-semibold transition-all duration-200 mb-2">
              <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 mr-3" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3v18h18M9 17V9m4 8V5m4 12v-6" />
              </svg>
              <span>Reports</span>
              <?php endif; ?>
            </a>
          </li>

          <!-- Archive (Admin only) -->
          <li>
            <?php if ($_SESSION['role'] === 'admin'): ?>
            <a href="archive.php" class="flex items-center px-4 py-2 rounded sidebar-item font-semibold transition-all duration-200 mb-2">
              <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="bi bi-archive mr-3" viewBox="0 0 16 16">
                <path d="M0 2a1 1 0 0 1 1-1h14a1 1 0 0 1 1 1v2a1 1 0 0 1-1 1v7.5a2.5 2.5 0 0 1-2.5 2.5h-9A2.5 2.5 0 0 1 1 12.5V5a1 1 0 0 1-1-1zm2 3v7.5A1.5 1.5 0 0 0 3.5 14h9a1.5 1.5 0 0 0 1.5-1.5V5zm13-3H1v2h14zM5 7.5a.5.5 0 0 1 .5-.5h5a.5.5 0 0 1 0 1h-5a.5.5 0 0 1-.5-.5"/>
              </svg>
              <span>Archive</span>
            </a>
            <?php endif; ?>
          </li>

          <!-- Activity Logs -->
          <li>
            <?php if ($_SESSION['role'] === 'admin'): ?>
            <a href="activity_log.php" class="flex items-center px-4 py-2 rounded sidebar-item font-semibold transition-all duration-200 mb-2">
              <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="bi bi-person-lines-fill mr-3" viewBox="0 0 16 16">
                <path d="M6 8a3 3 0 1 0 0-6 3 3 0 0 0 0 6m-5 6s-1 0-1-1 1-4 6-4 6 3 6 4-1 1-1 1zM11 3.5a.5.5 0 0 1 .5-.5h4a.5.5 0 0 1 0 1h-4a.5.5 0 0 1-.5-.5m.5 2.5a.5.5 0 0 0 0 1h4a.5.5 0 0 0 0-1zm2 3a.5.5 0 0 0 0 1h2a.5.5 0 0 0 0-1zm0 3a.5.5 0 0 0 0 1h2a.5.5 0 0 0 0-1z"/>
              </svg>
              <span>Activity Logs</span>
            </a>
            <?php endif; ?>
          </li>
        </ul>
      </nav>
    </aside>


    <div class="flex-1 flex flex-col bg-gray-50">
      <!-- Header -->
      <header class="bg-white py-5 px-6 flex items-center justify-between border-b-[0.5px] border-gray-200">
        <button id="menuBtn" class="md:hidden text-gray-700 hover:text-gray-900">
          ☰
        </button>
        <h1 class="text-xl font-semibold text-gray-800">Dashboard</h1>
        <div class="flex items-center space-x-4">
           <div class="relative">
            <button id="notificationBtn" class="relative text-gray-700 hover:text-gray-800">
              <svg id="notification" class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
              </svg>

              <!-- Notification Badge -->
              <?php if ($notificationCount > 0): ?>
                <span class="absolute -top-1 -right-1 bg-red-500 text-white text-xs rounded-full h-5 w-5 flex items-center justify-center">
                  <?php echo $notificationCount > 99 ? '99+' : $notificationCount; ?>
                </span>
              <?php endif; ?>
            </button>
            <?php echo renderNotificationDropdown($allNotifications, $notificationCount); ?>
            </div>

              <div class="relative">
              <button id="userMenuBtn" class="flex items-center focus:outline-none">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/>
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                </svg>
              </button>

              <!-- User Dropdown - moved inside relative container -->
              <div id="userDropdown" class="hidden absolute right-0 mt-1 w-48 bg-white rounded-md shadow-lg border z-50">
                <?php if ($_SESSION['role'] === 'admin'): ?>
                <a href="user_management.php" class="block px-4 py-2 text-gray-700 hover:bg-gray-100">User Management</a>
                <?php endif; ?>
                <a href="change_password.php" class="block px-4 py-2 text-gray-700 hover:bg-gray-100">Change Password</a>
                <!-- Logout Button -->
                <form method="POST" action="logout.php" onsubmit="return confirmLogout(event)">
                  <button type="submit" 
                    class="w-full text-left px-4 py-2 text-gray-700 hover:bg-gray-100">
                    Logout
                  </button>
                </form>
              </div>

              <!-- Logout Confirmation Modal -->
              <div id="logoutModal" 
                class="fixed inset-0 bg-black/30 flex items-center justify-center hidden z-50 opacity-0 transition-opacity duration-300">
                <div class="bg-white rounded-xl shadow-lg p-6 w-[350px] text-center transform scale-95 transition-all duration-300">
                  <!-- Icon -->
                  <div class="flex justify-center mb-3">
                    <svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" stroke="#093377" width="48" height="48">
                      <path fill-rule="evenodd" clip-rule="evenodd" 
                        d="M2 6.5C2 4.01472 4.01472 2 6.5 2H12C14.2091 2 16 3.79086 16 6V7C16 7.55228 15.5523 8 15 8C14.4477 8 14 7.55228 14 7V6C14 4.89543 13.1046 4 12 4H6.5C5.11929 4 4 5.11929 4 6.5V17.5C4 18.8807 5.11929 20 6.5 20H12C13.1046 20 14 19.1046 14 18V17C14 16.4477 14.4477 16 15 16C15.5523 16 16 16.4477 16 17V18C16 20.2091 14.2091 22 12 22H6.5C4.01472 22 2 19.9853 2 17.5V6.5ZM18.2929 8.29289C18.6834 7.90237 19.3166 7.90237 19.7071 8.29289L22.7071 11.2929C23.0976 11.6834 23.0976 12.3166 22.7071 12.7071L19.7071 15.7071C19.3166 16.0976 18.6834 16.0976 18.2929 15.7071C17.9024 15.3166 17.9024 14.6834 18.2929 14.2929L19.5858 13L11 13C10.4477 13 10 12.5523 10 12C10 11.4477 10.4477 11 11 11L19.5858 11L18.2929 9.70711C17.9024 9.31658 17.9024 8.68342 18.2929 8.29289Z" 
                        fill="#093377"></path>
                    </svg>
                  </div>

                <!-- Title -->
                <h2 class="text-lg font-semibold text-gray-800">Confirm Logout</h2>
                <p class="text-sm text-gray-600 mt-1">Are you sure you want to logout?</p>

                <!-- Buttons -->
                <div class="mt-5 flex justify-between">
                  <button type="button" id="cancelLogoutBtn"
                    class="px-4 py-1.5 border border-gray-300 rounded-md text-gray-700 hover:bg-gray-100 font-medium">
                    CANCEL
                  </button>
                  <button type="button" id="confirmLogoutBtn"
                    class="px-4 py-1.5 bg-blue-600 text-white rounded-md hover:bg-blue-700 font-medium">
                    YES
                  </button>
                </div>
            </div>
          </div>
        </div>
        </div>
      </header>

      <!-- Main Content -->
      <main class="flex-1 p-5 bg-gray-50">
        <!-- Product Updates -->
        <section>
          <div class="flex justify-between items-center mb-4">
            <h2 class="text-lg font-semibold">Product Updates</h2>
            <?php if ($_SESSION['role'] === 'admin'): ?>
            <a href="reports.php" 
              class="flex items-center text-sm font-medium bg-white border border-gray-300 text-gray-700 px-3 py-1.5 rounded-md hover:bg-gray-100 transition">
              <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 mr-2 text-gray-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" 
                      d="M3 3v18h18M9 17V9m4 8V5m4 12v-6" />
              </svg>
              View Reports
            </a>
            <?php endif; ?>
          </div>

        <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-4">
          <!-- Total Products -->
          <div class="bg-white rounded-lg border border-green-200 shadow-sm flex flex-col justify-between p-4 border-l-[6px] border-l-green-500">
              <!-- Content -->
              <div class="flex justify-between items-center">
                <div>
                  <span id="totalProducts" class="text-2xl font-bold text-green-700">0</span>
                  <p class="text-gray-600 text-sm mt-1">Total Products</p>
                </div>
                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="currentColor" class=" text-green-600 bi bi-box-seam" viewBox="0 0 16 16">
                  <path d="M8.186 1.113a.5.5 0 0 0-.372 0L1.846 3.5l2.404.961L10.404 2zm3.564 1.426L5.596 5 8 5.961 14.154 3.5zm3.25 1.7-6.5 2.6v7.922l6.5-2.6V4.24zM7.5 14.762V6.838L1 4.239v7.923zM7.443.184a1.5 1.5 0 0 1 1.114 0l7.129 2.852A.5.5 0 0 1 16 3.5v8.662a1 1 0 0 1-.629.928l-7.185 2.874a.5.5 0 0 1-.372 0L.63 13.09a1 1 0 0 1-.63-.928V3.5a.5.5 0 0 1 .314-.464z"/>
                </svg>
              </div>
            </div>

            <!-- Low Stock -->
          <div class="bg-white rounded-lg border border-orange-200 shadow-sm flex flex-col justify-between p-4 border-l-[6px] border-l-orange-400">
              <div class="flex justify-between items-center">
                <div>
                  <span id="lowStock" class="text-2xl font-bold text-orange-600">0</span>
                  <p class="text-gray-600 text-sm mt-1">Low Stock</p>
                </div>
                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="currentColor" class="text-orange-600 bi bi-sort-down" viewBox="0 0 16 16">
                  <path d="M3.5 2.5a.5.5 0 0 0-1 0v8.793l-1.146-1.147a.5.5 0 0 0-.708.708l2 1.999.007.007a.497.497 0 0 0 .7-.006l2-2a.5.5 0 0 0-.707-.708L3.5 11.293zm3.5 1a.5.5 0 0 1 .5-.5h7a.5.5 0 0 1 0 1h-7a.5.5 0 0 1-.5-.5M7.5 6a.5.5 0 0 0 0 1h5a.5.5 0 0 0 0-1zm0 3a.5.5 0 0 0 0 1h3a.5.5 0 0 0 0-1zm0 3a.5.5 0 0 0 0 1h1a.5.5 0 0 0 0-1z"/>
                </svg>
              </div>
            </div>

            <!-- Expired Product -->
          <div class="bg-white rounded-lg border border-red-200 shadow-sm flex flex-col justify-between p-4 border-l-[6px] border-l-red-500">
              <div class="flex justify-between items-center">
                <div>
                  <span id="expired" class="text-2xl font-bold text-red-700">0</span>
                  <p class="text-gray-600 text-sm mt-1">Expired Product</p>
                </div>
                <svg xmlns="http://www.w3.org/2000/svg" width="23" height="23" fill="currentColor" class=" text-red-600 bi bi-calendar-x" viewBox="0 0 16 16">
                  <path d="M6.146 7.146a.5.5 0 0 1 .708 0L8 8.293l1.146-1.147a.5.5 0 1 1 .708.708L8.707 9l1.147 1.146a.5.5 0 0 1-.708.708L8 9.707l-1.146 1.147a.5.5 0 0 1-.708-.708L7.293 9 6.146 7.854a.5.5 0 0 1 0-.708"/>
                  <path d="M3.5 0a.5.5 0 0 1 .5.5V1h8V.5a.5.5 0 0 1 1 0V1h1a2 2 0 0 1 2 2v11a2 2 0 0 1-2 2H2a2 2 0 0 1-2-2V3a2 2 0 0 1 2-2h1V.5a.5.5 0 0 1 .5-.5M1 4v10a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1V4z"/>
                </svg>
              </div>
            </div>

            <!-- Out of Stock -->
          <div class="bg-white rounded-lg border border-gray-200 shadow-sm flex flex-col justify-between p-4 border-l-[6px] border-l-gray-400">
            <div class="flex justify-between items-center">
                <div>
                  <span id="outStock" class="text-2xl font-bold text-gray-700">0</span>
                  <p class="text-gray-600 text-sm mt-1">Out of Stock</p>
                </div>
                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="currentColor" class="text-gray-700 bi bi-cart-dash" viewBox="0 0 16 16">
                  <path d="M6.5 7a.5.5 0 0 0 0 1h4a.5.5 0 0 0 0-1z"/>
                  <path d="M.5 1a.5.5 0 0 0 0 1h1.11l.401 1.607 1.498 7.985A.5.5 0 0 0 4 12h1a2 2 0 1 0 0 4 2 2 0 0 0 0-4h7a2 2 0 1 0 0 4 2 2 0 0 0 0-4h1a.5.5 0 0 0 .491-.408l1.5-8A.5.5 0 0 0 14.5 3H2.89l-.405-1.621A.5.5 0 0 0 2 1zm3.915 10L3.102 4h10.796l-1.313 7zM6 14a1 1 0 1 1-2 0 1 1 0 0 1 2 0m7 0a1 1 0 1 1-2 0 1 1 0 0 1 2 0"/>
                </svg>
              </div>
            </div>

          </div>

          <!-- Dashboard Cards -->
          <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
            <!-- Top Inventory Items -->
            <div class="bg-white rounded-lg h-80 md border shadow-lg transform hover:scale-[1.02] transition-all duration-300 ease-out  p-6 flex flex-col">
              <div class="flex justify-between border-b items-center mb-2">
                <span class="font-semibold">TOP INVENTORY ITEMS</span>
                <span class="text-xs text-gray-500">This Month</span>
              </div>

              <div class="flex justify-around items-center flex-1 py-6">
                <style>
                  @keyframes progress {
                    from { stroke-dasharray: 0 100; }
                    to { stroke-dasharray: var(--value) 100; }
                  }
                  .progress-ring {
                    transform: rotate(-90deg);
                    transform-origin: 50% 50%;
                  }
                  .animate-progress {
                    animation: progress 1.5s ease-out forwards;
                  }
                </style>
                  <div id="top-stock-container" class="grid grid-cols-3 gap-4">
                    <!-- Circle 1 -->
                    <div id="circle1" class="flex flex-col items-center">
                      <div class="relative w-full max-w-full aspect-square mb-2">
                        <svg class="progress-ring w-full h-full" viewBox="0 0 36 36">
                          <path class="text-gray-200"
                          d="M18 2.0845 
                          a 15.9155 15.9155 0 0 1 0 31.831 
                          a 15.9155 15.9155 0 0 1 0 -31.831"
                          fill="none" stroke="currentColor" stroke-width="3.8"/>
            
                          <path class="text-purple-500 animate-progress"
                          style="--value: 50; stroke-dasharray: var(--value) 100;"
                          d="M18 2.0845 
                          a 15.9155 15.9155 0 0 1 0 31.831 
                          a 15.9155 15.9155 0 0 1 0 -31.831"
                          fill="none" stroke="currentColor" stroke-width="3.8"
                          stroke-linecap="round"/>
                        </svg>
                        <div class="absolute inset-0 flex flex-col items-center justify-center">
                          <span class="text-lg sm:text-xl md:text-2xl font-bold text-purple-600">50%</span>
                          <span class="text-xs text-gray-500">120 pcs</span>
            
                        </div>
                      </div>
                        <span class="label text-sm text-gray-600">Product A</span>
                    </div>

                    <!-- Circle 2 -->
                    <div id="circle2" class="flex flex-col items-center">
                      <div class="relative w-full max-w-full aspect-square mb-2">
                        <svg class="progress-ring w-full h-full" viewBox="0 0 36 36">
                          <path class="text-gray-200"
                            d="M18 2.0845 
                            a 15.9155 15.9155 0 0 1 0 31.831 
                              a 15.9155 15.9155 0 0 1 0 -31.831"
                            fill="none" stroke="currentColor" stroke-width="3.8"/>
                      <path class="text-red-400 animate-progress"
                            style="--value: 36; stroke-dasharray: var(--value) 100;"
                            d="M18 2.0845 
                              a 15.9155 15.9155 0 0 1 0 31.831 
                              a 15.9155 15.9155 0 0 1 0 -31.831"
                            fill="none" stroke="currentColor" stroke-width="3.8"
                            stroke-linecap="round"/>
                    </svg>
                    <div class="absolute inset-0 flex flex-col items-center justify-center">
                      <span class="percent text-xl md:text-base font-bold text-red-400">36%</span>
                      <span class="text-sm text-gray-500">80 pcs</span>
                    </div>
                  </div>
                  <span class="label text-sm text-gray-600">Product B</span>
                </div>


                  <!-- Circle 3 -->
                  <div id="circle3" class="flex flex-col items-center">
                    <div class="relative w-full max-w-full aspect-square mb-2">
                      <svg class="progress-ring w-full h-full" viewBox="0 0 36 36">
                        <path class="text-gray-200"
                              d="M18 2.0845 
                                a 15.9155 15.9155 0 0 1 0 31.831 
                                a 15.9155 15.9155 0 0 1 0 -31.831"
                              fill="none" stroke="currentColor" stroke-width="3.8"/>
                        <path class="text-green-400 animate-progress"
                              style="--value: 100; stroke-dasharray: var(--value) 100;"
                              d="M18 2.0845 
                                a 15.9155 15.9155 0 0 1 0 31.831 
                                a 15.9155 15.9155 0 0 1 0 -31.831"
                              fill="none" stroke="currentColor" stroke-width="3.8"
                              stroke-linecap="round"/>
                      </svg>
                      <div class="absolute inset-0 flex flex-col items-center justify-center">
                        <span class="percent text-xl md:text-base font-bold text-green-400">100%</span>
                        <span class="text-xs text-gray-500">200 pcs</span>
                      </div>
                    </div>
                    <span class="label text-sm text-gray-600">Product C</span>
                  </div>
                </div>
                </div>
              </div>
              <!-- Current Stocks -->
            <div class="bg-white rounded-lg h-80 border shadow-lg transform hover:scale-[1.02] transition-all duration-300 ease-in-out p-6 flex flex-col justify-between">
              <div class="flex justify-between border-b items-center mb-2">
                <span class="font-semibold">CURRENT STOCKS</span>
                <span class="text-xs text-gray-500">Recently</span>
              </div>
              <div class="flex-1">
                <canvas id="categoryStockChart"></canvas>
              </div>
            </div>
          </div>

          <!-- Stock Trends + Recently Added -->
          <div class="grid grid-cols-1 gap-4">
            <!-- Stock Trends -->
            <div class="product-card bg-white rounded-lg border shadow-lg transform hover:scale-[1.02] 
              transition-all duration-300 ease-in-out p-6 h-[30rem] flex flex-col">
              <div class="flex justify-between items-center border-b mb-2">
                <span class="font-semibold">STOCK FLOW</span>
                <span class="text-xs text-gray-500">This Month</span>
              </div>
              <div class="flex-1">
                <canvas id="stockTrendsChart"></canvas>
              </div>
            </div>

            <div class="bg-white rounded-lg border shadow-lg transform hover:scale-[1.02] transition-all duration-300 ease-in-out p-6">
              <div class="flex justify-between items-center mb-2">
                <span class="font-semibold">RECENTLY ADDED ITEMS</span>
              </div>
              <div class="overflow-x-auto rounded-lg">
                <table class="min-w-full text-sm border">
                  <thead>
                    <tr class="text-gray-500 bg-gray-50 border-b">
                      <th class="py-2 px-2 text-left">Product Name</th>
                      <th class="py-2 px-2 text-left">Quantity Added</th>
                      <th class="py-2 px-2 text-left">Category</th>
                      <th class="py-2 px-2 text-left">Date</th>
                    </tr>
                  </thead>
                  <tbody id="recent-items-body">
                    <tr>
                      <td class="py-2 px-2">-</td>
                      <td class="py-2 px-2">-</td>
                      <td class="py-2 px-2">-</td>
                      <td class="py-2 px-2">-</td>
                    </tr>
                  </tbody>
                </table>
              </div>
            </div>
          </div>
        </section>
      </main>
    </div>
  </div>

  <script>
    // Mobile sidebar functionality
    const menuBtn = document.getElementById("menuBtn");
    const mobileSidebar = document.getElementById("mobileSidebar");
    const overlay = document.querySelector(".custom-overlay-gray");
    const userMenuBtn = document.getElementById('userMenuBtn');
    const userDropdown = document.getElementById('userDropdown');
    const notificationBtn = document.getElementById('notificationBtn');
    const notificationDropdown = document.getElementById('notificationDropdown');

    function closeMobileSidebar() {
      mobileSidebar.classList.add("hidden");
    }

    if (menuBtn && mobileSidebar) {
      // Open sidebar
      menuBtn.addEventListener("click", () => {
        mobileSidebar.classList.remove("hidden");
      });

      // Close when clicking overlay
      if (overlay) {
        overlay.addEventListener("click", closeMobileSidebar);
      }

      // Close when clicking navigation links
      const sidebarLinks = mobileSidebar.querySelectorAll("a");
      sidebarLinks.forEach(link => {
        link.addEventListener("click", closeMobileSidebar);
      });

      // Close when clicking outside the sidebar content
      mobileSidebar.addEventListener("click", (e) => {
        if (e.target === mobileSidebar) {
          closeMobileSidebar();
        }
      });
    }

    // User dropdown functionality
    if (userMenuBtn && userDropdown) {
      userMenuBtn.addEventListener('click', (e) => {
        e.stopPropagation();
        // Close notification dropdown when opening user dropdown
        if (notificationDropdown) {
          notificationDropdown.classList.add('hidden');
        }
        userDropdown.classList.toggle('hidden');
      });
    }

    // Notification dropdown functionality
    if (notificationBtn && notificationDropdown) {
      notificationBtn.addEventListener('click', function(e) {
        e.stopPropagation();
        // Close user dropdown when opening notification dropdown
        if (userDropdown) {
          userDropdown.classList.add('hidden');
        }
        notificationDropdown.classList.toggle('hidden');
      });
    }

    // Close both dropdowns when clicking outside
    document.addEventListener('click', function(e) {
      if (userMenuBtn && userDropdown && !userMenuBtn.contains(e.target) && !userDropdown.contains(e.target)) {
        userDropdown.classList.add('hidden');
      }
      
      if (notificationBtn && notificationDropdown && !notificationBtn.contains(e.target) && !notificationDropdown.contains(e.target)) {
        notificationDropdown.classList.add('hidden');
      }
    });

    document.addEventListener('DOMContentLoaded', function () {
      // Desktop category toggle
      const categoryToggle = document.getElementById('categoryToggle');
      const categoryMenu = document.getElementById('categoryMenu');
      const categoryArrow = document.getElementById('categoryArrow');

      if (categoryToggle) {
        categoryToggle.addEventListener('click', () => {
          categoryMenu.classList.toggle('hidden');
          categoryArrow.classList.toggle('rotate-180');
        });
      }

      // Mobile category toggle
      const mcategoryToggle = document.getElementById('mcategoryToggle');
      const mcategoryMenu = document.getElementById('mcategoryMenu');
      const mcategoryArrow = document.getElementById('mcategoryArrow');

      if (mcategoryToggle) {
        mcategoryToggle.addEventListener('click', () => {
          mcategoryMenu.classList.toggle('hidden');
          mcategoryArrow.classList.toggle('rotate-180');
        });
      }
    });

    function confirmLogout(event) {
      event.preventDefault();

      const modal = document.getElementById('logoutModal');
      modal.classList.remove('hidden');

      // Delay the opacity transition so it fades in
      setTimeout(() => {
        modal.classList.add('opacity-100');
        modal.firstElementChild.classList.remove('scale-95');
        modal.firstElementChild.classList.add('scale-100');
      }, 10);
    }

    function closeLogoutModal() {
      const modal = document.getElementById('logoutModal');
      modal.classList.remove('opacity-100');
      modal.firstElementChild.classList.remove('scale-100');
      modal.firstElementChild.classList.add('scale-95');

      // Wait for fade-out transition before hiding completely
      setTimeout(() => {
        modal.classList.add('hidden');
      }, 300);
    }

    // Click outside to close
    const logoutModal = document.getElementById('logoutModal');
    if (logoutModal) {
      logoutModal.addEventListener('click', (e) => {
        if (e.target.id === 'logoutModal') {
          closeLogoutModal();
        }
      });
    }

    // Cancel button closes modal
    const cancelLogoutBtn = document.getElementById('cancelLogoutBtn');
    if (cancelLogoutBtn) {
      cancelLogoutBtn.addEventListener('click', closeLogoutModal);
    }

    // Confirm logout button
    const confirmLogoutBtn = document.getElementById('confirmLogoutBtn');
    if (confirmLogoutBtn) {
      confirmLogoutBtn.addEventListener('click', () => {
        document.querySelector('form[action="logout.php"]').submit();
      });
    }
    // Load stock flow chart
    document.addEventListener('DOMContentLoaded', function() {
        loadStockTrends();
    });

    function loadStockTrends() {
        const formData = new FormData();
        formData.append('action', 'get_stock_trends');
        
        fetch('crud_products.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                updateStockTrendsChart(data.data);
            }
        })
        .catch(error => console.error('Error loading stock trends:', error));
    }

    //Stock Trends Chart
    let stockTrendsChart = null;

    function updateStockTrendsChart(data) {
        const ctx = document.getElementById('stockTrendsChart').getContext('2d');
        
        // Destroy existing chart if it exists
        if (stockTrendsChart) {
            stockTrendsChart.destroy();
        }
        
        stockTrendsChart = new Chart(ctx, {
            type: 'line',
            data: {
                labels: data.labels,
                datasets: [
                    {
                        label: 'Stock In',
                        data: data.stock_in,
                        borderColor: 'rgb(34,197,94)',
                        backgroundColor: 'rgba(34,197,94,0.2)',
                        tension: 0.3,
                        fill: true
                    },
                    {
                        label: 'Stock Out',
                        data: data.stock_out,
                        borderColor: 'rgb(239,68,68)',
                        backgroundColor: 'rgba(239,68,68,0.2)',
                        tension: 0.5,
                        fill: true
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'top',
                    },
                    tooltip: {
                        mode: 'index',
                        intersect: false,
                    }
                },
                interaction: {
                    mode: 'nearest',
                    axis: 'x',
                    intersect: false
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            stepSize: 1
                        }
                    }
                }
            }
        });
    }

    // Call this when page loads
    document.addEventListener("DOMContentLoaded", function() {
        loadStockTrends();
        // Refresh every 5 minutes (optional)
        setInterval(loadStockTrends, 300000);
    });

    // Current Stocks Charts
    document.addEventListener("DOMContentLoaded", function() {
      // Fetch category stock data
      fetch('crud_products.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: new URLSearchParams({ action: 'get_category_stock' })
      })
      .then(res => res.json())
      .then(data => {
        if (data.success) {
            const categories = data.data.map(item => item.category);
            const totals = data.data.map(item => item.total);

            const ctx = document.getElementById('categoryStockChart').getContext('2d');
            new Chart(ctx, {
                type: 'bar',
                data: {
                    labels: categories,
                    datasets: [{
                        label: 'Stock Quantity',
                        data: totals,
                        backgroundColor: 'rgba(139, 92, 246, 0.7)', // Violet
                        borderColor: 'rgb(139, 92, 246)',
                        borderWidth: 1
                    }]
                },
                options: {
                    indexAxis: 'y', // horizontal bar chart
                    maintainAspectRatio: false,
                    responsive: true,
                    plugins: {
                        legend: { display: false },
                        tooltip: { enabled: true }
                    },
                    scales: {
                        x: { beginAtZero: true }
                    }
                }
            });
        }
      })
      .catch(err => console.error("Error fetching category stock:", err));
    });

    // Top Inventory Items
    document.addEventListener("DOMContentLoaded", function() {
        fetch("crud_products.php", {
            method: "POST",
            headers: { "Content-Type": "application/x-www-form-urlencoded" },
            body: "action=get_top_stocked"
        })
        .then(res => res.json())
        .then(data => {
            if (data.success && data.data.length > 0) {
                const container = document.getElementById("top-stock-container");
                container.innerHTML = "";

                // Define colors for each circle
                const colors = [
                    { stroke: 'rgb(6, 182, 212)', text: 'text-cyan-500' }, // cyan
                    { stroke: 'rgb(244, 63, 94)', text: 'text-rose-500' },   // pink
                    { stroke: 'rgb(249, 115, 22)', text: 'text-orange-500' }   // Green
                ];

                data.data.forEach((item, index) => {
                    const color = colors[index] || colors[0];
                    const percentage = parseFloat(item.percentage);
                    
                    const card = document.createElement("div");
                    card.className = "flex flex-col items-center";

                    card.innerHTML = `
                        <div class="relative w-full max-w-full aspect-square mb-2">
                            <svg class="progress-ring w-full h-full" viewBox="0 0 36 36">
                                <path class="text-gray-200"
                                    d="M18 2.0845 
                                    a 15.9155 15.9155 0 0 1 0 31.831 
                                    a 15.9155 15.9155 0 0 1 0 -31.831"
                                    fill="none" stroke="currentColor" stroke-width="3.8"/>
                                
                                <path class="${color.text} animate-progress"
                                    style="--value: ${percentage}; stroke-dasharray: ${percentage} 100;"
                                    d="M18 2.0845 
                                    a 15.9155 15.9155 0 0 1 0 31.831 
                                    a 15.9155 15.9155 0 0 1 0 -31.831"
                                    fill="none" stroke="${color.stroke}" stroke-width="3.8"
                                    stroke-linecap="round"/>
                            </svg>
                            <div class="absolute inset-0 flex flex-col items-center justify-center">
                                <span class="text-lg sm:text-xl md:text-xl font-bold ${color.text}">${percentage}%</span>
                                <span class="text-sm text-gray-500">${item.quantity} pcs</span>
                            </div>
                        </div>
                        <span class="text-sm text-gray-800 text-center">${item.product_name}</span>
                    `;
                    container.appendChild(card);
                });
            } else {
                const container = document.getElementById("top-stock-container");
                container.innerHTML = `
                    <div class="col-span-3 text-center text-gray-400 py-8">
                        No products available
                    </div>
                `;
            }
        })
        .catch(err => {
            console.error("Fetch error:", err);
            const container = document.getElementById("top-stock-container");
            container.innerHTML = `
                <div class="col-span-3 text-center text-red-400 py-8">
                    Error loading top inventory items
                </div>
            `;
        });
    });


    document.addEventListener("DOMContentLoaded", function() {
    fetch('crud_products.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: new URLSearchParams({ action: 'get_recent' })
    })
    .then(res => res.json())
    .then(data => {
        const tbody = document.getElementById("recent-items-body");
        tbody.innerHTML = ""; // clear placeholder rows

        if (data.success && data.data.length > 0) {
            data.data.forEach(item => {
                const row = `
                  <tr class="border-b">
                    <td class="py-2 px-2">${item.product_name}</td>
                    <td class="py-2 px-2">${item.quantity}</td>
                    <td class="py-2 px-2">${item.category}</td>
                    <td class="py-2 px-2">${new Date(item.created_at).toLocaleDateString()}</td>
                  </tr>
                `;
                tbody.insertAdjacentHTML("beforeend", row);
            });
        } else {
            tbody.innerHTML = `
              <tr>
                <td colspan="4" class="py-2 px-2 text-center text-gray-400">No recent items</td>
              </tr>
            `;
        }
    })
    .catch(err => console.error("Error fetching recent items:", err));
    });

    // Function to load dashboard statistics
    function loadDashboardStats() {
        fetch('crud_products.php', {
          method: 'POST',
          headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
          },
          body: 'action=get_dashboard_stats'
        })
        .then(response => response.json())
        .then(data => {
          if (data.success) {
            // Update the dashboard elements with the fetched data
            document.getElementById('totalProducts').textContent = data.data.total_products;
            document.getElementById('lowStock').textContent = data.data.low_stock;
            document.getElementById('outStock').textContent = data.data.out_of_stock;
            document.getElementById('expired').textContent = data.data.expired;
          } else {
            console.error('Error loading dashboard stats:', data.message);
          }
      })
      .catch(error => {
        console.error('Error:', error);
      });
    }

    // Call the function when the page loads
    document.addEventListener('DOMContentLoaded', function() {
    loadDashboardStats();
    });

    // Optional: Refresh stats every 30 seconds
    setInterval(loadDashboardStats, 30000);
  </script>
</body>
</html>