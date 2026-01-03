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
  <title>Users | Inventory Management System</title>
  <link rel="stylesheet" href="styles/output.css">
  <!-- Chart.js CDN -->
  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
  <style>
    .custom-overlay-gray {
      background-color: rgba(0, 0, 0, 0.5);
    }
    /* Modal animations */
    #userModal,
    #viewDetailsModal {
        opacity: 0;
        visibility: hidden;
        transition: opacity 0.3s ease, visibility 0.3s ease;
    }

    #userModal.show,
    #viewDetailsModal.show {
        opacity: 1;
        visibility: visible;
    }

    /* Modal content scaling animation */
    #userModal > div,
    #viewDetailsModal > div {
        transform: scale(0.9);
        transition: transform 0.3s ease;
    }

    #userModal.show > div,
    #viewDetailsModal.show > div {
        transform: scale(1);
    }

    /* Override the hidden class*/
    #userModal:not(.hidden),
    #viewDetailsModal:not(.hidden) {
        display: flex;
    }
  </style>
</head>
<body class="bg-gray-100 min-h-screen">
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

          <!-- Stocks -->
          <li>
            <a href="stock_management.php" class="flex items-center px-4 py-2 rounded sidebar-item font-semibold transition-all duration-200 mb-2">
              <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="bi bi-arrow-down-up mr-3" viewBox="0 0 16 16">
                <path fill-rule="evenodd" d="M11.5 15a.5.5 0 0 0 .5-.5V2.707l3.146 3.147a.5.5 0 0 0 .708-.708l-4-4a.5.5 0 0 0-.708 0l-4 4a.5.5 0 1 0 .708.708L11 2.707V14.5a.5.5 0 0 0 .5.5m-7-14a.5.5 0 0 1 .5.5v11.793l3.146-3.147a.5.5 0 0 1 .708.708l-4 4a.5.5 0 0 1-.708 0l-4-4a.5.5 0 0 1 .708-.708L4 13.293V1.5a.5.5 0 0 1 .5-.5"/>
              </svg>
              <span>Stocks</span>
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
            <?php if ($_SESSION['role'] === 'admin'): ?>
            <a href="reports.php" class="flex items-center px-4 py-2 rounded sidebar-item font-semibold transition-all duration-200 mb-2">
              <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 mr-3" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3v18h18M9 17V9m4 8V5m4 12v-6" />
              </svg>
              <span>Reports</span>
            </a>
            <?php endif; ?>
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

    <div class="flex-1 flex flex-col">
      <!-- Header -->
      <div class="bg-white py-5 px-6 flex items-center justify-between  border-b-[0.5px] border-gray-100">
        <button id="menuBtn" class="md:hidden text-gray-700 hover:text-gray-900">
          ☰
        </button>
        <h1 class="text-xl font-semibold text-gray-800">User Managemenet</h1>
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
      <div class="flex flex-row flex-wrap items-center justify-between mb-4">
          <div class="flex items-center mb-3 md:mb-0">
            <h2 class="text-lg font-semibold">Manage Users</h2>
          </div>

          <div class="flex items-center justify-end space-x-3">
            <button id="addUserBtn" 
              class="flex items-center text-sm font-semibold gap-2 bg-blue-500 text-white px-3 py-1.5 rounded-md hover:bg-blue-600 transition shadow-md">
              <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="bi bi-person-plus" viewBox="0 0 16 16">
                <path d="M6 8a3 3 0 1 0 0-6 3 3 0 0 0 0 6m2-3a2 2 0 1 1-4 0 2 2 0 0 1 4 0m4 8c0 1-1 1-1 1H1s-1 0-1-1 1-4 6-4 6 3 6 4m-1-.004c-.001-.246-.154-.986-.832-1.664C9.516 10.68 8.289 10 6 10s-3.516.68-4.168 1.332c-.678.678-.83 1.418-.832 1.664z"/>
                <path fill-rule="evenodd" d="M13.5 5a.5.5 0 0 1 .5.5V7h1.5a.5.5 0 0 1 0 1H14v1.5a.5.5 0 0 1-1 0V8h-1.5a.5.5 0 0 1 0-1H13V5.5a.5.5 0 0 1 .5-.5"/>
              </svg>
              Add User
            </button>
          </div>
        </div>  

        <!-- Filters -->
        <div class="bg-white p-3 border border-gray-200 rounded-lg shadow-sm mb-3">
          <div class="grid grid-cols-1 md:grid-cols-3 gap-3 items-end">

            <!-- Search Box (wider: spans 2 columns on desktop) -->
            <div class="md:col-span-2">
              <label class="block text-xs font-medium text-gray-700 mb-1">Search</label>
              <div class="relative">
                <input type="text" id="searchFilter" placeholder="Search users..."
                  class="w-full h-8 border border-gray-300 bg-gray-100 rounded-md pl-8 pr-2 text-[13px] shadow-sm focus:border-blue-500 focus:ring-blue-500 outline-none"/>
                <div class="absolute inset-y-0 left-0 pl-2 flex items-center pointer-events-none">
                  <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-4.35-4.35m0 0A7.5 7.5 0 104.5 4.5a7.5 7.5 0 0012.15 12.15z" />
                  </svg>
                </div>
              </div>
            </div>

            <!-- Role Filter (normal: 1 column) -->
            <div class="md:col-span-1">
              <label class="block text-xs font-medium text-gray-700 mb-1">Role</label>
              <select id="roleFilter" 
                class="w-full h-8 border rounded-md px-2 text-[13px] border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                <option value="">All Roles</option>
                <option value="admin">Admin</option>
                <option value="staff">Staff</option>
              </select>
            </div>
          </div>
        </div>

        <!-- User Cards Section -->
        <div id="usersGrid" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4 mt-6">
          <!-- Cards will be loaded dynamically -->
        </div>
      </div>
    </main>

    <!-- Add/Edit User Modal -->
  <div id="userModal" class="fixed inset-0 custom-overlay-gray flex items-center justify-center z-50 hidden">
    <div class="bg-white border border-gray-200 rounded-xl p-6 w-full max-w-md shadow-lg max-h-[90vh] overflow-y-auto">
      <h2 id="userModalTitle" class="text-lg font-bold text-gray-900 mb-4">ADD ACCOUNT</h2>

      <form id="userForm">
        <input type="hidden" id="userId" name="user_id">
        <input type="hidden" id="isEditMode" value="0">
        
        <div class="grid grid-cols-1 gap-4 mb-4">
          <!-- Role selection -->
          <div>
            <label class="block text-xs font-medium text-gray-800 mb-1">Role</label>
            <select id="roleSelect" class="w-full h-8 border rounded-md px-2 text-[13px] border-gray-300 bg-white shadow-sm focus:border-blue-500 focus:ring-blue-500">
              <option value="staff">Staff</option>
              <option value="admin">Admin</option>
            </select>

            <div id="autoRoleContainer" class="mt-2 hidden">
              <div class="w-full text-sm bg-gray-100 border border-gray-200 px-3 py-2 rounded text-gray-700 font-medium">
                <span id="autoRole">Staff 1</span>
              </div>
              <input type="hidden" id="staffNumber" name="staff_number" value="1">
            </div>
          </div>

          <!-- Username -->
          <div>
            <label class="block text-xs font-medium text-gray-800 mb-1">Full Name</label>
            <input type="text" id="username" name="username" placeholder="Enter username"
              class="w-full text-sm bg-gray-100 border border-gray-200 px-3 py-2 rounded focus:outline-none focus:ring-2 focus:ring-blue-400" required>
          </div>

          <!-- Email -->
          <div>
            <label class="block text-xs font-medium text-gray-800 mb-1">Email</label>
            <input type="email" id="email" name="email" placeholder="email@domain.com"
              class="w-full text-sm bg-gray-100 border border-gray-200 px-3 py-2 rounded focus:outline-none focus:ring-2 focus:ring-blue-400" required>
          </div>

          <!-- Password -->
          <div>
            <label class="block text-xs font-medium text-gray-800 mb-1">
              <span id="passwordLabel">Set Password</span>
              <span id="passwordOptional" class="text-gray-500 hidden">(leave blank to keep current)</span>
            </label>
            <input type="password" id="password" name="password" placeholder="Enter password"
              class="w-full text-sm bg-gray-100 border border-gray-200 px-3 py-2 rounded focus:outline-none focus:ring-2 focus:ring-blue-400">
          </div>

          <input type="hidden" id="joinedYear" name="joined_year">
        </div>

        <!-- Permissions Overview -->
        <div class="bg-blue-50 border border-blue-200 rounded-lg p-4 mb-4">
          <h3 class="text-sm font-semibold text-gray-900 mb-3">Permissions Overview</h3>
          <div id="permissionsPreview" class="space-y-2 text-xs text-gray-700">
            <!-- Populated dynamically -->
          </div>
        </div>

        <div class="flex items-center justify-between mt-6">
          <button type="button" id="cancelUserBtn"
            class="bg-white text-gray-800 text-sm px-4 py-2 border border-gray-300 rounded font-semibold hover:bg-gray-200">
            CANCEL
          </button>
          <button type="submit"
            class="bg-blue-500 text-white text-sm px-4 py-2 rounded font-semibold hover:bg-blue-600">
            SAVE
          </button>
        </div>
      </form>
    </div>
  </div>


  <!-- View Details Modal -->
  <div id="viewDetailsModal" class="fixed inset-0 custom-overlay-gray flex items-center justify-center z-50 hidden">
    <div class="bg-white border border-gray-200 rounded-xl p-6 w-full max-w-md shadow-lg max-h-[80vh] overflow-y-auto">
      <div class="flex items-center justify-between mb-4">
        <h2 class="text-lg font-bold text-gray-900">User Details</h2>
        <button type="button" id="closeDetailsBtn" class="text-gray-500 hover:text-gray-700 text-2xl leading-none">&times;</button>
      </div>

      <div class="mb-4 pb-4 space-y-2">
        <div class="flex">
          <span class="w-24 text-sm font-semibold text-gray-700">Name:</span>
          <span id="detailsName" class="text-sm text-gray-500 flex-1"></span>
        </div>
        <div class="flex">
          <span class="w-24 text-sm font-semibold text-gray-700">Email:</span>
          <span id="detailsEmail" class="text-sm text-blue-500 flex-1"></span>
        </div>
        <div class="flex">
          <span class="w-24 text-sm font-semibold text-gray-700">Role:</span>
          <span id="detailsRole" class="text-sm text-gray-500 flex-1"></span>
        </div>
        <div class="flex">
          <span class="w-24 text-sm font-semibold text-gray-700">Status:</span>
          <span id="detailsStatus" class="text-sm flex-1"></span>
        </div>
        <div class="flex">
          <span class="w-24 text-sm font-semibold text-gray-700">Joined:</span>
          <span id="detailsJoined" class="text-sm text-gray-500 flex-1"></span>
        </div>
      </div>

      <div class="bg-blue-50 border border-blue-200 rounded-lg p-4 mb-4">
        <h3 class="text-sm font-semibold text-gray-800 mb-3">Access Permissions</h3>
        <ul id="accessList" class="space-y-2"></ul>
      </div>
    </div>
  </div>

  <!-- Feedback Modal -->
  <div class="feedback-overlay" id="feedbackModal">
    <div class="feedback-container">
      <div class="feedback-icon" id="feedbackIcon"></div>
      <div class="feedback-title" id="feedbackTitle"></div>
      <div class="feedback-message" id="feedbackMessage"></div>
      <div class="feedback-buttons" id="feedbackButtons"></div>
    </div>
  </div>
        

<script>

  // Mobile sidebar functionality
    const menuBtn = document.getElementById("menuBtn");
    const closeBtn = document.getElementById("closeBtn");
    const overlay = document.querySelector(".custom-overlay-gray");
    const mobileSidebar = document.getElementById("mobileSidebar");
    const userMenuBtn = document.getElementById('userMenuBtn');
    const userDropdown = document.getElementById('userDropdown');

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

    if (userMenuBtn && userDropdown) {
      userMenuBtn.addEventListener('click', (e) => {
      e.stopPropagation();
      userDropdown.classList.toggle('hidden');
      });

      document.addEventListener('click', () => {
      userDropdown.classList.add('hidden');
      });
    }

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



  // Notification dropdown functionality
    document.addEventListener('DOMContentLoaded', function() {
    const notificationBtn = document.getElementById('notificationBtn');
    const notificationDropdown = document.getElementById('notificationDropdown');
    
    if (notificationBtn && notificationDropdown) {
        notificationBtn.addEventListener('click', function(e) {
            e.stopPropagation();
            notificationDropdown.classList.toggle('hidden');
        });
        
        // Close dropdown when clicking outside
        document.addEventListener('click', function(e) {
            if (!notificationBtn.contains(e.target) && !notificationDropdown.contains(e.target)) {
                notificationDropdown.classList.add('hidden');
            }
        });
    }
    });

    function toggleMenu(id) {
        document.querySelectorAll("[id^='menu-']").forEach(menu => {
        if (menu.id === id) menu.classList.toggle('hidden');
        else menu.classList.add('hidden');
        });
    }

    // Close dropdowns when clicking outside
    document.addEventListener('click', (e) => {
        if (!e.target.closest('[id^="menu-"]') && !e.target.closest('button[onclick^="toggleMenu"]')) {
        document.querySelectorAll("[id^='menu-']").forEach(menu => menu.classList.add('hidden'));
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
    document.getElementById('logoutModal').addEventListener('click', (e) => {
      if (e.target.id === 'logoutModal') {
        closeLogoutModal();
      }
    });

    // Cancel button closes modal
    document.getElementById('cancelLogoutBtn').addEventListener('click', closeLogoutModal);


    document.getElementById('cancelLogoutBtn').addEventListener('click', () => {
      document.getElementById('logoutModal').classList.add('hidden');
    });

    document.getElementById('confirmLogoutBtn').addEventListener('click', () => {
      document.querySelector('form[action="logout.php"]').submit();
    });

    // Load users on page load
    document.addEventListener('DOMContentLoaded', function() {
      loadUsers();
      initializeEventListeners();
    });

    function initializeEventListeners() {
      // Add user button
      document.getElementById('addUserBtn').addEventListener('click', openAddUserModal);
      
      // Cancel button
      document.getElementById('cancelUserBtn').addEventListener('click', closeUserModal);
      
      // Form submit
      document.getElementById('userForm').addEventListener('submit', handleFormSubmit);
      
      // Role select change
      document.getElementById('roleSelect').addEventListener('change', handleRoleChange);
      
      // Filters
      document.getElementById('searchFilter').addEventListener('input', debounce(filterUsers, 300));
      document.getElementById('roleFilter').addEventListener('change', filterUsers);
      
      // Close details modal
      document.getElementById('closeDetailsBtn').addEventListener('click', closeViewDetailsModal);
      
      // Close modals on overlay click
      document.getElementById('userModal').addEventListener('click', function(e) {
        if (e.target === this) closeUserModal();
      });
      
      document.getElementById('viewDetailsModal').addEventListener('click', function(e) {
        if (e.target === this) closeViewDetailsModal();
      });
    }

    function debounce(fn, delay) {
      let timeout;
      return function(...args) {
        clearTimeout(timeout);
        timeout = setTimeout(() => fn.apply(this, args), delay);
      };
    }

    function loadUsers() {
      fetch('crud_users.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: 'action=get_users'
      })
      .then(response => response.json())
      .then(data => {
        if (data.success) {
          displayUsers(data.data);
        } else {
          showFeedbackModal({
            icon: '<svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><circle cx="12" cy="12" r="10" fill="#ef4444"/><path d="M15 9l-6 6M9 9l6 6" stroke="white" stroke-width="2"/></svg>',
            title: 'Error',
            message: data.message,
            buttons: [{ text: 'OK', className: 'feedback-btn-primary', onClick: hideFeedbackModal }]
          });
        }
      })
      .catch(error => {
        console.error('Error loading users:', error);
      });
    }

    function displayUsers(users) {
      const grid = document.getElementById('usersGrid');
      grid.innerHTML = '';
      
      users.forEach(user => {
        const card = createUserCard(user);
        grid.appendChild(card);
      });
    }

    function createUserCard(user) {
  const div = document.createElement('div');
  div.className = 'bg-white rounded-lg shadow-sm border border-gray-200 p-5 relative hover:shadow-md transition user-card';
  div.dataset.userId = user.id;
  div.dataset.role = user.role;
  div.dataset.username = user.username;
  div.dataset.email = user.email;
  div.dataset.status = user.status;
  
  const initials = user.username.substring(0, 2).toUpperCase();
  const roleDisplay = user.role === 'admin' ? 'Admin' : `Staff ${user.staff_number}`;
  const accessType = user.role === 'admin' ? 'Full Access' : 'Limited Access';
  const badgeClass = user.role === 'admin' ? 'bg-green-100 text-green-700' : 'bg-orange-100 text-orange-700';
  const subtitle = user.role === 'admin' ? 'Administrator' : 'Staff';
  
  // Add inactive status indicator
  const statusBadge = user.status === 'inactive' 
    ? '<span class="absolute top-3 left-3 bg-red-500 text-white text-xs font-bold px-2 py-1 rounded">INACTIVE</span>' 
    : '';
  
  // Show deactivate or activate button based on status
  const statusActionButton = user.id !== 1 
    ? (user.status === 'active' 
        ? `<button onclick="deactivateUser(${user.id}, '${user.username}')" class="block w-full text-left px-4 py-2 text-sm text-orange-600 hover:bg-gray-100">Deactivate User</button>`
        : `<button onclick="activateUser(${user.id}, '${user.username}')" class="block w-full text-left px-4 py-2 text-sm text-green-600 hover:bg-gray-100">Activate User</button>`)
    : '';
  
  // Gray out card if inactive
  const cardOpacity = user.status === 'inactive' ? 'opacity-60' : '';
  
  div.innerHTML = `
    ${statusBadge}
    <div class="${cardOpacity}">
      <div class="absolute top-3 right-3">
        <button class="text-gray-800 hover:text-gray-900 focus:outline-none menu-btn" onclick="toggleMenu('menu-${user.id}', event)">
          <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v.01M12 12v.01M12 18v.01" />
          </svg>
        </button>
        <div id="menu-${user.id}" class="hidden absolute right-0 mt-2 w-36 bg-white border rounded-md shadow-md z-10">
          <button onclick="editUser(${user.id})" class="block w-full text-left px-4 py-2 text-sm hover:bg-gray-100">Edit User</button>
          ${statusActionButton}
        </div>
      </div>

      <div class="flex items-center mb-3">
        <div class="flex items-center justify-center w-12 h-12 rounded-full bg-blue-100 text-blue-700 font-semibold text-lg">
          ${initials}
        </div>
        <div class="ml-3">
          <h3 class="text-gray-900 font-semibold">${user.username}</h3>
          <p class="text-sm text-gray-500">${subtitle}</p>
        </div>
      </div>

      <p class="text-sm text-blue-600 mb-1">${user.email}</p>
      <p class="text-sm text-gray-600 font-medium mb-2">${roleDisplay}</p>
      <p class="text-xs text-gray-500 mb-3">Joined since ${user.joined_year}</p>

      <div class="border-b border-gray-200 mb-3"></div>

      <div class="flex justify-between items-center">
        <span class="${badgeClass} text-xs font-medium px-3 py-1 rounded-full">${accessType}</span>
        <button onclick="viewUserDetails(${user.id})" class="text-xs px-3 py-1.5 border rounded-md text-gray-700 font-medium hover:bg-gray-100">View Details</button>
      </div>
    </div>
  `;
  
  return div;
}

    function toggleMenu(menuId, event) {
      event.stopPropagation();
      const menu = document.getElementById(menuId);
      const allMenus = document.querySelectorAll('[id^="menu-"]');
      
      allMenus.forEach(m => {
        if (m.id !== menuId) m.classList.add('hidden');
      });
      
      menu.classList.toggle('hidden');
    }

    // Close menus when clicking outside
    document.addEventListener('click', function(e) {
      if (!e.target.closest('.menu-btn')) {
        document.querySelectorAll('[id^="menu-"]').forEach(menu => {
          menu.classList.add('hidden');
        });
      }
    });

    function openAddUserModal() {
      document.getElementById('userModalTitle').textContent = 'ADD ACCOUNT';
      document.getElementById('userForm').reset();
      document.getElementById('userId').value = '';
      document.getElementById('isEditMode').value = '0';
      document.getElementById('passwordLabel').textContent = 'Set Password';
      document.getElementById('passwordOptional').classList.add('hidden');
      document.getElementById('password').required = true;
      document.getElementById('roleSelect').value = 'staff';
      document.getElementById('joinedYear').value = new Date().getFullYear();
      
      // Get next staff number
      fetch('crud_users.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: 'action=get_next_staff_number'
      })
      .then(response => response.json())
      .then(data => {
        if (data.success) {
          document.getElementById('staffNumber').value = data.next_number;
          document.getElementById('autoRole').textContent = `Staff ${data.next_number}`;
          updatePermissionsPreview('staff');
        }
      });
      
      document.getElementById('autoRoleContainer').style.display = '';
      openUserModal();
    }

    function editUser(userId) {
      const card = document.querySelector(`[data-user-id="${userId}"]`);
      if (!card) return;
      
      const username = card.dataset.username;
      const email = card.dataset.email;
      const role = card.dataset.role;
      
      // Get full user data
      fetch('crud_users.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: 'action=get_users'
      })
      .then(response => response.json())
      .then(data => {
        if (data.success) {
          const user = data.data.find(u => u.id == userId);
          if (user) {
            document.getElementById('userModalTitle').textContent = 'EDIT ACCOUNT';
            document.getElementById('userId').value = user.id;
            document.getElementById('isEditMode').value = '1';
            document.getElementById('username').value = user.username;
            document.getElementById('email').value = user.email;
            document.getElementById('password').value = '';
            document.getElementById('password').required = false;
            document.getElementById('passwordLabel').textContent = 'Change Password';
            document.getElementById('passwordOptional').classList.remove('hidden');
            document.getElementById('roleSelect').value = user.role;
            document.getElementById('joinedYear').value = user.joined_year;
            
            if (user.role === 'staff') {
              document.getElementById('staffNumber').value = user.staff_number;
              document.getElementById('autoRole').textContent = `Staff ${user.staff_number}`;
              document.getElementById('autoRoleContainer').style.display = '';
            } else {
              document.getElementById('autoRoleContainer').style.display = 'none';
            }
            
            updatePermissionsPreview(user.role);
            openUserModal();
          }
        }
      });
    }

    function deactivateUser(userId, username) {
      showFeedbackModal({
        icon: '<svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2z" fill="#f59e0b"/><path d="M15 9l-6 6M9 9l6 6" stroke="white" stroke-width="2"/></svg>',
        title: 'Deactivate User',
        message: `Are you sure you want to deactivate ${username}? They will not be able to login until reactivated.`,
        buttons: [
          { text: 'CANCEL', className: 'feedback-btn-secondary', onClick: hideFeedbackModal },
          { text: 'DEACTIVATE', className: 'feedback-btn-primary', onClick: () => confirmDeactivateUser(userId) }
        ]
      });
    }

    function confirmDeactivateUser(userId) {
      hideFeedbackModal();
      
      const formData = new FormData();
      formData.append('action', 'deactivate_user');
      formData.append('user_id', userId);
      
      fetch('crud_users.php', {
        method: 'POST',
        body: formData
      })
      .then(response => response.json())
      .then(data => {
        if (data.success) {
          showFeedbackModal({
            icon: '<svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><circle cx="12" cy="12" r="10" fill="#10b981"/><path d="M8 12l3 3 5-6" stroke="white" stroke-width="2" fill="none"/></svg>',
            title: 'Success',
            message: 'User deactivated successfully',
            buttons: [{ text: 'OK', className: 'feedback-btn-primary', onClick: () => { hideFeedbackModal(); loadUsers(); } }]
          });
        } else {
          showFeedbackModal({
            icon: '<svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><circle cx="12" cy="12" r="10" fill="#ef4444"/><path d="M15 9l-6 6M9 9l6 6" stroke="white" stroke-width="2"/></svg>',
            title: 'Error',
            message: data.message,
            buttons: [{ text: 'OK', className: 'feedback-btn-primary', onClick: hideFeedbackModal }]
          });
        }
      });
    }

    function activateUser(userId, username) {
      showFeedbackModal({
        icon: '<svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><circle cx="12" cy="12" r="10" fill="#10b981"/><path d="M8 12l3 3 5-6" stroke="white" stroke-width="2" fill="none"/></svg>',
        title: 'Activate User',
        message: `Are you sure you want to activate ${username}? They will be able to login again.`,
        buttons: [
          { text: 'CANCEL', className: 'feedback-btn-secondary', onClick: hideFeedbackModal },
          { text: 'ACTIVATE', className: 'feedback-btn-primary', onClick: () => confirmActivateUser(userId) }
        ]
      });
    }

    function confirmActivateUser(userId) {
      hideFeedbackModal();
      
      const formData = new FormData();
      formData.append('action', 'activate_user');
      formData.append('user_id', userId);
      
      fetch('crud_users.php', {
        method: 'POST',
        body: formData
      })
      .then(response => response.json())
      .then(data => {
        if (data.success) {
          showFeedbackModal({
            icon: '<svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><circle cx="12" cy="12" r="10" fill="#10b981"/><path d="M8 12l3 3 5-6" stroke="white" stroke-width="2" fill="none"/></svg>',
            title: 'Success',
            message: 'User activated successfully',
            buttons: [{ text: 'OK', className: 'feedback-btn-primary', onClick: () => { hideFeedbackModal(); loadUsers(); } }]
          });
        } else {
          showFeedbackModal({
            icon: '<svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><circle cx="12" cy="12" r="10" fill="#ef4444"/><path d="M15 9l-6 6M9 9l6 6" stroke="white" stroke-width="2"/></svg>',
            title: 'Error',
            message: data.message,
            buttons: [{ text: 'OK', className: 'feedback-btn-primary', onClick: hideFeedbackModal }]
          });
        }
      });
    }

    function viewUserDetails(userId) {
      const card = document.querySelector(`[data-user-id="${userId}"]`);
      if (!card) return;
      
      fetch('crud_users.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: 'action=get_users'
      })
      .then(response => response.json())
      .then(data => {
        if (data.success) {
          const user = data.data.find(u => u.id == userId);
          if (user) {
            document.getElementById('detailsName').textContent = user.username;
            document.getElementById('detailsEmail').textContent = user.email;
            document.getElementById('detailsRole').textContent = user.role === 'admin' ? 'Admin' : `Staff ${user.staff_number}`;
            document.getElementById('detailsJoined').textContent = `Since ${user.joined_year}`;
            
            // Add status display
            const statusText = user.status === 'active' ? 'Active' : 'Inactive';
            const statusColor = user.status === 'active' ? 'text-green-600' : 'text-red-600';
            document.getElementById('detailsStatus').innerHTML = `<span class="${statusColor} font-semibold">${statusText}</span>`;
            
            const permissions = user.role === 'admin' 
              ? ['Dashboard', 'Inventory', 'Stocks', 'Category (Medicines, Supplies, Equipment)', 'Reports', 'Archive', 'Activity Logs', 'User Management']
              : ['View Dashboard', 'View Inventory (Edit Products)', 'Modify Stock (Stock In/Out)', 'View Categories (Medicines, Supplies, Equipment)'];
            
            const accessList = document.getElementById('accessList');
            accessList.innerHTML = '';
            permissions.forEach(perm => {
              const li = document.createElement('li');
              li.className = 'flex items-center text-sm text-gray-700';
              li.innerHTML = `
                <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5 text-green-500 mr-2 flex-shrink-0" fill="currentColor" viewBox="0 0 16 16">
                  <path d="M10.854 7.146a.5.5 0 0 1 0 .708l-3 3a.5.5 0 0 1-.708 0l-1.5-1.5a.5.5 0 0 1 .708-.708L7.5 9.793l2.646-2.647a.5.5 0 0 1 .708 0z"/>
                </svg>
                <span>${perm}</span>
              `;
              accessList.appendChild(li);
            });
            
            openViewDetailsModal();
          }
        }
      });
    }

    function handleRoleChange() {
      const role = document.getElementById('roleSelect').value;
      const autoRoleContainer = document.getElementById('autoRoleContainer');
      
      if (role === 'admin') {
        autoRoleContainer.style.display = 'none';
      } else {
        autoRoleContainer.style.display = '';
        const isEdit = document.getElementById('isEditMode').value === '1';
        if (!isEdit) {
          fetch('crud_users.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: 'action=get_next_staff_number'
          })
          .then(response => response.json())
          .then(data => {
            if (data.success) {
              document.getElementById('staffNumber').value = data.next_number;
              document.getElementById('autoRole').textContent = `Staff ${data.next_number}`;
            }
          });
        }
      }
      
      updatePermissionsPreview(role);
    }

    function updatePermissionsPreview(role) {
      const preview = document.getElementById('permissionsPreview');
      const permissions = role === 'admin'
        ? [
            'Full system access',
            'Manage all inventory and stocks',
            'Access reports and archives',
            'View activity logs',
            'Manage user accounts'
          ]
        : [
            'View dashboard and inventory',
            'Edit product information',
            'Manage stock in/out transactions',
            'Access medicine, supply, and equipment categories'
          ];
      
      preview.innerHTML = permissions.map(perm => `
        <div class="flex items-start">
          <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 text-green-600 mr-2 mt-0.5 flex-shrink-0" fill="currentColor" viewBox="0 0 16 16">
            <path d="M10.854 7.146a.5.5 0 0 1 0 .708l-3 3a.5.5 0 0 1-.708 0l-1.5-1.5a.5.5 0 0 1 .708-.708L7.5 9.793l2.646-2.647a.5.5 0 0 1 .708 0z"/>
          </svg>
          <span>${perm}</span>
        </div>
      `).join('');
    }

    function handleFormSubmit(e) {
      e.preventDefault();
      
      const isEdit = document.getElementById('isEditMode').value === '1';
      const userId = document.getElementById('userId').value;
      const username = document.getElementById('username').value;
      const email = document.getElementById('email').value;
      const password = document.getElementById('password').value;
      const role = document.getElementById('roleSelect').value;
      const staffNumber = role === 'staff' ? document.getElementById('staffNumber').value : null;
      const joinedYear = document.getElementById('joinedYear').value;
      
      // Validation
      if (!username || !email) {
        showFeedbackModal({
          icon: '<svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><circle cx="12" cy="12" r="10" fill="#ef4444"/><path d="M15 9l-6 6M9 9l6 6" stroke="white" stroke-width="2"/></svg>',
          title: 'Validation Error',
          message: 'Please fill in all required fields',
          buttons: [{ text: 'OK', className: 'feedback-btn-primary', onClick: hideFeedbackModal }]
        });
        return;
      }
      
      if (!isEdit && !password) {
        showFeedbackModal({
          icon: '<svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><circle cx="12" cy="12" r="10" fill="#ef4444"/><path d="M15 9l-6 6M9 9l6 6" stroke="white" stroke-width="2"/></svg>',
          title: 'Validation Error',
          message: 'Password is required for new users',
          buttons: [{ text: 'OK', className: 'feedback-btn-primary', onClick: hideFeedbackModal }]
        });
        return;
      }
      
      const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
      if (!emailRegex.test(email)) {
        showFeedbackModal({
          icon: '<svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><circle cx="12" cy="12" r="10" fill="#ef4444"/><path d="M15 9l-6 6M9 9l6 6" stroke="white" stroke-width="2"/></svg>',
          title: 'Validation Error',
          message: 'Please enter a valid email address',
          buttons: [{ text: 'OK', className: 'feedback-btn-primary', onClick: hideFeedbackModal }]
        });
        return;
      }
      
      const roleDisplay = role === 'admin' ? 'Admin' : `Staff ${staffNumber}`;
      
      showFeedbackModal({
        icon: '<svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2z" fill="#3b82f6"/></svg>',
        title: isEdit ? 'Confirm Update' : 'Confirm Add User',
        message: `Are you sure you want to ${isEdit ? 'update' : 'add'} ${username} as ${roleDisplay}?`,
        buttons: [
          { text: 'CANCEL', className: 'feedback-btn-secondary', onClick: hideFeedbackModal },
          { text: 'YES', className: 'feedback-btn-primary', onClick: () => submitUserForm(isEdit) }
        ]
      });
    }

    function submitUserForm(isEdit) {
      hideFeedbackModal();
      
      const formData = new FormData(document.getElementById('userForm'));
      formData.append('action', isEdit ? 'update_user' : 'add_user');
      formData.append('role', document.getElementById('roleSelect').value);
      
      fetch('crud_users.php', {
        method: 'POST',
        body: formData
      })
      .then(response => response.json())
      .then(data => {
        if (data.success) {
          showFeedbackModal({
            icon: '<svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><circle cx="12" cy="12" r="10" fill="#10b981"/><path d="M8 12l3 3 5-6" stroke="white" stroke-width="2" fill="none"/></svg>',
            title: 'Success',
            message: isEdit ? 'User updated successfully' : 'User added successfully',
            buttons: [{ 
              text: 'OK', 
              className: 'feedback-btn-primary', 
              onClick: () => { 
                hideFeedbackModal(); 
                closeUserModal(); 
                loadUsers(); 
              } 
            }]
          });
        } else {
          showFeedbackModal({
            icon: '<svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><circle cx="12" cy="12" r="10" fill="#ef4444"/><path d="M15 9l-6 6M9 9l6 6" stroke="white" stroke-width="2"/></svg>',
            title: 'Error',
            message: data.message,
            buttons: [{ text: 'OK', className: 'feedback-btn-primary', onClick: hideFeedbackModal }]
          });
        }
      })
      .catch(error => {
        console.error('Error:', error);
        showFeedbackModal({
          icon: '<svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><circle cx="12" cy="12" r="10" fill="#ef4444"/><path d="M15 9l-6 6M9 9l6 6" stroke="white" stroke-width="2"/></svg>',
          title: 'Error',
          message: 'An error occurred. Please try again.',
          buttons: [{ text: 'OK', className: 'feedback-btn-primary', onClick: hideFeedbackModal }]
        });
      });
    }

    function filterUsers() {
      const searchQuery = document.getElementById('searchFilter').value.toLowerCase();
      const roleFilter = document.getElementById('roleFilter').value;
      
      const cards = document.querySelectorAll('.user-card');
      cards.forEach(card => {
        const username = card.dataset.username.toLowerCase();
        const email = card.dataset.email.toLowerCase();
        const role = card.dataset.role;
        
        const matchesSearch = !searchQuery || username.includes(searchQuery) || email.includes(searchQuery);
        const matchesRole = !roleFilter || role === roleFilter;
        
        if (matchesSearch && matchesRole) {
          card.style.display = '';
        } else {
          card.style.display = 'none';
        }
      });
    }

    function openUserModal() {
      const modal = document.getElementById('userModal');
      modal.classList.remove('hidden');
      setTimeout(() => modal.classList.add('show'), 10);
    }

    function closeUserModal() {
      const modal = document.getElementById('userModal');
      modal.classList.remove('show');
      setTimeout(() => modal.classList.add('hidden'), 250);
    }

    function openViewDetailsModal() {
      const modal = document.getElementById('viewDetailsModal');
      modal.classList.remove('hidden');
      setTimeout(() => modal.classList.add('show'), 10);
    }

    function closeViewDetailsModal() {
      const modal = document.getElementById('viewDetailsModal');
      modal.classList.remove('show');
      setTimeout(() => modal.classList.add('hidden'), 250);
    }

    function showFeedbackModal(config) {
      const modal = document.getElementById('feedbackModal');
      document.getElementById('feedbackIcon').innerHTML = config.icon || '';
      document.getElementById('feedbackTitle').textContent = config.title || '';
      document.getElementById('feedbackMessage').textContent = config.message || '';
      
      const buttonsContainer = document.getElementById('feedbackButtons');
      buttonsContainer.innerHTML = '';
      (config.buttons || []).forEach(btn => {
        const button = document.createElement('button');
        button.className = `feedback-btn ${btn.className || ''}`;
        button.textContent = btn.text || 'OK';
        button.onclick = btn.onClick || hideFeedbackModal;
        buttonsContainer.appendChild(button);
      });
      
      modal.classList.add('show');
    }

    function hideFeedbackModal() {
      const modal = document.getElementById('feedbackModal');
      modal.classList.remove('show');
    }

    // Close feedback modal on overlay click
    document.getElementById('feedbackModal').addEventListener('click', function(e) {
      if (e.target === this) hideFeedbackModal();
    });
    
</script>
</body>
</html>