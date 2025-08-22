<?php
require_once '../includes/config.php';
header('Content-Type: application/json');

try {
	if (!is_logged_in()) {
		http_response_code(401);
		echo json_encode(['success' => false, 'message' => 'Unauthorized']);
		exit;
	}
	$db = Database::getInstance()->getConnection();
	$stmt = $db->query("SELECT DATE_FORMAT(payment_date, '%Y-%m') AS ym, COALESCE(SUM(amount),0) AS total FROM contributions WHERE status='confirmed' AND payment_date >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH) GROUP BY ym ORDER BY ym ASC");
	$rows = $stmt->fetchAll();
	echo json_encode(['success' => true, 'data' => $rows]);
} catch (Exception $e) {
	http_response_code(500);
	echo json_encode(['success' => false, 'message' => 'Server error']);
}