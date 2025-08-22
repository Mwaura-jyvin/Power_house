<?php
require_once 'includes/config.php';

// Redirect if already logged in
if (is_logged_in()) {
    $redirect_url = ($_SESSION['user_role'] === 'admin') ? 'admin/dashboard.php' : 'member/dashboard.php';
    redirect($redirect_url);
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = sanitize_input($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $csrf_token = $_POST['csrf_token'] ?? '';
    
    // Verify CSRF token
    if (!verify_csrf_token($csrf_token)) {
        $error = 'Invalid security token. Please try again.';
    } elseif (empty($username) || empty($password)) {
        $error = 'Please enter both username and password.';
    } else {
        try {
            $db = Database::getInstance()->getConnection();
            $stmt = $db->prepare("
                SELECT id, username, email, password_hash, full_name, role, status 
                FROM users 
                WHERE (username = ? OR email = ?) AND status = 'active'
            ");
            $stmt->execute([$username, $username]);
            $user = $stmt->fetch();
            
            if ($user && verify_password($password, $user['password_hash'])) {
                // Login successful
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['user_role'] = $user['role'];
                $_SESSION['full_name'] = $user['full_name'];
                $_SESSION['login_time'] = time();
                
                // Create session record
                $session_token = bin2hex(random_bytes(32));
                $expires_at = date('Y-m-d H:i:s', time() + SESSION_TIMEOUT);
                
                $stmt = $db->prepare("
                    INSERT INTO user_sessions (user_id, session_token, ip_address, user_agent, expires_at)
                    VALUES (?, ?, ?, ?, ?)
                ");
                $stmt->execute([
                    $user['id'],
                    $session_token,
                    $_SERVER['REMOTE_ADDR'] ?? '',
                    $_SERVER['HTTP_USER_AGENT'] ?? '',
                    $expires_at
                ]);
                
                $_SESSION['session_token'] = $session_token;
                
                // Redirect based on role
                $redirect_url = ($user['role'] === 'admin') ? 'admin/dashboard.php' : 'member/dashboard.php';
                redirect($redirect_url);
            } else {
                $error = 'Invalid username or password.';
            }
        } catch (Exception $e) {
            $error = 'Login failed. Please try again.';
            error_log('Login error: ' . $e->getMessage());
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Power House</title>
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
                    <i class="fa-solid fa-right-to-bracket fa-lg"></i>
                </div>
                <h1 class="h4 mt-3 mb-1">Power🌈 House💥</h1>
                <p class="text-muted mb-0">Contribution Management System</p>
            </div>
            <?php if ($error): ?>
                <div class="alert alert-danger">
                    <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>
            <div class="mb-3">
                <label for="username" class="form-label">Username or Email</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="fa-solid fa-user"></i></span>
                    <input type="text" id="username" name="username" placeholder="Username or Email 🤵🏻" class="form-control" value="<?php echo htmlspecialchars($username ?? ''); ?>" required autofocus>
                </div>
            </div>
            <div class="mb-3">
                <label for="password" class="form-label">Password</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="fa-solid fa-lock"></i></span>
                    <input type="password" id="password" name="password"  placeholder="Password 🔏" class="form-control" required>
                </div>
            </div>
            <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
            <button type="submit" class="btn btn-primary w-100">
                <i class="fa-solid fa-right-to-bracket me-1"></i> Login
            </button>
            <div class="text-center mt-3">
                <small class="text-muted">
                    Forgot your password? Contact the administrator. <br>
                    New here? <a href="register.php">Create an account</a>
                </small>
            </div>
        </form>
    </div>
    <script src="js/main.js"></script>
    <script>
        // Focus on username field on page load
        document.addEventListener('DOMContentLoaded', function() {
            const usernameField = document.getElementById('username');
            if (usernameField && !usernameField.value) { usernameField.focus(); }
        });
        // Show/hide password
        const passwordField = document.getElementById('password');
        if (passwordField) {
            const toggleButton = document.createElement('button');
            toggleButton.type = 'button';
            toggleButton.className = 'btn btn-sm btn-outline-secondary mt-2';
            toggleButton.textContent = 'Show Password';
            toggleButton.addEventListener('click', function() {
                if (passwordField.type === 'password') { passwordField.type = 'text'; this.textContent = 'Hide Password'; }
                else { passwordField.type = 'password'; this.textContent = 'Show Password'; }
            });
            passwordField.parentNode.appendChild(toggleButton);
        }
    </script>
</body>
</html>
