<?php
// Simple index.php with error handling
try {
    // Check if config file exists
    if (!file_exists('includes/config.php')) {
        die('Configuration file not found. Please check installation.');
    }
    
    require_once 'includes/config.php';
    
    // Redirect based on login status
    if (is_logged_in()) {
        // Redirect to appropriate dashboard based on user role
        $redirect_url = ($_SESSION['user_role'] === 'admin') ? 'admin/dashboard.php' : 'member/dashboard.php';
        header('Location: ' . $redirect_url);
        exit;
    } else {
        // Redirect to login page
        header('Location: login.php');
        exit;
    }
} catch (Exception $e) {
    // Show error for debugging
    echo '<h1>Error</h1>';
    echo '<p>An error occurred: ' . htmlspecialchars($e->getMessage()) . '</p>';
}
?>
