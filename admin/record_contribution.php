<?php
require_once '../includes/config.php';
require_admin();

$page_title = 'Record Contribution';
$errors = [];
$success = false;

// Prepare DB handle
$db = null;
$dbError = '';

// Ensure required new columns exist (payment_datetime, payer_phone, mpesa_code, period_label, balance)
function ensureContributionExtendedColumns(PDO $db): void {
	try {
		$needed = [
			'payment_datetime' => "DATETIME NULL AFTER payment_date",
			'payer_phone' => "VARCHAR(20) NULL AFTER payment_method",
			'mpesa_code' => "VARCHAR(50) NULL AFTER reference_number",
			'period_label' => "VARCHAR(20) NULL AFTER payment_date",
			'balance' => "DECIMAL(10,2) NULL DEFAULT 0.00 AFTER amount"
		];
		$columns = [];
		$stmt = $db->query("SHOW COLUMNS FROM contributions");
		foreach ($stmt->fetchAll() as $col) { $columns[$col['Field']] = true; }
		foreach ($needed as $colName => $definition) {
			if (!isset($columns[$colName])) { $db->exec("ALTER TABLE contributions ADD COLUMN $colName $definition"); }
		}
	} catch (Exception $e) { error_log('Schema ensure error: ' . $e->getMessage()); }
}

try {
	$db = Database::getInstance()->getConnection();
	ensureContributionExtendedColumns($db);
} catch (Exception $e) {
	$dbError = 'Database not available.';
	$errors[] = $dbError;
}

// Load members and contribution types for select inputs
$members = [];
$types = [];
if ($db) {
	try {
		$stmt = $db->query("SELECT id, full_name, email FROM users WHERE role='member' AND status='active' ORDER BY full_name ASC");
		$members = $stmt->fetchAll();
		$stmt = $db->query("SELECT id, name FROM contribution_types WHERE is_active = 1 ORDER BY name ASC");
		$types = $stmt->fetchAll();
	} catch (Exception $e) {
		$errors[] = 'Failed to load dropdown data.';
	}
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
	$csrf_token = $_POST['csrf_token'] ?? '';
	if (!verify_csrf_token($csrf_token)) {
		$errors[] = 'Invalid security token.';
	} else {
		$user_id = intval($_POST['user_id'] ?? 0);
		$contribution_type_id = !empty($_POST['contribution_type_id']) ? intval($_POST['contribution_type_id']) : null;
		$amount = floatval($_POST['amount'] ?? 0);
		$payment_method = sanitize_input($_POST['payment_method'] ?? 'mobile_money');
		$payment_datetime = sanitize_input($_POST['payment_datetime'] ?? '');
		$payer_phone = sanitize_input($_POST['payer_phone'] ?? '');
		$mpesa_code = sanitize_input($_POST['mpesa_code'] ?? '');
		$period_label = sanitize_input($_POST['period_label'] ?? '');
		$balance = strlen($_POST['balance'] ?? '') ? floatval($_POST['balance']) : 0.00;
		$ui_status = sanitize_input($_POST['status'] ?? 'cleared');
		$status = ($ui_status === 'cleared') ? 'confirmed' : (($ui_status === 'uncleared') ? 'pending' : $ui_status);
		$notes = sanitize_input($_POST['notes'] ?? '');

		// Basic validation
		if ($user_id <= 0) { $errors[] = 'Please select a member.'; }
		if ($amount <= 0) { $errors[] = 'Amount must be greater than 0.'; }
		if (empty($payment_datetime)) { $errors[] = 'Please provide the payment date and time.'; }
		if ($payment_method === 'mobile_money' && empty($mpesa_code)) { $errors[] = 'MPesa code is required for mobile money payments.'; }

		if (empty($errors) && $db) {
			try {
				// Convert datetime-local (YYYY-MM-DDTHH:MM) to MySQL DATETIME
				$dt = str_replace('T', ' ', $payment_datetime) . ':00';
				$payment_date_only = substr($dt, 0, 10);
				$receipt_number = ($status === 'confirmed') ? generate_receipt_number() : null;

				$stmt = $db->prepare("INSERT INTO contributions 
					(user_id, contribution_type_id, amount, balance, payment_method, payer_phone, payment_date, payment_datetime, reference_number, mpesa_code, period_label, notes, receipt_number, recorded_by, status)
					VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
				$stmt->execute([
					$user_id,
					$contribution_type_id,
					$amount,
					$balance,
					$payment_method,
					$payer_phone,
					$payment_date_only,
					$dt,
					$mpesa_code ?: null,
					$mpesa_code ?: null,
					$period_label ?: null,
					$notes ?: null,
					$receipt_number,
					$_SESSION['user_id'],
					$status
				]);

				$success = true;
				flash_message('Contribution recorded successfully.', 'success');
				redirect('contributions.php');
			} catch (Exception $e) {
				error_log('Record contribution error: ' . $e->getMessage());
				$errors[] = 'Failed to record contribution.';
			}
		}
	}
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
			<div class="d-flex justify-between align-center mb-4">
				<h1 class="page-title"><?php echo $page_title; ?></h1>
				<a href="contributions.php" class="btn btn-secondary">Back to Contributions</a>
			</div>

			<?php if (!empty($errors)): ?>
				<div class="alert alert-danger">
					<ul class="mt-2 mb-0">
						<?php foreach ($errors as $error): ?>
							<li><?php echo htmlspecialchars($error); ?></li>
						<?php endforeach; ?>
					</ul>
				</div>
			<?php endif; ?>

			<div class="card">
				<div class="card-header"><h3>Contribution Details</h3></div>
				<div class="card-body">
					<?php if (!$db): ?>
						<p class="text-muted">Cannot load form due to database connectivity issue.</p>
					<?php else: ?>
					<form method="POST" data-validate="true">
						<div class="form-row">
							<div class="form-col">
								<div class="form-group">
									<label class="form-label" for="user_id">Member *</label>
									<select id="user_id" name="user_id" class="form-control" required>
										<option value="">Select member</option>
										<?php foreach ($members as $m): ?>
											<option value="<?php echo $m['id']; ?>" <?php echo ((($_POST['user_id'] ?? ($_GET['user_id'] ?? '')) == $m['id'])) ? 'selected' : ''; ?>>
												<?php echo htmlspecialchars($m['full_name'] . ' (' . $m['email'] . ')'); ?>
											</option>
										<?php endforeach; ?>
									</select>
								</div>
							</div>
							<div class="form-col">
								<div class="form-group">
									<label class="form-label" for="contribution_type_id">Contribution Type</label>
									<select id="contribution_type_id" name="contribution_type_id" class="form-control">
										<option value="">General</option>
										<?php foreach ($types as $t): ?>
											<option value="<?php echo $t['id']; ?>" <?php echo (($_POST['contribution_type_id'] ?? '') == $t['id']) ? 'selected' : ''; ?>>
												<?php echo htmlspecialchars($t['name']); ?>
											</option>
										<?php endforeach; ?>
									</select>
								</div>
							</div>
						</div>

						<div class="form-row">
							<div class="form-col">
								<div class="form-group">
									<label class="form-label" for="amount">Amount *</label>
									<input type="number" step="0.01" min="0" id="amount" name="amount" class="form-control" required value="<?php echo htmlspecialchars($_POST['amount'] ?? ''); ?>">
								</div>
							</div>
							<div class="form-col">
								<div class="form-group">
									<label class="form-label" for="balance">Balance</label>
									<input type="number" step="0.01" min="0" id="balance" name="balance" class="form-control" value="<?php echo htmlspecialchars($_POST['balance'] ?? ''); ?>">
								</div>
							</div>
						</div>

						<div class="form-row">
							<div class="form-col">
								<div class="form-group">
									<label class="form-label" for="payment_datetime">Payment Date/Time *</label>
									<input type="datetime-local" id="payment_datetime" name="payment_datetime" class="form-control" required value="<?php echo htmlspecialchars($_POST['payment_datetime'] ?? date('Y-m-d\TH:i')); ?>">
								</div>
							</div>
							<div class="form-col">
								<div class="form-group">
									<label class="form-label" for="period_label">Period</label>
									<input type="month" id="period_label" name="period_label" class="form-control" value="<?php echo htmlspecialchars($_POST['period_label'] ?? ''); ?>">
								</div>
							</div>
						</div>

						<div class="form-row">
							<div class="form-col">
								<div class="form-group">
									<label class="form-label" for="payment_method">Payment Method</label>
									<select id="payment_method" name="payment_method" class="form-control">
										<?php 
										$methods = ['cash','bank_transfer','mobile_money','cheque','online'];
										$sel = $_POST['payment_method'] ?? 'mobile_money';
										foreach ($methods as $mth): ?>
											<option value="<?php echo $mth; ?>" <?php echo ($sel === $mth) ? 'selected' : ''; ?>><?php echo ucfirst(str_replace('_',' ', $mth)); ?></option>
										<?php endforeach; ?>
									</select>
								</div>
							</div>
							<div class="form-col">
								<div class="form-group">
									<label class="form-label" for="payer_phone">Payer Phone</label>
									<input type="tel" id="payer_phone" name="payer_phone" class="form-control" value="<?php echo htmlspecialchars($_POST['payer_phone'] ?? ''); ?>" placeholder="2547XXXXXXXX">
								</div>
							</div>
						</div>

						<div class="form-row">
							<div class="form-col">
								<div class="form-group">
									<label class="form-label" for="mpesa_code">MPesa Code</label>
									<input type="text" id="mpesa_code" name="mpesa_code" class="form-control" value="<?php echo htmlspecialchars($_POST['mpesa_code'] ?? ''); ?>">
								</div>
							</div>
							<div class="form-col">
								<div class="form-group">
									<label class="form-label" for="status">Clearance Status</label>
									<select id="status" name="status" class="form-control">
										<?php $stSel = $_POST['status'] ?? 'cleared'; ?>
										<option value="cleared" <?php echo ($stSel === 'cleared') ? 'selected' : ''; ?>>Cleared</option>
										<option value="uncleared" <?php echo ($stSel === 'uncleared') ? 'selected' : ''; ?>>Uncleared</option>
										<option value="cancelled" <?php echo ($stSel === 'cancelled') ? 'selected' : ''; ?>>Cancelled</option>
									</select>
								</div>
							</div>
						</div>

						<div class="form-group">
							<label class="form-label" for="notes">Notes</label>
							<textarea id="notes" name="notes" rows="3" class="form-control"><?php echo htmlspecialchars($_POST['notes'] ?? ''); ?></textarea>
						</div>

						<input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
						<div class="form-group">
							<button type="submit" class="btn btn-primary">Record Contribution</button>
							<a href="contributions.php" class="btn btn-secondary">Cancel</a>
						</div>
					</form>
					<?php endif; ?>
				</div>
			</div>
		</div>
	</div>
	<script src="../js/main.js"></script>
</body>
</html>