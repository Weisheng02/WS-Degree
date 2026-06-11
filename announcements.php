<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../app/helpers.php';
require_login();

$keyword = trim($_GET['q'] ?? '');
if ($keyword !== '') {
    $stmt = $pdo->prepare('SELECT * FROM announcements WHERE title LIKE ? OR content LIKE ? ORDER BY created_at DESC');
    $stmt->execute(["%{$keyword}%", "%{$keyword}%"]);
} else {
    $stmt = $pdo->query('SELECT * FROM announcements ORDER BY created_at DESC');
}
$announcements = $stmt->fetchAll();
require_once __DIR__ . '/../app/header.php';
?>
<h1 class="page-title mb-3">Announcements</h1>
<div class="card stat-card mb-4"><div class="card-body">
    <form class="row g-2" method="get">
        <div class="col-md-10"><input class="form-control" name="q" value="<?= e($keyword) ?>" placeholder="Search announcements"></div>
        <div class="col-md-2"><button class="btn btn-primary w-100">Search</button></div>
    </form>
</div></div>
<div class="card stat-card"><div class="card-body">
    <?php foreach ($announcements as $announcement): ?>
        <article class="border-bottom py-3">
            <h2 class="h5"><?= e($announcement['title']) ?></h2>
            <div class="text-muted mb-2"><?= e($announcement['created_at']) ?></div>
            <p class="mb-0"><?= e($announcement['content']) ?></p>
        </article>
    <?php endforeach; ?>
    <?php if (!$announcements): ?><div class="empty-state">No announcements found.</div><?php endif; ?>
</div></div>
<?php require_once __DIR__ . '/../app/footer.php'; ?>
