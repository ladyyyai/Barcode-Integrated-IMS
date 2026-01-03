<?php

class InventoryNotifications {
    private $pdo;
    
    public function __construct($pdo) {
        $this->pdo = $pdo;
    }

    // Get all notifications (low stock + expiry alerts)
    public function getAllNotifications() {
        $notifications = [];

        $lowStockNotifications = $this->getLowStockNotifications();
        $notifications = array_merge($notifications, $lowStockNotifications);

        $expiryNotifications = $this->getExpiryNotifications();
        $notifications = array_merge($notifications, $expiryNotifications);

        // Sort by priority (expired > out-of-stock > low-stock > near-expiry)
        usort($notifications, function($a, $b) {
            $priority = ['expired' => 3, 'out-of-stock' => 2, 'low-stock' => 1, 'nearly-expired' => 0];
            return $priority[$b['type']] - $priority[$a['type']];
        });

        return $notifications;
    }

    private function getLowStockNotifications() {
        $notifications = [];

        // Low stock (1–10 items) - EXCLUDE Equipment category
        $stmt = $this->pdo->prepare("
            SELECT id, product_name, quantity, expiration_date, category 
            FROM products 
            WHERE quantity > 0 
            AND quantity <= 10 
            AND status != 'expired'
            AND category != 'Equipment'
            AND archived = 0
        ");
        $stmt->execute();
        $lowStockItems = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Out of stock (0 items) - EXCLUDE Equipment category
        $stmt = $this->pdo->prepare("
            SELECT id, product_name, quantity, expiration_date, category 
            FROM products 
            WHERE quantity = 0
            AND category != 'Equipment'
            AND archived = 0
        ");
        $stmt->execute();
        $outOfStockItems = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($lowStockItems as $item) {
            $notifications[] = [
                'id' => $item['id'],
                'type' => 'low-stock',
                'title' => 'Low Stock Alert',
                'message' => "{$item['product_name']} is running low ({$item['quantity']} left)",
                'product_name' => $item['product_name'],
                'quantity' => $item['quantity'],
                'color_class' => 'bg-yellow-100 border-yellow-200',
                'icon_class' => 'text-yellow-500',
                'icon' => 'warning'
            ];
        }

        foreach ($outOfStockItems as $item) {
            $notifications[] = [
                'id' => $item['id'],
                'type' => 'out-of-stock',
                'title' => 'Out of Stock Alert',
                'message' => "{$item['product_name']} is out of stock",
                'product_name' => $item['product_name'],
                'quantity' => $item['quantity'],
                'color_class' => 'bg-gray-100 border-gray-200',
                'icon_class' => 'text-gray-500',
                'icon' => 'low'
            ];
        }

        return $notifications;
    }

    private function getExpiryNotifications() {
        $notifications = [];
        $today = date('Y-m-d');
        $thirtyDaysFromNow = date('Y-m-d', strtotime('+30 days'));

        // Expired items
        $stmt = $this->pdo->prepare("
            SELECT id, product_name, quantity, expiration_date 
            FROM products 
            WHERE expiration_date < ? 
            AND expiration_date IS NOT NULL
            AND archived = 0
        ");
        $stmt->execute([$today]);
        $expiredItems = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Near expiry items
        $stmt = $this->pdo->prepare("
            SELECT id, product_name, quantity, expiration_date 
            FROM products 
            WHERE expiration_date BETWEEN ? AND ? 
            AND expiration_date IS NOT NULL
            AND archived = 0
        ");
        $stmt->execute([$today, $thirtyDaysFromNow]);
        $nearExpiryItems = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($expiredItems as $item) {
            $expiredDays = (new DateTime($today))->diff(new DateTime($item['expiration_date']))->days;
            $notifications[] = [
                'id' => $item['id'],
                'type' => 'expired',
                'title' => 'Expiry Alert',
                'message' => "{$item['product_name']} has expired ({$expiredDays} days ago)",
                'product_name' => $item['product_name'],
                'expiration_date' => $item['expiration_date'],
                'color_class' => 'bg-red-100 border-red-200',
                'icon_class' => 'text-red-500',
                'icon' => 'exclamation'
            ];
        }

        foreach ($nearExpiryItems as $item) {
            $daysLeft = (new DateTime($today))->diff(new DateTime($item['expiration_date']))->days;
            $notifications[] = [
                'id' => $item['id'],
                'type' => 'nearly-expired',
                'title' => 'Expiry Alert',
                'message' => "{$item['product_name']} expires in {$daysLeft} days",
                'product_name' => $item['product_name'],
                'expiration_date' => $item['expiration_date'],
                'color_class' => 'bg-red-100 border-red-200',
                'icon_class' => 'text-red-500',
                'icon' => 'exclamation'
            ];
        }

        return $notifications;
    }
    public function getNotificationCount() {
        return count($this->getAllNotifications());
    }

}

// Render notification dropdown
function renderNotificationDropdown($notifications, $notificationCount) {
    ob_start(); ?>
    <div id="notificationDropdown" 
         class="hidden absolute right-0 mt-1 w-80 max-w-[90vw] bg-white rounded-lg shadow-lg border z-50">
        <div class="p-4 border-b">
            <h3 class="text-lg font-semibold text-gray-900">Notifications</h3>
        </div>
        <div class="max-h-96 overflow-y-auto">
            <?php if (empty($notifications)): ?>
                <div class="p-4 text-center text-gray-500">No notifications at the moment</div>
            <?php else: ?>
                <?php foreach ($notifications as $notification): ?>
                    <a href="inventory.php?status=<?php echo urlencode($notification['type']); ?>&product_id=<?php echo $notification['id']; ?>"
                        class="block notification-item p-4 border-b <?php echo $notification['color_class']; ?>">
                        <div class="flex items-start">
                        <div class="flex-shrink-0 mt-2 <?php echo $notification['icon_class']; ?>">
                            <?php
                                if ($notification['icon'] === 'warning') {
                                    // Low stock
                                    echo '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="#EAB308" class="bi bi-exclamation-circle-fill" viewBox="0 0 16 16">
                                            <path d="M16 8A8 8 0 1 1 0 8a8 8 0 0 1 16 0M8 4a.905.905 0 0 0-.9.995l.35 3.507a.552.552 0 0 0 1.1 0l.35-3.507A.905.905 0 0 0 8 4m.002 6a1 1 0 1 0 0 2 1 1 0 0 0 0-2"/>
                                        </svg>';
                                } else if ($notification['icon'] === 'low') {
                                    // Out of stock
                                    echo '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="#6B7280" class="bi bi-dash-circle-fill" viewBox="0 0 16 16">
                                            <path d="M16 8A8 8 0 1 1 0 8a8 8 0 0 1 16 0M4.5 7.5a.5.5 0 0 0 0 1h7a.5.5 0 0 0 0-1z"/>
                                        </svg>';
                                } else {
                                    //Expiring or expired
                                    echo '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="#DC2626" class="bi bi-exclamation-circle-fill" viewBox="0 0 16 16">
                                            <path d="M16 8A8 8 0 1 1 0 8a8 8 0 0 1 16 0M8 4a.905.905 0 0 0-.9.995l.35 3.507a.552.552 0 0 0 1.1 0l.35-3.507A.905.905 0 0 0 8 4m.002 6a1 1 0 1 0 0 2 1 1 0 0 0 0-2"/>
                                        </svg>';
                                }
                            ?>
                        </div>
                        <div class="ml-3 flex-1">
                            <p class="text-sm font-medium text-gray-900">
                            <?php echo htmlspecialchars($notification['title']); ?>
                            </p>
                            <p class="text-sm text-gray-600 mt-1">
                            <?php echo htmlspecialchars($notification['message']); ?>
                            </p>
                            <?php if (isset($notification['days_info'])): ?>
                            <p class="text-xs text-gray-500 mt-1">
                                <?php echo htmlspecialchars($notification['days_info']); ?>
                            </p>
                            <?php endif; ?>
                        </div>
                        </div>
                    </a>
                <?php endforeach; ?>

            <?php endif; ?>
        </div>
        <?php if (!empty($notifications)): ?>
        <div class="p-3 bg-gray-50 text-center">
            <a href="inventory.php" class="text-blue-600 hover:text-blue-800 text-sm font-medium">View Inventory</a>
        </div>
        <?php endif; ?>
    </div>
    <?php return ob_get_clean();
}
// Render badge
function renderNotificationBadge($notificationCount) {
    if ($notificationCount > 0) {
        echo '<span class="absolute -top-1 -right-1 bg-red-500 text-white text-xs rounded-full h-5 w-5 flex items-center justify-center">';
        echo $notificationCount > 99 ? '99+' : $notificationCount;
        echo '</span>';
    }
}
?>
