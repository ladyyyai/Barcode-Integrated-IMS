<?php
session_start();
include 'db.php';
require_once 'activity_logger.php';

// Check if session exists
if (isset($_SESSION['user_id']) && isset($_SESSION['role'])) {

    // Log the logout activity before destroying session
    logActivity($conn, $_SESSION['user_id'], $_SESSION['role'], 'Logout', null, 'User logged out');
}

// Destroy session
session_unset();
session_destroy();

// Redirect all users to index.html after logout
header("Location: index.html");
exit();
?>
