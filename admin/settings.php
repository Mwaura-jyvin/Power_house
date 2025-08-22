<?php
require_once '../includes/config.php';
require_admin();

$page_title = 'Settings';

$saved = false;
$errors = [];

// Simple key/value settings editor for existing keys
try {
	$db = Database::getInstance()->getConnection();
	if ($_SERVER['REQUEST_METHOD'] === 'POST') {
		$csrf_token = $_POST['csrf_token'] ?? '';
		if (!verify_csrf_token($csrf_token)) {
			$errors[] = 'Invalid security token.';
		} else {
			foreach (['site_name','currency','currency_symbol','items_per_page'] as $key) {
				if (isset($_POST[$key])) {
					$value = sanitize_input($_POST[$key]);
					$stmt = $db->prepare('INSERT INTO settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)');
					$stmt->execute([$key, $value]);
				}
			}
			$saved = true;
		}
	}
	$rows = $db->query('SELECT setting_key, setting_value FROM settings')->fetchAll();
	$settings = [];
	foreach ($rows as $r) { $settings[$r['setting_key']] = $r['setting_value']; }
} catch (Exception $e) {
	$settings = [];
	error_log('Settings page error: ' . $e->getMessage());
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
			<?php if ($saved): ?><div class="alert alert-success">Settings saved.</div><?php endif; ?>
			<?php if (!empty($errors)): ?>
				<div class="alert alert-danger">
					<?php foreach ($errors as $err) echo '<div>'.htmlspecialchars($err).'</div>'; ?>
				</div>
			<?php endif; ?>
			<div class="card">
				<div class="card-header"><h3>General Settings</h3></div>
				<div class="card-body">
					<form method="POST">
						<div class="form-group">
							<label class="form-label" for="site_name">Site Name</label>
							<input class="form-control" id="site_name" name="site_name" value="<?php echo htmlspecialchars($settings['site_name'] ?? 'Power House'); ?>">
						</div>
						<div class="form-row">
							<div class="form-col">
								<div class="form-group">
									<label class="form-label" for="currency">Currency Code</label>
									<input class="form-control" id="currency" name="currency" value="<?php echo htmlspecialchars($settings['currency'] ?? 'USD'); ?>">
								</div>
							</div>
							<div class="form-col">
								<div class="form-group">
									<label class="form-label" for="currency_symbol">Currency Symbol</label>
									<input class="form-control" id="currency_symbol" name="currency_symbol" value="<?php echo htmlspecialchars($settings['currency_symbol'] ?? '$'); ?>">
								</div>
							</div>
						</div>
						<div class="form-group" style="max-width: 240px;">
							<label class="form-label" for="items_per_page">Items Per Page</label>
							<input type="number" min="5" max="100" class="form-control" id="items_per_page" name="items_per_page" value="<?php echo htmlspecialchars($settings['items_per_page'] ?? DEFAULT_ITEMS_PER_PAGE); ?>">
						</div>
						<input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
						<button type="submit" class="btn btn-primary">Save</button>
					</form>
				</div>
			</div>
		</div>
	</div>
	<script src="../js/main.js"></script>
</body>
</html>

