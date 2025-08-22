<?php
require_once '../includes/config.php';
require_admin();

$member_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($member_id <= 0) { redirect('members.php'); }

$errors = [];
$saved = false;

try {
	$db = Database::getInstance()->getConnection();
	if ($_SERVER['REQUEST_METHOD'] === 'POST') {
		$csrf_token = $_POST['csrf_token'] ?? '';
		if (!verify_csrf_token($csrf_token)) {
			$errors[] = 'Invalid security token.';
		} else {
			$full_name = sanitize_input($_POST['full_name'] ?? '');
			$email = sanitize_input($_POST['email'] ?? '');
			$phone = sanitize_input($_POST['phone'] ?? '');
			$address = sanitize_input($_POST['address'] ?? '');
			$status = sanitize_input($_POST['status'] ?? 'active');
			if (empty($full_name)) $errors[] = 'Full name is required.';
			if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Valid email is required.';
			if (empty($errors)) {
				$stmt = $db->prepare('UPDATE users SET full_name=?, email=?, phone=?, address=?, status=? WHERE id=? AND role="member"');
				$stmt->execute([$full_name, $email, $phone, $address, $status, $member_id]);
				$saved = true;
			}
		}
	}
	$stmt = $db->prepare('SELECT * FROM users WHERE id=? AND role="member"');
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
	<title>Edit Member - Power House</title>
	<link rel="stylesheet" href="../css/style.css">
</head>
<body>
	<?php include '../includes/admin_header.php'; ?>
	<div class="container">
		<div class="main-content">
			<div class="d-flex justify-between align-center mb-4">
				<h1 class="page-title">Edit Member</h1>
				<a href="members.php" class="btn btn-secondary">Back</a>
			</div>
			<?php if ($saved): ?><div class="alert alert-success">Member updated.</div><?php endif; ?>
			<?php if (!empty($errors)): ?>
				<div class="alert alert-danger">
					<?php foreach ($errors as $e) echo '<div>'.htmlspecialchars($e).'</div>'; ?>
				</div>
			<?php endif; ?>
			<?php if ($member): ?>
			<div class="card">
				<div class="card-header"><h3><?php echo htmlspecialchars($member['full_name']); ?></h3></div>
				<div class="card-body">
					<form method="POST">
						<div class="form-row">
							<div class="form-col">
								<label class="form-label">Full Name</label>
								<input name="full_name" class="form-control" value="<?php echo htmlspecialchars($_POST['full_name'] ?? $member['full_name']); ?>" required>
							</div>
							<div class="form-col">
								<label class="form-label">Email</label>
								<input type="email" name="email" class="form-control" value="<?php echo htmlspecialchars($_POST['email'] ?? $member['email']); ?>" required>
							</div>
						</div>
						<div class="form-row">
							<div class="form-col">
								<label class="form-label">Phone</label>
								<input name="phone" class="form-control" value="<?php echo htmlspecialchars($_POST['phone'] ?? $member['phone']); ?>">
							</div>
							<div class="form-col">
								<label class="form-label">Status</label>
								<select name="status" class="form-control">
									<?php $st = $_POST['status'] ?? $member['status']; foreach(['active','inactive'] as $opt): ?>
									<option value="<?php echo $opt; ?>" <?php echo $st===$opt?'selected':''; ?>><?php echo ucfirst($opt); ?></option>
									<?php endforeach; ?>
								</select>
							</div>
						</div>
						<div class="form-group">
							<label class="form-label">Address</label>
							<textarea name="address" class="form-control" rows="3"><?php echo htmlspecialchars($_POST['address'] ?? $member['address']); ?></textarea>
						</div>
						<input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
						<button type="submit" class="btn btn-primary">Save</button>
					</form>
				</div>
			</div>
			<?php endif; ?>
		</div>
	</div>
</body>
</html>

