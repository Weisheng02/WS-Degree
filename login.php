<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../app/helpers.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    $stmt = $pdo->prepare('SELECT * FROM users WHERE email = ?');
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password'])) {
        session_regenerate_id(true);
        $_SESSION['user_id'] = $user['user_id'];
        $_SESSION['username'] = $user['username'];
        redirect('dashboard.php');
    }

    flash('Invalid email or password.', 'danger');
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login - Student Academic Portal</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <link href="assets/css/style.css" rel="stylesheet">
</head>
<body class="auth-page">
<div class="auth-card">
    <div class="card-body">
        <div class="text-center mb-3">
            <div style="font-size: 3rem; color: #003DA5;">
                <i class="bi bi-mortarboard-fill"></i>
            </div>
        </div>
        <h1 class="h3 text-center mb-1">Student Academic Portal</h1>
        <p class="text-center text-muted mb-4">Sign in to your account</p>
        
        <?php show_flash(); ?>
        
        <form method="post">
            <div class="mb-3">
                <label class="auth-form-label" for="email">Email Address</label>
                <input 
                    class="form-control auth-form-control" 
                    type="email" 
                    id="email"
                    name="email" 
                    placeholder="your@email.com"
                    required
                    autofocus
                >
            </div>
            <div class="mb-3">
                <label class="auth-form-label" for="password">Password</label>
                <input 
                    class="form-control auth-form-control" 
                    type="password" 
                    id="password"
                    name="password" 
                    placeholder="••••••••"
                    required
                >
            </div>
            <button type="submit" class="btn auth-btn auth-btn-primary w-100 mb-3">
                <i class="bi bi-box-arrow-in-right me-2"></i> Sign In
            </button>
        </form>

        <div class="auth-divider">
            <span>New here?</span>
        </div>

        <div class="text-center mb-3">
            <a href="register.php" class="auth-link">
                <i class="bi bi-person-plus me-1"></i> Create an account
            </a>
        </div>

        <div class="text-center">
            <a href="retrievenewPass_stu.jsp" class="auth-link" style="font-size: 0.875rem;">
                <i class="bi bi-question-circle me-1"></i> Forgot your password?
            </a>
        </div>
    </div>
</div>

<footer class="text-center py-4" style="position: absolute; bottom: 0; width: 100%; color: rgba(255, 255, 255, 0.8); font-size: 0.875rem;">
    <p class="mb-1">&copy; 2026 Student Academic Portal. All rights reserved.</p>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
