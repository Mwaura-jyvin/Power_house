<?php
require_once '../includes/config.php';
require_admin();

$member_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($member_id <= 0) { redirect('members.php'); }

try {
	$db = Database::getInstance()->getConnection();
	$stmt = $db->prepare('SELECT * FROM users WHERE id = ? AND role = "member"');
	$stmt->execute([$member_id]);
	$member = $stmt->fetch();
	if (!$member) { redirect('members.php'); }
} catch (Exception $e) {
	$member = null;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title>View Member - Power House</title>
	<link rel="stylesheet" href="../css/style.css">
</head>
<body>
	<?php include '../includes/admin_header.php'; ?>
	<div class="container">
		<div class="main-content">
			<div class="d-flex justify-between align-center mb-4">
				<h1 class="page-title">Member Details</h1>
				<a href="members.php" class="btn btn-secondary">Back</a>
			</div>
			<?php if (!$member): ?>
				<div class="alert alert-danger">Member not found.</div>
			<?php else: ?>
				<div class="card">
					<div class="card-header"><h3><?php echo htmlspecialchars($member['full_name']); ?></h3></div>
					<div class="card-body">
						<ul class="list-unstyled">
							<li><strong>Username:</strong> <?php echo htmlspecialchars($member['username']); ?></li>
							<li><strong>Email:</strong> <?php echo htmlspecialchars($member['email']); ?></li>
							<li><strong>Phone:</strong> <?php echo htmlspecialchars($member['phone'] ?? ''); ?></li>
							<li><strong>Address:</strong> <?php echo htmlspecialchars($member['address'] ?? ''); ?></li>
							<li><strong>Status:</strong> <?php echo ucfirst($member['status']); ?></li>
							<li><strong>Joined:</strong> <?php echo format_date($member['created_at']); ?></li>
						</ul>
					</div>
				</div>
			<?php endif; ?>
		</div>
	</div>
</body>
</html>

