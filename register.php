<?php
require_once 'includes/config.php';

// Redirect if already logged in
if (is_logged_in()) {
	$redirect_url = ($_SESSION['user_role'] === 'admin') ? 'admin/dashboard.php' : 'member/dashboard.php';
	redirect($redirect_url);
}

$page_title = 'Create Your Account';
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
	$csrf_token = $_POST['csrf_token'] ?? '';
	if (!verify_csrf_token($csrf_token)) {
		$errors[] = 'Invalid security token. Please try again.';
	} else {
		$full_name = sanitize_input($_POST['full_name'] ?? '');
		$username = sanitize_input($_POST['username'] ?? '');
		$email = sanitize_input($_POST['email'] ?? '');
		$phone = sanitize_input($_POST['phone'] ?? '');
		$address = sanitize_input($_POST['address'] ?? '');
		$password = $_POST['password'] ?? '';
		$confirm_password = $_POST['confirm_password'] ?? '';

		// Validation
		if (empty($full_name)) { $errors[] = 'Full name is required.'; }
		if (empty($username)) { $errors[] = 'Username is required.'; }
		elseif (strlen($username) < 3) { $errors[] = 'Username must be at least 3 characters long.'; }
		if (empty($email)) { $errors[] = 'Email is required.'; }
		elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) { $errors[] = 'Please enter a valid email address.'; }
		if (empty($password)) { $errors[] = 'Password is required.'; }
		elseif (strlen($password) < PASSWORD_MIN_LENGTH) { $errors[] = 'Password must be at least ' . PASSWORD_MIN_LENGTH . ' characters long.'; }
		if ($password !== $confirm_password) { $errors[] = 'Passwords do not match.'; }

		if (empty($errors)) {
			try {
				$db = Database::getInstance()->getConnection();
				// Check if username/email already exist
				$stmt = $db->prepare('SELECT id FROM users WHERE username = ? OR email = ?');
				$stmt->execute([$username, $email]);
				if ($stmt->fetch()) {
					$errors[] = 'Username or email already exists. Please choose another.';
				} else {
					$password_hash = hash_password($password);
					$stmt = $db->prepare('
						INSERT INTO users (username, email, password_hash, full_name, phone, address, role, status)
						VALUES (?, ?, ?, ?, ?, ?, "member", "active")
					');
					$ok = $stmt->execute([$username, $email, $password_hash, $full_name, $phone, $address]);
					if ($ok) {
						// Auto-login new user
						$newUserId = (int)$db->lastInsertId();
						$_SESSION['user_id'] = $newUserId;
						$_SESSION['username'] = $username;
						$_SESSION['user_role'] = 'member';
						$_SESSION['full_name'] = $full_name;
						$_SESSION['login_time'] = time();
						flash_message('Welcome to Power House! Your account has been created. 🎉', 'success');
						redirect('member/dashboard.php');
					} else {
						$errors[] = 'Registration failed. Please try again.';
					}
				}
			} catch (Exception $e) {
				error_log('Registration error: ' . $e->getMessage());
				$errors[] = 'A server error occurred. Please try again later.';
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
	<link rel="stylesheet" href="css/style.css">
	<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
	<link href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css" rel="stylesheet">
	<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">
	<link rel="icon" type="image/x-icon" href="assets/favicon.ico">
</head>
<body>
	<div class="login-container animate__animated animate__fadeIn">
		<form method="POST" class="login-form card p-4 shadow-lg" data-validate="true" style="max-width: 480px;">
			<div class="text-center mb-3">
				<div class="rounded-circle bg-primary text-white d-inline-flex align-items-center justify-content-center" style="width:64px;height:64px; box-shadow:0 10px 20px rgba(0,114,255,0.3);">
					<i class="fa-solid fa-user-plus fa-lg"></i>
				</div>
				<h1 class="h4 mt-3 mb-1">Create Account</h1>
				<p class="text-muted mb-0">Join Power House Contribution Management System</p>
			</div>

			<?php if (!empty($errors)): ?>
				<div class="alert alert-danger">
					<strong>Please fix the following:</strong>
					<ul class="mt-2 mb-0">
						<?php foreach ($errors as $error): ?>
							<li><?php echo htmlspecialchars($error); ?></li>
						<?php endforeach; ?>
					</ul>
				</div>
			<?php endif; ?>

			<div class="mb-3">
				<label for="full_name" class="form-label">Full Name</label>
				<div class="input-group">
					<span class="input-group-text"><i class="fa-solid fa-user"></i></span>
					<input type="text" id="full_name" name="full_name" placeholder=" Full Name"class="form-control" value="<?php echo htmlspecialchars($_POST['full_name'] ?? ''); ?>" required>
				</div>
			</div>

			<div class="mb-3">
				<label for="username" class="form-label">Username</label>
				<div class="input-group">
					<span class="input-group-text"><i class="fa-solid fa-at"></i></span>
					<input type="text" id="username" name="username" placeholder=" Username 🤵🏻" class="form-control" value="<?php echo htmlspecialchars($_POST['username'] ?? ''); ?>" required minlength="3">
				</div>
			</div>

			<div class="mb-3">
				<label for="email" class="form-label">Email Address</label>
				<div class="input-group">
					<span class="input-group-text"><i class="fa-solid fa-envelope"></i></span>
					<input type="email" id="email" name="email" placeholder=" Email Address 📧" class="form-control" value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>" required>
				</div>
			</div>

			<div class="mb-3">
				<label for="phone" class="form-label">Phone</label>
				<div class="input-group">
					<span class="input-group-text"><i class="fa-solid fa-phone"></i></span>
					<input type="tel" id="phone" name="phone" class="form-control" value="<?php echo htmlspecialchars($_POST['phone'] ?? ''); ?>" placeholder="+2547XXXXXXXX ">
				</div>
			</div>

			<div class="mb-3">
				<label for="address" class="form-label">Address</label>
				<textarea id="address" name="address" placeholder=" Address " class="form-control" rows="2"><?php echo htmlspecialchars($_POST['address'] ?? ''); ?></textarea>
			</div>

			<div class="mb-3">
				<label for="password" class="form-label">Password</label>
				<div class="input-group">
					<span class="input-group-text"><i class="fa-solid fa-lock"></i></span>
					<input type="password" id="password" placeholder=" Password🔏" name="password" class="form-control" required minlength="<?php echo PASSWORD_MIN_LENGTH; ?>">
				</div>
				<small class="text-muted">At least <?php echo PASSWORD_MIN_LENGTH; ?> characters.</small>
			</div>

			<div class="mb-3">
				<label for="confirm_password" class="form-label">Confirm Password</label>
				<div class="input-group">
					<span class="input-group-text"><i class="fa-solid fa-lock"></i></span>
					<input type="password" id="confirm_password"  placeholder=" Confirm Password🔏"name="confirm_password" class="form-control" required minlength="<?php echo PASSWORD_MIN_LENGTH; ?>">
				</div>
			</div>

			<input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">

			<button type="submit" class="btn btn-primary w-100">
				<i class="fa-solid fa-user-plus me-1"></i> Create Account
			</button>

			<div class="text-center mt-3">
				<small class="text-muted">Already have an account? <a href="login.php">Log in</a></small>
			</div>
		</form>
	</div>

	<script src="js/main.js"></script>
	<script>
		// Password confirmation validation
		document.getElementById('confirm_password').addEventListener('input', function() {
			const password = document.getElementById('password').value;
			const confirmPassword = this.value;
			this.setCustomValidity(password && confirmPassword && password !== confirmPassword ? 'Passwords do not match' : '');
		});

		// Generate username from full name if empty
		document.getElementById('full_name').addEventListener('input', function() {
			const fullName = this.value.trim();
			const usernameField = document.getElementById('username');
			if (fullName && !usernameField.value) {
				let username = fullName.toLowerCase().replace(/[^a-z0-9\s]/g, '').replace(/\s+/g, '_');
				if (username.length > 20) username = username.substring(0, 20);
				usernameField.value = username;
			}
		});
	</script>
</body>
</html>