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
  <title>Stock Management | Inventory Management System</title>
  <link rel="stylesheet" href="styles/output.css">
  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
  <!-- HTML5 QR Code Scanner CDN -->
  <script src="js/html5-qrcode.min.js" type="text/javascript"></script>
  <style>
    /* Sliding Tab Styles */
    .tab-container {
      position: relative;
      display: inline-flex;
      background-color: #f3f4f6;
      border-radius: 10px;
      padding: 4px;
    }
    
    .tab-button {
      position: relative;
      padding: 8px 24px;
      border-radius: 8px;
      font-weight: 600;
      font-size: 14px;
      transition: color 0.3s ease;
      border: none;
      background: transparent;
      z-index: 2;
      cursor: pointer;
    }
    
    .tab-active {
      color: #1f2937;
    }
    
    .tab-inactive {
      color: #6b7280;
    }
    
    .tab-slider {
      position: absolute;
      height: calc(100% - 8px);
      background-color: white;
      border-radius: 8px;
      transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
      box-shadow: 0 1px 3px 0 rgba(0, 0, 0, 0.1), 0 1px 2px 0 rgba(0, 0, 0, 0.06);
      z-index: 1;
      top: 4px;
    }
    
    @keyframes scan-pulse {
      0%, 100% { box-shadow: 0 0 0 0 rgba(34, 197, 94, 0.4); }
      50% { box-shadow: 0 0 0 8px rgba(34, 197, 94, 0); }
    }

    input[data-barcode-input].ring-green-500 {
      animation: scan-pulse 1s ease-in-out;
    }
  </style>
</head>
<body class="bg-gray-50 min-h-screen">
  <!-- Mobile Sidebar Overlay -->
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
            <div class="bg-white py-5 px-6 flex items-center justify-between border-b-[0.5px] border-gray-200">
        <button id="menuBtn" class="md:hidden text-gray-700 hover:text-gray-900">
          ☰
        </button>
        <h1 class="text-xl font-semibold text-gray-800">Stocks</h1>
        <div class="flex items-center space-x-4">
           <div class="relative">
          <button id="notificationBtn" class="relative text-gray-700 hover:text-gray-800">
            <svg id="notification" class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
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
      </div>

      <!-- Main Content -->
      <main class="flex-1 p-5 bg-gray-50">
          <!-- Section Header with Tabs -->
          <div class="flex items-center justify-between mb-3">
            <h2 class="text-lg font-semibold text-gray-800">Stock Management</h2>
            <div class="inline-flex bg-gray-200 rounded-full border border-gray-300 p-1">
              <button id="stockInTab" class="px-6 py-1 rounded-full font-semibold text-sm transition-all duration-200 bg-white text-gray-900 shadow-sm">
                + Stock In
              </button>
              <button id="stockOutTab" class="px-6 py-1 rounded-full font-semibold text-sm transition-all duration-200 text-gray-600">
                - Stock Out
              </button>
            </div>
          </div>

          <!-- Stock Form Card -->
          <div class="bg-white rounded-lg border border-gray-200 p-4 md:p-6">
            <!-- Form Title -->
            <h3 id="formTitle" class="text-base font-bold text-gray-900 mb-4">ADD/REFILL STOCK</h3>

            <!-- Barcode Input with Scan Button -->
            <div class="mb-4">
              <div class="flex gap-2">
                <input type="text" id="barcodeInputField" placeholder="Enter Barcode" 
                  data-barcode-input="true"
                  class="flex-1 px-3 py-2 bg-gray-50 border border-gray-300 rounded-md focus:ring-2 focus:ring-blue-500 focus:border-transparent text-sm">
                <button type="button" id="scanBtn" class="bg-blue-500 text-white px-6 py-2 rounded-md font-semibold hover:bg-blue-600 transition-colors text-sm whitespace-nowrap">
                  SCAN
                </button>
              </div>
            </div>

            <!-- Product Details Card -->
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
              <!-- Product Details Card (2 columns) -->
              <div class="lg:col-span-2 bg-white rounded-lg border border-gray-200 p-4">
                <h4 class="text-sm font-bold text-gray-900 mb-3">Product Details</h4>
                
                <div class="flex gap-4">
                  <!-- Product Image -->
                  <div class="w-24 h-24 bg-gray-100 border border-gray-300 rounded flex items-center justify-center flex-shrink-0">
                    <img id="productImage" src="" alt="Product" class="hidden w-full h-full object-cover rounded">
                    <span id="productImagePlaceholder" class="text-xs text-gray-400 text-center">Product<br>Image</span>
                  </div>
                  
                  <!-- Product Info Grid -->
                  <div class="flex-1 grid md:grid-cols-2 gap-x-6 gap-y-2 text-sm">
                    <div class="flex gap-2">
                      <span class="font-semibold text-gray-700 w-20">Name:</span>
                      <span class="text-gray-900" id="productName">-</span>
                    </div>
                    <div class="flex gap-2">
                      <span class="font-semibold text-gray-700 w-20">Status:</span>
                      <span class="font-semibold" id="productStatus">-</span>
                    </div>
                    <div class="flex gap-2">
                      <span class="font-semibold text-gray-700 w-20">Category:</span>
                      <span class="text-gray-900" id="productCategory">-</span>
                    </div>
                    <div class="flex gap-2">
                      <span class="font-semibold text-gray-700 w-20">Location:</span>
                      <span class="text-gray-900" id="productLocation">-</span>
                    </div>
                    <div class="flex gap-2">
                      <span class="font-semibold text-gray-700 w-20">Batch No:</span>
                      <span class="text-gray-900" id="productBatch">-</span>
                    </div>
                    <div class="flex gap-2">
                      <span class="font-semibold text-gray-700 w-20">Stock:</span>
                      <span class="font-bold" id="currentStock">-</span>
                    </div>
                  </div>
                </div>
              </div>

              <!-- Quantity Card (1 column) -->
              <div class="bg-white rounded-lg border border-gray-200 p-4">
                <h4 id="quantityTitle" class="text-sm font-bold text-gray-900 mb-3">Quantity to Add:</h4>
                <div class="space-y-3">
                  <input type="number" placeholder="Enter Quantity" min="1" id="quantityInput"
                    class="w-full px-3 py-2 border border-gray-300 rounded-md focus:ring-2 focus:ring-blue-500 focus:border-transparent text-sm">
                  <button type="button" id="saveBtn" disabled
                    class="w-full bg-green-500 text-white px-4 py-2 rounded-md font-bold hover:bg-green-600 transition-colors text-sm disabled:bg-gray-300 disabled:cursor-not-allowed ml-auto">
                    Add Stock
                  </button>
                </div>
              </div>
            </div>
          </div>

        <!-- Recent Transactions Section -->
        <div class="bg-white rounded-lg border border-gray-200 p-4 md:p-6 mt-6">
          <h2 class="text-lg font-semibold text-gray-800 mb-4">Recent Transactions</h2>
          
          <!-- Transactions Table -->
          <div class="overflow-x-auto rounded-lg border border-gray-200">
            <table class="w-full text-sm">
              <thead>
                <tr class="border-b bg-gray-50">
                  <th class="text-left py-3 px-2 font-semibold text-gray-700">Date</th>
                  <th class="text-left py-3 px-2 font-semibold text-gray-700">Product Name</th>
                  <th class="text-left py-3 px-2 font-semibold text-gray-700">Category</th>
                  <th class="text-left py-3 px-2 font-semibold text-gray-700">Action</th>
                  <th class="text-left py-3 px-2 font-semibold text-gray-700">Quantity</th>
                  <th class="text-left py-3 px-2 font-semibold text-gray-700">Role</th>
                </tr>
              </thead>
              <tbody id="transactionsTableBody">
                <tr>
                  <td colspan="6" class="py-8 text-center text-gray-500">Loading transactions...</td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>
      </main>
    </div>
  </div>

  <!-- Barcode Scanner Modal -->
  <div id="barcodeModal" class="fixed inset-0 custom-overlay-gray flex items-center justify-center z-50 hidden">
    <div class="bg-white rounded-xl p-8 w-full max-w-md shadow-lg">
      <h2 class="text-center text-2xl font-bold text-gray-800 mb-6">Barcode Scanner</h2>
      <div id="BarcodeScannerBtn" class="bg-gray-200 w-full h-64 mb-4 flex items-center justify-center rounded">
        <div class="text-center">
          <svg class="w-16 h-16 mx-auto mb-2 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <rect x="3" y="3" width="18" height="18" rx="2" ry="2"/>
            <path d="M7 7h0M17 17h0"/>
            <path d="M7 17l10-10"/>
          </svg>
          <p class="text-gray-500">Camera view will appear here</p>
        </div>
      </div>
      <div class="flex justify-between">
        <button type="button" id="closeBarcodeBtn" class="bg-gray-300 text-gray-700 px-6 py-2 rounded font-bold hover:bg-gray-400">Close</button>
        <button type="button" id="startScanBtn" class="bg-blue-500 text-white px-6 py-2 rounded font-bold hover:bg-blue-600">Start Scan</button>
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

  <script src="js/barcode-scanner.js"></script>

  <script>
    const userRole = '<?php echo $role; ?>';
    let currentProductId = null;
    let currentAction = 'add'; // 'add' or 'dispense'
    let scanner = null;

    // Feedback Modal System
    const feedbackModal = document.getElementById('feedbackModal');
    const feedbackIcon = document.getElementById('feedbackIcon');
    const feedbackTitle = document.getElementById('feedbackTitle');
    const feedbackMessage = document.getElementById('feedbackMessage');
    const feedbackButtons = document.getElementById('feedbackButtons');

    // SVG Icons
    const successSVG = `
      <svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" class="icon-success">
        <circle cx="12" cy="12" r="9"/>
        <path d="M9 12L10.6828 13.6828C10.858 13.858 11.142 13.858 11.3172 13.6828L15 10"/>
      </svg>
    `;

    const warningSVG = `
      <svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" class="icon-warning">
        <path d="M12 7V13M21 12C21 16.9706 16.9706 21 12 21C7.02944 21 3 16.9706 3 12C3 7.02944 7.02944 3 12 3C16.9706 3 21 7.02944 21 12Z" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
        <circle cx="12" cy="16.5" r="1" class="dot"/>
      </svg>
    `;

    function showFeedbackModal(config) {
      feedbackIcon.innerHTML = config.icon;
      feedbackTitle.textContent = config.title;
      feedbackMessage.textContent = config.message;
      
      feedbackButtons.innerHTML = '';
      config.buttons.forEach(btn => {
        const button = document.createElement('button');
        button.className = `feedback-btn ${btn.className}`;
        button.textContent = btn.text;
        button.onclick = btn.onClick;
        feedbackButtons.appendChild(button);
      });

      feedbackModal.classList.add('show');
    }

    function hideFeedbackModal() {
      feedbackModal.classList.remove('show');
    }

    // Close modal when clicking outside
    feedbackModal.addEventListener('click', (e) => {
      if (e.target === feedbackModal) {
        hideFeedbackModal();
      }
    });

    // Mobile sidebar functionality
    const menuBtn = document.getElementById("menuBtn");
    const mobileSidebar = document.getElementById("mobileSidebar");
    const overlay = document.querySelector(".custom-overlay-gray");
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
        
        document.addEventListener('click', function(e) {
          if (!notificationBtn.contains(e.target) && !notificationDropdown.contains(e.target)) {
            notificationDropdown.classList.add('hidden');
          }
        });
      }

      // Load recent transactions
      loadRecentTransactions();
    });

    // Tab switching functionality
    stockInTab.addEventListener('click', () => {
      currentAction = 'add';
      stockInTab.classList.add('bg-white', 'text-gray-900', 'shadow-sm');
      stockInTab.classList.remove('text-gray-600');
      stockOutTab.classList.remove('bg-white', 'text-gray-900', 'shadow-sm');
      stockOutTab.classList.add('text-gray-600');

      formTitle.textContent = 'ADD/REFILL STOCK';
      quantityTitle.textContent = 'Quantity to Add:';
      saveBtn.textContent = 'Add Stock';
      saveBtn.classList.remove('bg-red-500', 'hover:bg-red-600');
      saveBtn.classList.add('bg-green-500', 'hover:bg-green-600');
    });

    stockOutTab.addEventListener('click', () => {
      currentAction = 'dispense';
      stockOutTab.classList.add('bg-white', 'text-gray-900', 'shadow-sm');
      stockOutTab.classList.remove('text-gray-600');
      stockInTab.classList.remove('bg-white', 'text-gray-900', 'shadow-sm');
      stockInTab.classList.add('text-gray-600');

      formTitle.textContent = 'DISPENSE STOCK';
      quantityTitle.textContent = 'Quantity to Dispense:';
      saveBtn.textContent = 'Dispense';
      saveBtn.classList.remove('bg-green-500', 'hover:bg-green-600');
      saveBtn.classList.add('bg-red-500', 'hover:bg-red-600');
    });

    // Initialize hardware barcode scanner for stock management
    let hardwareScanner = null;

    document.addEventListener('DOMContentLoaded', function() {
      hardwareScanner = new BarcodeScanner((barcode) => {
        console.log('Hardware scanner detected:', barcode);
        
        try {
          // Check if barcode modal is open
          const scannerModalElement = document.getElementById('barcodeModal');
          if (!scannerModalElement) return;
          
          const isModalOpen = !scannerModalElement.classList.contains('hidden');
          
          if (!isModalOpen) {
            // Fill barcode input field
            const barcodeField = document.getElementById('barcodeInputField');
            if (barcodeField) {
              barcodeField.value = barcode;
              
              // Auto-fetch product
              if (typeof fetchProductByBarcode === 'function') {
                fetchProductByBarcode(barcode);
              }
              
              // Visual feedback
              barcodeField.classList.add('ring-2', 'ring-green-500');
              setTimeout(() => {
                barcodeField.classList.remove('ring-2', 'ring-green-500');
              }, 1000);
            }
          }
        } catch (error) {
          console.error('Barcode scanner error:', error);
        }
      }, {
        timeWindow: 100,
        minLength: 3
      });

      // Disable hardware scanner when camera scanner is active
      const scannerModalElement = document.getElementById('barcodeModal');
      if (scannerModalElement) {
        const modalObserver = new MutationObserver(() => {
          try {
            const isHidden = scannerModalElement.classList.contains('hidden');
            if (hardwareScanner) {
              isHidden ? hardwareScanner.enable() : hardwareScanner.disable();
            }
          } catch (error) {
            console.error('Modal observer error:', error);
          }
        });
        modalObserver.observe(scannerModalElement, { attributes: true, attributeFilter: ['class'] });
      }
    });

    // Barcode Scanner functionality
    const barcodeModal = document.getElementById('barcodeModal');
    const scanBtn = document.getElementById('scanBtn');
    const closeBarcodeBtn = document.getElementById('closeBarcodeBtn');
    const startScanBtn = document.getElementById('startScanBtn');
    const barcodeInputField = document.getElementById('barcodeInputField');

    scanBtn.addEventListener('click', () => {
      barcodeModal.classList.remove('hidden');
      startScanner();
    });

    closeBarcodeBtn.addEventListener('click', () => {
      barcodeModal.classList.add('hidden');
      stopAndClearScanner();
    });

    startScanBtn.addEventListener('click', () => {
      startScanner();
    });

    // Manual barcode input
    barcodeInputField.addEventListener('keypress', function(e) {
      if (e.key === 'Enter') {
        const barcode = this.value.trim();
        if (barcode) {
          fetchProductByBarcode(barcode);
        }
      }
    });

    // Function to stop and clear the scanner
    function stopAndClearScanner() {
      if (scanner) {
        scanner.stop().then(() => {
          scanner.clear();
          scanner = null;
        }).catch(error => {
          console.error('Error stopping scanner:', error);
          scanner = null;
        });
      }
    }

    // Function to start the scanner
    function startScanner() {
      if (scanner) {
        stopAndClearScanner();
        setTimeout(() => {
          initializeScanner();
        }, 100);
      } else {
        initializeScanner();
      }
    }

    // Initialize a new scanner instance
    function initializeScanner() {
      scanner = new Html5Qrcode("BarcodeScannerBtn");
      scanner.start(
        { facingMode: "environment" },
        { fps: 10, qrbox: 250 },
        (decodedText) => {
          console.log('Scanned barcode:', decodedText);
          scanner.stop().then(() => {
            scanner.clear();
            scanner = null;
            barcodeModal.classList.add('hidden');
            barcodeInputField.value = decodedText;
            fetchProductByBarcode(decodedText);
          }).catch((err) => {
            console.error('Stop error:', err);
            scanner = null;
            barcodeModal.classList.add('hidden');
            barcodeInputField.value = decodedText;
            fetchProductByBarcode(decodedText);
          });
        },
        (error) => {
          // Scanning errors (can be ignored)
        }
      ).catch((err) => {
        console.error('Start error:', err);
        alert('Failed to start camera. Please check camera permissions.');
        scanner = null;
      });
    }

    // Fetch product by barcode
    function fetchProductByBarcode(barcode) {
      const formData = new FormData();
      formData.append('action', 'get');
      formData.append('barcode', barcode);

      fetch('crud_products.php', {
        method: 'POST',
        body: formData
      })
      .then(response => response.json())
      .then(data => {
        if (data.success && data.data) {
          displayProductDetails(data.data);
        } else {
          showFeedbackModal({
            icon: warningSVG,
            title: 'Invalid',
            message: `Barcode ${barcode} not found.`,
            buttons: [{
              text: 'OK',
              className: 'feedback-btn-primary',
              onClick: hideFeedbackModal
            }]
          });
          clearProductDetails();
        }
      })
      .catch(error => {
        console.error('Error fetching product:', error);
        showFeedbackModal({
          icon: warningSVG,
          title: 'Error',
          message: 'Error fetching product details.',
          buttons: [{
            text: 'OK',
            className: 'feedback-btn-primary',
            onClick: hideFeedbackModal
          }]
        });
      });
    }

    // Display product details
    function displayProductDetails(product) {
      currentProductId = product.id;

      // Enable save button
      document.getElementById('saveBtn').disabled = false;

      // Update product image
      const productImage = document.getElementById('productImage');
      const productImagePlaceholder = document.getElementById('productImagePlaceholder');
      if (product.product_image) {
        productImage.src = product.product_image;
        productImage.classList.remove('hidden');
        productImagePlaceholder.classList.add('hidden');
      } else {
        productImage.classList.add('hidden');
        productImagePlaceholder.classList.remove('hidden');
      }

      // Update product details
      document.getElementById('productName').textContent = product.product_name || '-';
      document.getElementById('productCategory').textContent = product.category || '-';
      document.getElementById('productBatch').textContent = product.batch_no || 'N/A';
      
      // Update status with color
      const statusElement = document.getElementById('productStatus');
      statusElement.textContent = getStatusText(product.status) || '-';
      statusElement.className = 'font-semibold ' + getStatusColorClass(product.status);
      
      document.getElementById('productLocation').textContent = 'Storage ' + (product.storage_location || '-');
      
      // Update current stock with color
      const stockElement = document.getElementById('currentStock');
      stockElement.textContent = product.quantity || '0';
      if (product.quantity === 0) {
        stockElement.className = 'font-bold text-gray-600';
      } else if (product.quantity <= 10) {
        stockElement.className = 'font-bold text-yellow-600';
      } else {
        stockElement.className = 'font-bold text-green-600';
      }
    }

    // Clear product details
    function clearProductDetails() {
      currentProductId = null;
      
      // Disable save button
      document.getElementById('saveBtn').disabled = true;
      
      document.getElementById('productImage').classList.add('hidden');
      document.getElementById('productImagePlaceholder').classList.remove('hidden');
      document.getElementById('productName').textContent = '-';
      document.getElementById('productCategory').textContent = '-';
      document.getElementById('productBatch').textContent = '-';
      document.getElementById('productStatus').textContent = '-';
      document.getElementById('productStatus').className = 'font-semibold text-gray-600';
      document.getElementById('productLocation').textContent = '-';
      document.getElementById('currentStock').textContent = '-';
      document.getElementById('currentStock').className = 'font-bold text-gray-600';
    }

    // Get status text
    function getStatusText(status) {
      switch(status) {
        case 'in-stock': return 'In Stock';
        case 'low-stock': return 'Low Stock';
        case 'expired': return 'Expired';
        case 'nearly-expired': return 'Expiring';
        case 'out-of-stock': return 'Out of Stock';
        default: return status;
      }
    }

    // Get status color class
    function getStatusColorClass(status) {
      switch(status) {
        case 'in-stock': return 'text-green-600';
        case 'low-stock': return 'text-yellow-600';
        case 'expired': return 'text-red-600';
        case 'nearly-expired': return 'text-orange-600';
        case 'out-of-stock': return 'text-gray-600';
        default: return 'text-gray-600';
      }
    }

    // Save stock update
    saveBtn.addEventListener('click', () => {
      if (!currentProductId) {
        showFeedbackModal({
          icon: warningSVG,
          title: 'Warning',
          message: 'Please scan or enter a barcode first.',
          buttons: [{
            text: 'OK',
            className: 'feedback-btn-primary',
            onClick: hideFeedbackModal
          }]
        });
        return;
      }

      const quantity = parseInt(document.getElementById('quantityInput').value);
      
      if (isNaN(quantity) || quantity <= 0) {
        showFeedbackModal({
          icon: warningSVG,
          title: 'Warning',
          message: 'Please enter product quantity.',
          buttons: [{
            text: 'OK',
            className: 'feedback-btn-primary',
            onClick: hideFeedbackModal
          }]
        });
        return;
      }

      const formData = new FormData();
      formData.append('action', 'update_stock');
      formData.append('id', currentProductId);
      formData.append('stock_action', currentAction);
      formData.append('quantity', quantity);

      fetch('crud_products.php', {
        method: 'POST',
        body: formData
      })
      .then(response => response.json())
      .then(data => {
        if (data.success) {
          const actionText = currentAction === 'add' ? 'Stock Added' : 'Stock Dispensed';
          const messageText = currentAction === 'add' 
            ? `${quantity} stock(s) added successfully!`
            : `${quantity} stock(s) dispensed successfully!`;
          
          showFeedbackModal({
            icon: successSVG,
            title: actionText,
            message: messageText,
            buttons: [{
              text: 'OK',
              className: 'feedback-btn-primary',
              onClick: hideFeedbackModal
            }]
          });
          
          // Update the displayed current stock
          document.getElementById('currentStock').textContent = data.new_quantity;
          
          // Update stock color
          const stockElement = document.getElementById('currentStock');
          if (data.new_quantity === 0) {
            stockElement.className = 'font-bold text-gray-600';
          } else if (data.new_quantity <= 10) {
            stockElement.className = 'font-bold text-yellow-600';
          } else {
            stockElement.className = 'font-bold text-green-600';
          }
          
          // Clear quantity input
          document.getElementById('quantityInput').value = '';
          
          // Reload transactions
          loadRecentTransactions();
          
          // Refresh product details to get updated status
          const barcode = document.getElementById('barcodeInputField').value;
          if (barcode) {
            fetchProductByBarcode(barcode);
          }
        } else {
          showFeedbackModal({
            icon: warningSVG,
            title: 'Invalid',
            message: data.message || 'Insufficient stock to dispense.',
            buttons: [{
              text: 'OK',
              className: 'feedback-btn-primary',
              onClick: hideFeedbackModal
            }]
          });
        }
      })
      .catch(error => {
        console.error('Error:', error);
        showFeedbackModal({
          icon: warningSVG,
          title: 'Error',
          message: 'An error occurred while updating stock.',
          buttons: [{
            text: 'OK',
            className: 'feedback-btn-primary',
            onClick: hideFeedbackModal
          }]
        });
      });
    });

    // Load recent transactions
    function loadRecentTransactions() {
      const formData = new FormData();
      formData.append('action', 'get_recent_transactions');

      fetch('crud_products.php', {
        method: 'POST',
        body: formData
      })
      .then(response => response.json())
      .then(data => {
        if (data.success) {
          displayTransactions(data.data);
        } else {
          console.error('Error loading transactions:', data.message);
          document.getElementById('transactionsTableBody').innerHTML = 
            '<tr><td colspan="6" class="py-4 text-center text-gray-500">No transactions found</td></tr>';
        }
      })
      .catch(error => {
        console.error('Error:', error);
        document.getElementById('transactionsTableBody').innerHTML = 
          '<tr><td colspan="6" class="py-4 text-center text-red-500">Error loading transactions</td></tr>';
      });
    }

    // Display transactions in table
    function displayTransactions(transactions) {
      const tbody = document.getElementById('transactionsTableBody');
      
      if (transactions.length === 0) {
        tbody.innerHTML = '<tr><td colspan="6" class="py-8 text-center text-gray-500">No transactions yet</td></tr>';
        return;
      }

      tbody.innerHTML = transactions.map(transaction => {
        const actionClass = transaction.transaction_type === 'stock-in' 
          ? 'bg-green-100 text-green-700' 
          : 'bg-orange-100 text-orange-700';
        const quantityClass = transaction.transaction_type === 'stock-in'
          ? 'text-green-600'
          : 'text-red-600';
        const quantityPrefix = transaction.transaction_type === 'stock-in' ? '+' : '-';
        const actionText = transaction.transaction_type === 'stock-in' ? 'Stock In' : 'Stock Out';

        return `
          <tr class="border-b hover:bg-gray-50">
            <td class="py-3 px-2 text-gray-600">${formatDateTime(transaction.transaction_date)}</td>
            <td class="py-3 px-2 text-gray-900">${transaction.product_name}</td>
            <td class="py-3 px-2 text-gray-900">${transaction.category}</td>
            <td class="py-3 px-2">
              <span class="${actionClass} px-3 py-1 rounded-md text-xs font-semibold">
                ${actionText}
              </span>
            </td>
            <td class="py-3 px-2 ${quantityClass} font-semibold">${quantityPrefix}${transaction.quantity}</td>
            <td class="py-3 px-2 text-gray-900">${transaction.role_display || transaction.user_role.toUpperCase()}</td>
          </tr>
        `;
      }).join('');
    }

    // Format date time
    function formatDateTime(dateString) {
      const date = new Date(dateString);
      return date.toLocaleString('en-US', {
        month: '2-digit',
        day: '2-digit',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
        second: '2-digit',
        hour12: true
      });
    }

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
  </script>
</body>
</html>