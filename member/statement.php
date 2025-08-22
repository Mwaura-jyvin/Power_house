<?php
require_once '../includes/config.php';
require_login();

if ($_SESSION['user_role'] !== 'member') {
	redirect('../admin/dashboard.php');
}

$page_title = 'Account Statement';
$user_id = $_SESSION['user_id'];
$year = isset($_GET['year']) ? intval($_GET['year']) : date('Y');

try {
	$db = Database::getInstance()->getConnection();
	// Fetch all confirmed contributions for the selected year
	$stmt = $db->prepare('
		SELECT c.*, ct.name AS contribution_type
		FROM contributions c
		LEFT JOIN contribution_types ct ON c.contribution_type_id = ct.id
		WHERE c.user_id = ? AND c.status = "confirmed" AND YEAR(c.payment_date) = ?
		ORDER BY c.payment_date ASC, c.created_at ASC
	');
	$stmt->execute([$user_id, $year]);
	$rows = $stmt->fetchAll();

	$total = 0;
	foreach ($rows as $row) {
		$total += (float)$row['amount'];
	}
} catch (Exception $e) {
	$rows = [];
	$total = 0;
	error_log('Statement page error: ' . $e->getMessage());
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
	<style>
		@media print {
			.no-print { display: none !important; }
		}
	</style>
</head>
<body>
	<?php include '../includes/member_header.php'; ?>
	<div class="container">
		<div class="main-content">
			<div class="d-flex justify-between align-center mb-4">
				<h1 class="page-title"><?php echo $page_title; ?></h1>
				<div class="no-print">
					<button class="btn btn-secondary" onclick="window.print()">Print</button>
				</div>
			</div>

			<div class="card">
				<div class="card-header">
					<div class="d-flex justify-between align-center">
						<h3>Statement for Year <?php echo $year; ?></h3>
						<form method="GET" class="d-flex align-center gap-2 no-print">
							<label for="year" class="form-label mb-0">Year</label>
							<input type="number" id="year" name="year" value="<?php echo $year; ?>" class="form-control" style="width: 120px;" min="2000" max="2100">
							<button type="submit" class="btn btn-primary">Go</button>
						</form>
					</div>
				</div>
				<div class="card-body">
					<?php if (empty($rows)): ?>
						<p class="text-muted">No transactions found for this period.</p>
					<?php else: ?>
						<div class="table-container">
							<table class="table">
								<thead>
									<tr>
										<th>Date</th>
										<th>Type</th>
										<th>Amount</th>
										<th>Method</th>
										<th>Reference</th>
										<th>Receipt</th>
									</tr>
								</thead>
								<tbody>
									<?php foreach ($rows as $row): ?>
									<tr>
										<td><?php echo format_date($row['payment_date']); ?></td>
										<td><?php echo htmlspecialchars($row['contribution_type'] ?? 'General'); ?></td>
										<td><?php echo format_currency($row['amount']); ?></td>
										<td><?php echo ucfirst(str_replace('_',' ', $row['payment_method'])); ?></td>
										<td><?php echo htmlspecialchars($row['reference_number'] ?? '-'); ?></td>
										<td>
											<?php if (!empty($row['receipt_number'])): ?>
												<a class="btn btn-sm btn-primary" target="_blank" href="receipt.php?id=<?php echo $row['id']; ?>">View</a>
											<?php else: ?>
												<span class="text-muted">-</span>
											<?php endif; ?>
										</td>
									</tr>
									<?php endforeach; ?>
								</tbody>
								<tfoot>
									<tr>
										<td colspan="2"><strong>Total</strong></td>
										<td><strong><?php echo format_currency($total); ?></strong></td>
										<td colspan="3"></td>
									</tr>
								</tfoot>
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

