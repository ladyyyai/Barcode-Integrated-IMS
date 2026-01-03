<?php
session_start();
if (!isset($_SESSION['role'])) {
    header('Location: login.php');
    exit();
}

// Only admin can access activity log
if ($_SESSION['role'] !== 'admin') {
    header('Location: dashboard.php');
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
  <title>Activity Log | Inventory Management System</title>
  <link rel="stylesheet" href="styles/output.css">
  <style>
    .custom-overlay-gray {
      background-color: rgba(0, 0, 0, 0.5);
    }

    /* Print Styles */
    @media print {
      body * {
        visibility: hidden !important;
      }
      #printArea, #printArea * {
        visibility: visible !important;
      }
      #printArea {
        position: absolute;
        left: 0;
        top: 0;
        width: 100%;
        padding: 20px;
        background: white;
      }

      .print-header {
        text-align: center;
        margin-bottom: 20px;
      }
      .print-header h2 {
        font-size: 24px;
        font-weight: bold;
        margin-bottom: 5px;
      }
      .print-header p {
        font-size: 14px;
        color: #555;
      }

      /* Preserve colors for print */
      * {
        -webkit-print-color-adjust: exact !important;
        print-color-adjust: exact !important;
        color-adjust: exact !important;
      }

      .no-print {
        display: none !important;
      }

      table {
        width: 100%;
        border-collapse: collapse;
      }

      th, td {
        padding: 8px;
        text-align: center;
        vertical-align: middle;
        border: 1px solid #E5E7EB;
      }

      tr {
        page-break-inside: avoid;
      }

      thead tr {
        background-color: #3B82F6 !important;
        color: white !important;
      }

      /* Badge colors for print */
      .badge-added { background-color: #DCFCE7 !important; color: #166534 !important; }
      .badge-updated { background-color: #FEF3C7 !important; color: #92400E !important; }
      .badge-deleted { background-color: #FEE2E2 !important; color: #991B1B !important; }
      .badge-stock-in { background-color: #CCFBF1 !important; color: #115E59 !important; }
      .badge-stock-out { background-color: #FFEDD5 !important; color: #9A3412 !important; }
      .badge-login { background-color: #E0E7FF !important; color: #3730A3 !important; }
      .badge-logout { background-color: #F3F4F6 !important; color: #1F2937 !important; }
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
      <div class="bg-white py-5 px-6 flex items-center justify-between border-b-[0.5px] border-gray-200 no-print">
        <button id="menuBtn" class="md:hidden text-gray-700 hover:text-gray-900">
          ☰
        </button>
        <h1 class="text-xl font-semibold text-gray-800">Activity Log</h1>
        <div class="flex items-center space-x-4">
          <!-- Notification Button -->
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

          <!-- Settings Button -->
          <div class="relative">
            <button id="userMenuBtn" class="flex items-center focus:outline-none">
              <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/>
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
              </svg>
            </button>

            <!-- User Dropdown -->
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

     <main class="flex-1 p-6">
        <!-- Filter Section (Compact Version) -->
        <div class="bg-white p-4 border border-gray-200 rounded-lg shadow-sm mb-3 no-print">
          <div class="grid grid-cols-1 md:grid-cols-4 gap-3">

            <!-- Search Box -->
            <div>
              <label class="block text-xs font-medium text-gray-700 mb-1">Search</label>
              <div class="relative">
                <input 
                  type="text" 
                  id="searchFilter" 
                  placeholder="Search..."
                  class="w-full h-8 bg-gray-100 rounded-md pl-8 pr-2 text-[13px] border border-gray-200 shadow-sm focus:border-blue-500 focus:ring-blue-500 outline-none"
                />
                <div class="absolute inset-y-0 left-0 pl-2 flex items-center pointer-events-none">
                  <!-- Optional: Add search icon -->
                  <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-4.35-4.35m0 0A7.5 7.5 0 104.5 4.5a7.5 7.5 0 0012.15 12.15z" />
                  </svg>
                </div>
              </div>
            </div>

            <!-- Action Filter -->
            <div>
              <label class="block text-xs font-medium text-gray-700 mb-1">Action</label>
              <select id="actionFilter" class="w-full h-8 border rounded-md px-2 text-[13px] border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                <option value="">All Actions</option>
                <option value="Added">Added Item</option>
                <option value="Updated">Updated Item</option>
                <option value="Deleted">Deleted Item</option>
                <option value="Stock In">Stock In</option>
                <option value="Stock Out">Stock Out</option>
                <option value="Login">Login</option>
                <option value="Logout">Logout</option>
              </select>
            </div>

            <!-- Role Filter -->
            <div>
              <label class="block text-xs font-medium text-gray-700 mb-1">Role</label>
              <select id="roleFilter" class="w-full h-8 border rounded-md px-2 text-[13px] border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                <option value="">All Roles</option>
                <option value="admin">Admin</option>
                <option value="staff">Staff</option>
              </select>
            </div>

            <!-- Date Filter -->
            <div>
              <label class="block text-xs font-medium text-gray-700 mb-1">Date From</label>
              <input 
                type="date" 
                id="dateFilter"
                class="w-full h-8 border rounded-md px-2 text-[13px] border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500"
              >
            </div>
            
          </div>
        </div>


        <!-- Activity Log Display -->

         <!-- MOBILE: Card View (visible on small screens only) -->
            <div id="logCardBody" class="md:hidden">
              <div class="text-gray-700 text-sm text-center">
                <p>Loading activity logs...</p>
              </div>
            </div>

        <div class="bg-white overflow-hidden rounded-lg p-4 border border-gray-300">
          <div class=" text-white flex items-center justify-between mb-4">
          <h2 id="productList" class="font-semibold text-base text-gray-800">All Logs</h2>
          <div class="flex space-x-2">
            <!-- Print Button -->
            <button id="printLogsBtn" class="flex items-center bg-blue-500 text-white px-3 py-1.5 rounded text-sm hover:bg-blue-600 shadow-sm">
              <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                  d="M6 9V2h12v7M6 18H4a2 2 0 01-2-2V9a2 2 0 012-2h16a2 2 0 012 2v7a2 2 0 01-2 2h-2m-4 4H10a2 2 0 01-2-2v-4h8v4a2 2 0 01-2 2z"/>
              </svg>
              Print Logs
            </button>
          </div>
        </div>
          <div class="overflow-x-auto rounded-lg shadow-sm">

            <!-- DESKTOP: Table View (visible on medium+ screens) -->
            <div class="hidden md:block bg-white">
              <table class="min-w-full border border-gray-200">
                <thead>
                  <tr class="bg-blue-100 text-gray-700">
                    <th class="px-4 py-3 text-left text-sm font-semibold">Timestamp</th>
                    <th class="px-4 py-3 text-left text-sm font-semibold">Role</th>
                    <th class="px-4 py-3 text-left text-sm font-semibold">Action</th>
                    <th class="px-4 py-3 text-left text-sm font-semibold">Item</th>
                    <th class="px-4 py-3 text-left text-sm font-semibold">Details</th>
                  </tr>
                </thead>
                <tbody id="logTableBodyDesktop" class="divide-y divide-gray-200">
                  <tr>
                    <td colspan="5" class="px-4 py-6 text-center text-gray-500">Loading activity logs...</td>
                  </tr>
                </tbody>
              </table>
            </div>

            <!-- PRINT AREA -->
            <div id="printArea" class="hidden print:block">
              <div class="print-header">
                <h2>Activity Log Report</h2>
                <p>Generated on: <span id="printDate"></span></p>
              </div>
              <table class="min-w-full">
                <thead>
                  <tr class="bg-blue-500 text-white">
                    <th class="px-4 py-2 border">Timestamp</th>
                    <th class="px-4 py-2 border">Role</th>
                    <th class="px-4 py-2 border">Action</th>
                    <th class="px-4 py-2 border">Item</th>
                    <th class="px-4 py-2 border">Details</th>
                  </tr>
                </thead>
                <tbody id="logTableBodyPrint"></tbody>
              </table>
            </div>

          <!-- Pagination -->
          <div class="pagination" id="pagination"></div>
         
        </div>
      </main>
    </div>
  </div>

  <script>
    let allLogs = [];
    let currentPage = 1;
    const itemsPerPage = 10;

    // Mobile sidebar functionality
    const menuBtn = document.getElementById("menuBtn");
    const mobileSidebar = document.getElementById("mobileSidebar");
    const overlay = document.querySelector(".custom-overlay-gray");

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

    // Get action badge class
    function getActionBadgeClass(action) {
      const classes = {
        'Added': 'bg-green-100 text-green-800 badge-added',
        'Updated': 'bg-yellow-100 text-yellow-800 badge-updated',
        'Deleted': 'bg-red-100 text-red-800 badge-deleted',
        'Stock In': 'bg-teal-100 text-teal-800 badge-stock-in',
        'Stock Out': 'bg-orange-100 text-orange-800 badge-stock-out',
        'Login': 'bg-indigo-100 text-indigo-800 badge-login',
        'Logout': 'bg-gray-100 text-gray-800 badge-logout'
      };
      return classes[action] || 'bg-gray-100 text-gray-800';
    }

    // Fetch and display activity logs
    function fetchActivityLogs() {
      const formData = new FormData();
      formData.append('action', 'get_activity_logs');
      formData.append('date_filter', document.getElementById('dateFilter').value);
      formData.append('action_filter', document.getElementById('actionFilter').value);
      formData.append('role_filter', document.getElementById('roleFilter').value);
      formData.append('search', document.getElementById('searchFilter').value);

      fetch('crud_products.php', {
        method: 'POST',
        body: formData
      })
      .then(response => response.json())
      .then(data => {
        if (data.success) {
          allLogs = data.data;
          displayLogs(allLogs);
        } else {
          console.error('Error fetching logs:', data.message);
        }
      })
      .catch(error => {
        console.error('Error:', error);
      });
    }

    function displayLogs(logs) {
      const cardContainer = document.getElementById('logCardBody');
      const tableBodyDesktop = document.getElementById('logTableBodyDesktop');
      const tableBodyPrint = document.getElementById('logTableBodyPrint');

      if (logs.length === 0) {
        // Mobile cards
        cardContainer.innerHTML = `
          <div class="bg-white rounded-lg shadow p-4 text-gray-500 text-center">
            No activity logs found
          </div>
        `;
        // Desktop table
        tableBodyDesktop.innerHTML = `
          <tr><td colspan="5" class="px-4 py-6 text-center text-gray-500">No activity logs found</td></tr>
        `;
        // Print table
        tableBodyPrint.innerHTML = `
          <tr><td colspan="5" class="px-4 py-6 text-center text-gray-500">No activity logs found</td></tr>
        `;
        // Clear pagination
        document.getElementById('pagination').innerHTML = '';
        return;
      }

      // Calculate pagination
      const totalPages = Math.ceil(logs.length / itemsPerPage);
      const startIndex = (currentPage - 1) * itemsPerPage;
      const endIndex = startIndex + itemsPerPage;
      const paginatedLogs = logs.slice(startIndex, endIndex);

      // --- MOBILE: Card View ---
      cardContainer.innerHTML = paginatedLogs.map(log => {
        const timestamp = new Date(log.timestamp).toLocaleString('en-US');
        const item = (log.action === 'Login' || log.action === 'Logout') ? '-' : (log.product_name || '-');
        const badgeClass = getActionBadgeClass(log.action);

        return `
          <div class="bg-white border border-blue-100 rounded-lg shadow-md hover:shadow-xl hover:bg-gray-50 transform hover:scale-[1.01] transition-all duration-300 ease-out px-3 py-3 mb-2 flex items-center justify-between">
            <!-- Left side: Role -->
            <div class="w-20 text-left ml-2">
              <span class="font-bold text-blue-800 text-sm">${log.role_display || log.role.toUpperCase()}</span>
            </div>

            <!-- Right side: Content -->
            <div class="flex-1 flex flex-col">
              <div class="flex items-center gap-2">
                <span class="inline-flex items-center px-2 py-0.5 rounded-md text-xs font-semibold ${badgeClass}">
                  ${log.action}
                </span>
                <span class="font-semibold text-gray-800">${item}</span>
              </div>
              <div class="text-sm text-gray-600 mt-1">
                ${log.details || '-'}
              </div>
            </div>

            <!-- Timestamp -->
            <div class="ml-3 text-xs text-gray-500 whitespace-nowrap">
              ${timestamp}
            </div>
          </div>
        `;
      }).join('');

      // --- DESKTOP: Table View ---
      tableBodyDesktop.innerHTML = paginatedLogs.map(log => {
        const timestamp = new Date(log.timestamp).toLocaleString('en-US');
        const item = (log.action === 'Login' || log.action === 'Logout') ? '-' : (log.product_name || '-');
        const badgeClass = getActionBadgeClass(log.action);

        return `
          <tr class="hover:bg-gray-50">
            <td class="px-4 py-3 text-sm text-gray-700 whitespace-nowrap">${timestamp}</td>
            <td class="px-4 py-3 text-sm">
              <span class="font-semibold text-blue-800">${log.role_display || log.role.toUpperCase()}</span>
            </td>
            <td class="px-4 py-3">
              <span class="inline-flex items-center px-2.5 py-0.5 rounded-md text-xs font-semibold ${badgeClass}">
                ${log.action}
              </span>
            </td>
            <td class="px-4 py-3 text-sm text-gray-700">${item}</td>
            <td class="px-4 py-3 text-sm text-gray-600">${log.details || '-'}</td>
          </tr>
        `;
      }).join('');

      // --- PRINT: Table View (all logs, no pagination) ---
      tableBodyPrint.innerHTML = logs.map(log => {
        const timestamp = new Date(log.timestamp).toLocaleString('en-US');
        const item = (log.action === 'Login' || log.action === 'Logout') ? '-' : (log.product_name || '-');
        const badgeClass = getActionBadgeClass(log.action);

        return `
          <tr>
            <td class="px-4 py-2 border text-sm">${timestamp}</td>
            <td class="px-4 py-2 border text-sm font-semibold">${log.role_display || log.role.toUpperCase()}</td>
            <td class="px-4 py-2 border">
              <span class="inline-flex items-center px-2 py-0.5 rounded-md text-xs font-semibold ${badgeClass}">
                ${log.action}
              </span>
            </td>
            <td class="px-4 py-2 border text-sm">${item}</td>
            <td class="px-4 py-2 border text-sm text-left">${log.details || '-'}</td>
          </tr>
        `;
      }).join('');

      // Render pagination
      renderPagination(totalPages);
    }

    function renderPagination(totalPages) {
      const paginationDiv = document.getElementById('pagination');
      
      if (totalPages <= 1) {
        paginationDiv.innerHTML = '';
        return;
      }
      
      let paginationHTML = `
        <button onclick="changeLogPage(${currentPage - 1})" ${currentPage === 1 ? 'disabled' : ''}>
          ‹ PREV
        </button>
      `;
      
      // Always show first page
      paginationHTML += `<button onclick="changeLogPage(1)" class="${currentPage === 1 ? 'active' : ''}"">1</button>`;
      
      if (totalPages <= 7) {
        // Show all pages if 7 or fewer
        for (let i = 2; i <= totalPages; i++) {
          paginationHTML += `<button onclick="changeLogPage(${i})" class="${currentPage === i ? 'active' : ''}">${i}</button>`;
        }
      } else {
        // Show ellipsis logic
        if (currentPage > 3) {
          paginationHTML += '<span class="ellipsis">...</span>';
        }
        
        let startPage = Math.max(2, currentPage - 1);
        let endPage = Math.min(totalPages - 1, currentPage + 1);
        
        if (currentPage <= 3) {
          endPage = 5;
        }
        if (currentPage >= totalPages - 2) {
          startPage = totalPages - 4;
        }
        
        for (let i = startPage; i <= endPage; i++) {
          paginationHTML += `<button onclick="changeLogPage(${i})" class="${currentPage === i ? 'active' : ''}">${i}</button>`;
        }
        
        if (currentPage < totalPages - 2) {
          paginationHTML += '<span class="ellipsis">...</span>';
        }
        
        paginationHTML += `<button onclick="changeLogPage(${totalPages})" class="${currentPage === totalPages ? 'active' : ''}">${totalPages}</button>`;
      }
      
      paginationHTML += `
        <button onclick="changeLogPage(${currentPage + 1})" ${currentPage === totalPages ? 'disabled' : ''}>
          NEXT ›
        </button>
      `;
      
      paginationDiv.innerHTML = paginationHTML;
    }

    function changeLogPage(page) {
      const totalPages = Math.ceil(allLogs.length / itemsPerPage);
      if (page < 1 || page > totalPages) return;
      
      currentPage = page;
      displayLogs(allLogs);
      
      // Scroll to top of table
      document.getElementById('productList').scrollIntoView({ behavior: 'smooth', block: 'start' });
    }

      // --- DESKTOP: Table View ---
    // Filter event listeners
    document.getElementById('dateFilter').addEventListener('change', fetchActivityLogs);
    document.getElementById('actionFilter').addEventListener('change', fetchActivityLogs);
    document.getElementById('roleFilter').addEventListener('change', fetchActivityLogs);
    document.getElementById('searchFilter').addEventListener('input', fetchActivityLogs);

    // Print functionality
    document.getElementById('printLogsBtn').addEventListener('click', () => {
      const printDateElement = document.getElementById('printDate');
      if (printDateElement) {
        const now = new Date();
        printDateElement.textContent = now.toLocaleString('en-US', {
          year: 'numeric',
          month: 'long',
          day: 'numeric',
          hour: '2-digit',
          minute: '2-digit'
        });
      }
      window.print();
    });

    // Initial load
    fetchActivityLogs();
    
    // Notification dropdown functionality
    const notificationBtn = document.getElementById('notificationBtn');
    const notificationDropdown = document.getElementById('notificationDropdown');
    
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

    // User menu dropdown functionality
    const userMenuBtn = document.getElementById('userMenuBtn');
    const userDropdown = document.getElementById('userDropdown');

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

    document.addEventListener('click', function(e) {
      if (userMenuBtn && userDropdown && !userMenuBtn.contains(e.target) && !userDropdown.contains(e.target)) {
        userDropdown.classList.add('hidden');
      }
      
      if (notificationBtn && notificationDropdown && !notificationBtn.contains(e.target) && !notificationDropdown.contains(e.target)) {
        notificationDropdown.classList.add('hidden');
      }
    });

    // Logout confirmation modal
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

    // Confirm logout button submits form
    const confirmLogoutBtn = document.getElementById('confirmLogoutBtn');
    if (confirmLogoutBtn) {
      confirmLogoutBtn.addEventListener('click', () => {
        document.querySelector('form[action="logout.php"]').submit();
      });
    }
  </script>
</body>
</html>