<?php
require_once '../includes/config.php';
require_admin();

$page_title = 'Reports';

try {
	$db = Database::getInstance()->getConnection();
	$totalMembers = (int)$db->query("SELECT COUNT(*) AS c FROM users WHERE role='member'")->fetch()['c'];
	$totalAmount = (float)$db->query("SELECT COALESCE(SUM(amount),0) AS t FROM contributions WHERE status IN ('confirmed','pending')")->fetch()['t'];
	// Detailed contributions for print/export (latest 200)
	$stmt = $db->query("SELECT c.*, u.full_name FROM contributions c LEFT JOIN users u ON u.id = c.user_id ORDER BY c.payment_datetime DESC, c.created_at DESC LIMIT 200");
	$rows = $stmt->fetchAll();
} catch (Exception $e) {
	$totalMembers = 0; $totalAmount = 0; $rows = [];
	error_log('Reports page error: ' . $e->getMessage());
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
			<div class="d-flex justify-between align-center mb-3">
				<h1 class="page-title"><?php echo $page_title; ?></h1>
				<button class="btn btn-secondary" onclick="window.print()">Print</button>
			</div>

			<div class="card">
				<div class="card-header"><h3>Quick Summary</h3></div>
				<div class="card-body">
					<ul class="list-unstyled">
						<li><strong>Total Members:</strong> <?php echo number_format($totalMembers); ?></li>
						<li><strong>Total Contributions (Cleared + Uncleared):</strong> <?php echo format_currency($totalAmount); ?></li>
					</ul>
				</div>
			</div>

			<div class="card">
				<div class="card-header"><h3>Detailed Contributions (Latest)</h3></div>
				<div class="card-body">
					<?php if (empty($rows)): ?>
						<p class="text-muted">No records found.</p>
					<?php else: ?>
						<div class="table-container">
							<table class="table">
								<thead>
									<tr>
										<th>Member</th>
										<th>Date/Time</th>
										<th>Payment Phone</th>
										<th>MPesa Code</th>
										<th>Amount</th>
										<th>Period</th>
										<th>Balance</th>
										<th>Status</th>
									</tr>
								</thead>
								<tbody>
									<?php foreach ($rows as $r): ?>
									<tr>
										<td><?php echo htmlspecialchars($r['full_name'] ?? ''); ?></td>
										<td><?php echo $r['payment_datetime'] ? format_datetime($r['payment_datetime']) : format_date($r['payment_date']); ?></td>
										<td><?php echo htmlspecialchars($r['payer_phone'] ?? '-'); ?></td>
										<td><?php echo htmlspecialchars($r['mpesa_code'] ?? '-'); ?></td>
										<td><?php echo format_currency($r['amount']); ?></td>
										<td><?php echo htmlspecialchars($r['period_label'] ?? '-'); ?></td>
										<td><?php echo isset($r['balance']) ? format_currency($r['balance']) : '-'; ?></td>
										<td><?php echo ($r['status']==='confirmed'?'Cleared':($r['status']==='pending'?'Uncleared':ucfirst($r['status']))); ?></td>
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
	<script src="../js/main.js"></script>
</body>
</html>

