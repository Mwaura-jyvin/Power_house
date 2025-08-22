<?php
require_once 'includes/config.php';

// Deactivate session in database if logged in
if (is_logged_in() && isset($_SESSION['session_token'])) {
    try {
        $db = Database::getInstance()->getConnection();
        $stmt = $db->prepare("UPDATE user_sessions SET is_active = 0 WHERE session_token = ?");
        $stmt->execute([$_SESSION['session_token']]);
    } catch (Exception $e) {
        error_log('Logout error: ' . $e->getMessage());
    }
}

// Clear session and redirect
session_destroy();
redirect('login.php');
?>
