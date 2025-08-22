<?php
require_once '../includes/config.php';
require_login();

if ($_SESSION['user_role'] !== 'member') {
	redirect('../admin/dashboard.php');
}

$page_title = 'My Profile';
$user_id = $_SESSION['user_id'];
$success = false;
$errors = [];

try {
	$db = Database::getInstance()->getConnection();
	if ($_SERVER['REQUEST_METHOD'] === 'POST') {
		$csrf_token = $_POST['csrf_token'] ?? '';
		if (!verify_csrf_token($csrf_token)) {
			$errors[] = 'Invalid security token.';
		} else {
			$full_name = sanitize_input($_POST['full_name'] ?? '');
			$phone = sanitize_input($_POST['phone'] ?? '');
			$address = sanitize_input($_POST['address'] ?? '');
			$password = $_POST['password'] ?? '';
			$confirm_password = $_POST['confirm_password'] ?? '';

			if (empty($full_name)) {
				$errors[] = 'Full name is required';
			}

			if (!empty($password)) {
				if (strlen($password) < PASSWORD_MIN_LENGTH) {
					$errors[] = 'Password must be at least ' . PASSWORD_MIN_LENGTH . ' characters long.';
				}
				if ($password !== $confirm_password) {
					$errors[] = 'Passwords do not match.';
				}
			}

			if (empty($errors)) {
				if (!empty($password)) {
					$stmt = $db->prepare('UPDATE users SET full_name = ?, phone = ?, address = ?, password_hash = ? WHERE id = ?');
					$stmt->execute([$full_name, $phone, $address, hash_password($password), $user_id]);
				} else {
					$stmt = $db->prepare('UPDATE users SET full_name = ?, phone = ?, address = ? WHERE id = ?');
					$stmt->execute([$full_name, $phone, $address, $user_id]);
				}
				$_SESSION['full_name'] = $full_name;
				$success = true;
			}
		}
	}

	$stmt = $db->prepare('SELECT username, email, full_name, phone, address, created_at FROM users WHERE id = ?');
	$stmt->execute([$user_id]);
	$user = $stmt->fetch();
} catch (Exception $e) {
	$user = [];
	error_log('Profile page error: ' . $e->getMessage());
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

			<?php if ($success): ?>
				<div class="alert alert-success">Profile updated successfully.</div>
			<?php endif; ?>
			<?php if (!empty($errors)): ?>
				<div class="alert alert-danger">
					<ul class="mt-2 mb-0">
						<?php foreach ($errors as $err): ?>
							<li><?php echo htmlspecialchars($err); ?></li>
						<?php endforeach; ?>
					</ul>
				</div>
			<?php endif; ?>

			<div class="card">
				<div class="card-header">
					<h3>Account Information</h3>
				</div>
				<div class="card-body">
					<form method="POST">
						<div class="form-row">
							<div class="form-col">
								<div class="form-group">
									<label class="form-label">Username</label>
									<input class="form-control" value="<?php echo htmlspecialchars($user['username'] ?? ''); ?>" disabled>
								</div>
							</div>
							<div class="form-col">
								<div class="form-group">
									<label class="form-label">Email</label>
									<input class="form-control" value="<?php echo htmlspecialchars($user['email'] ?? ''); ?>" disabled>
								</div>
							</div>
						</div>

					<div class="form-row">
						<div class="form-col">
							<div class="form-group">
								<label for="full_name" class="form-label">Full Name</label>
								<input id="full_name" name="full_name" class="form-control" value="<?php echo htmlspecialchars($user['full_name'] ?? ''); ?>" required>
							</div>
						</div>
						<div class="form-col">
							<div class="form-group">
								<label for="phone" class="form-label">Phone</label>
								<input id="phone" name="phone" class="form-control" value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>">
							</div>
						</div>
					</div>

					<div class="form-group">
						<label for="address" class="form-label">Address</label>
						<textarea id="address" name="address" class="form-control" rows="3"><?php echo htmlspecialchars($user['address'] ?? ''); ?></textarea>
					</div>

					<hr>
					<h4>Change Password</h4>
					<div class="form-row">
						<div class="form-col">
							<div class="form-group">
								<label for="password" class="form-label">New Password</label>
								<input type="password" id="password" name="password" class="form-control" minlength="<?php echo PASSWORD_MIN_LENGTH; ?>">
								<small class="text-muted">Leave blank to keep current password.</small>
							</div>
						</div>
						<div class="form-col">
							<div class="form-group">
								<label for="confirm_password" class="form-label">Confirm Password</label>
								<input type="password" id="confirm_password" name="confirm_password" class="form-control" minlength="<?php echo PASSWORD_MIN_LENGTH; ?>">
							</div>
						</div>
					</div>

					<input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
					<div class="form-group">
						<button type="submit" class="btn btn-primary">Save Changes</button>
						<a href="dashboard.php" class="btn btn-secondary">Cancel</a>
					</div>
					</form>
				</div>
			</div>
		</div>
	</div>
	<script src="../js/main.js"></script>
</body>
</html>

