<?php
session_start();
include 'db.php';
require_once 'activity_logger.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Get and sanitize form inputs
    $email = trim($_POST['email']);
    $password = trim($_POST['password']);
    
    try {
        // Prepare statement to prevent SQL injection - Include status in the query
        $sql = "SELECT * FROM users WHERE email = ? AND password = ?";
        $stmt = $conn->prepare($sql);
        $stmt->execute([$email, $password]);
        
        // Fetch user data
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($user) {
            // Check if user account is active
            if ($user['status'] === 'inactive') {
                echo "<script>alert('Your account has been deactivated. Please contact the administrator.'); window.location.href='index.html';</script>";
                exit;
            }
            
            // Store user info in session
            $_SESSION['email'] = $user['email'];
            $_SESSION['role'] = $user['role'];
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username']; // Add username to session
            $_SESSION['staff_number'] = $user['staff_number']; // Add staff number to session
            
            // Log the login activity
            logActivity($conn, $user['id'], $user['role'], 'Login', null, 'User logged in');
            
            // Redirect all users to a common dashboard
            header("Location: dashboard.php");
            exit;
        } else {
            echo "<script>alert('Invalid email or password'); window.location.href='index.html';</script>";
        }
    } catch (PDOException $e) {
        echo "<script>alert('Database error: " . addslashes($e->getMessage()) . "'); window.location.href='index.html';</script>";
    }
}
?>