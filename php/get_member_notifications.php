<?php
require_once '../includes/config.php';
header('Content-Type: application/json');

try {
	if (!is_logged_in() || $_SESSION['user_role'] !== 'member') {
		http_response_code(401);
		echo json_encode(['success' => false, 'message' => 'Unauthorized']);
		exit;
	}
	$db = Database::getInstance()->getConnection();
	$stmt = $db->query("SELECT title, message, type, created_at, expires_at FROM notifications WHERE is_active = 1 AND target_audience IN ('all','members') AND (expires_at IS NULL OR expires_at > NOW()) ORDER BY created_at DESC LIMIT 5");
	$rows = $stmt->fetchAll();
	echo json_encode(['success' => true, 'data' => $rows]);
} catch (Exception $e) {
	http_response_code(500);
	echo json_encode(['success' => false, 'message' => 'Server error']);
}