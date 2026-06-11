<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../app/helpers.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username === '' || $email === '' || $password === '') {
        flash('Please complete all fields.', 'danger');
    } else {
        try {
            $stmt = $pdo->prepare('INSERT INTO users (username, email, password) VALUES (?, ?, ?)');
            $stmt->execute([$username, $email, password_hash($password, PASSWORD_DEFAULT)]);
            flash('Registration successful. Please log in.');
            redirect('login.php');
        } catch (PDOException $e) {
            flash('Email already exists. Please use another email.', 'danger');
        }
    }
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Register - Academic Portal</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="assets/css/style.css" rel="stylesheet">
</head>
<body class="auth-page">
<div class="card auth-card shadow-sm">
    <div class="card-body p-4">
        <h1 class="h4 mb-3">Create Account</h1>
        <?php show_flash(); ?>
        <form method="post">
            <div class="mb-3">
                <label class="form-label">Username</label>
                <input class="form-control" name="username" required>
            </div>
            <div class="mb-3">
                <label class="form-label">Email</label>
                <input class="form-control" type="email" name="email" required>
            </div>
            <div class="mb-3">
                <label class="form-label">Password</label>
                <input class="form-control" type="password" name="password" required>
            </div>
            <button class="btn btn-primary w-100">Register</button>
        </form>
        <p class="mt-3 mb-0 text-center">Already have an account? <a href="login.php">Login</a></p>
    </div>
</div>
</body>
</html>
