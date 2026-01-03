<?php

/**
 * Log any activity to the activity_log table
 * 
 * @param PDO $conn Database connection
 * @param int $user_id User ID from session
 * @param string $role User role (admin/staff)
 * @param string $action Action performed
 * @param string|null $product_name Product name (null for login/logout)
 * @param string|null $details Additional details
 */

function logActivity($conn, $user_id, $role, $action, $product_name, $details = '') {
    try {
        $staff_number = null;

        if ($role === 'staff') {
            // Get staff_number from users table
            $stmt = $conn->prepare("SELECT staff_number FROM users WHERE id = ?");
            $stmt->execute([$user_id]);
            $staff_number = $stmt->fetchColumn();
        }

        $stmt = $conn->prepare("
            INSERT INTO activity_log 
            (user_id, role, staff_number, action, product_name, details, timestamp) 
            VALUES (?, ?, ?, ?, ?, ?, NOW())
        ");
        $stmt->execute([$user_id, $role, $staff_number, $action, $product_name, $details]);

        return true;
    } catch (Exception $e) {
        error_log("logActivity error: " . $e->getMessage());
        return false;
    }
}

function getActivityLogs($conn, $dateFilter = null, $action = null, $role = null, $search = null) {
    $query = "
        SELECT 
            al.*,
            u.email,
            CASE 
                WHEN al.role = 'staff' AND al.staff_number IS NOT NULL 
                THEN UPPER(CONCAT('Staff ', al.staff_number))
                ELSE UPPER(al.role)
            END as role_display
        FROM activity_log al
        LEFT JOIN users u ON al.user_id = u.id
        WHERE 1=1
    ";
    
    $params = [];
    
    // Search filter
    if ($search) {
        $query .= " AND (al.product_name LIKE ? OR al.action LIKE ? OR al.details LIKE ?)";
        $params[] = "%$search%";
        $params[] = "%$search%";
        $params[] = "%$search%";
    }
    
    // Action filter
    if ($action) {
        $query .= " AND al.action = ?";
        $params[] = $action;
    }
    
    // Role filter
    if ($role) {
        $query .= " AND al.role = ?";
        $params[] = $role;
    }
    
    // Date filter
    if ($dateFilter) {
        switch ($dateFilter) {
            case 'Today':
                $query .= " AND DATE(al.timestamp) = CURDATE()";
                break;
            case 'Yesterday':
                $query .= " AND DATE(al.timestamp) = CURDATE() - INTERVAL 1 DAY";
                break;
            case 'This Week':
                $query .= " AND YEARWEEK(al.timestamp, 1) = YEARWEEK(NOW(), 1)";
                break;
            case 'This Month':
                $query .= " AND MONTH(al.timestamp) = MONTH(NOW()) AND YEAR(al.timestamp) = YEAR(NOW())";
                break;
        }
    }
    
    $query .= " ORDER BY al.timestamp DESC LIMIT 100";
    
    try {
        $stmt = $conn->prepare($query);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (Exception $e) {
        error_log("getActivityLogs error: " . $e->getMessage());
        return [];
    }
}

?>