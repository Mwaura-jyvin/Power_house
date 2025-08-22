<?php
require_once '../includes/config.php';
require_admin();

$page_title = 'Contributions (Admin)';

// Minimal placeholder listing to make the page functional
try {
	$db = Database::getInstance()->getConnection();
	$stmt = $db->query("SELECT c.id, u.full_name, c.amount, c.balance, c.payment_date, c.payment_datetime, c.payer_phone, c.mpesa_code, c.period_label, c.payment_method, c.status, c.receipt_number FROM contributions c LEFT JOIN users u ON c.user_id = u.id ORDER BY c.created_at DESC LIMIT 50");
	$rows = $stmt->fetchAll();
} catch (Exception $e) {
	$rows = [];
	error_log('Admin contributions page error: ' . $e->getMessage());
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
			<div class="mb-3">
				<a href="record_contribution.php" class="btn btn-primary">
					<i class="fa-solid fa-plus me-1"></i> Record Contribution
				</a>
			</div>
			<div class="card">
				<div class="card-header">
					<h3>Recent Contributions</h3>
				</div>
				<div class="card-body">
					<?php if (empty($rows)): ?>
						<p class="text-muted">No contributions found.</p>
					<?php else: ?>
						<div class="table-container">
							<table class="table">
								<thead>
									<tr>
										<th>Member</th>
										<th>Amount</th>
										<th>Balance</th>
										<th>Payment Date</th>
										<th>Date/Time</th>
										<th>Payer Phone</th>
										<th>MPesa Code</th>
										<th>Period</th>
										<th>Method</th>
										<th>Status</th>
										<th>Receipt</th>
										<th class="text-center">Actions</th>
									</tr>
								</thead>
								<tbody>
									<?php foreach ($rows as $row): ?>
									<tr>
										<td><?php echo htmlspecialchars($row['full_name'] ?? ''); ?></td>
										<td><?php echo format_currency($row['amount']); ?></td>
										<td><?php echo format_currency($row['balance'] ?? 0); ?></td>
										<td><?php echo format_date($row['payment_date']); ?></td>
										<td><?php echo $row['payment_datetime'] ? format_datetime($row['payment_datetime']) : '-'; ?></td>
										<td><?php echo htmlspecialchars($row['payer_phone'] ?? '-'); ?></td>
										<td><?php echo htmlspecialchars($row['mpesa_code'] ?? '-'); ?></td>
										<td><?php echo htmlspecialchars($row['period_label'] ?? '-'); ?></td>
										<td><?php echo ucfirst(str_replace('_',' ', $row['payment_method'])); ?></td>
										<td><?php echo ($row['status']==='confirmed'?'Cleared':($row['status']==='pending'?'Uncleared':ucfirst($row['status']))); ?></td>
										<td><?php echo htmlspecialchars($row['receipt_number'] ?? '-'); ?></td>
										<td class="text-center">
											<a href="edit_contribution.php?id=<?php echo $row['id']; ?>" class="btn btn-sm btn-warning" title="Edit"><i class="fa-solid fa-pen"></i></a>
										</td>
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