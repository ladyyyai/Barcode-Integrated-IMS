<?php
session_start();
if (!isset($_SESSION['role'])) {
    header('Location: login.php');
    exit();
}
$role = $_SESSION['role'];

try {
    $pdo = new PDO("mysql:host=localhost;dbname=inventory_db", "root", "");
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}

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
  <title>Reports | Inventory Management System</title>
  <link rel="stylesheet" href="styles/output.css">
  <script src="https://cdn.jsdelivr.net/npm/chart.js@4"></script>
  <style>
    .tab-container {
      display: flex;
      justify-content: space-between;
      align-items: center;
      background-color: #e7e6e6;
      border-radius: 15px;
      padding: 3px;
      width: 100%;
      max-width: 1200px;
      margin: 0 auto 16px;
      box-sizing: border-box;
    }
    .tab {
      flex: 1;
      text-align: center;
      padding: 5px 0;
      margin: 0 4px;
      border-radius: 15px;
      font-size: 14px;
      font-weight: 600;
      color: #111827;
      cursor: pointer;
      transition: all 0.3s ease;
    }
    .tab:hover {
      background-color: #e4e4e7;
    }
    .tab.active {
      background-color: #ffffff;
      box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
    }
  </style>
</head>
<body class="bg-gray-50 min-h-screen">
  <!-- Mobile Sidebar (same as before) -->
  <div id="mobileSidebar" class="fixed inset-0 z-[9999] hidden flex">
    <div class="absolute inset-0 custom-overlay-gray z-[10000]"></div>
    <aside class="relative sidebar-c text-white w-64 h-[100vh] overflow-y-auto z-[10001]">
      <div class="flex items-center py-5 px-6 sidebar-c border-b-[0.5px] border-[#265aab]">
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

            <ul id="categoryMenu" class="ml-6 mt-1 space-y-1 hidden">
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
            <a href="reports.php" class="flex items-center px-4 py-2 rounded sidebar-item font-semibold transition-all duration-200 mb-2">
              <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 mr-3" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3v18h18M9 17V9m4 8V5m4 12v-6" />
              </svg>
              <span>Reports</span>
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
            <a href="activity_log.php" class="flex items-center px-4 py-2 rounded sidebar-item font-semibold transition-all duration-200 mb-2">
              <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="bi bi-person-lines-fill mr-3" viewBox="0 0 16 16">
                <path d="M6 8a3 3 0 1 0 0-6 3 3 0 0 0 0 6m-5 6s-1 0-1-1 1-4 6-4 6 3 6 4-1 1-1 1zM11 3.5a.5.5 0 0 1 .5-.5h4a.5.5 0 0 1 0 1h-4a.5.5 0 0 1-.5-.5m.5 2.5a.5.5 0 0 0 0 1h4a.5.5 0 0 0 0-1zm2 3a.5.5 0 0 0 0 1h2a.5.5 0 0 0 0-1zm0 3a.5.5 0 0 0 0 1h2a.5.5 0 0 0 0-1z"/>
              </svg>
              <span>Activity Logs</span>
            </a>
          </li>
        </ul>
      </nav>
    </aside>

    <div class="flex-1 flex flex-col">
      <!-- Header -->
      <div class="bg-white py-5 px-6 flex items-center justify-between border-b-[0.5px] border-gray-200">
        <button id="menuBtn" class="md:hidden text-gray-700 hover:text-gray-900">☰</button>
        <h1 class="text-xl font-semibold text-gray-800">Reports</h1>
        <div class="flex items-center space-x-4">
          <div class="relative">
            <button id="notificationBtn" class="relative text-gray-700 hover:text-gray-800">
              <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
              </svg>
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
            <div id="userDropdown" class="hidden absolute right-0 mt-2 w-48 bg-white rounded-md shadow-lg border z-50">
              <a href="user_management.php" class="block px-4 py-2 text-gray-700 hover:bg-gray-100">User Management</a>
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
      </div>

      <main class="flex-1 p-6 bg-gray-50">
        <section>
          <!-- Header -->
          <div class="flex justify-between items-center mb-4">
            <h2 class="text-lg font-semibold">Reports & Analytics</h2>
            <div class="flex items-center space-x-3">
              <select id="reportFilter" class="border border-gray-300 text-gray-700 text-sm rounded-md px-3 py-1.5 focus:ring-2 focus:ring-gray-200 focus:outline-none">
                <option value="monthly">This Month</option>
                <option value="quarterly">This Quarter</option>
                <option value="halfyear">Half Year</option>
                <option value="yearly">This Year</option>
              </select>
              <a href="export_report.php" id="exportBtn" class="flex items-center text-sm font-medium bg-green-500 text-white px-3 py-1.5 rounded-md hover:bg-green-700 transition">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 mr-2" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                  <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v2a2 2 0 002 2h12a2 2 0 002-2v-2M7 10l5 5m0 0l5-5m-5 5V4"/>
                </svg>
                Export Reports
              </a>
            </div>
          </div>

          <!-- Summary Cards -->
          <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-4">
            <!-- Total Items Card -->
            <div class="bg-white rounded-lg border border-blue-200 shadow-sm flex flex-col justify-between p-4 border-l-[6px] border-l-blue-600">
              <div class="flex justify-between items-center">
                <div>
                  <span id="totalItems" class="text-2xl font-bold text-blue-700">0</span>
                  <p class="text-gray-600 text-sm mt-1">Total Items</p>
                  <span class="text-blue-600 mt-1 block text-sm comparison-text">+ 12% Compared to Last Month</span>
                </div>
                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="currentColor" class="text-blue-600 bi bi-boxes" viewBox="0 0 16 16">
                  <path d="M7.752.066a.5.5 0 0 1 .496 0l3.75 2.143a.5.5 0 0 1 .252.434v3.995l3.498 2A.5.5 0 0 1 16 9.07v4.286a.5.5 0 0 1-.252.434l-3.75 2.143a.5.5 0 0 1-.496 0l-3.502-2-3.502 2.001a.5.5 0 0 1-.496 0l-3.75-2.143A.5.5 0 0 1 0 13.357V9.071a.5.5 0 0 1 .252-.434L3.75 6.638V2.643a.5.5 0 0 1 .252-.434zM4.25 7.504 1.508 9.071l2.742 1.567 2.742-1.567zM7.5 9.933l-2.75 1.571v3.134l2.75-1.571zm1 3.134 2.75 1.571v-3.134L8.5 9.933zm.508-3.996 2.742 1.567 2.742-1.567-2.742-1.567zm2.242-2.433V3.504L8.5 5.076V8.21zM7.5 8.21V5.076L4.75 3.504v3.134zM5.258 2.643 8 4.21l2.742-1.567L8 1.076zM15 9.933l-2.75 1.571v3.134L15 13.067zM3.75 14.638v-3.134L1 9.933v3.134z"/>
                </svg>
              </div>
            </div>

            <!-- Stock Received Card -->
            <div class="bg-white rounded-lg border border-green-200 shadow-sm flex flex-col justify-between p-4 border-l-[6px] border-l-green-500">
              <div class="flex justify-between items-center">
                <div>
                  <span id="stockReceived" class="text-2xl font-bold text-green-700">0</span>
                  <span class="text-gray-600 mt-1 block text-sm">Stock Received</span>
                  <span class="text-green-600 mt-1 block text-sm comparison-text">+ 12% Compared to Last Month</span>
                </div>
                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="currentColor" class="text-green-600 bi bi-cart-check" viewBox="0 0 16 16">
                  <path d="M11.354 6.354a.5.5 0 0 0-.708-.708L8 8.293 6.854 7.146a.5.5 0 1 0-.708.708l1.5 1.5a.5.5 0 0 0 .708 0z"/>
                  <path d="M.5 1a.5.5 0 0 0 0 1h1.11l.401 1.607 1.498 7.985A.5.5 0 0 0 4 12h1a2 2 0 1 0 0 4 2 2 0 0 0 0-4h7a2 2 0 1 0 0 4 2 2 0 0 0 0-4h1a.5.5 0 0 0 .491-.408l1.5-8A.5.5 0 0 0 14.5 3H2.89l-.405-1.621A.5.5 0 0 0 2 1zm3.915 10L3.102 4h10.796l-1.313 7zM6 14a1 1 0 1 1-2 0 1 1 0 0 1 2 0m7 0a1 1 0 1 1-2 0 1 1 0 0 1 2 0"/>
                </svg>
              </div>
            </div>

            <!-- Stock Dispensed Card -->
            <div class="bg-white rounded-lg border border-orange-200 shadow-sm flex flex-col justify-between p-4 border-l-[6px] border-l-orange-500">
              <div class="flex justify-between items-center">
                <div>
                  <span id="stockDispensed" class="text-2xl font-bold text-orange-600">0</span>
                  <span class="text-gray-600 mt-1 block text-sm">Stock Dispensed</span>
                  <span class="text-orange-600 mt-1 block text-sm comparison-text">+ 12% Compared to Last Month</span>
                </div>
                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="currentColor" class="text-orange-500 bi bi-cart-x" viewBox="0 0 16 16">
                  <path d="M7.354 5.646a.5.5 0 1 0-.708.708L7.793 7.5 6.646 8.646a.5.5 0 1 0 .708.708L8.5 8.207l1.146 1.147a.5.5 0 0 0 .708-.708L9.207 7.5l1.147-1.146a.5.5 0 0 0-.708-.708L8.5 6.793z"/>
                  <path d="M.5 1a.5.5 0 0 0 0 1h1.11l.401 1.607 1.498 7.985A.5.5 0 0 0 4 12h1a2 2 0 1 0 0 4 2 2 0 0 0 0-4h7a2 2 0 1 0 0 4 2 2 0 0 0 0-4h1a.5.5 0 0 0 .491-.408l1.5-8A.5.5 0 0 0 14.5 3H2.89l-.405-1.621A.5.5 0 0 0 2 1zm3.915 10L3.102 4h10.796l-1.313 7zM6 14a1 1 0 1 1-2 0 1 1 0 0 1 2 0m7 0a1 1 0 1 1-2 0 1 1 0 0 1 2 0"/>
                </svg>
              </div>
            </div>

            <!-- Expired Items Card -->
            <div class="bg-white rounded-lg border border-red-200 shadow-sm flex flex-col justify-between p-4 border-l-[6px] border-l-red-500">
              <div class="flex justify-between items-center">
                <div>
                  <span id="expiredItems" class="text-2xl font-bold text-red-600">0</span>
                  <span class="text-gray-600 mt-1 block text-sm">Expired Items</span>
                  <span class="text-red-600 mt-1 block text-sm comparison-text">+ 12% Compared to Last Month</span>
                </div>
                <svg xmlns="http://www.w3.org/2000/svg" width="23" height="23" fill="currentColor" class=" text-red-500 bi bi-calendar-x" viewBox="0 0 16 16">
                  <path d="M6.146 7.146a.5.5 0 0 1 .708 0L8 8.293l1.146-1.147a.5.5 0 1 1 .708.708L8.707 9l1.147 1.146a.5.5 0 0 1-.708.708L8 9.707l-1.146 1.147a.5.5 0 0 1-.708-.708L7.293 9 6.146 7.854a.5.5 0 0 1 0-.708"/>
                  <path d="M3.5 0a.5.5 0 0 1 .5.5V1h8V.5a.5.5 0 0 1 1 0V1h1a2 2 0 0 1 2 2v11a2 2 0 0 1-2 2H2a2 2 0 0 1-2-2V3a2 2 0 0 1 2-2h1V.5a.5.5 0 0 1 .5-.5M1 4v10a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1V4z"/>
                </svg>
              </div>
            </div>
          </div>

          <!-- Tabs -->
          <div class="tab-container">
            <button class="tab active" data-tab="0">Inventory Analytics</button>
            <button class="tab" data-tab="1">Product Performance</button>
            <button class="tab" data-tab="2">Stock Trends</button>
          </div>

          <!-- Tab Content -->
          <div class="tab-content">
            <!-- Inventory Analytics -->
            <div class="tab-pane active grid grid-cols-1 lg:grid-cols-2 gap-4">
              <div class="grid grid-cols-1 md:grid-cols-2 gap-4 lg:col-span-2">
                <!-- Stock Distribution by Category - Fixed height -->
                <div class="bg-white rounded-lg border shadow p-5" style="height: 400px; position: relative;">
                  <h3 class="font-semibold mb-3 text-sm">Stock Distribution by Category</h3>
                  <div style="height: calc(100% - 40px);">
                    <canvas id="stockDistributionChart"></canvas>
                  </div>
                </div>
                
                <!-- Top Items by Category - Fixed height -->
                <div class="bg-white rounded-lg border shadow p-5" style="height: 400px;">
                  <h3 class="font-semibold mb-3 text-sm">Top Items by Category</h3>
                  <div style="height: calc(100% - 40px);">
                    <canvas id="lowExpiredChart"></canvas>
                  </div>
                </div>
              </div>
              
              <!-- Inventory Level Over Time - Fixed height -->
              <div class="bg-white rounded-lg border shadow p-6 lg:col-span-2" style="height: 550px;">
                <h3 class="font-semibold mb-3 text-sm">Inventory Level Over Time</h3>
                <div style="height: calc(100% - 50px);">
                  <canvas id="inventoryLevelChart"></canvas>
                </div>
              </div>
              
              <!-- Top 5 Most Stocked Items - Fixed height -->
              <div class="bg-white rounded-lg border shadow p-6 lg:col-span-2" style="height: 550px;">
                <div class="flex justify-between items-center mb-3">
                  <h3 class="font-semibold text-sm">Top 5 Most Stocked Items</h3>
                  <div class="period-label text-sm text-gray-500"></div>
                  </div>
                <div style="height: calc(100% - 50px);">
                  <canvas id="topStockedChart"></canvas>
                </div>
              </div>
            </div>

            <!-- Product Performance -->
            <div class="tab-pane hidden grid grid-cols-1 lg:grid-cols-2 gap-4">
              <div class="grid grid-cols-1 md:grid-cols-2 gap-4 lg:col-span-2">
                <!-- Frequently Dispensed Items - Fixed height -->
                <div class="bg-white rounded-lg border shadow p-6" style="height: 400px;">
                  <div class="flex justify-between items-center mb-3">
                    <h3 class="font-semibold text-sm">Frequently Dispensed Items</h3>
                    <div class="period-label text-sm text-gray-500"></div>
                  </div>
                  <div style="height: calc(100% - 50px);">
                    <canvas id="frequentlyDispensedChart"></canvas>
                  </div>
                </div>

                <!-- Top vs Slow Moving Medicine - Fixed height -->
                <div class="bg-white rounded-lg border shadow p-6" style="height: 400px;">
                  <div class="flex justify-between items-center mb-3">
                    <h3 class="font-semibold text-sm">Top vs Slow Moving Medicine</h3>
                    <div class="period-label text-sm text-gray-500"></div>
                  </div>
                  <div style="height: calc(100% - 50px);">
                    <canvas id="performanceComparisonChart"></canvas>
                  </div>
                </div>
              </div>
              
              <!-- Dispensing Trend - Fixed height -->
              <div class="bg-white rounded-lg border shadow p-6 lg:col-span-2" style="height: 550px;">
                <h3 class="font-semibold mb-4">Dispensing Trend</h3>
                <div style="height: calc(100% - 50px);">
                  <canvas id="dispensingTrendChart"></canvas>
                </div>
              </div>
            </div>

            <!-- Stock Trends -->
            <div class="tab-pane hidden grid grid-cols-1 gap-4">
              <!-- Stock Flow (In/Out) - Fixed height -->
              <div class="bg-white rounded-lg border shadow p-6" style="height: 550px;">
                <h3 class="font-semibold mb-4">Stock Flow (In/Out)</h3>
                <div style="height: calc(100% - 50px);">
                  <canvas id="stockInOutChart"></canvas>
                </div>
              </div>
              
              <!-- Category Stock Trends - Fixed height -->
              <div class="bg-white rounded-lg border shadow p-6" style="height: 550px;">
                <div class="flex items-center justify-between mb-4">
                  <h3 class="font-semibold">Category Stock Trends</h3>
                  <div class="period-label text-sm text-gray-500"></div>
                </div>
                <div style="height: calc(100% - 50px);">
                  <canvas id="categoryStockTrendChart"></canvas>
                </div>
              </div>

            </div>
          </div>
        </section>
      </main>
    </div>
  </div>
  <script src="js/reports.js"></script>
</body>
</html>