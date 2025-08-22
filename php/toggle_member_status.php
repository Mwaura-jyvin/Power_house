<?php
require_once '../includes/config.php';
require_admin();

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

$member_id = isset($_POST['member_id']) ? intval($_POST['member_id']) : 0;
$status = isset($_POST['status']) ? sanitize_input($_POST['status']) : '';
$csrf_token = $_POST['csrf_token'] ?? '';

// Validate input
if (!verify_csrf_token($csrf_token)) {
    echo json_encode(['success' => false, 'message' => 'Invalid security token']);
    exit;
}

if (!$member_id) {
    echo json_encode(['success' => false, 'message' => 'Invalid member ID']);
    exit;
}

if (!in_array($status, ['active', 'inactive'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid status']);
    exit;
}

try {
    $db = Database::getInstance()->getConnection();
    
    // Check if member exists and is not an admin
    $stmt = $db->prepare("SELECT id, role, status, full_name FROM users WHERE id = ?");
    $stmt->execute([$member_id]);
    $member = $stmt->fetch();
    
    if (!$member) {
        echo json_encode(['success' => false, 'message' => 'Member not found']);
        exit;
    }
    
    if ($member['role'] === 'admin') {
        echo json_encode(['success' => false, 'message' => 'Cannot change admin status']);
        exit;
    }
    
    if ($member['status'] === $status) {
        echo json_encode(['success' => false, 'message' => 'Member is already ' . $status]);
        exit;
    }
    
    // Update member status
    $stmt = $db->prepare("UPDATE users SET status = ?, updated_at = NOW() WHERE id = ?");
    if ($stmt->execute([$status, $member_id])) {
        // Log the action (optional - you could create an audit log table)
        error_log("Admin {$_SESSION['username']} changed member {$member['full_name']} status to {$status}");
        
        echo json_encode([
            'success' => true, 
            'message' => "Member {$member['full_name']} has been {$status}d successfully"
        ]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Failed to update member status']);
    }
    
} catch (Exception $e) {
    error_log('Toggle member status error: ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Database error occurred']);
}
?>
