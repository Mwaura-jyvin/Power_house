<?php
require_once '../includes/config.php';
require_admin();

$page_title = 'Add New Member';

$errors = [];
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf_token = $_POST['csrf_token'] ?? '';
    
    if (!verify_csrf_token($csrf_token)) {
        $errors[] = 'Invalid security token.';
    } else {
        $full_name = sanitize_input($_POST['full_name'] ?? '');
        $username = sanitize_input($_POST['username'] ?? '');
        $email = sanitize_input($_POST['email'] ?? '');
        $phone = sanitize_input($_POST['phone'] ?? '');
        $address = sanitize_input($_POST['address'] ?? '');
        $password = $_POST['password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';
        
        // Validation
        if (empty($full_name)) {
            $errors[] = 'Full name is required.';
        }
        
        if (empty($username)) {
            $errors[] = 'Username is required.';
        } elseif (strlen($username) < 3) {
            $errors[] = 'Username must be at least 3 characters long.';
        }
        
        if (empty($email)) {
            $errors[] = 'Email is required.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Invalid email format.';
        }
        
        if (empty($password)) {
            $errors[] = 'Password is required.';
        } elseif (strlen($password) < PASSWORD_MIN_LENGTH) {
            $errors[] = 'Password must be at least ' . PASSWORD_MIN_LENGTH . ' characters long.';
        }
        
        if ($password !== $confirm_password) {
            $errors[] = 'Passwords do not match.';
        }
        
        if (empty($errors)) {
            try {
                $db = Database::getInstance()->getConnection();
                
                // Check if username or email already exists
                $stmt = $db->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
                $stmt->execute([$username, $email]);
                
                if ($stmt->fetch()) {
                    $errors[] = 'Username or email already exists.';
                } else {
                    // Insert new member
                    $stmt = $db->prepare("
                        INSERT INTO users (username, email, password_hash, full_name, phone, address, role, status)
                        VALUES (?, ?, ?, ?, ?, ?, 'member', 'active')
                    ");
                    
                    $password_hash = hash_password($password);
                    
                    if ($stmt->execute([$username, $email, $password_hash, $full_name, $phone, $address])) {
                        flash_message('Member added successfully!', 'success');
                        redirect('members.php');
                    } else {
                        $errors[] = 'Failed to add member. Please try again.';
                    }
                }
            } catch (Exception $e) {
                error_log('Add member error: ' . $e->getMessage());
                $errors[] = 'Database error. Please try again.';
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
                <a href="members.php" class="btn btn-secondary">Back to Members</a>
            </div>
            
            <?php if (!empty($errors)): ?>
                <div class="alert alert-danger">
                    <strong>Please correct the following errors:</strong>
                    <ul class="mt-2 mb-0">
                        <?php foreach ($errors as $error): ?>
                            <li><?php echo htmlspecialchars($error); ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>
            
            <div class="card">
                <div class="card-header">
                    <h3>Member Information</h3>
                </div>
                <div class="card-body">
                    <form method="POST" data-validate="true">
                        <div class="form-row">
                            <div class="form-col">
                                <div class="form-group">
                                    <label for="full_name" class="form-label">Full Name *</label>
                                    <input 
                                        type="text" 
                                        id="full_name" 
                                        name="full_name" 
                                        class="form-control" 
                                        value="<?php echo htmlspecialchars($_POST['full_name'] ?? ''); ?>"
                                        required
                                        autofocus
                                    >
                                </div>
                            </div>
                            <div class="form-col">
                                <div class="form-group">
                                    <label for="username" class="form-label">Username *</label>
                                    <input 
                                        type="text" 
                                        id="username" 
                                        name="username" 
                                        class="form-control" 
                                        value="<?php echo htmlspecialchars($_POST['username'] ?? ''); ?>"
                                        required
                                        minlength="3"
                                    >
                                    <small class="text-muted">Username must be unique and at least 3 characters long.</small>
                                </div>
                            </div>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-col">
                                <div class="form-group">
                                    <label for="email" class="form-label">Email Address *</label>
                                    <input 
                                        type="email" 
                                        id="email" 
                                        name="email" 
                                        class="form-control" 
                                        value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>"
                                        required
                                    >
                                </div>
                            </div>
                            <div class="form-col">
                                <div class="form-group">
                                    <label for="phone" class="form-label">Phone Number</label>
                                    <input 
                                        type="tel" 
                                        id="phone" 
                                        name="phone" 
                                        class="form-control" 
                                        value="<?php echo htmlspecialchars($_POST['phone'] ?? ''); ?>"
                                    >
                                </div>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label for="address" class="form-label">Address</label>
                            <textarea 
                                id="address" 
                                name="address" 
                                class="form-control" 
                                rows="3"
                            ><?php echo htmlspecialchars($_POST['address'] ?? ''); ?></textarea>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-col">
                                <div class="form-group">
                                    <label for="password" class="form-label">Password *</label>
                                    <input 
                                        type="password" 
                                        id="password" 
                                        name="password" 
                                        class="form-control" 
                                        required
                                        minlength="<?php echo PASSWORD_MIN_LENGTH; ?>"
                                    >
                                    <small class="text-muted">Password must be at least <?php echo PASSWORD_MIN_LENGTH; ?> characters long.</small>
                                </div>
                            </div>
                            <div class="form-col">
                                <div class="form-group">
                                    <label for="confirm_password" class="form-label">Confirm Password *</label>
                                    <input 
                                        type="password" 
                                        id="confirm_password" 
                                        name="confirm_password" 
                                        class="form-control" 
                                        required
                                        minlength="<?php echo PASSWORD_MIN_LENGTH; ?>"
                                    >
                                </div>
                            </div>
                        </div>
                        
                        <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                        
                        <div class="form-group text-center">
                            <button type="submit" class="btn btn-success btn-lg">Add Member</button>
                            <a href="members.php" class="btn btn-secondary btn-lg">Cancel</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
    
    <script src="../js/main.js"></script>
    <script>
        // Generate username from full name
        document.getElementById('full_name').addEventListener('input', function() {
            const fullName = this.value.trim();
            const usernameField = document.getElementById('username');
            
            if (fullName && !usernameField.value) {
                // Generate username from full name
                let username = fullName.toLowerCase()
                    .replace(/[^a-z0-9\s]/g, '')
                    .replace(/\s+/g, '_');
                
                if (username.length > 20) {
                    username = username.substring(0, 20);
                }
                
                usernameField.value = username;
            }
        });
        
        // Password confirmation validation
        document.getElementById('confirm_password').addEventListener('input', function() {
            const password = document.getElementById('password').value;
            const confirmPassword = this.value;
            
            if (password && confirmPassword && password !== confirmPassword) {
                this.setCustomValidity('Passwords do not match');
            } else {
                this.setCustomValidity('');
            }
        });
        
        // Password strength indicator
        document.getElementById('password').addEventListener('input', function() {
            const password = this.value;
            const strength = calculatePasswordStrength(password);
            showPasswordStrength(strength);
        });
        
        function calculatePasswordStrength(password) {
            let strength = 0;
            
            if (password.length >= 8) strength += 1;
            if (/[a-z]/.test(password)) strength += 1;
            if (/[A-Z]/.test(password)) strength += 1;
            if (/[0-9]/.test(password)) strength += 1;
            if (/[^a-zA-Z0-9]/.test(password)) strength += 1;
            
            return strength;
        }
        
        function showPasswordStrength(strength) {
            const passwordField = document.getElementById('password');
            let strengthText = '';
            let strengthClass = '';
            
            switch(strength) {
                case 0:
                case 1:
                    strengthText = 'Weak';
                    strengthClass = 'text-danger';
                    break;
                case 2:
                case 3:
                    strengthText = 'Medium';
                    strengthClass = 'text-warning';
                    break;
                case 4:
                case 5:
                    strengthText = 'Strong';
                    strengthClass = 'text-success';
                    break;
            }
            
            // Remove existing strength indicator
            const existingIndicator = passwordField.parentNode.querySelector('.password-strength');
            if (existingIndicator) {
                existingIndicator.remove();
            }
            
            // Add new strength indicator
            if (passwordField.value) {
                const indicator = document.createElement('small');
                indicator.className = `password-strength ${strengthClass}`;
                indicator.textContent = `Password strength: ${strengthText}`;
                passwordField.parentNode.appendChild(indicator);
            }
        }
    </script>
</body>
</html>
