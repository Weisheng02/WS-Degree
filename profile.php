<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../app/helpers.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['update_profile'])) {
        $stmt = $pdo->prepare('UPDATE users SET username = ?, email = ? WHERE user_id = ?');
        $stmt->execute([trim($_POST['username']), trim($_POST['email']), current_user_id()]);
        $_SESSION['username'] = trim($_POST['username']);
        flash('Profile updated.');
        redirect('profile.php');
    }

    if (isset($_POST['change_password'])) {
        if (($_POST['new_password'] ?? '') === '') {
            flash('New password is required.', 'danger');
        } else {
            $stmt = $pdo->prepare('UPDATE users SET password = ? WHERE user_id = ?');
            $stmt->execute([password_hash($_POST['new_password'], PASSWORD_DEFAULT), current_user_id()]);
            flash('Password changed.');
            redirect('profile.php');
        }
    }
}

$stmt = $pdo->prepare('SELECT * FROM users WHERE user_id = ?');
$stmt->execute([current_user_id()]);
$user = $stmt->fetch();
require_once __DIR__ . '/../app/header.php';
?>
<h1 class="page-title mb-3">User Profile</h1>
<div class="row g-4">
    <div class="col-lg-6">
        <div class="card stat-card"><div class="card-body">
            <h2 class="h5">Personal Information</h2>
            <form method="post">
                <input type="hidden" name="update_profile" value="1">
                <div class="mb-3"><label class="form-label">Username</label><input class="form-control" name="username" value="<?= e($user['username']) ?>" required></div>
                <div class="mb-3"><label class="form-label">Email</label><input class="form-control" type="email" name="email" value="<?= e($user['email']) ?>" required></div>
                <button class="btn btn-primary">Update Profile</button>
            </form>
        </div></div>
    </div>
    <div class="col-lg-6">
        <div class="card stat-card"><div class="card-body">
            <h2 class="h5">Change Password</h2>
            <form method="post">
                <input type="hidden" name="change_password" value="1">
                <div class="mb-3"><label class="form-label">New Password</label><input class="form-control" type="password" name="new_password" required></div>
                <button class="btn btn-primary">Change Password</button>
            </form>
        </div></div>
    </div>
</div>
<?php require_once __DIR__ . '/../app/footer.php'; ?>
