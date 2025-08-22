<?php
require_once '../includes/config.php';
require_admin();

$member_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($member_id <= 0) { redirect('members.php'); }

try {
	$db = Database::getInstance()->getConnection();
	$member = $db->prepare('SELECT full_name FROM users WHERE id=? AND role="member"');
	$member->execute([$member_id]);
	$memberRow = $member->fetch();
	if (!$memberRow) { redirect('members.php'); }
	$stmt = $db->prepare('SELECT c.*, ct.name AS contribution_type FROM contributions c LEFT JOIN contribution_types ct ON c.contribution_type_id = ct.id WHERE c.user_id=? ORDER BY c.payment_date DESC');
	$stmt->execute([$member_id]);
	$rows = $stmt->fetchAll();
} catch (Exception $e) {
	$rows = []; $memberRow = ['full_name' => ''];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title>Member Contributions - Power House</title>
	<link rel="stylesheet" href="../css/style.css">
</head>
<body>
	<?php include '../includes/admin_header.php'; ?>
	<div class="container">
		<div class="main-content">
			<div class="d-flex justify-between align-center mb-4">
				<h1 class="page-title">Contributions for <?php echo htmlspecialchars($memberRow['full_name']); ?></h1>
				<a href="members.php" class="btn btn-secondary">Back</a>
			</div>
			<div class="card">
				<div class="card-body">
					<?php if (empty($rows)): ?>
						<p class="text-muted">No contributions found.</p>
					<?php else: ?>
						<div class="table-container">
							<table class="table">
								<thead>
									<tr>
										<th>Date</th>
										<th>Type</th>
										<th>Amount</th>
										<th>Balance</th>
										<th>Method</th>
										<th>MPesa Code</th>
										<th>Period</th>
										<th>Status</th>
									</tr>
								</thead>
								<tbody>
									<?php foreach ($rows as $r): ?>
									<tr>
										<td><?php echo format_date($r['payment_date']); ?></td>
										<td><?php echo htmlspecialchars($r['contribution_type'] ?? ''); ?></td>
										<td><?php echo format_currency($r['amount']); ?></td>
										<td><?php echo isset($r['balance']) ? format_currency($r['balance']) : '-'; ?></td>
										<td><?php echo ucfirst(str_replace('_',' ', $r['payment_method'])); ?></td>
										<td><?php echo htmlspecialchars($r['mpesa_code'] ?? '-'); ?></td>
										<td><?php echo htmlspecialchars($r['period_label'] ?? '-'); ?></td>
										<td><?php echo ucfirst($r['status']); ?></td>
									</tr>
									<?php endforeach; ?>
								</tbody>
							</table>
						</div>
					<?php endif; ?>
				</div>
			</div>
		</div>
	</div>
</body>
</html>

