<?php
session_start();
require_once 'db.php';
require_once 'activity_logger.php';

// Check if user is logged in and is admin
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized access']);
    exit();
}

header('Content-Type: application/json');

$action = $_POST['action'] ?? '';

try {
    switch ($action) {
        case 'get_users':
            getUsers($conn);
            break;
        
        case 'get_next_staff_number':
            getNextStaffNumber($conn);
            break;
        
        case 'add_user':
            addUser($conn);
            break;
        
        case 'update_user':
            updateUser($conn);
            break;
        
        case 'deactivate_user':
            deactivateUser($conn);
            break;
        
        case 'activate_user':
            activateUser($conn);
            break;
        
        default:
            echo json_encode(['success' => false, 'message' => 'Invalid action']);
            break;
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Server error: ' . $e->getMessage()]);
}

function getUsers($conn) {
    try {
        $sql = "SELECT id, username, email, role, staff_number, joined_year, status, created_at 
                FROM users 
                ORDER BY 
                    CASE WHEN role = 'admin' THEN 0 ELSE 1 END,
                    staff_number ASC,
                    id ASC";
        $stmt = $conn->prepare($sql);
        $stmt->execute();
        $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo json_encode(['success' => true, 'data' => $users]);
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'Error fetching users: ' . $e->getMessage()]);
    }
}

function getNextStaffNumber($conn) {
    try {
        $sql = "SELECT MAX(staff_number) as max_number FROM users WHERE role = 'staff'";
        $stmt = $conn->prepare($sql);
        $stmt->execute();
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        
        $nextNumber = ($result['max_number'] ?? 0) + 1;
        
        echo json_encode(['success' => true, 'next_number' => $nextNumber]);
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'Error getting staff number: ' . $e->getMessage()]);
    }
}

function addUser($conn) {
    try {
        // Validate required fields
        $username = trim($_POST['username'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $password = trim($_POST['password'] ?? '');
        $role = trim($_POST['role'] ?? 'staff');
        $staff_number = $role === 'staff' ? ($_POST['staff_number'] ?? null) : null;
        $joined_year = $_POST['joined_year'] ?? date('Y');
        
        // Validation
        if (empty($username) || empty($email) || empty($password)) {
            echo json_encode(['success' => false, 'message' => 'All fields are required']);
            return;
        }
        
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            echo json_encode(['success' => false, 'message' => 'Invalid email format']);
            return;
        }
        
        if (strlen($password) < 6) {
            echo json_encode(['success' => false, 'message' => 'Password must be at least 6 characters']);
            return;
        }
        
        // Check if username already exists
        $checkSql = "SELECT id FROM users WHERE username = ?";
        $checkStmt = $conn->prepare($checkSql);
        $checkStmt->execute([$username]);
        if ($checkStmt->fetch()) {
            echo json_encode(['success' => false, 'message' => 'Username already exists']);
            return;
        }
        
        // Check if email already exists
        $checkSql = "SELECT id FROM users WHERE email = ?";
        $checkStmt = $conn->prepare($checkSql);
        $checkStmt->execute([$email]);
        if ($checkStmt->fetch()) {
            echo json_encode(['success' => false, 'message' => 'Email already exists']);
            return;
        }
        
        // If staff role, check if staff number is already taken
        if ($role === 'staff' && $staff_number) {
            $checkSql = "SELECT id FROM users WHERE role = 'staff' AND staff_number = ?";
            $checkStmt = $conn->prepare($checkSql);
            $checkStmt->execute([$staff_number]);
            if ($checkStmt->fetch()) {
                echo json_encode(['success' => false, 'message' => 'Staff number already exists']);
                return;
            }
        }
        
        // Insert new user (default status is 'active')
        $sql = "INSERT INTO users (username, email, password, role, staff_number, joined_year, status, created_at) 
                VALUES (?, ?, ?, ?, ?, ?, 'active', NOW())";
        $stmt = $conn->prepare($sql);
        $stmt->execute([
            $username,
            $email,
            $password, // Note: In production, use password_hash($password, PASSWORD_DEFAULT)
            $role,
            $staff_number,
            $joined_year
        ]);
        
        $newUserId = $conn->lastInsertId();
        
        // Log the activity
        $roleDisplay = $role === 'admin' ? 'Admin' : "Staff $staff_number";
        logActivity(
            $conn,
            $_SESSION['user_id'],
            $_SESSION['role'],
            'User Management',
            $newUserId,
            "Added new user: $username ($roleDisplay)"
        );
        
        echo json_encode([
            'success' => true,
            'message' => 'User added successfully',
            'user_id' => $newUserId
        ]);
        
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'Error adding user: ' . $e->getMessage()]);
    }
}

function updateUser($conn) {
    try {
        $userId = $_POST['user_id'] ?? 0;
        $username = trim($_POST['username'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $password = trim($_POST['password'] ?? '');
        $role = trim($_POST['role'] ?? 'staff');
        $staff_number = $role === 'staff' ? ($_POST['staff_number'] ?? null) : null;
        $joined_year = $_POST['joined_year'] ?? date('Y');
        
        // Validation
        if (empty($username) || empty($email)) {
            echo json_encode(['success' => false, 'message' => 'Username and email are required']);
            return;
        }
        
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            echo json_encode(['success' => false, 'message' => 'Invalid email format']);
            return;
        }
        
        // Check if user exists
        $checkSql = "SELECT username FROM users WHERE id = ?";
        $checkStmt = $conn->prepare($checkSql);
        $checkStmt->execute([$userId]);
        $existingUser = $checkStmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$existingUser) {
            echo json_encode(['success' => false, 'message' => 'User not found']);
            return;
        }
        
        // Check if username is taken by another user
        $checkSql = "SELECT id FROM users WHERE username = ? AND id != ?";
        $checkStmt = $conn->prepare($checkSql);
        $checkStmt->execute([$username, $userId]);
        if ($checkStmt->fetch()) {
            echo json_encode(['success' => false, 'message' => 'Username already exists']);
            return;
        }
        
        // Check if email is taken by another user
        $checkSql = "SELECT id FROM users WHERE email = ? AND id != ?";
        $checkStmt = $conn->prepare($checkSql);
        $checkStmt->execute([$email, $userId]);
        if ($checkStmt->fetch()) {
            echo json_encode(['success' => false, 'message' => 'Email already exists']);
            return;
        }
        
        // If staff role, check if staff number is taken by another user
        if ($role === 'staff' && $staff_number) {
            $checkSql = "SELECT id FROM users WHERE role = 'staff' AND staff_number = ? AND id != ?";
            $checkStmt = $conn->prepare($checkSql);
            $checkStmt->execute([$staff_number, $userId]);
            if ($checkStmt->fetch()) {
                echo json_encode(['success' => false, 'message' => 'Staff number already exists']);
                return;
            }
        }
        
        // Build update query
        if (!empty($password)) {
            // Update with new password
            if (strlen($password) < 6) {
                echo json_encode(['success' => false, 'message' => 'Password must be at least 6 characters']);
                return;
            }
            
            $sql = "UPDATE users 
                    SET username = ?, email = ?, password = ?, role = ?, staff_number = ?, joined_year = ?
                    WHERE id = ?";
            $stmt = $conn->prepare($sql);
            $stmt->execute([
                $username,
                $email,
                $password, // Note: In production, use password_hash($password, PASSWORD_DEFAULT)
                $role,
                $staff_number,
                $joined_year,
                $userId
            ]);
        } else {
            // Update without changing password
            $sql = "UPDATE users 
                    SET username = ?, email = ?, role = ?, staff_number = ?, joined_year = ?
                    WHERE id = ?";
            $stmt = $conn->prepare($sql);
            $stmt->execute([
                $username,
                $email,
                $role,
                $staff_number,
                $joined_year,
                $userId
            ]);
        }
        
        // Log the activity
        $roleDisplay = $role === 'admin' ? 'Admin' : "Staff $staff_number";
        logActivity(
            $conn,
            $_SESSION['user_id'],
            $_SESSION['role'],
            'User Management',
            $userId,
            "Updated user: {$existingUser['username']} → $username ($roleDisplay)"
        );
        
        echo json_encode([
            'success' => true,
            'message' => 'User updated successfully'
        ]);
        
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'Error updating user: ' . $e->getMessage()]);
    }
}

function deactivateUser($conn) {
    try {
        $userId = $_POST['user_id'] ?? 0;
        
        // Prevent deactivating user ID 1 (primary admin)
        if ($userId == 1) {
            echo json_encode(['success' => false, 'message' => 'Cannot deactivate primary administrator']);
            return;
        }
        
        // Prevent self-deactivation
        if ($userId == $_SESSION['user_id']) {
            echo json_encode(['success' => false, 'message' => 'Cannot deactivate your own account']);
            return;
        }
        
        // Get user info before deactivation for logging
        $checkSql = "SELECT username, role, staff_number, status FROM users WHERE id = ?";
        $checkStmt = $conn->prepare($checkSql);
        $checkStmt->execute([$userId]);
        $user = $checkStmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$user) {
            echo json_encode(['success' => false, 'message' => 'User not found']);
            return;
        }
        
        if ($user['status'] === 'inactive') {
            echo json_encode(['success' => false, 'message' => 'User is already inactive']);
            return;
        }
        
        // Deactivate user
        $sql = "UPDATE users SET status = 'inactive' WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->execute([$userId]);
        
        // Log the activity
        $roleDisplay = $user['role'] === 'admin' ? 'Admin' : "Staff {$user['staff_number']}";
        logActivity(
            $conn,
            $_SESSION['user_id'],
            $_SESSION['role'],
            'User Management',
            $userId,
            "Deactivated user: {$user['username']} ($roleDisplay)"
        );
        
        echo json_encode([
            'success' => true,
            'message' => 'User deactivated successfully'
        ]);
        
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'Error deactivating user: ' . $e->getMessage()]);
    }
}

function activateUser($conn) {
    try {
        $userId = $_POST['user_id'] ?? 0;
        
        // Get user info
        $checkSql = "SELECT username, role, staff_number, status FROM users WHERE id = ?";
        $checkStmt = $conn->prepare($checkSql);
        $checkStmt->execute([$userId]);
        $user = $checkStmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$user) {
            echo json_encode(['success' => false, 'message' => 'User not found']);
            return;
        }
        
        if ($user['status'] === 'active') {
            echo json_encode(['success' => false, 'message' => 'User is already active']);
            return;
        }
        
        // Activate user
        $sql = "UPDATE users SET status = 'active' WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->execute([$userId]);
        
        // Log the activity
        $roleDisplay = $user['role'] === 'admin' ? 'Admin' : "Staff {$user['staff_number']}";
        logActivity(
            $conn,
            $_SESSION['user_id'],
            $_SESSION['role'],
            'User Management',
            $userId,
            "Activated user: {$user['username']} ($roleDisplay)"
        );
        
        echo json_encode([
            'success' => true,
            'message' => 'User activated successfully'
        ]);
        
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'Error activating user: ' . $e->getMessage()]);
    }
}
?>