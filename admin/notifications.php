<?php
require_once '../includes/config.php';
require_admin();

$page_title = 'Notifications';

// Minimal list of active notifications
try {
	$db = Database::getInstance()->getConnection();
	$stmt = $db->query("SELECT * FROM notifications ORDER BY created_at DESC LIMIT 50");
	$rows = $stmt->fetchAll();
} catch (Exception $e) {
	$rows = [];
	error_log('Notifications page error: ' . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title><?php echo $page_title; ?> - Power House</title>
	<link rel="stylesheet" href="../css/style.css">
	<link rel="icon" type="image/x-icon" href="../assets/favicon.ico">
</head>
<body>
	<?php include '../includes/admin_header.php'; ?>
	<div class="container">
		<div class="main-content">
			<h1 class="page-title"><?php echo $page_title; ?></h1>
			<div class="card">
				<div class="card-header">
					<h3>Recent Notifications</h3>
				</div>
				<div class="card-body">
					<?php if (empty($rows)): ?>
						<p class="text-muted">No notifications found.</p>
					<?php else: ?>
						<?php foreach ($rows as $n): ?>
							<div class="alert alert-<?php echo $n['type']; ?> mb-2">
								<strong><?php echo htmlspecialchars($n['title']); ?></strong>
								<div class="text-muted" style="font-size: 0.8rem;">
									<?php echo format_datetime($n['created_at']); ?>
								</div>
								<div><?php echo nl2br(htmlspecialchars($n['message'])); ?></div>
							</div>
						<?php endforeach; ?>
					<?php endif; ?>
				</div>
			</div>
		</div>
	</div>
	<script src="../js/main.js"></script>
</body>
</html>