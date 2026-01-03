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
  <title>Inventory | Inventory Management System</title>
  <link rel="stylesheet" href="styles/output.css">
  <!-- HTML5 QR Code Scanner CDN -->
  <script src="js/html5-qrcode.min.js" type="text/javascript"></script>
  <!-- Chart.js CDN -->
  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
  <style>
    /* Table Row Hover Effect */
    #productTableBody tr {
      transition: background-color 0.2s ease, transform 0.1s ease;
    }
    #productTableBody tr:hover {
      background-color: bg-blue-50;
    }

    #productTableBody td {
      padding: 12px 16px;
      vertical-align: middle;
    }

    /* Product image in table */
    .table-image {
      width: 45px;
      height: 45px;
      border-radius: 6px;
      object-fit: cover;
    }
    table th {
      white-space: nowrap;
    }
    /* Modal animations */
    #productModal,
    #barcodeModal {
        opacity: 0;
        visibility: hidden;
        transition: opacity 0.3s ease, visibility 0.3s ease;
    }

    #productModal.show,
    #barcodeModal.show {
        opacity: 1;
        visibility: visible;
    }

    /* Modal content scaling animation */
    #productModal > div,
    #barcodeModal > div {
        transform: scale(0.9);
        transition: transform 0.3s ease;
    }

    #productModal.show > div,
    #barcodeModal.show > div {
        transform: scale(1);
    }

    /* Override the hidden class*/
    #productModal:not(.hidden),
    #barcodeModal:not(.hidden) {
        display: flex;
    }
    /* Smooth highlight animation */
    @keyframes smoothHighlight {
      0% { background-color: transparent; }
      50% { background-color: var(--highlight-color); }
      100% { background-color: var(--highlight-color); }
    }

    /* Classes with color variables */
    .highlight-low-stock {
      --highlight-color: #fffddc; /* yellow-100 */
      animation: smoothHighlight 1.5s ease-in-out;
    }

    .highlight-out-of-stock {
      --highlight-color: #efefef; /* gray-200 */
      animation: smoothHighlight 1.5s ease-in-out;
    }

    .highlight-nearly-expired {
      --highlight-color: #fff1ea; /* orange-200 */
      animation: smoothHighlight 1.5s ease-in-out;
    }

    .highlight-expired {
      --highlight-color: #ffe4e4; /* red-200 */
      animation: smoothHighlight 1.5s ease-in-out;
    }

    /* Hardware scanner indicator */
    @keyframes scan-pulse {
      0%, 100% { box-shadow: 0 0 0 0 rgba(34, 197, 94, 0.4); }
      50% { box-shadow: 0 0 0 8px rgba(34, 197, 94, 0); }
    }

    input[data-barcode-input].ring-green-500 {
      animation: scan-pulse 1s ease-in-out;
    }

      /* Upload options dropdown */
  .upload-options {
    position: absolute;
    top: 100%;
    left: 0;
    right: 0;
    background: white;
    border: 1px solid #e5e7eb;
    border-top: none;
    border-radius: 0 0 0.375rem 0.375rem;
    box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
    z-index: 10;
    display: none;
  }

  .upload-options.show {
    display: block;
  }

  .upload-option {
    padding: 0.75rem 1rem;
    cursor: pointer;
    transition: background-color 0.2s;
    display: flex;
    align-items: center;
    gap: 0.5rem;
  }

  .upload-option:hover {
    background-color: #f3f4f6;
  }

  .upload-option svg {
    width: 1.25rem;
    height: 1.25rem;
  }

  /* Camera video styling */
  #cameraVideo {
    width: 100%;
    height: 100%;
    object-fit: cover;
    border-radius: 8px;
  }

  #cameraContainer {
    position: relative;
    width: 100%;
    height: 300px;
    background: #000;
    border-radius: 8px;
    overflow: hidden;
  }

  .camera-placeholder {
    position: absolute;
    top: 50%;
    left: 50%;
    transform: translate(-50%, -50%);
    text-align: center;
    color: #9ca3af;
  }

  /* Expiry date container */
  .expiry-container {
    position: relative;
  }

  .expiry-none-option {
    display: none;
    align-items: center;
    gap: 0.5rem;
    margin-top: 0.5rem;
  }

  .expiry-none-option input[type="checkbox"] {
    width: 1rem;
    height: 1rem;
    cursor: pointer;
  }

  .expiry-none-option label {
    font-size: 0.75rem;
    color: #6b7280;
    cursor: pointer;
    user-select: none;
  }

  </style>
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
        <h1 class="text-xl font-semibold text-gray-800">Inventory</h1>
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

    <main class="flex-1 p-5 bg-gray-50">
      <div class="flex flex-row flex-wrap items-center justify-between mb-4">
        <!-- Left section -->
        <div class="flex items-center mb-3 md:mb-0">
          <h2 class="text-lg font-semibold text-gray-700">Manage Inventory</h2>
        </div>

        <!-- Right section -->
        <div class="flex items-center justify-end space-x-3">
          <!-- Add Product Button (Admin only) -->
          <?php if ($role === 'admin'): ?>
            <button id="addProductBtn"
              class="flex items-center text-sm font-semibold bg-blue-500 text-white px-3 py-1.5 rounded-md hover:bg-blue-600 transition shadow-md">
              <svg xmlns="http://www.w3.org/2000/svg" 
                  class="w-4 h-4 mr-2" 
                  fill="none" 
                  viewBox="0 0 24 24" 
                  stroke="white" 
                  stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
              </svg>
              Add Product
            </button>
          <?php endif; ?>

          <!-- Scan Barcode Button -->
          <button id="scanBarcodeBtn" 
            class="bg-white text-white px-2 py-1.5 border border-gray-300 hover:bg-gray-200 rounded-md cursor-pointer transition-colors shadow-md">
            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="black" class="bi bi-upc-scan" viewBox="0 0 16 16">
              <path d="M1.5 1a.5.5 0 0 0-.5.5v3a.5.5 0 0 1-1 0v-3A1.5 1.5 0 0 1 1.5 0h3a.5.5 0 0 1 0 1zM11 .5a.5.5 0 0 1 .5-.5h3A1.5 1.5 0 0 1 16 1.5v3a.5.5 0 0 1-1 0v-3a.5.5 0 0 0-.5-.5h-3a.5.5 0 0 1-.5-.5M.5 11a.5.5 0 0 1 .5.5v3a.5.5 0 0 0 .5.5h3a.5.5 0 0 1 0 1h-3A1.5 1.5 0 0 1 0 14.5v-3a.5.5 0 0 1 .5-.5m15 0a.5.5 0 0 1 .5.5v3a1.5 1.5 0 0 1-1.5 1.5h-3a.5.5 0 0 1 0-1h3a.5.5 0 0 0 .5-.5v-3a.5.5 0 0 1 .5-.5M3 4.5a.5.5 0 0 1 1 0v7a.5.5 0 0 1-1 0zm2 0a.5.5 0 0 1 1 0v7a.5.5 0 0 1-1 0zm2 0a.5.5 0 0 1 1 0v7a.5.5 0 0 1-1 0zm2 0a.5.5 0 0 1 .5-.5h1a.5.5 0 0 1 .5.5v7a.5.5 0 0 1-.5.5h-1a.5.5 0 0 1-.5-.5zm3 0a.5.5 0 0 1 1 0v7a.5.5 0 0 1-1 0z"/>
            </svg>
          </button>
        </div>
      </div>

        <div class="bg-white p-4 border border-gray-200 rounded-lg shadow-sm mb-3">
          <div class="grid grid-cols-1 md:grid-cols-4 gap-3">
            <!-- Search Box -->
            <div>
              <label class="block text-xs font-medium text-gray-700 mb-1">Search</label>
              <div class="relative">
                <input 
                  type="text" 
                  id="searchFilter" 
                  placeholder="Search name or barcode..."
                  class="w-full h-8 bg-gray-100 rounded-md border border-gray-200 pl-8 pr-2 text-[13px] shadow-sm focus:border-blue-500 focus:ring-blue-500 outline-none"
                />
                <div class="absolute inset-y-0 left-0 pl-2 flex items-center pointer-events-none">
                  <!-- Optional: Add search icon -->
                  <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-4.35-4.35m0 0A7.5 7.5 0 104.5 4.5a7.5 7.5 0 0012.15 12.15z" />
                  </svg>
                </div>
              </div>
            </div>

            <!-- Status Filter -->
            <div>
              <label class="block text-xs font-medium text-gray-700 mb-1">Status</label>
              <select id="statusFilter" class="w-full h-8 border rounded-md px-2 text-[13px] border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                <option value="">All Status</option>
                <option value="in-stock">In Stock</option>
                <option value="low-stock">Low Stock</option>
                <option value="out-of-stock">Out of Stock</option>
                <option value="expired">Expired</option>
                <option value="nearly-expired">Expiring</option>
              </select>
            </div>

            <!-- Location Filter -->
            <div>
              <label class="block text-xs font-medium text-gray-700 mb-1">Location</label>
              <select id="locFilter" class="w-full h-8 border rounded-md px-2 text-[13px] border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                <option value="">All Location</option>
                <option value="A">Storage A</option>
                <option value="B">Storage B</option>
                <option value="C">Storage C</option>
                <option value="D">Storage D</option>
              </select>
            </div>

            <!-- More Filter -->
            <div>
              <label class="block text-xs font-medium text-gray-700 mb-1">More Filter</label>
              <select id="roleFilter" class="w-full h-8 border rounded-md px-2 text-[13px] border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                <option value=""disabled selected hidden>Filter by</option>
                <option value="">Recently Added</option>
                <option value="sortName">Name (A-Z)</option>
                <option value="highStock">High-Low stocks</option>
                <option value="LowStock">Low-High stocks</option>
              </select>
            </div>
          </div>
        </div>

      <!-- Product Table Container -->
      <div class="bg-white overflow-hidden rounded-lg p-4 border border-gray-300">
        <!-- Header Bar -->
        <div class=" text-white flex items-center justify-between mb-4">
          <h2 id="productList" class="font-semibold text-base text-gray-800">Product List</h2>
          <div class="flex space-x-2">
            <button id="printBarcodesBtn"
              class="flex items-center bg-green-500 text-white px-3 py-1.5 rounded text-sm hover:bg-green-600 disabled:bg-gray-300 disabled:cursor-not-allowed"
              disabled>
              <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linejoin="round" d="M8 17H5a1 1 0 01-1-1v-5a2 2 0 012-2h12a2 2 0 012 2v5a1 1 0 01-1 1h-3M8 4h8v5H8V4zm0 11h8v4H8v-4z"/>
                <circle cx="7" cy="12" r="1" fill="#FFFFFF"/>
              </svg>
              Print Barcode
            </button>

            <button id="editSelectedBtn"
              class="flex items-center bg-blue-500 text-white px-3 py-1.5 rounded text-sm hover:bg-blue-600 disabled:bg-gray-300 disabled:cursor-not-allowed"
              disabled>
              <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M15.232 5.232l3.536 3.536M9 11l6.232-6.232a2.121 2.121 0 1 1 3 3L12 14H9v-3zM3 21h18"/>
              </svg>
              Edit
            </button>
            
            <?php if ($_SESSION['role'] === 'admin'): ?>
            <button id="archiveSelectedBtn"
              class="flex items-center gap-1 bg-red-500 text-white px-3 py-1.5 rounded text-sm hover:bg-red-600 disabled:bg-gray-300 disabled:cursor-not-allowed"
              disabled>
              <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="currentColor" class="bi bi-trash3" viewBox="0 0 16 16">
                <path d="M6.5 1h3a.5.5 0 0 1 .5.5v1H6v-1a.5.5 0 0 1 .5-.5M11 2.5v-1A1.5 1.5 0 0 0 9.5 0h-3A1.5 1.5 0 0 0 5 1.5v1H1.5a.5.5 0 0 0 0 1h.538l.853 10.66A2 2 0 0 0 4.885 16h6.23a2 2 0 0 0 1.994-1.84l.853-10.66h.538a.5.5 0 0 0 0-1zm1.958 1-.846 10.58a1 1 0 0 1-.997.92h-6.23a1 1 0 0 1-.997-.92L3.042 3.5zm-7.487 1a.5.5 0 0 1 .528.47l.5 8.5a.5.5 0 0 1-.998.06L5 5.03a.5.5 0 0 1 .47-.53Zm5.058 0a.5.5 0 0 1 .47.53l-.5 8.5a.5.5 0 1 1-.998-.06l.5-8.5a.5.5 0 0 1 .528-.47M8 4.5a.5.5 0 0 1 .5.5v8.5a.5.5 0 0 1-1 0V5a.5.5 0 0 1 .5-.5"/>
              </svg>
              Dispose
            </button>
            <?php endif; ?>
          </div>
        </div>

        <!-- Table -->
        <div class="overflow-x-auto rounded-lg border border-gray-300">
          <table class="min-w-full text-sm border-collapse">
            <thead>
              <tr class="bg-blue-50 text-gray-600 border-b">
                <th class="py-3 px-4 text-left w-10"><input type="checkbox" id="selectAll" class="rounded"></th>
                <th class="py-3 px-4 text-left w-24">Image</th>
                <th class="py-3 px-4 text-left">Barcode</th>
                <th class="py-3 px-4 text-left">Product Name</th>
                <th class="py-3 px-4 text-left">Category</th>
                <th class="py-3 px-4 text-left">Product Type</th>
                <th class="py-3 px-4 text-center w-16">Stock</th>
                <th class="py-3 px-4 text-left">Location</th>
                <th class="py-3 px-4 text-center">Status</th>
                <th class="py-3 px-4 text-left">Batch</th>
                <th class="py-3 px-4 text-left">Expiry Date</th>
              </tr>
            </thead>
            <tbody id="productTableBody" class="divide-y divide-gray-100 bg-white">
              <!-- Product rows dynamically injected here -->
            </tbody>
          </table>
          </div>
          <!-- Pagination -->
          <div class="pagination" id="pagination"></div>
        </div>

      <!-- Add/Edit Product Modal -->
      <div id="productModal" class="fixed inset-0 custom-overlay-gray flex items-center justify-center z-50 hidden">
        <div class="bg-white border border-gray-200 rounded-xl p-6 w-full max-w-md shadow-lg">
          <h2 id="modalTitle" class="text-lg font-bold text-gray-900 mb-4">ADD NEW PRODUCT</h2>

          <form id="productForm" enctype="multipart/form-data">
            <input type="hidden" id="productId" name="id">

           <!-- Top row: image | name & barcode -->
          <div class="grid grid-cols-2 gap-4 items-start mb-4">
            <!-- Image id-->
            <input type="hidden" id="capturedImageData" name="captured_image">
            <!-- Image -->
            <div class="flex flex-col">
              <div class="bg-gray-200 w-32 h-32 mb-2 flex items-center justify-center rounded overflow-hidden">
                <img id="imagePreview" src="" alt="Product Image" class="hidden w-full h-full object-cover">
                <span id="imagePlaceholder" class="text-gray-400 text-xs text-center px-1">Product Image</span>
              </div>
              
              <!-- Upload Button with Dropdown -->
              <div class="relative">
                <button type="button" id="uploadBtn" 
                  class="text-xs bg-white text-gray-800 px-3 py-1 rounded border border-gray-300 hover:bg-gray-200">
                  Upload Photo
                </button>
                <div id="uploadOptions" class="upload-options">
                  <div class="upload-option" id="chooseFileOption">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12" />
                    </svg>
                    <span>Choose File</span>
                  </div>
                  <div class="upload-option" id="takePhotoOption">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z" />
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z" />
                    </svg>
                    <span>Take Photo</span>
                  </div>
                </div>
                <input type="file" id="productImage" name="product_image" accept="image/*" class="hidden" />
              </div>
            </div>

            <!-- Name & Barcode -->
            <div class="flex flex-col space-y-3">
              <!-- Product Name -->
              <div>
                <label class="block text-xs font-medium text-gray-800 mb-1">Product Name</label>
                <input type="text" id="productName" name="product_name" placeholder="Product Name"
                      class="w-full text-sm bg-gray-100 border border-gray-200 px-3 py-2 rounded focus:outline-none" required>
              </div>
              
              <!-- Barcode -->
              <div>
                <label class="block text-xs font-medium text-gray-800 mb-1">Barcode</label>
              <input type="text" id="barcode" name="barcode" placeholder="Barcode"
                  data-barcode-input="true"
                class="w-full text-sm bg-gray-100 border border-gray-200 px-3 py-2 rounded mb-2 focus:outline-none">
                <button type="button" id="generateBarcodeBtn"
                        class="text-xs bg-blue-100 text-gray-800 px-3 py-1 rounded border border-blue-200 hover:bg-blue-200">
                  Generate Barcode
                </button>
              </div>
            </div>
          </div>

            <!-- Lower grid: two columns -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
              <!-- Category -->
              <div>
                <label class="block text-xs font-medium text-gray-800 mb-1">Category</label>
                <select id="category" name="category"
                        class="w-full text-sm bg-gray-100 border border-gray-200 px-3 py-2 rounded focus:outline-none" required>
                  <option value="" disabled selected hidden>Select Category</option>
                  <option value="Medicine">Medicine</option>
                  <option value="Supplies">Medical Supplies</option>
                  <option value="Equipment">Equipment</option>
                </select>
              </div>

              <!-- Product Type -->
              <div>
                <label class="block text-xs font-medium text-gray-800 mb-1">Product Type</label>
                <select id="productType" name="product_type"
                        class="w-full text-sm bg-gray-100 border border-gray-200 px-3 py-2 rounded focus:outline-none" required>
                  <option value="" disabled selected hidden>Product Type</option>
                </select>
              </div>

              <!-- Quantity -->
              <div>
                <label class="block text-xs font-medium text-gray-800 mb-1">Quantity</label>
                <input type="number" id="quantity" name="quantity" min="0" placeholder="Quantity"
                      class="w-full text-sm bg-gray-100 border border-gray-200 px-3 py-2 rounded focus:outline-none" required>
              </div>

              <!-- Location -->
              <div>
                <label class="block text-xs font-medium text-gray-800 mb-1">Location</label>
                <select id="storageLocation" name="storage_location"
                        class="w-full text-sm bg-gray-100 border border-gray-200 px-3 py-2 rounded focus:outline-none" required>
                  <option value="" disabled selected hidden>Select Location</option>
                  <option value="A">Storage A</option>
                  <option value="B">Storage B</option>
                  <option value="C">Storage C</option>
                  <option value="D">Storage D</option>
                </select>
              </div>

              <!-- Status -->
              <div>
                <label class="block text-xs font-medium text-gray-800 mb-1">Status</label>
                <select id="status" name="status"
                        class="w-full text-sm bg-gray-100 border border-gray-200 px-3 py-2 rounded focus:outline-none">
                  <option value="" disabled selected hidden>Status</option>
                  <option value="in-stock">In Stock</option>
                  <option value="low-stock">Low Stock</option>
                  <option value="out-of-stock">Out of Stock</option>
                  <option value="nearly-expired">Expiring</option>
                  <option value="expired">Expired</option>
                </select>
              </div>

              <!-- Expiration Date -->
              <div class="expiry-container">
                <label class="block text-xs font-medium text-gray-800 mb-1">Expiration Date</label>
                <input type="date" id="expirationDate" name="expiration_date"
                      class="w-full text-sm bg-gray-100 border border-gray-200 px-3 py-2 rounded focus:outline-none">
                <div class="expiry-none-option">
                  <input type="checkbox" id="noExpiryCheckbox" class="w-10">
                  <label for="noExpiryCheckbox">No Expiry Date</label>
                </div>
              </div>

            </div>

            <!-- Buttons (Cancel left, Save right) -->
            <div class="flex items-center justify-between mt-6">
              <button type="button" id="cancelBtn"
                      class="bg-white text-gray-800 text-sm px-3 py-2 border border-gray-300 rounded font-semibold hover:bg-gray-200">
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
            <button type="button" id="barcodeInput" class="bg-blue-500 text-white px-6 py-2 rounded font-bold hover:bg-blue-600">Start Scan</button>
          </div>
        </div>
      </div>

      <!-- Camera Modal -->
      <div id="openCameraModal" class="fixed inset-0 custom-overlay-gray flex items-center justify-center z-[60] hidden">
        <div class="bg-white rounded-xl p-8 w-full max-w-md shadow-lg">
          <h2 class="text-center text-2xl font-bold text-gray-800 mb-6">Take Photo</h2>
          
          <div id="cameraContainer" class="mb-4">
            <video id="cameraVideo" autoplay playsinline></video>
            <canvas id="cameraCanvas" style="display: none;"></canvas>
            <div id="cameraPlaceholder" class="camera-placeholder">
              <svg class="w-16 h-16 mx-auto mb-2 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z" />
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z" />
              </svg>
              <p class="text-gray-500">Camera will appear here</p>
            </div>
          </div>
          
          <div class="flex justify-between">
            <button type="button" id="closeCamera" 
              class="bg-gray-300 text-gray-700 px-6 py-2 rounded font-bold hover:bg-gray-400">
              Close
            </button>
            <button type="button" id="captureBtn" 
              class="bg-blue-500 text-white px-6 py-2 rounded font-bold hover:bg-blue-600">
              Capture
            </button>
          </div>
        </div>
      </div>

      <!-- Feedback Modal -->
      <div class="feedback-overlay" id="feedbackModal">
          <div class="feedback-container">
              <div class="feedback-icon" id="feedbackIcon"></div>
              <div class="feedback-title" id="feedbackTitle"></div>
              <div class="feedback-message" id="feedbackMessage"></div>
              <div class="feedback-buttons justify-between" id="feedbackButtons"></div>
          </div>
      </div>

  <script src="js/barcode-scanner.js"></script>
  <script>
    const userRole = '<?php echo $role; ?>';
    let isEditing = false;
    let editingId = null;
    let currentPage = 1;
    let itemsPerPage = 7;
    let allProducts = [];

    // DOM elements
    const addBtn = document.getElementById('addProductBtn');
    const modal = document.getElementById('productModal');
    const modalTitle = document.getElementById('modalTitle');
    const cancelBtn = document.getElementById('cancelBtn');
    const productForm = document.getElementById('productForm');
    const scanBtn = document.getElementById('scanBarcodeBtn');
    const barcodeModal = document.getElementById('barcodeModal');
    const closeBarcodeBtn = document.getElementById('closeBarcodeBtn');
    const searchInput = document.getElementById('searchFilter');
    const statusFilter = document.getElementById('statusFilter');
    const locationFilter = document.getElementById('locFilter');
    const sortFilter = document.getElementById('roleFilter');
    const productTableBody = document.getElementById('productTableBody');
    const selectAllCheckbox = document.getElementById('selectAll');
    const editBtn = document.getElementById('editSelectedBtn');
    const archiveBtn = document.getElementById('archiveSelectedBtn');
    const categorySelect = document.getElementById('category');
    const productTypeSelect = document.getElementById('productType');
    const userDropdown = document.getElementById('userDropdown');
    const userMenuBtn = document.getElementById('userMenuBtn');

    // Mobile sidebar functionality
    const menuBtn = document.getElementById("menuBtn");
    const closeBtn = document.getElementById("closeBtn");
    const mobileSidebar = document.getElementById("mobileSidebar");
    const overlay = document.querySelector(".custom-overlay-gray");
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

    const archiveSVG = `
        <svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" class="icon-archive">
            <path d="M10 12V17"/>
            <path d="M14 12V17"/>
            <path d="M4 7H20"/>
            <path d="M6 10V18C6 19.6569 7.34315 21 9 21H15C16.6569 21 18 19.6569 18 18V10"/>
            <path d="M9 5C9 3.89543 9.89543 3 11 3H13C14.1046 3 15 3.89543 15 5V7H9V5Z"/>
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

    function showProductAdded() {
        showFeedbackModal({
            icon: successSVG,
            title: 'Product Added',
            message: 'The product has been added to your inventory.',
            buttons: [
                {
                    text: 'OK',
                    className: 'feedback-btn-primary',
                    onClick: hideFeedbackModal
                }
            ]
        });
    }

    function showProductUpdated() {
        showFeedbackModal({
            icon: successSVG,
            title: 'Product Updated',
            message: 'The product has been updated successfully!',
            buttons: [
                {
                    text: 'OK',
                    className: 'feedback-btn-primary',
                    onClick: hideFeedbackModal
                }
            ]
        });
    }

    function showArchiveConfirmCustom(count, onConfirm) {
        showFeedbackModal({
            icon: archiveSVG,
            title: 'Dispose',
            message: `Are you sure you want to dispose ${count} product(s)?`,
            buttons: [
                {
                    text: 'CANCEL',
                    className: 'feedback-btn-secondary',
                    onClick: hideFeedbackModal
                },
                {
                    text: 'YES',
                    className: 'feedback-btn-primary',
                    onClick: () => {
                        hideFeedbackModal();
                        onConfirm();
                    }
                }
            ]
        });
    }

    function showArchiveSuccessCustom(count) {
        showFeedbackModal({
            icon: archiveSVG,
            title: 'Disposed',
            message: `${count} product(s) disposed successfully.`,
            buttons: [
                {
                    text: 'OK',
                    className: 'feedback-btn-primary',
                    onClick: () => {
                        hideFeedbackModal();
                        loadProducts();
                        clearSelections();
                    }
                }
            ]
        });
    }

    // Close modal when clicking outside
    feedbackModal.addEventListener('click', (e) => {
        if (e.target === feedbackModal) {
            hideFeedbackModal();
        }
    });

    // Camera functionality variables
    let cameraStream = null;
    const cameraVideo = document.getElementById('cameraVideo');
    const cameraCanvas = document.getElementById('cameraCanvas');
    const cameraPlaceholder = document.getElementById('cameraPlaceholder');
    const openCameraModal = document.getElementById('openCameraModal');
    const closeCamera = document.getElementById('closeCamera');
    const captureBtn = document.getElementById('captureBtn');
    const uploadBtn = document.getElementById('uploadBtn');
    const uploadOptions = document.getElementById('uploadOptions');
    const chooseFileOption = document.getElementById('chooseFileOption');
    const takePhotoOption = document.getElementById('takePhotoOption');
    const capturedImageData = document.getElementById('capturedImageData');
    const noExpiryCheckbox = document.getElementById('noExpiryCheckbox');

    // Toggle upload options dropdown
    uploadBtn.addEventListener('click', (e) => {
      e.stopPropagation();
      uploadOptions.classList.toggle('show');
    });

    // Close dropdown when clicking outside
    document.addEventListener('click', (e) => {
      if (!uploadBtn.contains(e.target) && !uploadOptions.contains(e.target)) {
        uploadOptions.classList.remove('show');
      }
    });

    // Choose file option
    chooseFileOption.addEventListener('click', () => {
      uploadOptions.classList.remove('show');
      document.getElementById('productImage').click();
    });

    // Take photo option
    takePhotoOption.addEventListener('click', () => {
      uploadOptions.classList.remove('show');
      openCameraModalFunc();
    });

    // Open camera modal
    function openCameraModalFunc() {
      openCameraModal.classList.remove('hidden');
      setTimeout(() => {
        openCameraModal.classList.add('show');
        startCamera();
      }, 10);
    }

    // Close camera modal
    closeCamera.addEventListener('click', () => {
      closeCameraModal();
    });

    function closeCameraModal() {
      openCameraModal.classList.remove('show');
      setTimeout(() => {
        openCameraModal.classList.add('hidden');
        stopCamera();
      }, 300);
    }

    // Start camera
    async function startCamera() {
      try {
        cameraStream = await navigator.mediaDevices.getUserMedia({ 
          video: { facingMode: 'environment' } 
        });
        cameraVideo.srcObject = cameraStream;
        cameraPlaceholder.style.display = 'none';
        cameraVideo.style.display = 'block';
      } catch (error) {
        console.error('Error accessing camera:', error);
        alert('Failed to access camera. Please check camera permissions.');
      }
    }

    // Stop camera
    function stopCamera() {
      if (cameraStream) {
        cameraStream.getTracks().forEach(track => track.stop());
        cameraStream = null;
        cameraVideo.style.display = 'none';
        cameraPlaceholder.style.display = 'block';
      }
    }

    // Capture photo
    captureBtn.addEventListener('click', () => {
      if (!cameraStream) {
        alert('Camera is not active');
        return;
      }

      cameraCanvas.width = cameraVideo.videoWidth;
      cameraCanvas.height = cameraVideo.videoHeight;

      const context = cameraCanvas.getContext('2d');
      context.drawImage(cameraVideo, 0, 0, cameraCanvas.width, cameraCanvas.height);

      const imageDataUrl = cameraCanvas.toDataURL('image/jpeg', 0.9);

      imagePreview.src = imageDataUrl;
      imagePreview.classList.remove('hidden');
      document.getElementById('imagePlaceholder').style.display = 'none';

      capturedImageData.value = imageDataUrl;
      document.getElementById('productImage').value = '';

      closeCameraModal();
    });

    // Close camera modal when clicking outside
    openCameraModal.addEventListener('click', (e) => {
      if (e.target === openCameraModal) {
        closeCameraModal();
      }
    });

    // Category change handler - show/hide expiry options
    categorySelect.addEventListener('change', function() {
      const selectedCategory = this.value;
      const expiryContainer = document.querySelector('.expiry-none-option');
      
      if (selectedCategory === 'Supplies' || selectedCategory === 'Equipment') {
        expiryContainer.style.display = 'flex';
      } else {
        expiryContainer.style.display = 'none';
        noExpiryCheckbox.checked = false;
        expirationDate.disabled = false;
      }
    });

    // No expiry checkbox handler
    noExpiryCheckbox.addEventListener('change', function() {
      if (this.checked) {
        expirationDate.value = '';
        expirationDate.disabled = true;
      } else {
        expirationDate.disabled = false;
      }
    });

    const productTypesByCategory = {
    'Medicine': [
    'Prescription Drugs',
    'Pharmaceutical Drugs',
    'Over-the-Counter Drugs',
    'Vaccines',
    'Vitamins & Supplements'
    ],
    'Supplies': [
    'Bandages & Dressings',
    'Antiseptics & Disinfectants',
    'Syringes & Needles',
    'Gloves & Masks',
    'IV Sets & Tubes'
     ],
    'Equipment': [
    'Diagnostic Equipment',
    'Surgical Instruments',
    'Durable Equipment',
    'Monitoring Devices'
    ]
  }; 

    // Dynamic Product Type filtering based on Category
    categorySelect.addEventListener('change', function() {
      const selectedCategory = this.value;
  
      // Clear current options
      productTypeSelect.innerHTML = '<option value="" disabled selected hidden>Product Type</option>';
  
      // Add options based on selected category
      if (selectedCategory && productTypesByCategory[selectedCategory]) {
        productTypesByCategory[selectedCategory].forEach(type => {
          const option = document.createElement('option');
          option.value = type;
          option.textContent = type;
          productTypeSelect.appendChild(option);
        });
      }
    });

    // Load products on page load
    document.addEventListener('DOMContentLoaded', function() {
      loadProducts();
    });

    // Add product modal (Admin only)
    if (addBtn) {
      addBtn.onclick = (e) => {
        e.stopPropagation();
        openModal('add');
      };
    }
    
    cancelBtn.onclick = (e) => {
      e.stopPropagation();
      closeModal();
    };

    // Initialize hardware barcode scanner
    let hardwareScanner = null;

    // Wait for DOM to be fully loaded
    document.addEventListener('DOMContentLoaded', function() {
      // Initialize hardware barcode scanner
      hardwareScanner = new BarcodeScanner((barcode) => {
        console.log('Hardware scanner detected:', barcode);
        
        try {
          // Check if we're in the add/edit modal
          const productModal = document.getElementById('productModal');
          if (!productModal) return;
          
          const isModalOpen = productModal.classList.contains('show');
          
          if (isModalOpen) {
            // Fill barcode field in modal
            const barcodeInput = document.getElementById('barcode');
            if (barcodeInput) {
              barcodeInput.value = barcode;
              barcodeInput.classList.add('ring-2', 'ring-green-500');
              setTimeout(() => {
                barcodeInput.classList.remove('ring-2', 'ring-green-500');
              }, 1000);
            }
          } else {
            // Search for product in inventory
            const searchField = document.getElementById('searchFilter');
            if (searchField && typeof loadProducts === 'function') {
              searchField.value = barcode;
              loadProducts();
              searchField.classList.add('ring-2', 'ring-blue-500');
              setTimeout(() => {
                searchField.classList.remove('ring-2', 'ring-blue-500');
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

      // Disable scanner when camera/barcode modal is open
      const cameraModalElement = document.getElementById('openCameraModal');
      const scannerModalElement = document.getElementById('barcodeModal');

      if (cameraModalElement) {
        const cameraObserver = new MutationObserver(() => {
          try {
            const isOpen = !cameraModalElement.classList.contains('hidden');
            if (hardwareScanner) {
              isOpen ? hardwareScanner.disable() : hardwareScanner.enable();
            }
          } catch (error) {
            console.error('Camera observer error:', error);
          }
        });
        cameraObserver.observe(cameraModalElement, { attributes: true, attributeFilter: ['class'] });
      }

      if (scannerModalElement) {
        const scannerObserver = new MutationObserver(() => {
          try {
            const isOpen = scannerModalElement.classList.contains('show');
            if (hardwareScanner) {
              isOpen ? hardwareScanner.disable() : hardwareScanner.enable();
            }
          } catch (error) {
            console.error('Scanner observer error:', error);
          }
        });
        scannerObserver.observe(scannerModalElement, { attributes: true, attributeFilter: ['class'] });
      }
    });


    // Initialize scanner variable outside
    let scanner = null;

    // When clicking "Start Scan" button
    scanBtn.onclick = (e) => {
      e.stopPropagation();
      e.preventDefault();
      barcodeModal.classList.remove('hidden');
      // Force reflow to ensure transition works
      barcodeModal.offsetHeight;
      barcodeModal.classList.add('show');
      setTimeout(() => {
        startScanner();
      }, 50);
    };

    // When closing the barcode modal
    closeBarcodeBtn.onclick = (e) => {
      e.stopPropagation();
      barcodeModal.classList.remove('show');
      
      setTimeout(() => {
        barcodeModal.classList.add('hidden');
        stopAndClearScanner();
      }, 300);
    };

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
            // Use animated close
            barcodeModal.classList.remove('show');
            setTimeout(() => {
              barcodeModal.classList.add('hidden');
              searchAndFilterByBarcode(decodedText);
            }, 300);
          }).catch((err) => {
            console.error('Stop error:', err);
            scanner = null;
            barcodeModal.classList.remove('show');
            setTimeout(() => {
              barcodeModal.classList.add('hidden');
              searchAndFilterByBarcode(decodedText);
            }, 300);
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

    // Search and filter table by barcode
    function searchAndFilterByBarcode(barcode) {
      searchInput.value = barcode;
      loadProducts();
    }

    // Close modals when clicking outside
    window.onclick = (e) => {
      if (e.target === modal) {
        closeModal();
      }
      if (e.target === barcodeModal) {
        barcodeModal.classList.remove('show');
        setTimeout(() => {
          barcodeModal.classList.add('hidden');
          stopAndClearScanner();
        }, 300);
      }
    };

    // Real-time search with debounce
    let searchTimeout;
    searchInput.addEventListener('input', function() {
      clearTimeout(searchTimeout);
      searchTimeout = setTimeout(() => {
        loadProducts();
      }, 300);
    });

    searchInput.addEventListener('keypress', function(e) {
      if (e.key === 'Enter') {
        e.preventDefault();
        loadProducts();
      }
    });

    // Filter functionality
    statusFilter.onchange = loadProducts;
    locationFilter.onchange = loadProducts;
    sortFilter.onchange = loadProducts;

    // Form submission
    productForm.onsubmit = function(e) {
      e.preventDefault();
      saveProduct();
    };

    // Image preview functionality
    document.getElementById('productImage').addEventListener('change', function(e) {
      const file = e.target.files[0];
      const preview = document.getElementById('imagePreview');
      const placeholder = preview.nextElementSibling;
      
      if (file) {
        if (file.size > 5 * 1024 * 1024) {
          alert('File size exceeds 5MB limit');
          e.target.value = '';
          return;
        }
        
        const validTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
        if (!validTypes.includes(file.type)) {
          alert('Invalid file type. Only JPG, PNG, GIF, and WEBP are allowed.');
          e.target.value = '';
          return;
        }
        
        const reader = new FileReader();
        reader.onload = function(event) {
          preview.src = event.target.result;
          preview.classList.remove('hidden');
          if (placeholder) placeholder.style.display = 'none';
        };
        reader.readAsDataURL(file);
      } else {
        preview.classList.add('hidden');
        preview.src = '';
        if (placeholder) placeholder.style.display = 'block';
      }
    });

    // Open modal function
    function openModal(mode, productData = null) {
      isEditing = mode === 'edit';
      modalTitle.textContent = isEditing ? 'EDIT PRODUCT' : 'ADD NEW PRODUCT';
      
      const preview = document.getElementById('imagePreview');
      const placeholder = preview.nextElementSibling;
      
      if (isEditing && productData) {
        editingId = productData.id;
        document.getElementById('productId').value = productData.id;
        document.getElementById('productName').value = productData.product_name;
        document.getElementById('barcode').value = productData.barcode || '';
        document.getElementById('category').value = productData.category;

        const categorySelect = document.getElementById('category');
        const productTypeSelect = document.getElementById('productType');
        productTypeSelect.innerHTML = '<option value="" disabled hidden>Product Type</option>';

        if (productTypesByCategory[productData.category]) {
          productTypesByCategory[productData.category].forEach(type => {
            const option = document.createElement('option');
            option.value = type;
            option.textContent = type;
            productTypeSelect.appendChild(option);
          });
        }

        productTypeSelect.value = productData.product_type;
        document.getElementById('quantity').value = productData.quantity;
        document.getElementById('expirationDate').value = productData.expiration_date || '';
        document.getElementById('storageLocation').value = productData.storage_location;
        document.getElementById('status').value = productData.status;
        
        if (productData.product_image) {
          preview.src = productData.product_image;
          preview.classList.remove('hidden');
          if (placeholder) placeholder.style.display = 'none';
        } else {
          preview.classList.add('hidden');
          preview.src = '';
          if (placeholder) placeholder.style.display = 'block';
        }
        document.getElementById('productImage').value = '';

      } else {
        productForm.reset();
        editingId = null;
        preview.classList.add('hidden');
        preview.src = '';
        if (placeholder) placeholder.style.display = 'block';
      }
      
      // Show modal with animation
      modal.classList.remove('hidden');
      setTimeout(() => {
        modal.classList.add('show');
      }, 10);
    }

    // Close modal function with animation
    function closeModal() {
      modal.classList.remove('show');
      
      setTimeout(() => {
        modal.classList.add('hidden');
        productForm.reset();
        isEditing = false;
        editingId = null;
        
        const preview = document.getElementById('imagePreview');
        const placeholder = preview.nextElementSibling;
        preview.classList.add('hidden');
        preview.src = '';
        if (placeholder) placeholder.style.display = 'block';
      }, 300); // Match transition duration
    }

    // Save product function
    function saveProduct() {
      const formData = new FormData(productForm);
      const action = isEditing ? 'update' : 'create';
      formData.append('action', action);

      // Handle captured image
      if (capturedImageData.value) {
        const base64Data = capturedImageData.value.split(',')[1];
        const byteCharacters = atob(base64Data);
        const byteArrays = [];
        
        for (let offset = 0; offset < byteCharacters.length; offset += 512) {
          const slice = byteCharacters.slice(offset, offset + 512);
          const byteNumbers = new Array(slice.length);
          for (let i = 0; i < slice.length; i++) {
            byteNumbers[i] = slice.charCodeAt(i);
          }
          const byteArray = new Uint8Array(byteNumbers);
          byteArrays.push(byteArray);
        }
        
        const blob = new Blob(byteArrays, { type: 'image/jpeg' });
        formData.set('product_image', blob, 'captured_photo.jpg');
      }

      // If no expiry checkbox is checked, remove expiration_date
      if (noExpiryCheckbox.checked) {
        formData.delete('expiration_date');
      }

      // Rest of your existing save logic...
      fetch('crud_products.php', {
        method: 'POST',
        body: formData
      })
      .then(response => response.text())
      .then(text => {
        try {
          const data = JSON.parse(text);
          if (data.success) {
            if (isEditing) {
              showProductUpdated();
            } else {
              showProductAdded();
            }
            closeModal();
            loadProducts();
            clearSelections();
          } else {
            alert('Error: ' + data.message);
          }
        } catch (e) {
          console.error('JSON parse error:', e);
          alert('Server response error: ' + text);
        }
      })
      .catch(error => {
        console.error('Fetch error:', error);
        alert('An error occurred while saving the product: ' + error.message);
      });
    }

    // Update total inventory count display
    function updateInventoryCount(count) {
      const countDisplay = document.getElementById('productList');
      if (countDisplay) {
        countDisplay.textContent = `Product List (${count})`;
      }
    }

    // Load products function
    function loadProducts() {
      const formData = new FormData();
      formData.append('action', 'get_all');
      formData.append('search', searchInput.value);
      formData.append('status', statusFilter.value);
      formData.append('location', locationFilter.value);
      formData.append('sort', sortFilter.value);
      
      fetch('crud_products.php', {
        method: 'POST',
        body: formData
      })
      .then(response => response.json())
      .then(data => {
        if (data.success) {
          currentPage = 1;
          displayProducts(data.data);

          updateInventoryCount(data.data.length);
        } else {
          console.error('Error loading products:', data.message);
          productTableBody.innerHTML = '<tr><td colspan="11" class="text-center py-4">Error loading products</td></tr>';
        }
      })
      .catch(error => {
        console.error('Error:', error);
        productTableBody.innerHTML = '<tr><td colspan="11" class="text-center py-4">Error loading products</td></tr>';
      });
    }

    //Display Products Function
    function displayProducts(products) {
      allProducts = products;
      const totalPages = Math.ceil(products.length / itemsPerPage);
      
      if (currentPage > totalPages && totalPages > 0) {
        currentPage = totalPages;
      }
      
      if (products.length === 0) {
        productTableBody.innerHTML =
          '<tr><td colspan="11" class="text-center py-4">No products found</td></tr>';
        document.getElementById('pagination').innerHTML = '';
        return;
      }

      const startIndex = (currentPage - 1) * itemsPerPage;
      const endIndex = startIndex + itemsPerPage;
      const paginatedProducts = products.slice(startIndex, endIndex);

      productTableBody.innerHTML = paginatedProducts.map(product => {
        const statusClass = getStatusClass(product.status);
        const formattedDate = product.expiration_date
          ? new Date(product.expiration_date).toLocaleDateString()
          : 'N/A';
        const batchNo = product.batch_no || 'N/A';
        const imagePath = product.product_image
            ? product.product_image
            : 'media/image.png';

        return `
          <tr class="hover:bg-blue-50" data-id="${product.id}" data-status="${product.status}">
            <td><input type="checkbox" class="item-checkbox rounded" value="${product.id}" ${product.selected ? 'checked' : ''}></td>
            <td class="px-4 py-2">
              <img src="${imagePath}" 
                  alt="Product Image"
                  class="w-12 h-12 object-cover rounded-md border border-gray-300 mx-auto">
            </td>
            <td>${product.barcode || 'N/A'}</td>
            <td>${product.product_name}</td>
            <td>${product.category}</td>
            <td>${product.product_type}</td>
            <td class="text-center font-semibold">${product.quantity}</td>
            <td class="whitespace-nowrap">Storage ${product.storage_location}</td>
            <td class="whitespace-nowrap">
              <span class="${statusClass}items-center px-2 py-1 rounded-md text-xs">
                ${getStatusText(product.status)}
              </span>
            </td>
            <td>${batchNo}</td>
            <td>${formattedDate}</td>
          </tr>
        `;
      }).join('');

      attachCheckboxListeners();
      attachRowClickListeners();
      renderPagination(totalPages);
      
      if (!statusFilter.value) {
        highlightFilteredRows(true);
      }
    }

    function renderPagination(totalPages) {
      const paginationDiv = document.getElementById('pagination');
      
      if (totalPages <= 1) {
        paginationDiv.innerHTML = '';
        return;
      }
      
      let paginationHTML = `
        <button onclick="changePage(${currentPage - 1})" ${currentPage === 1 ? 'disabled' : ''}>
          ‹ PREV
        </button>
      `;
      
      // Always show first page
      paginationHTML += `<button onclick="changePage(1)" class="${currentPage === 1 ? 'active' : ''}"">1</button>`;
      
      if (totalPages <= 7) {
        // Show all pages if 7 or fewer
        for (let i = 2; i <= totalPages; i++) {
          paginationHTML += `<button onclick="changePage(${i})" class="${currentPage === i ? 'active' : ''}">${i}</button>`;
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
          paginationHTML += `<button onclick="changePage(${i})" class="${currentPage === i ? 'active' : ''}">${i}</button>`;
        }
        
        if (currentPage < totalPages - 2) {
          paginationHTML += '<span class="ellipsis">...</span>';
        }
        
        paginationHTML += `<button onclick="changePage(${totalPages})" class="${currentPage === totalPages ? 'active' : ''}">${totalPages}</button>`;
      }
      
      paginationHTML += `
        <button onclick="changePage(${currentPage + 1})" ${currentPage === totalPages ? 'disabled' : ''}>
          NEXT ›
        </button>
      `;
      
      paginationDiv.innerHTML = paginationHTML;
    }

    function changePage(page) {
      const totalPages = Math.ceil(allProducts.length / itemsPerPage);
      if (page < 1 || page > totalPages) return;
      
      currentPage = page;
      displayProducts(allProducts);
      
      // Scroll to top of table
      document.getElementById('productList').scrollIntoView({ behavior: 'smooth', block: 'start' });
    }

    
    function highlightFilteredRows(isInitialLoad = false) {
      const currentStatus = statusFilter.value;
      const rows = document.querySelectorAll('#productTableBody tr[data-status]');
      
      rows.forEach(row => {
        const rowStatus = row.getAttribute('data-status');
        
        // Skip in-stock items
        if (rowStatus === 'in-stock') return;

        // Only highlight during initial page load (not on filter)
        const shouldHighlight = isInitialLoad;

        if (shouldHighlight) {
          let highlightClass = '';

          switch (rowStatus) {
            case 'low-stock':
              highlightClass = 'highlight-low-stock';
              break;
            case 'out-of-stock':
              highlightClass = 'highlight-out-of-stock';
              break;
            case 'nearly-expired':
              highlightClass = 'highlight-nearly-expired';
              break;
            case 'expired':
              highlightClass = 'highlight-expired';
              break;
          }

          if (highlightClass) {
            row.classList.add(highlightClass);
            setTimeout(() => {
              row.style.backgroundColor = getComputedStyle(row).getPropertyValue('--highlight-color');
              row.classList.remove(highlightClass);
            }, 1000); // match animation duration
          }
        }
      });
    }


    // Get status class for styling
    function getStatusClass(status) {
      switch(status) {
        case 'in-stock': return 'bg-green-200 text-green-800 ';
        case 'low-stock': return 'bg-yellow-200 text-yellow-800 ';
        case 'nearly-expired': return 'bg-orange-300 text-red-800 ';
        case 'expired': return 'bg-red-300 text-red-800 ';
        case 'out-of-stock': return 'bg-gray-200 text-gray-800 ';
        default: return 'bg-gray-100 text-gray-800 ';
      }
    }

    // Get status text for display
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

    // Attach checkbox event listeners
    function attachCheckboxListeners() {
      const itemCheckboxes = document.querySelectorAll('.item-checkbox');
      
      selectAllCheckbox.addEventListener('change', function() {
        const isChecked = this.checked;
        
        // Mark all products in allProducts array as selected/deselected
        allProducts.forEach(product => {
          product.selected = isChecked;
        });
        
        // Update visible checkboxes
        itemCheckboxes.forEach(checkbox => {
          checkbox.checked = isChecked;
        });
        
        updateButtonStates();
      });

      itemCheckboxes.forEach(checkbox => {
        checkbox.addEventListener('change', function(e) {
          e.stopPropagation();
          
          const productId = this.value;
          const product = allProducts.find(p => p.id == productId);
          if (product) {
            product.selected = this.checked;
          }
          
          // Check if all products are selected
          const allSelected = allProducts.every(p => p.selected);
          const someSelected = allProducts.some(p => p.selected);
          
          selectAllCheckbox.checked = allSelected;
          selectAllCheckbox.indeterminate = someSelected && !allSelected;
          
          updateButtonStates();
        });
      });

      updateButtonStates();
    }

    // Attach row listener
    function attachRowClickListeners() {
      const rows = document.querySelectorAll('#productTableBody tr');
      
      rows.forEach(row => {
        row.addEventListener('click', function(e) {
          // Don't trigger if clicking on checkbox directly or buttons
          if (e.target.type === 'checkbox' || e.target.closest('button')) {
            return;
          }
          
          const checkbox = this.querySelector('.item-checkbox');
          if (checkbox) {
            checkbox.checked = !checkbox.checked;
            
            // Trigger change event to update button states
            checkbox.dispatchEvent(new Event('change'));
          }
        });
        
        // Prevent row click when clicking checkbox directly
        const checkbox = row.querySelector('.item-checkbox');
        if (checkbox) {
          checkbox.addEventListener('click', function(e) {
            e.stopPropagation();
          });
        }
      });
    }

    // Update button states based on selection
    function updateButtonStates() {
      const selectedProducts = allProducts.filter(p => p.selected);
      const selectedCount = selectedProducts.length;

      const printBtn = document.getElementById('printBarcodesBtn');
      if (printBtn) {
        printBtn.disabled = selectedCount === 0;
      }

      editBtn.disabled = selectedCount !== 1;
      if (archiveBtn) {
        archiveBtn.disabled = selectedCount === 0;
      }
    }

    // Clear all selections
    function clearSelections() {
      document.querySelectorAll('.item-checkbox').forEach(cb => cb.checked = false);
      selectAllCheckbox.checked = false;
      selectAllCheckbox.indeterminate = false;
      updateButtonStates();
    }

    // Edit selected item (from checkbox selection)
    editBtn.onclick = () => {
      const selectedProducts = allProducts.filter(p => p.selected);
      if (selectedProducts.length === 1) {
        const productId = selectedProducts[0].id;
        
        const formData = new FormData();
        formData.append('action', 'get');
        formData.append('id', productId);
        
        fetch('crud_products.php', {
          method: 'POST',
          body: formData
        })
        .then(response => response.json())
        .then(data => {
          if (data.success) {
            openModal('edit', data.data);
          } else {
            alert('Error: ' + data.message);
          }
        })
        .catch(error => {
          console.error('Error:', error);
          alert('An error occurred while loading the product');
        });
      }
    };

    // Archive selected items (Admin only)
    if (archiveBtn) {
      archiveBtn.onclick = () => {
        const selectedProducts = allProducts.filter(p => p.selected);
        const selectedIds = selectedProducts.map(p => p.id);
        
        if (selectedIds.length > 0) {
          showArchiveConfirmCustom(selectedIds.length, () => {
            const formData = new FormData();
            formData.append('action', 'archive');
            selectedIds.forEach(id => formData.append('ids[]', id));
            
            fetch('crud_products.php', {
              method: 'POST',
              body: formData
            })
            .then(response => response.text())
            .then(text => {
              try {
                const data = JSON.parse(text);
                if (data.success) {
                  showArchiveSuccessCustom(selectedIds.length);
                } else {
                  alert('Error: ' + data.message);
                }
              } catch (e) {
                console.error('JSON Parse Error:', e);
                alert('Server returned invalid response.');
              }
            })
            .catch(error => {
              console.error('Fetch Error:', error);
              alert('An error occurred while archiving products');
            });
          });
        }
      };
    }

    // Generate barcode
    function calculateUPCCheckDigit(upcWithoutCheckDigit) {
      const digits = upcWithoutCheckDigit.split('').map(Number);
      let sumOdd = 0;
      let sumEven = 0;

      for (let i = 0; i < digits.length; i++) {
        if (i % 2 === 0) {
          sumOdd += digits[i];
        } else {
          sumEven += digits[i];
        }
      }
      const total = (sumOdd * 3) + sumEven;
      const checkDigit = (10 - (total % 10)) % 10;

      return checkDigit;
    }

    document.getElementById('generateBarcodeBtn').addEventListener('click', () => {
      let upcDigits = '';
      for (let i = 0; i < 11; i++) {
        upcDigits += Math.floor(Math.random() * 10).toString();
      }

      const checkDigit = calculateUPCCheckDigit(upcDigits);
      const fullUPC = upcDigits + checkDigit.toString();

      document.getElementById('barcode').value = fullUPC;
    });

    // Print barcodes
    document.getElementById('printBarcodesBtn').onclick = () => {
      const selectedProducts = allProducts.filter(p => p.selected);
      const selectedIds = selectedProducts.map(p => p.id);
      
      if (selectedIds.length === 0) {
        alert('Please select products to print barcodes.');
        return;
      }
      const url = `print_barcodes.php?ids=${selectedIds.join(',')}`;
      window.open(url, '_blank');
    };

    // Handle notification links
    document.addEventListener("DOMContentLoaded", function () {
      const urlParams = new URLSearchParams(window.location.search);
      const statusFromNotif = urlParams.get("status");

      if (statusFromNotif) {
        const statusFilter = document.getElementById("statusFilter");
        if (statusFilter) {
          statusFilter.value = statusFromNotif;
          loadProducts();
        }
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

    // Load products on page load
    document.addEventListener('DOMContentLoaded', function() {
      loadProducts();
      
      // Check if there's a product to highlight from URL parameter
      const urlParams = new URLSearchParams(window.location.search);
      const highlightId = urlParams.get('highlight');
      if (highlightId) {
        // Wait for products to load, then highlight
        setTimeout(() => {
          highlightProduct(highlightId);
        }, 500);
      }
    });
    
    // Function to highlight a specific product row
    function highlightProduct(productId) {
      const row = document.querySelector(`#productTableBody tr[data-id="${productId}"]`);
      if (row) {
        // Scroll to the row
        row.scrollIntoView({ behavior: 'smooth', block: 'center' });
        
        // Add highlight animation
        row.style.backgroundColor = '#EFF6FF';
        row.style.transform = 'scale(1.02)';
        row.style.boxShadow = '0 4px 6px -1px rgba(0, 0, 0, 0.1)';
        row.style.transition = 'all 0.3s ease';
        
        // Remove highlight after animation
        setTimeout(() => {
          row.style.backgroundColor = '';
          row.style.transform = '';
          row.style.boxShadow = '';
          
          // Clean URL
          window.history.replaceState({}, document.title, window.location.pathname);
        }, 1300);
      }
    }

    // Run after page is fully loaded
    document.addEventListener('DOMContentLoaded', () => {
      //Load all products when the page opens
      loadProducts();

      //Check if there's a ?highlight=ID in the URL
      const params = new URLSearchParams(window.location.search);
      const highlightId = params.get('highlight');

      if (highlightId) {
        // Wait for products to load before highlighting
        waitForProductsToLoad(highlightId);
      }
    });

    function waitForProductsToLoad(productId) {
      // Re-run loadProducts but wait for data
      const checkInterval = setInterval(() => {
        if (allProducts && allProducts.length > 0) {
          clearInterval(checkInterval);

          // Find product index in the full array
          const index = allProducts.findIndex(p => p.id == productId);
          if (index !== -1) {
            // Calculate which page the product belongs to
            const page = Math.floor(index / itemsPerPage) + 1;
            currentPage = page;
            displayProducts(allProducts);

            // Give a short delay for DOM render, then highlight
            setTimeout(() => highlightProduct(productId), 400);
          } else {
            console.warn("Product not found in product list");
          }
        }
      }, 200);

      // Safety timeout after 5s
      setTimeout(() => clearInterval(checkInterval), 5000);
    }

  </script>
</body>
</html>