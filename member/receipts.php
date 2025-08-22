<?php
require_once '../includes/config.php';
require_login();

if ($_SESSION['user_role'] !== 'member') {
	redirect('../admin/dashboard.php');
}

$page_title = 'My Receipts';
$user_id = $_SESSION['user_id'];

try {
	$db = Database::getInstance()->getConnection();
	$stmt = $db->prepare('
		SELECT id, receipt_number, amount, payment_date, created_at
		FROM contributions
		WHERE user_id = ? AND status = "confirmed" AND receipt_number IS NOT NULL
		ORDER BY created_at DESC
	');
	$stmt->execute([$user_id]);
	$receipts = $stmt->fetchAll();
} catch (Exception $e) {
	$receipts = [];
	error_log('Receipts page error: ' . $e->getMessage());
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
	<?php include '../includes/member_header.php'; ?>
	<div class="container">
		<div class="main-content">
			<h1 class="page-title"><?php echo $page_title; ?></h1>
			<div class="card">
				<div class="card-header">
					<h3>Available Receipts</h3>
				</div>
				<div class="card-body">
					<?php if (empty($receipts)): ?>
						<p class="text-muted">You have no receipts yet.</p>
					<?php else: ?>
						<div class="table-container">
							<table class="table">
								<thead>
									<tr>
										<th>Receipt #</th>
										<th>Amount</th>
										<th>Payment Date</th>
										<th>Issued</th>
										<th>Actions</th>
									</tr>
								</thead>
								<tbody>
									<?php foreach ($receipts as $r): ?>
									<tr>
										<td><?php echo htmlspecialchars($r['receipt_number']); ?></td>
										<td><?php echo format_currency($r['amount']); ?></td>
										<td><?php echo format_date($r['payment_date']); ?></td>
										<td><?php echo format_datetime($r['created_at']); ?></td>
										<td>
											<a class="btn btn-sm btn-primary" target="_blank" href="receipt.php?id=<?php echo $r['id']; ?>&print=1">Print</a>
											<a class="btn btn-sm btn-secondary" target="_blank" href="receipt.php?id=<?php echo $r['id']; ?>">View</a>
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

