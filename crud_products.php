<?php

// Add temporarily at the top of product_crud.php
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/debug.log');

// Prevent any output before JSON
ob_start();

session_start();
require_once 'db.php';
require_once 'activity_logger.php';

// Clear any buffered output before sending JSON
ob_end_clean();

// Set JSON header at the very beginning
header('Content-Type: application/json');

date_default_timezone_set('Asia/Manila');

// Check if user is logged in
if (!isset($_SESSION['role'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
    exit();
}

$user_role = $_SESSION['role'];
$user_id = $_SESSION['user_id'] ?? 0;

// Handle different CRUD operations
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    switch ($action) {
        case 'create':
            createProduct($conn, $user_role, $user_id);
            break;
        case 'update':
            updateProduct($conn, $user_role, $user_id);
            break;
        case 'update_stock':
            updateProductStock($conn, $user_id, $user_role);
            break;
        case 'archive':
            archiveProduct($conn, $user_role, $user_id);
            break;
        
        case 'retrieve':
            retrieveProduct($conn, $user_role, $user_id);
            break; 
        case 'get_archived':
            getArchivedProducts($conn);
            break;
        case 'permanent_delete':
            permanentDeleteProduct($conn, $user_role, $user_id);
            break;
        case 'get_activity_logs':
            getActivityLogsAction($conn);
            break;
        case 'get':
            getProduct($conn);
            break;
        case 'get_all':
            getAllProducts($conn);
            break;
        case 'get_analytics':
            getAnalyticsData($conn);
            break;
        case 'get_recent':
            getRecentProducts($conn);
            break;
        case 'get_category_stock':
            getCategoryStock($conn);
            break;
        case 'get_dashboard_stats':
            getDashboardStats($conn);
            break;
        case 'get_top_stocked':
            getTopInventoryItems($conn);
            break;
        case 'get_stock_trends':
            getStockTrends($conn);
            break;
        case 'get_recent_transactions':
            getRecentTransactions($conn);
            break;
        default:
            echo json_encode(['success' => false, 'message' => 'Invalid action']);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
}

//Image upload functionality
function handleImageUpload($file, $oldImagePath = null) {
    $uploadDir = 'uploads/';
    
    // Create uploads directory if it doesn't exist
    if (!file_exists($uploadDir)) {
        mkdir($uploadDir, 0777, true);
    }
    
    // Check if file was uploaded
    if (!isset($file) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return null; // No file uploaded
    }
    
    // Check for upload errors
    if ($file['error'] !== UPLOAD_ERR_OK) {
        throw new Exception('File upload error: ' . $file['error']);
    }
    
    // Validate file type
    $allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mimeType = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);
    
    if (!in_array($mimeType, $allowedTypes)) {
        throw new Exception('Invalid file type. Only JPG, PNG, GIF, and WEBP are allowed.');
    }
    
    // Validate file size (max 5MB)
    $maxSize = 5 * 1024 * 1024; // 5MB in bytes
    if ($file['size'] > $maxSize) {
        throw new Exception('File size exceeds 5MB limit.');
    }
    
    // Generate unique filename
    $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
    $filename = 'product_' . uniqid() . '_' . time() . '.' . $extension;
    $targetPath = $uploadDir . $filename;
    
    // Move uploaded file
    if (!move_uploaded_file($file['tmp_name'], $targetPath)) {
        throw new Exception('Failed to move uploaded file.');
    }
    
    // Delete old image if exists
    if ($oldImagePath && file_exists($oldImagePath)) {
        unlink($oldImagePath);
    }
    
    return $targetPath;
}

function createProduct($conn, $user_role, $user_id) {
    // Only admin can create
    if ($user_role !== 'admin') {
        echo json_encode(['success' => false, 'message' => 'Permission denied. Only admins can create products.']);
        return;
    }
    
    $product_name = trim($_POST['product_name'] ?? '');
    $barcode = trim($_POST['barcode'] ?? '');
    $category = $_POST['category'] ?? '';
    $product_type = trim($_POST['product_type'] ?? '');
    $quantity = intval($_POST['quantity'] ?? 0);
    $expiration_date = $_POST['expiration_date'] ?? null;
    $storage_location = $_POST['storage_location'] ?? '';
    $status = $_POST['status'] ?? 'in-stock';
    
    // Validation
    if (empty($product_name) || empty($category) || empty($product_type) || empty($storage_location)) {
        echo json_encode(['success' => false, 'message' => 'Required fields are missing']);
        return;
    }
    
    // Handle image upload
    $imagePath = null;
    try {
        if (isset($_FILES['product_image'])) {
            $imagePath = handleImageUpload($_FILES['product_image']);
        }
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        return;
    }
    
    // Auto-determine status based on quantity and expiration
    if ($quantity == 0) {
        $status = 'out-of-stock';
    } elseif ($quantity <= 10 && $category !== 'Equipment') {
        $status = 'low-stock';
    } else {
        $status = 'in-stock';
    }

    if (!empty($expiration_date)) {
        $today = time();
        $expiry = strtotime($expiration_date);
        $days_left = ($expiry - $today) / (60 * 60 * 24);

        if ($days_left < 0) {
            $status = 'expired';
        } elseif ($days_left <= 30) {
            $status = 'nearly-expired';
        }
    }
    
    try {
        // Insert into products
        $stmt = $conn->prepare("INSERT INTO products (product_name, barcode, category, product_type, quantity, expiration_date, storage_location, status, product_image) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
        if ($stmt->execute([$product_name, $barcode, $category, $product_type, $quantity, $expiration_date, $storage_location, $status, $imagePath])) {
            $product_id = $conn->lastInsertId();

            // Generate batch number
            $batch_no = generateBatchNumber($product_id, $product_name, $conn);

            // Insert into product_batches
            $stmt_batch = $conn->prepare("INSERT INTO product_batches (product_id, batch_no, expiration_date, quantity) VALUES (?, ?, ?, ?)");
            $stmt_batch->execute([$product_id, $batch_no, $expiration_date, $quantity]);

            // Log the activity
            $details = "Added product: Category={$category}, Quantity={$quantity}, Storage={$storage_location}";
            logActivity($conn, $user_id, $user_role, 'Added', $product_name, $details);

            echo json_encode(['success' => true, 'message' => 'Product created successfully', 'id' => $product_id, 'batch_no' => $batch_no]);
        } else {
            // Delete uploaded image if database insert fails
            if ($imagePath && file_exists($imagePath)) {
                unlink($imagePath);
            }
            echo json_encode(['success' => false, 'message' => 'Failed to create product']);
        }
    } catch (Exception $e) {
        // Delete uploaded image if error occurs
        if ($imagePath && file_exists($imagePath)) {
            unlink($imagePath);
        }
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
    }
}

function generateBatchNumber($productId, $productName, $conn) {
    // Find the highest batch number for this PRODUCT NAME (not just product_id)
    $sql = "SELECT pb.batch_no 
            FROM product_batches pb
            JOIN products p ON pb.product_id = p.id
            WHERE p.product_name = ? 
            ORDER BY pb.batch_no DESC 
            LIMIT 1";
    
    $stmt = $conn->prepare($sql);
    $stmt->execute([$productName]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($row && isset($row['batch_no'])) {
        // Extract the number from batch_no (e.g., "B001" -> 1)
        preg_match('/B(\d+)$/', $row['batch_no'], $matches);
        $lastNumber = isset($matches[1]) ? (int)$matches[1] : 0;
        $nextNumber = $lastNumber + 1;
        return 'B' . str_pad($nextNumber, 3, '0', STR_PAD_LEFT);
    } else {
        // First batch for this product name
        return 'B001';
    }
}

function updateProduct($conn, $user_role, $user_id) {
    // Both admin and staff can update
    if ($user_role !== 'admin' && $user_role !== 'staff') {
        echo json_encode(['success' => false, 'message' => 'Permission denied']);
        return;
    }
    
    $id = intval($_POST['id'] ?? 0);
    $product_name = trim($_POST['product_name'] ?? '');
    $barcode = trim($_POST['barcode'] ?? '');
    $category = $_POST['category'] ?? '';
    $product_type = trim($_POST['product_type'] ?? '');
    $quantity = intval($_POST['quantity'] ?? 0);
    $expiration_date = $_POST['expiration_date'] ?? null;
    $storage_location = $_POST['storage_location'] ?? '';
    $status = $_POST['status'] ?? 'in-stock';
    
    if ($id <= 0) {
        echo json_encode(['success' => false, 'message' => 'Invalid product ID']);
        return;
    }
    
    try {
        // Get current product image
        $stmt = $conn->prepare("SELECT product_image FROM products WHERE id = ?");
        $stmt->execute([$id]);
        $currentProduct = $stmt->fetch(PDO::FETCH_ASSOC);
        $oldImagePath = $currentProduct['product_image'] ?? null;
        
        // Handle image upload
        $imagePath = $oldImagePath; // Keep old image by default
        try {
            if (isset($_FILES['product_image']) && $_FILES['product_image']['error'] !== UPLOAD_ERR_NO_FILE) {
                $imagePath = handleImageUpload($_FILES['product_image'], $oldImagePath);
            }
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
            return;
        }
        
        // Auto-determine status based on quantity and expiration
        if ($quantity == 0) {
            $status = 'out-of-stock';
        } elseif ($quantity <= 10 && $category !== 'Equipment') {
            $status = 'low-stock';
        } else {
            $status = 'in-stock';
        }

        if (!empty($expiration_date)) {
            $today = time();
            $expiry = strtotime($expiration_date);
            $days_left = ($expiry - $today) / (60 * 60 * 24);

            if ($days_left < 0) {
                $status = 'expired';
            } elseif ($days_left <= 30) {
                $status = 'nearly-expired';
            }
        }
        
        $stmt = $conn->prepare("UPDATE products SET product_name = ?, barcode = ?, category = ?, product_type = ?, quantity = ?, expiration_date = ?, storage_location = ?, status = ?, product_image = ? WHERE id = ?");
        
        if ($stmt->execute([$product_name, $barcode, $category, $product_type, $quantity, $expiration_date, $storage_location, $status, $imagePath, $id])) {
            // Log the activity
            $details = "Updated product: Category={$category}, New Quantity={$quantity}, Status={$status}";
            logActivity($conn, $user_id, $user_role, 'Updated', $product_name, $details);

            echo json_encode(['success' => true, 'message' => 'Product updated successfully']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to update product']);
        }
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
    }
}

function updateProductStock($conn, $user_id, $user_role) {
    $id = intval($_POST['id'] ?? 0);
    $stockAction = $_POST['stock_action'] ?? '';
    $quantityChange = intval($_POST['quantity'] ?? 0);

    if ($id <= 0 || !in_array($stockAction, ['add', 'dispense'])) {
        echo json_encode(['success' => false, 'message' => 'Invalid data. Action: ' . $stockAction]);
        return;
    }

    try {
        $conn->beginTransaction();

        // Fetch current stock and product name
        $stmt = $conn->prepare("SELECT quantity, product_name FROM products WHERE id = ?");
        $stmt->execute([$id]);
        $product = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$product) {
            $conn->rollBack();
            echo json_encode(['success' => false, 'message' => 'Product not found']);
            return;
        }
        
        $currentStock = $product['quantity'];
        $product_name = $product['product_name'];

        // Calculate new stock
        if ($stockAction === 'add') {
            $newStock = $currentStock + $quantityChange;
            $transactionType = 'stock-in';
            $actionLog = 'Stock In';
        } else { // dispense
            if ($quantityChange > $currentStock) {
                $conn->rollBack();
                echo json_encode(['success' => false, 'message' => 'Insufficient stock to dispense']);
                return;
            }
            $newStock = $currentStock - $quantityChange;
            $transactionType = 'stock-out';
            $actionLog = 'Stock Out';
        }

        // Determine new status based on quantity
        $newStatus = 'in-stock';
        if ($newStock == 0) {
            $newStatus = 'out-of-stock';
        } elseif ($newStock <= 10) {
            $stmtCategory = $conn->prepare("SELECT category FROM products WHERE id = ?");
            $stmtCategory->execute([$id]);
            $category = $stmtCategory->fetchColumn();
            
            if ($category !== 'Equipment') {
                $newStatus = 'low-stock';
            }
        }

        // Check if expired
        $stmtExpiry = $conn->prepare("SELECT expiration_date FROM products WHERE id = ?");
        $stmtExpiry->execute([$id]);
        $expiryDate = $stmtExpiry->fetchColumn();

        if ($expiryDate) {
            $today = time();
            $expiry = strtotime($expiryDate);
            $days_left = ($expiry - $today) / (60 * 60 * 24);

            if ($days_left < 0) {
                $newStatus = 'expired';
            } elseif ($days_left <= 30) {
                $newStatus = 'nearly-expired';
            }
        }

        // Update stock and status
        $stmtUpdate = $conn->prepare("UPDATE products SET quantity = ?, status = ? WHERE id = ?");
        $stmtUpdate->execute([$newStock, $newStatus, $id]);

        // Record the transaction - FIXED: Explicitly set timestamp
        $stmtTransaction = $conn->prepare("
            INSERT INTO stock_transactions 
            (product_id, transaction_type, quantity, user_id, transaction_date) 
            VALUES (?, ?, ?, ?, NOW())
        ");
        $stmtTransaction->execute([$id, $transactionType, $quantityChange, $user_id]);

        // Verify transaction was recorded
        $transactionId = $conn->lastInsertId();
        error_log("Transaction recorded: ID=$transactionId, Product=$product_name, Type=$transactionType, Qty=$quantityChange");

        // Log the activity
        $details = "{$actionLog}: Changed quantity from {$currentStock} to {$newStock} (±{$quantityChange})";
        
        // Call logActivity with error handling
        if (function_exists('logActivity')) {
            try {
                logActivity($conn, $user_id, $user_role, $actionLog, $product_name, $details);
            } catch (Exception $e) {
                error_log("Failed to log activity: " . $e->getMessage());
            }
        } else {
            error_log("logActivity function not found!");
        }

        $conn->commit();
        echo json_encode([
            'success' => true, 
            'message' => 'Stock updated successfully', 
            'new_quantity' => $newStock,
            'transaction_id' => $transactionId
        ]);
    } catch (Exception $e) {
        $conn->rollBack();
        error_log("updateProductStock error: " . $e->getMessage());
        echo json_encode(['success' => false, 'message' => 'Failed to update stock: ' . $e->getMessage()]);
    }
}

// Archive product function (soft delete)
function archiveProduct($conn, $user_role, $user_id) {
    if ($user_role !== 'admin') {
        echo json_encode(['success' => false, 'message' => 'Permission denied. Only admins can archive products.']);
        return;
    }

    $ids = $_POST['ids'] ?? [];

    if (empty($ids) || !is_array($ids)) {
        echo json_encode(['success' => false, 'message' => 'No products selected for archiving']);
        return;
    }

    try {
        $conn->beginTransaction();

        // Get product names before archiving for logging
        $placeholders = str_repeat('?,', count($ids) - 1) . '?';
        $stmt = $conn->prepare("SELECT product_name FROM products WHERE id IN ($placeholders)");
        $stmt->execute($ids);
        $productNames = $stmt->fetchAll(PDO::FETCH_COLUMN);

        // Archive products (soft delete)
        $stmt = $conn->prepare("UPDATE products SET archived = 1, archived_at = NOW() WHERE id IN ($placeholders)");
        $stmt->execute($ids);

        $archived_count = $stmt->rowCount();

        // Log the activity for each archived product
        foreach ($productNames as $productName) {
            logActivity($conn, $user_id, $user_role, 'Archived', $productName, 'Product archived from inventory');
        }

        $conn->commit();
        echo json_encode(['success' => true, 'message' => "$archived_count product(s) archived successfully"]);

    } catch (Exception $e) {
        $conn->rollBack();
        echo json_encode(['success' => false, 'message' => 'Error archiving products: ' . $e->getMessage()]);
    }
}

// Retrieve product from archive
function retrieveProduct($conn, $user_role, $user_id) {
    if ($user_role !== 'admin') {
        echo json_encode(['success' => false, 'message' => 'Permission denied. Only admins can retrieve products.']);
        return;
    }

    $ids = $_POST['ids'] ?? [];

    if (empty($ids) || !is_array($ids)) {
        echo json_encode(['success' => false, 'message' => 'No products selected for retrieval']);
        return;
    }

    try {
        $conn->beginTransaction();

        // Get product names before retrieving for logging
        $placeholders = str_repeat('?,', count($ids) - 1) . '?';
        $stmt = $conn->prepare("SELECT product_name FROM products WHERE id IN ($placeholders) AND archived = 1");
        $stmt->execute($ids);
        $productNames = $stmt->fetchAll(PDO::FETCH_COLUMN);

        // Retrieve products (unarchive)
        $stmt = $conn->prepare("UPDATE products SET archived = 0, archived_at = NULL WHERE id IN ($placeholders) AND archived = 1");
        $stmt->execute($ids);

        $retrieved_count = $stmt->rowCount();

        // Log the activity for each retrieved product
        foreach ($productNames as $productName) {
            logActivity($conn, $user_id, $user_role, 'Retrieved', $productName, 'Product retrieved from archive');
        }

        $conn->commit();
        echo json_encode(['success' => true, 'message' => "$retrieved_count product(s) retrieved successfully"]);

    } catch (Exception $e) {
        $conn->rollBack();
        echo json_encode(['success' => false, 'message' => 'Error retrieving products: ' . $e->getMessage()]);
    }
}

// Get archived products
function getArchivedProducts($conn) {
    $search = trim($_POST['search'] ?? '');
    $category = $_POST['category'] ?? '';
    $dateFilter = $_POST['date_filter'] ?? '';
    $location = $_POST['location'] ?? '';
    $sort = $_POST['sort'] ?? '';

    $query = "
        SELECT p.*, pb.batch_no
        FROM products p
        LEFT JOIN (
            SELECT pb1.product_id, pb1.batch_no
            FROM product_batches pb1
            WHERE pb1.id = (
                SELECT MAX(pb2.id)
                FROM product_batches pb2
                WHERE pb2.product_id = pb1.product_id
            )
        ) pb ON p.id = pb.product_id
        WHERE p.archived = 1
    ";

    $params = [];

    // 🔍 Search filter
    if (!empty($search)) {
        $query .= " AND (p.product_name LIKE ? OR p.barcode LIKE ?)";
        $params[] = "%$search%";
        $params[] = "%$search%";
    }

    // 🏷️ Category filter
    if (in_array($category, ['Medicine', 'Supplies', 'Equipment'])) {
        $query .= " AND p.category = ?";
        $params[] = $category;
    }

    // 📍 Location filter
    if (!empty($location)) {
        $query .= " AND p.storage_location = ?";
        $params[] = $location;
    }

    // 📅 Date Archived Filter (Timezone: Asia/Manila)
    switch ($dateFilter) {
        case 'Today':
            $query .= " AND DATE(CONVERT_TZ(p.archived_at, '+00:00', '+08:00')) = CURDATE()";
            break;
        case 'Yesterday':
            $query .= " AND DATE(CONVERT_TZ(p.archived_at, '+00:00', '+08:00')) = CURDATE() - INTERVAL 1 DAY";
            break;
        case 'This Week':
            $query .= " AND YEARWEEK(CONVERT_TZ(p.archived_at, '+00:00', '+08:00'), 1) = YEARWEEK(CONVERT_TZ(NOW(), '+00:00', '+08:00'), 1)";
            break;
        case 'Last Week':
            $query .= " AND YEARWEEK(CONVERT_TZ(p.archived_at, '+00:00', '+08:00'), 1) = YEARWEEK(CONVERT_TZ(NOW(), '+00:00', '+08:00'), 1) - 1";
            break;
        case 'This Month':
            $query .= " AND MONTH(CONVERT_TZ(p.archived_at, '+00:00', '+08:00')) = MONTH(CONVERT_TZ(NOW(), '+00:00', '+08:00'))
                        AND YEAR(CONVERT_TZ(p.archived_at, '+00:00', '+08:00')) = YEAR(CONVERT_TZ(NOW(), '+00:00', '+08:00'))";
            break;
        case 'Last Month':
            $query .= " AND MONTH(CONVERT_TZ(p.archived_at, '+00:00', '+08:00')) = MONTH(CONVERT_TZ(NOW(), '+00:00', '+08:00')) - 1
                        AND YEAR(CONVERT_TZ(p.archived_at, '+00:00', '+08:00')) = YEAR(CONVERT_TZ(NOW(), '+00:00', '+08:00'))";
            break;
    }

    // 🔠 Sorting logic
    if ($category === 'Name' || $sort === 'name_asc') {
        $query .= " ORDER BY p.product_name ASC";
    } elseif ($category === 'Recently Added' || $sort === 'recently_archived') {
        $query .= " ORDER BY p.archived_at DESC";
    } else {
        $query .= " ORDER BY p.archived_at DESC";
    }

    try {
        $stmt = $conn->prepare($query);
        $stmt->execute($params);
        $products = $stmt->fetchAll(PDO::FETCH_ASSOC);

        echo json_encode(['success' => true, 'data' => $products]);
    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'message' => 'Error fetching archived products: ' . $e->getMessage()
        ]);
    }
}

// Permanent delete (only from archive page)
function permanentDeleteProduct($conn, $user_role, $user_id) {
    if ($user_role !== 'admin') {
        echo json_encode(['success' => false, 'message' => 'Permission denied. Only admins can delete products.']);
        return;
    }

    $ids = $_POST['ids'] ?? [];

    if (empty($ids) || !is_array($ids)) {
        echo json_encode(['success' => false, 'message' => 'No products selected for deletion']);
        return;
    }

    try {
        $conn->beginTransaction();

        // Get product names and images before deletion for logging
        $placeholders = str_repeat('?,', count($ids) - 1) . '?';
        $stmt = $conn->prepare("SELECT product_name, product_image FROM products WHERE id IN ($placeholders) AND archived = 1");
        $stmt->execute($ids);
        $products = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Delete product_batches first
        $stmt_batches = $conn->prepare("DELETE FROM product_batches WHERE product_id IN ($placeholders)");
        $stmt_batches->execute($ids);

        // Delete products permanently
        $stmt = $conn->prepare("DELETE FROM products WHERE id IN ($placeholders) AND archived = 1");
        $stmt->execute($ids);

        $deleted_count = $stmt->rowCount();

        // Delete product images
        foreach ($products as $product) {
            if ($product['product_image'] && file_exists($product['product_image'])) {
                unlink($product['product_image']);
            }
            // Log the activity
            logActivity($conn, $user_id, $user_role, 'Deleted', $product['product_name'], 'Product permanently deleted from archive');
        }

        $conn->commit();
        echo json_encode(['success' => true, 'message' => "$deleted_count product(s) permanently deleted"]);

    } catch (Exception $e) {
        $conn->rollBack();
        echo json_encode(['success' => false, 'message' => 'Error deleting products: ' . $e->getMessage()]);
    }
}

function getRecentTransactions($conn) {
    try {
        $stmt = $conn->prepare("
            SELECT 
                st.transaction_date,
                st.transaction_type,
                st.quantity,
                p.product_name,
                p.category,
                CASE 
                    WHEN u.role = 'staff' AND u.staff_number IS NOT NULL 
                        THEN UPPER(CONCAT('STAFF ', u.staff_number))
                    WHEN u.role IS NOT NULL
                        THEN UPPER(u.role)
                    ELSE 'SYSTEM'
            END AS role_display
            FROM stock_transactions st
            JOIN products p ON st.product_id = p.id
            LEFT JOIN users u ON st.user_id = u.id
            WHERE p.archived = 0
            ORDER BY st.transaction_date DESC
            LIMIT 10
        ");
        $stmt->execute();
        $transactions = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo json_encode(['success' => true, 'data' => $transactions]);
    } catch (Exception $e) {
        error_log("getRecentTransactions error: " . $e->getMessage());
        echo json_encode(['success' => false, 'message' => 'Error fetching transactions: ' . $e->getMessage()]);
    }
}

function getProduct($conn) {
    $id = intval($_POST['id'] ?? 0);
    $barcode = trim($_POST['barcode'] ?? '');
    
    try {
        if ($id > 0) {
            $stmt = $conn->prepare("
                SELECT p.*, pb.batch_no
                FROM products p
                LEFT JOIN (
                    SELECT pb1.product_id, pb1.batch_no
                    FROM product_batches pb1
                    WHERE pb1.id = (
                        SELECT MAX(pb2.id) FROM product_batches pb2 WHERE pb2.product_id = pb1.product_id
                    )
                ) pb ON p.id = pb.product_id
                WHERE p.id = ?
            ");
            $stmt->execute([$id]);
            $product = $stmt->fetch(PDO::FETCH_ASSOC);
        } elseif ($barcode !== '') {
            $stmt = $conn->prepare("
                SELECT p.*, pb.batch_no
                FROM products p
                LEFT JOIN (
                    SELECT pb1.product_id, pb1.batch_no
                    FROM product_batches pb1
                    WHERE pb1.id = (
                        SELECT MAX(pb2.id) FROM product_batches pb2 WHERE pb2.product_id = pb1.product_id
                    )
                ) pb ON p.id = pb.product_id
                WHERE p.barcode = ?
            ");
            $stmt->execute([$barcode]);
            $product = $stmt->fetch(PDO::FETCH_ASSOC);
        } else {
            echo json_encode(['success' => false, 'message' => 'Invalid request']);
            return;
        }

        if ($product) {
            echo json_encode(['success' => true, 'data' => $product]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Product not found']);
        }
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
    }
}

function getAllProducts($conn) {
    $search = trim($_POST['search'] ?? '');
    $status = $_POST['status'] ?? '';
    $location = $_POST['location'] ?? '';
    $sort = $_POST['sort'] ?? '';
    $category = $_POST['category'] ?? '';
    
    $query = "
        SELECT p.*, pb.batch_no
        FROM products p
        LEFT JOIN (
            SELECT pb1.product_id, pb1.batch_no
            FROM product_batches pb1
            WHERE pb1.id = (
                SELECT MAX(pb2.id) FROM product_batches pb2 WHERE pb2.product_id = pb1.product_id
            )
        ) pb ON p.id = pb.product_id
        WHERE p.archived = 0";
    
    $params = [];
    
    if (!empty($search)) {
        $query .= " AND (p.product_name LIKE ? OR p.barcode LIKE ?)";
        $params[] = "%$search%";
        $params[] = "%$search%";
    }
    
    if (!empty($status)) {
        $query .= " AND p.status = ?";
        $params[] = $status;
    }
    
    if (!empty($location)) {
        $query .= " AND p.storage_location = ?";
        $params[] = $location;
    }

    // CATEGORY FILTER
    if (!empty($category)) {
        $query .= " AND p.category = ?";
        $params[] = $category;
    }
    
    if (!empty($status)) {
        $query .= " AND p.status = ?";
        $params[] = $status;
    }
    
    if (!empty($location)) {
        $query .= " AND p.storage_location = ?";
        $params[] = $location;
    }
    
    // Sorting logic
    switch($sort) {
        case 'sortName':
            $query .= " ORDER BY p.product_name ASC";
            break;
        case 'highStock':
            $query .= " ORDER BY p.quantity DESC";
            break;
        case 'LowStock':
            $query .= " ORDER BY p.quantity ASC";
            break;
        default:
            $query .= " ORDER BY p.created_at DESC";
    }
    
    try {
        $stmt = $conn->prepare($query);
        $stmt->execute($params);
        $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo json_encode(['success' => true, 'data' => $products]);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
    }
}

function getRecentProducts($conn) {
    try {
        $stmt = $conn->prepare("SELECT product_name, quantity, category, created_at 
                                FROM products 
                                WHERE archived = 0
                                ORDER BY created_at DESC 
                                LIMIT 7");
        $stmt->execute();
        $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode(['success' => true, 'data' => $products]);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
    }
}

function getCategoryStock($conn) {
    try {
        $stmt = $conn->prepare("SELECT category, SUM(quantity) as total FROM products WHERE archived = 0 GROUP BY category");
        $stmt->execute();
        $result = $stmt->fetchAll(PDO::FETCH_ASSOC);

        echo json_encode([
            'success' => true,
            'data' => $result
        ]);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
    }
}

//DASHBOARD ANALYTICS
//function to get dashboard statistics
function getDashboardStats($conn) {
    try {
        // Get total products count (excluding archived)
        $stmt = $conn->prepare("SELECT COUNT(*) as total_products FROM products WHERE archived = 0");
        $stmt->execute();
        $totalProducts = $stmt->fetch(PDO::FETCH_ASSOC)['total_products'];
        
        // Get low stock items (excluding archived)
        $stmt = $conn->prepare(" SELECT COUNT(*) as low_stock FROM products WHERE archived = 0 AND quantity > 0 AND quantity <= 10 AND category != 'Equipment' AND (expiration_date IS NULL OR expiration_date >= CURDATE())");
        $stmt->execute();
        $lowStock = $stmt->fetch(PDO::FETCH_ASSOC)['low_stock'];
        
        // Get out of stock items (excluding archived)
        $stmt = $conn->prepare("SELECT COUNT(*) as out_of_stock FROM products WHERE archived = 0 AND quantity = 0");
        $stmt->execute();
        $outOfStock = $stmt->fetch(PDO::FETCH_ASSOC)['out_of_stock'];
        
        // Get expired items (excluding archived)
        $stmt = $conn->prepare("SELECT COUNT(*) as expired FROM products WHERE archived = 0 AND expiration_date IS NOT NULL AND expiration_date < CURDATE()");
        $stmt->execute();
        $expired = $stmt->fetch(PDO::FETCH_ASSOC)['expired'];
        
        echo json_encode([
            'success' => true,
            'data' => [
                'total_products' => $totalProducts,
                'low_stock' => $lowStock,
                'out_of_stock' => $outOfStock,
                'expired' => $expired
            ]
        ]);
        
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Error fetching dashboard stats: ' . $e->getMessage()]);
    }
}

function getTopInventoryItems($conn) {
    try {
        // Get total quantity to calculate percentages
        $stmtTotal = $conn->prepare("SELECT SUM(quantity) as total FROM products WHERE quantity > 0 AND archived = 0");
        $stmtTotal->execute();
        $total = $stmtTotal->fetch(PDO::FETCH_ASSOC)['total'] ?: 1; // Avoid division by zero

        $stmt = $conn->prepare("
            SELECT product_name, quantity, category,
                   ROUND((quantity / ?) * 100, 1) as percentage
            FROM products
            WHERE quantity > 0 AND archived = 0
            ORDER BY quantity DESC
            LIMIT 3
        ");
        $stmt->execute([$total]);
        $products = $stmt->fetchAll(PDO::FETCH_ASSOC);

        echo json_encode([
            'success' => true,
            'data' => $products
        ]);
    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'message' => 'Error fetching top inventory items: ' . $e->getMessage()
        ]);
    }
}

function getStockTrends($conn) {
    try {
        // Ensure PHP uses Philippine time
        date_default_timezone_set('Asia/Manila');
        $tz = new DateTimeZone('Asia/Manila');

        $now = new DateTime('now', $tz);
        
        $labels = [];
        $stockInData = [];
        $stockOutData = [];
        
        // Show last 4 weeks (rolling window)
        $weeksData = [];
        
        for ($i = 3; $i >= 0; $i--) {
            // Calculate week start (7 days back for each iteration)
            $weekEnd = clone $now;
            $weekEnd->modify('-' . ($i * 7) . ' days');
            
            $weekStart = clone $weekEnd;
            $weekStart->modify('-6 days');
            
            // Get month and week number
            $monthName = $weekStart->format('M');
            $dayOfMonth = (int)$weekStart->format('j');
            $weekOfMonth = ceil($dayOfMonth / 7);
            
            $weeksData[] = [
                'label' => $monthName . ' Week' . $weekOfMonth,
                'start' => $weekStart->format('Y-m-d'),
                'end' => $weekEnd->format('Y-m-d')
            ];
        }
        
        // Fetch data for each week
        foreach ($weeksData as $week) {
            $labels[] = $week['label'];
            
            // Stock In for this week
            $stmt = $conn->prepare("
                SELECT COALESCE(SUM(quantity), 0) as total
                FROM stock_transactions
                WHERE transaction_type = 'stock-in'
                AND DATE(CONVERT_TZ(transaction_date, '+00:00', '+08:00')) BETWEEN ? AND ?
            ");
            $stmt->execute([$week['start'], $week['end']]);
            $stockIn = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
            $stockInData[] = (int)$stockIn;
            
            // Stock Out for this week
            $stmt = $conn->prepare("
                SELECT COALESCE(SUM(quantity), 0) as total
                FROM stock_transactions
                WHERE transaction_type = 'stock-out'
                AND DATE(CONVERT_TZ(transaction_date, '+00:00', '+08:00')) BETWEEN ? AND ?
            ");
            $stmt->execute([$week['start'], $week['end']]);
            $stockOut = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
            $stockOutData[] = (int)$stockOut;
        }
        
        echo json_encode([
            'success' => true,
            'data' => [
                'labels' => $labels,
                'stock_in' => $stockInData,
                'stock_out' => $stockOutData
            ]
        ]);
        
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Error fetching stock trends: ' . $e->getMessage()]);
    }
}


function getActivityLogsAction($conn) {
    try {
        $dateFilter = $_POST['date_filter'] ?? null;
        $action = $_POST['action_filter'] ?? null;
        $role = $_POST['role_filter'] ?? null;
        $search = $_POST['search'] ?? null;

        // If getActivityLogs function exists in activity_logger.php
        if (function_exists('getActivityLogs')) {
            $logs = getActivityLogs($conn, $dateFilter, $action, $role, $search);
        } else {
            // Fallback: Direct query if function doesn't exist
            $query = "
                SELECT 
                    al.*,
                    u.email,
                    u.role as user_role
                FROM activity_log al
                LEFT JOIN users u ON al.user_id = u.id
                WHERE 1=1
            ";
            
            $params = [];
            
            if ($search) {
                $query .= " AND (al.product_name LIKE ? OR al.action LIKE ?)";
                $params[] = "%$search%";
                $params[] = "%$search%";
            }
            
            if ($action) {
                $query .= " AND al.action = ?";
                $params[] = $action;
            }
            
            if ($role) {
                $query .= " AND al.role = ?";
                $params[] = $role;
            }
            
            $query .= " ORDER BY al.timestamp DESC LIMIT 100";
            
            $stmt = $conn->prepare($query);
            $stmt->execute($params);
            $logs = $stmt->fetchAll(PDO::FETCH_ASSOC);
        }

        echo json_encode(['success' => true, 'data' => $logs]);
    } catch (Exception $e) {
        error_log("getActivityLogsAction error: " . $e->getMessage());
        echo json_encode(['success' => false, 'message' => 'Error fetching activity logs: ' . $e->getMessage()]);
    }
}


//REPORTS
// Get analytics data based on filter period
function getAnalyticsData($conn) {
    $period = $_POST['period'] ?? 'monthly';
    
    try {
        $data = [
            'summary' => getAnalyticsSummary($conn, $period),
            'stockDistribution' => getStockDistribution($conn, $period),
            'topItemsByCategory' => getTopItemsByCategory($conn, $period),
            'inventoryLevel' => getInventoryLevelOverTime($conn, $period),
            'topStocked' => getTopStockedItems($conn, $period),
            'frequentlyDispensed' => getFrequentlyDispensed($conn, $period),
            'dispensingTrend' => getDispensingTrend($conn, $period),
            'performanceComparison' => getPerformanceComparison($conn, $period),
            'stockInOut' => getStockInOut($conn, $period),
            'categoryTrend' => getCategoryStockTrend($conn, $period)
        ];
        
        echo json_encode(['success' => true, 'data' => $data]);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Error fetching analytics: ' . $e->getMessage()]);
    }
}

// Get summary statistics with comparisons
function getAnalyticsSummary($conn, $period) {
    $dateRange = getDateRangeForPeriod($period);
    $previousRange = getPreviousDateRange($period);
    
    // Ensure DB session uses Philippine timezone
    $conn->exec("SET time_zone = '+08:00'");
    
    // Current period - Total Items (cumulative based on created_at within period)
    $stmt = $conn->prepare("
        SELECT SUM(quantity) as total 
        FROM products 
        WHERE archived = 0 
        AND DATE(CONVERT_TZ(created_at, '+00:00', '+08:00')) BETWEEN ? AND ?
    ");
    $stmt->execute([$dateRange['start'], $dateRange['end']]);
    $totalItems = $stmt->fetch(PDO::FETCH_ASSOC)['total'] ?? 0;
    
    // Stock Received
    $stmt = $conn->prepare("
        SELECT SUM(quantity) as total 
        FROM stock_transactions 
        WHERE transaction_type = 'stock-in' 
        AND DATE(CONVERT_TZ(transaction_date, '+00:00', '+08:00')) BETWEEN ? AND ?
    ");
    $stmt->execute([$dateRange['start'], $dateRange['end']]);
    $stockReceived = $stmt->fetch(PDO::FETCH_ASSOC)['total'] ?? 0;
    
    // Stock Dispensed
    $stmt = $conn->prepare("
        SELECT SUM(quantity) as total 
        FROM stock_transactions 
        WHERE transaction_type = 'stock-out' 
        AND DATE(CONVERT_TZ(transaction_date, '+00:00', '+08:00')) BETWEEN ? AND ?
    ");
    $stmt->execute([$dateRange['start'], $dateRange['end']]);
    $stockDispensed = $stmt->fetch(PDO::FETCH_ASSOC)['total'] ?? 0;
    
    // Expired Items (within the period)
    $stmt = $conn->prepare("
        SELECT SUM(quantity) as total 
        FROM products 
        WHERE archived = 0 
        AND expiration_date IS NOT NULL 
        AND expiration_date BETWEEN ? AND ?
    ");
    $stmt->execute([$dateRange['start'], $dateRange['end']]);
    $expiredItems = $stmt->fetch(PDO::FETCH_ASSOC)['total'] ?? 0;
    
    // Calculate comparisons (except for yearly)
    $comparisons = [0, 0, 0, 0];
    if ($period !== 'yearly' && $previousRange) {
        // Previous total items
        $stmt = $conn->prepare("
            SELECT SUM(quantity) as total 
            FROM products 
            WHERE archived = 0 
            AND DATE(CONVERT_TZ(created_at, '+00:00', '+08:00')) BETWEEN ? AND ?
        ");
        $stmt->execute([$previousRange['start'], $previousRange['end']]);
        $prevTotalItems = $stmt->fetch(PDO::FETCH_ASSOC)['total'] ?? 0;
        
        // Previous stock received
        $stmt = $conn->prepare("
            SELECT SUM(quantity) as total 
            FROM stock_transactions 
            WHERE transaction_type = 'stock-in' 
            AND DATE(CONVERT_TZ(transaction_date, '+00:00', '+08:00')) BETWEEN ? AND ?
        ");
        $stmt->execute([$previousRange['start'], $previousRange['end']]);
        $prevStockReceived = $stmt->fetch(PDO::FETCH_ASSOC)['total'] ?? 0;
        
        // Previous stock dispensed
        $stmt = $conn->prepare("
            SELECT SUM(quantity) as total 
            FROM stock_transactions 
            WHERE transaction_type = 'stock-out' 
            AND DATE(CONVERT_TZ(transaction_date, '+00:00', '+08:00')) BETWEEN ? AND ?
        ");
        $stmt->execute([$previousRange['start'], $previousRange['end']]);
        $prevStockDispensed = $stmt->fetch(PDO::FETCH_ASSOC)['total'] ?? 0;
        
        // Previous expired items
        $stmt = $conn->prepare("
            SELECT SUM(quantity) as total 
            FROM products 
            WHERE archived = 0 
            AND expiration_date IS NOT NULL 
            AND expiration_date BETWEEN ? AND ?
        ");
        $stmt->execute([$previousRange['start'], $previousRange['end']]);
        $prevExpiredItems = $stmt->fetch(PDO::FETCH_ASSOC)['total'] ?? 0;
        
        // Calculate percentages
        $comparisons[0] = $prevTotalItems > 0 ? round((($totalItems - $prevTotalItems) / $prevTotalItems) * 100) : ($totalItems > 0 ? 100 : 0);
        $comparisons[1] = $prevStockReceived > 0 ? round((($stockReceived - $prevStockReceived) / $prevStockReceived) * 100) : ($stockReceived > 0 ? 100 : 0);
        $comparisons[2] = $prevStockDispensed > 0 ? round((($stockDispensed - $prevStockDispensed) / $prevStockDispensed) * 100) : ($stockDispensed > 0 ? 100 : 0);
        $comparisons[3] = $prevExpiredItems > 0 ? round((($expiredItems - $prevExpiredItems) / $prevExpiredItems) * 100) : ($expiredItems > 0 ? 100 : 0);
    }
    
    return [
        'totalItems' => (int)$totalItems,
        'stockReceived' => (int)$stockReceived,
        'stockDispensed' => (int)$stockDispensed,
        'expiredItems' => (int)$expiredItems,
        'comparisons' => $comparisons
    ];
}

// Helper function to get date range for current period
function getDateRangeForPeriod($period) {
    $tz = new DateTimeZone('Asia/Manila');
    $now = new DateTime('now', $tz);
    
    switch ($period) {
        case 'weekly':
            $start = new DateTime('monday this week', $tz);
            $end = clone $start;
            $end->modify('+6 days');
            break;
            
        case 'monthly':
            $start = new DateTime('first day of this month', $tz);
            $end = new DateTime('last day of this month', $tz);
            break;
            
        case 'quarterly':
            $currentMonth = (int)$now->format('n');
            $quarterStart = floor(($currentMonth - 1) / 3) * 3 + 1;
            $start = new DateTime($now->format('Y') . '-' . $quarterStart . '-01', $tz);
            $end = clone $start;
            $end->modify('+3 months -1 day');
            break;
            
        case 'halfyear':
            $currentMonth = (int)$now->format('n');
            $halfStart = $currentMonth <= 6 ? 1 : 7;
            $start = new DateTime($now->format('Y') . '-' . $halfStart . '-01', $tz);
            $end = clone $start;
            $end->modify('+6 months -1 day');
            break;
            
        case 'yearly':
            $start = new DateTime($now->format('Y') . '-01-01', $tz);
            $end = new DateTime($now->format('Y') . '-12-31', $tz);
            break;
            
        default:
            $start = clone $now;
            $end = clone $now;
    }
    
    return [
        'start' => $start->format('Y-m-d'),
        'end' => $end->format('Y-m-d')
    ];
}


// Helper function to get previous period date range
function getPreviousDateRange($period) {
    $now = new DateTime();
    
    switch ($period) {
        case 'weekly':
            $start = clone $now;
            $start->modify('sunday last week');
            $end = clone $start;
            $end->modify('+6 days');
            break;
            
        case 'monthly':
            $start = new DateTime('first day of last month');
            $end = new DateTime('last day of last month');
            break;
            
        case 'quarterly':
            $currentMonth = (int)$now->format('n');
            $quarterStart = floor(($currentMonth - 1) / 3) * 3 + 1;
            $prevQuarterStart = $quarterStart - 3;
            if ($prevQuarterStart < 1) {
                $prevQuarterStart += 12;
                $year = (int)$now->format('Y') - 1;
            } else {
                $year = (int)$now->format('Y');
            }
            $start = new DateTime($year . '-' . $prevQuarterStart . '-01');
            $end = clone $start;
            $end->modify('+3 months -1 day');
            break;
            
        case 'halfyear':
            $currentMonth = (int)$now->format('n');
            $halfStart = $currentMonth <= 6 ? 1 : 7;
            $prevHalfStart = $halfStart - 6;
            if ($prevHalfStart < 1) {
                $prevHalfStart += 12;
                $year = (int)$now->format('Y') - 1;
            } else {
                $year = (int)$now->format('Y');
            }
            $start = new DateTime($year . '-' . $prevHalfStart . '-01');
            $end = clone $start;
            $end->modify('+6 months -1 day');
            break;
            
        case 'yearly':
            return null;
            
        default:
            return null;
    }
    
    return [
        'start' => $start->format('Y-m-d'),
        'end' => $end->format('Y-m-d')
    ];
}

// Get stock distribution by category (DYNAMIC by period)
function getStockDistribution($conn, $period) {
    $dateRange = getDateRangeForPeriod($period);
    
    $stmt = $conn->prepare("
        SELECT category, SUM(quantity) as total 
        FROM products 
        WHERE archived = 0 
        AND created_at BETWEEN ? AND ?
        GROUP BY category
    ");
    $stmt->execute([$dateRange['start'], $dateRange['end']]);
    $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $labels = [];
    $data = [];
    foreach ($results as $row) {
        $labels[] = $row['category'];
        $data[] = (int)$row['total'];
    }
    
    return ['labels' => $labels, 'data' => $data];
}

//Get top items by category
function getTopItemsByCategory($conn, $period) {
    $dateRange = getDateRangeForPeriod($period);
    
    // Get top 1 item from each category
    $stmt = $conn->prepare("
        (SELECT product_name, quantity, category 
         FROM products 
         WHERE archived = 0 
         AND category = 'Medicine'
         AND created_at BETWEEN ? AND ?
         ORDER BY quantity DESC 
         LIMIT 1)
        UNION ALL
        (SELECT product_name, quantity, category 
         FROM products 
         WHERE archived = 0 
         AND category = 'Supplies'
         AND created_at BETWEEN ? AND ?
         ORDER BY quantity DESC 
         LIMIT 1)
        UNION ALL
        (SELECT product_name, quantity, category 
         FROM products 
         WHERE archived = 0 
         AND category = 'Equipment'
         AND created_at BETWEEN ? AND ?
         ORDER BY quantity DESC 
         LIMIT 1)
    ");
    $stmt->execute([
        $dateRange['start'], $dateRange['end'],
        $dateRange['start'], $dateRange['end'],
        $dateRange['start'], $dateRange['end']
    ]);
    $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $labels = [];
    $medicine = [];
    $supplies = [];
    $equipment = [];
    
    foreach ($results as $row) {
        $labels[] = $row['product_name'];
        
        // Assign quantity to the appropriate category array
        switch ($row['category']) {
            case 'Medicine':
                $medicine[] = (int)$row['quantity'];
                $supplies[] = 0;
                $equipment[] = 0;
                break;
            case 'Supplies':
                $medicine[] = 0;
                $supplies[] = (int)$row['quantity'];
                $equipment[] = 0;
                break;
            case 'Equipment':
                $medicine[] = 0;
                $supplies[] = 0;
                $equipment[] = (int)$row['quantity'];
                break;
        }
    }
    
    return [
        'labels' => $labels,
        'medicine' => $medicine,
        'supplies' => $supplies,
        'equipment' => $equipment
    ];
}

// Get inventory level over time
function getInventoryLevelOverTime($conn, $period) {
    $labels = [];
    $data = [];
    $now = new DateTime();
    $dateRange = getDateRangeForPeriod($period);
    $periodStart = new DateTime($dateRange['start']);
    $periodEnd = new DateTime($dateRange['end']);
    
    switch ($period) {
        case 'weekly':
            for ($i = 0; $i < 7; $i++) {
                $date = clone $periodStart;
                $date->modify("+$i days");
                $labels[] = $date->format('l');
                
                if ($date <= $now && $date <= $periodEnd) {
                    $stmt = $conn->prepare("
                        SELECT SUM(quantity) as total 
                        FROM products 
                        WHERE archived = 0 
                        AND DATE(created_at) = ?
                    ");
                    $stmt->execute([$date->format('Y-m-d')]);
                    $data[] = (int)($stmt->fetch(PDO::FETCH_ASSOC)['total'] ?? 0);
                } else {
                    $data[] = 0;
                }
            }
            break;
            
        case 'monthly':
            for ($week = 1; $week <= 4; $week++) {
                $labels[] = "Week $week";
                $weekStart = clone $periodStart;
                $weekStart->modify("+" . (($week - 1) * 7) . " days");
                $weekEnd = clone $weekStart;
                $weekEnd->modify('+6 days');
                
                if ($weekEnd > $periodEnd) $weekEnd = $periodEnd;
                
                if ($weekStart <= $now) {
                    $endDate = $weekEnd > $now ? $now : $weekEnd;
                    $stmt = $conn->prepare("
                        SELECT SUM(quantity) as total 
                        FROM products 
                        WHERE archived = 0 
                        AND DATE(created_at) BETWEEN ? AND ?
                    ");
                    $stmt->execute([$weekStart->format('Y-m-d'), $endDate->format('Y-m-d')]);
                    $data[] = (int)($stmt->fetch(PDO::FETCH_ASSOC)['total'] ?? 0);
                } else {
                    $data[] = 0;
                }
            }
            break;
            
        case 'quarterly':
            $currentMonth = (int)$periodStart->format('n');
            for ($i = 0; $i < 3; $i++) {
                $monthNum = $currentMonth + $i;
                $date = new DateTime($periodStart->format('Y') . '-' . $monthNum . '-01');
                $labels[] = $date->format('M');
                
                $monthEnd = clone $date;
                $monthEnd->modify('last day of this month');
                
                if ($date <= $now) {
                    $endDate = $monthEnd > $now ? $now : $monthEnd;
                    $stmt = $conn->prepare("
                        SELECT SUM(quantity) as total 
                        FROM products 
                        WHERE archived = 0 
                        AND DATE(created_at) BETWEEN ? AND ?
                    ");
                    $stmt->execute([$date->format('Y-m-d'), $endDate->format('Y-m-d')]);
                    $data[] = (int)($stmt->fetch(PDO::FETCH_ASSOC)['total'] ?? 0);
                } else {
                    $data[] = 0;
                }
            }
            break;
            
        case 'halfyear':
            $currentMonth = (int)$periodStart->format('n');
            for ($i = 0; $i < 6; $i++) {
                $monthNum = $currentMonth + $i;
                $date = new DateTime($periodStart->format('Y') . '-' . $monthNum . '-01');
                $labels[] = $date->format('M');
                
                $monthEnd = clone $date;
                $monthEnd->modify('last day of this month');
                
                if ($date <= $now) {
                    $endDate = $monthEnd > $now ? $now : $monthEnd;
                    $stmt = $conn->prepare("
                        SELECT SUM(quantity) as total 
                        FROM products 
                        WHERE archived = 0 
                        AND DATE(created_at) BETWEEN ? AND ?
                    ");
                    $stmt->execute([$date->format('Y-m-d'), $endDate->format('Y-m-d')]);
                    $data[] = (int)($stmt->fetch(PDO::FETCH_ASSOC)['total'] ?? 0);
                } else {
                    $data[] = 0;
                }
            }
            break;
            
        case 'yearly':
            for ($month = 1; $month <= 12; $month++) {
                $date = new DateTime($periodStart->format('Y') . '-' . $month . '-01');
                $labels[] = $date->format('M');
                
                $monthEnd = clone $date;
                $monthEnd->modify('last day of this month');
                
                if ($date <= $now) {
                    $endDate = $monthEnd > $now ? $now : $monthEnd;
                    $stmt = $conn->prepare("
                        SELECT SUM(quantity) as total 
                        FROM products 
                        WHERE archived = 0 
                        AND DATE(created_at) BETWEEN ? AND ?
                    ");
                    $stmt->execute([$date->format('Y-m-d'), $endDate->format('Y-m-d')]);
                    $data[] = (int)($stmt->fetch(PDO::FETCH_ASSOC)['total'] ?? 0);
                } else {
                    $data[] = 0;
                }
            }
            break;
    }
    
    return ['labels' => $labels, 'data' => $data];
}

// Get top 5 stocked items
function getTopStockedItems($conn, $period) {
    $dateRange = getDateRangeForPeriod($period);
    
    $stmt = $conn->prepare("
        SELECT product_name, quantity 
        FROM products 
        WHERE archived = 0 
        AND quantity > 0 
        AND created_at BETWEEN ? AND ?
        ORDER BY quantity DESC 
        LIMIT 5
    ");
    $stmt->execute([$dateRange['start'], $dateRange['end']]);
    $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $labels = [];
    $data = [];
    foreach ($results as $row) {
        $labels[] = $row['product_name'];
        $data[] = (int)$row['quantity'];
    }
    
    return ['labels' => $labels, 'data' => $data];
}

// Get frequently dispensed items
function getFrequentlyDispensed($conn, $period) {
    $dateRange = getDateRangeForPeriod($period);
    
    $stmt = $conn->prepare("
        SELECT p.product_name, SUM(st.quantity) as total 
        FROM stock_transactions st
        JOIN products p ON st.product_id = p.id
        WHERE st.transaction_type = 'stock-out' 
        AND st.transaction_date BETWEEN ? AND ?
        GROUP BY st.product_id, p.product_name
        ORDER BY total DESC
        LIMIT 5
    ");
    $stmt->execute([$dateRange['start'], $dateRange['end']]);
    $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $labels = [];
    $data = [];
    foreach ($results as $row) {
        $labels[] = $row['product_name'];
        $data[] = (int)$row['total'];
    }
    
    return ['labels' => $labels, 'data' => $data];
}

// Get dispensing trend
function getDispensingTrend($conn, $period) {
    // Ensure DB session uses Philippine timezone
    $conn->exec("SET time_zone = '+08:00'");
    
    $labels = [];
    $data = [];
    $now = new DateTime('now', new DateTimeZone('Asia/Manila'));
    $dateRange = getDateRangeForPeriod($period);
    $periodStart = new DateTime($dateRange['start'], new DateTimeZone('Asia/Manila'));
    $periodEnd = new DateTime($dateRange['end'], new DateTimeZone('Asia/Manila'));
    
    switch ($period) {
        case 'weekly':
            for ($i = 0; $i < 7; $i++) {
                $date = clone $periodStart;
                $date->modify("+$i days");
                $labels[] = $date->format('D');
                
                if ($date <= $now && $date <= $periodEnd) {
                    $stmt = $conn->prepare("
                        SELECT SUM(quantity) as total 
                        FROM stock_transactions 
                        WHERE transaction_type = 'stock-out' 
                        AND DATE(CONVERT_TZ(transaction_date, '+00:00', '+08:00')) = ?
                    ");
                    $stmt->execute([$date->format('Y-m-d')]);
                    $data[] = (int)($stmt->fetch(PDO::FETCH_ASSOC)['total'] ?? 0);
                } else {
                    $data[] = 0;
                }
            }
            break;
            
        case 'monthly':
            for ($week = 1; $week <= 4; $week++) {
                $labels[] = "Week $week";
                $weekStart = clone $periodStart;
                $weekStart->modify("+" . (($week - 1) * 7) . " days");
                $weekEnd = clone $weekStart;
                $weekEnd->modify('+6 days');
                
                if ($weekEnd > $periodEnd) $weekEnd = $periodEnd;
                
                if ($weekStart <= $now) {
                    $endDate = $weekEnd > $now ? $now : $weekEnd;
                    $stmt = $conn->prepare("
                        SELECT SUM(quantity) as total 
                        FROM stock_transactions 
                        WHERE transaction_type = 'stock-out' 
                        AND DATE(CONVERT_TZ(transaction_date, '+00:00', '+08:00')) BETWEEN ? AND ?
                    ");
                    $stmt->execute([$weekStart->format('Y-m-d'), $endDate->format('Y-m-d')]);
                    $data[] = (int)($stmt->fetch(PDO::FETCH_ASSOC)['total'] ?? 0);
                } else {
                    $data[] = 0;
                }
            }
            break;
            
        default:
            $inventoryData = getInventoryLevelOverTime($conn, $period);
            return $inventoryData;
    }
    
    return ['labels' => $labels, 'data' => $data];
}

// Get performance comparison - ONLY MEDICINES (Top vs Slow)
function getPerformanceComparison($conn, $period) {
    $dateRange = getDateRangeForPeriod($period);
    
    // Get top moving medicine (most dispensed)
    $stmt = $conn->prepare("
        SELECT p.product_name, SUM(st.quantity) as total 
        FROM stock_transactions st
        JOIN products p ON st.product_id = p.id
        WHERE st.transaction_type = 'stock-out' 
        AND p.category = 'Medicine'
        AND st.transaction_date BETWEEN ? AND ?
        GROUP BY st.product_id, p.product_name
        ORDER BY total DESC
        LIMIT 1
    ");
    $stmt->execute([$dateRange['start'], $dateRange['end']]);
    $topMedicine = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // Get slow moving medicine (least dispensed but in stock)
    $stmt = $conn->prepare("
        SELECT p.product_name, p.quantity as total 
        FROM products p
        LEFT JOIN (
            SELECT product_id, SUM(quantity) as dispensed
            FROM stock_transactions 
            WHERE transaction_type = 'stock-out' 
            AND transaction_date BETWEEN ? AND ?
            GROUP BY product_id
        ) st ON p.id = st.product_id
        WHERE p.archived = 0 
        AND p.category = 'Medicine'
        AND p.quantity > 0
        ORDER BY COALESCE(st.dispensed, 0) ASC, p.quantity DESC
        LIMIT 1
    ");
    $stmt->execute([$dateRange['start'], $dateRange['end']]);
    $slowMedicine = $stmt->fetch(PDO::FETCH_ASSOC);
    
    $labels = [];
    $data = [];
    $colors = [];
    
    if ($topMedicine) {
        $labels[] = $topMedicine['product_name'];
        $data[] = (int)$topMedicine['total'];
        $colors[] = '#22c55e'; // Green
    }
    
    if ($slowMedicine) {
        $labels[] = $slowMedicine['product_name'];
        $data[] = (int)$slowMedicine['total'];
        $colors[] = '#ef4444'; // Red
    }
    
    return [
        'labels' => $labels,
        'data' => $data,
        'colors' => $colors
    ];
}

// Get stock in/out flow
function getStockInOut($conn, $period) {
    // Ensure DB session uses Philippine timezone
    $conn->exec("SET time_zone = '+08:00'");
    
    $labels = [];
    $stockIn = [];
    $stockOut = [];
    $now = new DateTime('now', new DateTimeZone('Asia/Manila'));
    $dateRange = getDateRangeForPeriod($period);
    $periodStart = new DateTime($dateRange['start'], new DateTimeZone('Asia/Manila'));
    $periodEnd = new DateTime($dateRange['end'], new DateTimeZone('Asia/Manila'));
    
    switch ($period) {
        case 'weekly':
            for ($i = 0; $i < 7; $i++) {
                $date = clone $periodStart;
                $date->modify("+$i days");
                $labels[] = $date->format('D');
                
                if ($date <= $now && $date <= $periodEnd) {
                    // Stock In
                    $stmt = $conn->prepare("
                        SELECT SUM(quantity) as total 
                        FROM stock_transactions 
                        WHERE transaction_type = 'stock-in' 
                        AND DATE(CONVERT_TZ(transaction_date, '+00:00', '+08:00')) = ?
                    ");
                    $stmt->execute([$date->format('Y-m-d')]);
                    $stockIn[] = (int)($stmt->fetch(PDO::FETCH_ASSOC)['total'] ?? 0);
                    
                    // Stock Out
                    $stmt = $conn->prepare("
                        SELECT SUM(quantity) as total 
                        FROM stock_transactions 
                        WHERE transaction_type = 'stock-out' 
                        AND DATE(CONVERT_TZ(transaction_date, '+00:00', '+08:00')) = ?
                    ");
                    $stmt->execute([$date->format('Y-m-d')]);
                    $stockOut[] = (int)($stmt->fetch(PDO::FETCH_ASSOC)['total'] ?? 0);
                } else {
                    $stockIn[] = 0;
                    $stockOut[] = 0;
                }
            }
            break;
            
        case 'monthly':
            for ($week = 1; $week <= 4; $week++) {
                $labels[] = "Week $week";
                $weekStart = clone $periodStart;
                $weekStart->modify("+" . (($week - 1) * 7) . " days");
                $weekEnd = clone $weekStart;
                $weekEnd->modify('+6 days');
                
                if ($weekEnd > $periodEnd) $weekEnd = $periodEnd;
                
                if ($weekStart <= $now) {
                    $endDate = $weekEnd > $now ? $now : $weekEnd;
                    
                    // Stock In
                    $stmt = $conn->prepare("
                        SELECT SUM(quantity) as total 
                        FROM stock_transactions 
                        WHERE transaction_type = 'stock-in' 
                        AND DATE(CONVERT_TZ(transaction_date, '+00:00', '+08:00')) BETWEEN ? AND ?
                    ");
                    $stmt->execute([$weekStart->format('Y-m-d'), $endDate->format('Y-m-d')]);
                    $stockIn[] = (int)($stmt->fetch(PDO::FETCH_ASSOC)['total'] ?? 0);
                    
                    // Stock Out
                    $stmt = $conn->prepare("
                        SELECT SUM(quantity) as total 
                        FROM stock_transactions 
                        WHERE transaction_type = 'stock-out' 
                        AND DATE(CONVERT_TZ(transaction_date, '+00:00', '+08:00')) BETWEEN ? AND ?
                    ");
                    $stmt->execute([$weekStart->format('Y-m-d'), $endDate->format('Y-m-d')]);
                    $stockOut[] = (int)($stmt->fetch(PDO::FETCH_ASSOC)['total'] ?? 0);
                } else {
                    $stockIn[] = 0;
                    $stockOut[] = 0;
                }
            }
            break;
            
        default:
            $timeData = getInventoryLevelOverTime($conn, $period);
            $labels = $timeData['labels'];
            
            // Get detailed data for each label period
            foreach ($labels as $index => $label) {
                $dateInfo = getDateInfoForLabel($period, $index, $periodStart);
                
                if ($dateInfo['start'] <= $now) {
                    $endDate = $dateInfo['end'] > $now ? $now : $dateInfo['end'];
                    
                    // Stock In
                    $stmt = $conn->prepare("
                        SELECT SUM(quantity) as total 
                        FROM stock_transactions 
                        WHERE transaction_type = 'stock-in' 
                        AND DATE(CONVERT_TZ(transaction_date, '+00:00', '+08:00')) BETWEEN ? AND ?
                    ");
                    $stmt->execute([$dateInfo['start']->format('Y-m-d'), $endDate->format('Y-m-d')]);
                    $stockIn[] = (int)($stmt->fetch(PDO::FETCH_ASSOC)['total'] ?? 0);
                    
                    // Stock Out
                    $stmt = $conn->prepare("
                        SELECT SUM(quantity) as total 
                        FROM stock_transactions 
                        WHERE transaction_type = 'stock-out' 
                        AND DATE(CONVERT_TZ(transaction_date, '+00:00', '+08:00')) BETWEEN ? AND ?
                    ");
                    $stmt->execute([$dateInfo['start']->format('Y-m-d'), $endDate->format('Y-m-d')]);
                    $stockOut[] = (int)($stmt->fetch(PDO::FETCH_ASSOC)['total'] ?? 0);
                } else {
                    $stockIn[] = 0;
                    $stockOut[] = 0;
                }
            }
    }
    
    return [
        'labels' => $labels,
        'stockIn' => $stockIn,
        'stockOut' => $stockOut
    ];
}

// Get category stock trend
function getCategoryStockTrend($conn, $period) {
    // Always use Philippine time
    $tz = new DateTimeZone('Asia/Manila');
    $now = new DateTime('now', $tz);

    // Get date range for the given period (already fixed)
    $dateRange = getDateRangeForPeriod($period);
    $periodStart = new DateTime($dateRange['start'], $tz);
    $periodEnd   = new DateTime($dateRange['end'], $tz);
    
    $labels = [];
    $datasets = [];
    $categories = ['Medicine', 'Supplies', 'Equipment'];
    
    // Build labels depending on period
    if ($period === 'yearly') {
        for ($month = 1; $month <= 12; $month++) {
            $labels[] = (new DateTime($periodStart->format('Y') . "-$month-01", $tz))->format('M');
        }
    } else {
        // This assumes you already generate appropriate labels elsewhere
        $inventoryData = getInventoryLevelOverTime($conn, $period);
        $labels = $inventoryData['labels'];
    }

    // Ensure DB session uses same timezone
    $conn->exec("SET time_zone = '+08:00'");

    foreach ($categories as $category) {
        $data = [];
        
        switch ($period) {
            case 'weekly':
                for ($i = 0; $i < 7; $i++) {
                    $date = clone $periodStart;
                    $date->modify("+$i days");

                    if ($date <= $now && $date <= $periodEnd) {
                        $stmt = $conn->prepare("
                            SELECT SUM(quantity) AS total
                            FROM products
                            WHERE archived = 0
                            AND category = ?
                            AND DATE(CONVERT_TZ(created_at, '+00:00', '+08:00')) = ?
                        ");
                        $stmt->execute([$category, $date->format('Y-m-d')]);
                        $data[] = (int)($stmt->fetch(PDO::FETCH_ASSOC)['total'] ?? 0);
                    } else {
                        $data[] = 0;
                    }
                }
                break;
                
            case 'monthly':
                for ($week = 1; $week <= 4; $week++) {
                    $weekStart = clone $periodStart;
                    $weekStart->modify('+' . (($week - 1) * 7) . ' days');
                    $weekEnd = clone $weekStart;
                    $weekEnd->modify('+6 days');
                    if ($weekEnd > $periodEnd) $weekEnd = $periodEnd;
                    
                    if ($weekStart <= $now) {
                        $endDate = ($weekEnd > $now) ? $now : $weekEnd;
                        $stmt = $conn->prepare("
                            SELECT SUM(quantity) AS total
                            FROM products
                            WHERE archived = 0
                            AND category = ?
                            AND DATE(CONVERT_TZ(created_at, '+00:00', '+08:00'))
                                BETWEEN ? AND ?
                        ");
                        $stmt->execute([$category, $weekStart->format('Y-m-d'), $endDate->format('Y-m-d')]);
                        $data[] = (int)($stmt->fetch(PDO::FETCH_ASSOC)['total'] ?? 0);
                    } else {
                        $data[] = 0;
                    }
                }
                break;

            case 'quarterly':
                $currentMonth = (int)$periodStart->format('n');
                for ($i = 0; $i < 3; $i++) {
                    $monthNum = $currentMonth + $i;
                    $date = new DateTime($periodStart->format('Y') . "-$monthNum-01", $tz);
                    $monthEnd = clone $date;
                    $monthEnd->modify('last day of this month');
                    
                    if ($date <= $now) {
                        $endDate = ($monthEnd > $now) ? $now : $monthEnd;
                        $stmt = $conn->prepare("
                            SELECT SUM(quantity) AS total
                            FROM products
                            WHERE archived = 0
                            AND category = ?
                            AND DATE(CONVERT_TZ(created_at, '+00:00', '+08:00'))
                                BETWEEN ? AND ?
                        ");
                        $stmt->execute([$category, $date->format('Y-m-d'), $endDate->format('Y-m-d')]);
                        $data[] = (int)($stmt->fetch(PDO::FETCH_ASSOC)['total'] ?? 0);
                    } else {
                        $data[] = 0;
                    }
                }
                break;

            case 'halfyear':
                $currentMonth = (int)$periodStart->format('n');
                for ($i = 0; $i < 6; $i++) {
                    $monthNum = $currentMonth + $i;
                    $date = new DateTime($periodStart->format('Y') . "-$monthNum-01", $tz);
                    $monthEnd = clone $date;
                    $monthEnd->modify('last day of this month');
                    
                    if ($date <= $now) {
                        $endDate = ($monthEnd > $now) ? $now : $monthEnd;
                        $stmt = $conn->prepare("
                            SELECT SUM(quantity) AS total
                            FROM products
                            WHERE archived = 0
                            AND category = ?
                            AND DATE(CONVERT_TZ(created_at, '+00:00', '+08:00'))
                                BETWEEN ? AND ?
                        ");
                        $stmt->execute([$category, $date->format('Y-m-d'), $endDate->format('Y-m-d')]);
                        $data[] = (int)($stmt->fetch(PDO::FETCH_ASSOC)['total'] ?? 0);
                    } else {
                        $data[] = 0;
                    }
                }
                break;

            case 'yearly':
                for ($month = 1; $month <= 12; $month++) {
                    $date = new DateTime($periodStart->format('Y') . "-$month-01", $tz);
                    $monthEnd = clone $date;
                    $monthEnd->modify('last day of this month');
                    
                    if ($date <= $now) {
                        $endDate = ($monthEnd > $now) ? $now : $monthEnd;
                        $stmt = $conn->prepare("
                            SELECT SUM(quantity) AS total
                            FROM products
                            WHERE archived = 0
                            AND category = ?
                            AND DATE(CONVERT_TZ(created_at, '+00:00', '+08:00'))
                                BETWEEN ? AND ?
                        ");
                        $stmt->execute([$category, $date->format('Y-m-d'), $endDate->format('Y-m-d')]);
                        $data[] = (int)($stmt->fetch(PDO::FETCH_ASSOC)['total'] ?? 0);
                    } else {
                        $data[] = 0;
                    }
                }
                break;
        }
        
        $datasets[$category] = $data;
    }
    
    return [
        'labels'    => $labels,
        'medicine'  => $datasets['Medicine'],
        'supplies'  => $datasets['Supplies'],
        'equipment' => $datasets['Equipment']
    ];
}

// Helper function to get date info for label index
function getDateInfoForLabel($period, $index, $periodStart) {
    switch ($period) {
        case 'quarterly':
            $currentMonth = (int)$periodStart->format('n');
            $monthNum = $currentMonth + $index;
            $start = new DateTime($periodStart->format('Y') . '-' . $monthNum . '-01');
            $end = clone $start;
            $end->modify('last day of this month');
            break;
            
        case 'halfyear':
            $currentMonth = (int)$periodStart->format('n');
            $monthNum = $currentMonth + $index;
            $start = new DateTime($periodStart->format('Y') . '-' . $monthNum . '-01');
            $end = clone $start;
            $end->modify('last day of this month');
            break;
            
        case 'yearly':
            $monthNum = $index + 1;
            $start = new DateTime($periodStart->format('Y') . '-' . $monthNum . '-01');
            $end = clone $start;
            $end->modify('last day of this month');
            break;
            
        default:
            $start = $periodStart;
            $end = $periodStart;
    }
    
    return [
        'start' => $start,
        'end' => $end
    ];
}

?>