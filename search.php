<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../app/helpers.php';
require_login();

$currentSemesterId = current_semester_id($pdo);
$keyword = trim($_GET['q'] ?? '');
$courses = $records = $documents = [];

if ($keyword !== '') {
    $like = "%{$keyword}%";
    $stmt = $pdo->prepare('SELECT c.*, s.name AS semester_name FROM courses c LEFT JOIN semesters s ON c.semester_id = s.semester_id WHERE c.user_id = ? AND c.course_name LIKE ? AND (? IS NULL OR c.semester_id = ?) ORDER BY c.course_name');
    $stmt->execute([current_user_id(), $like, $currentSemesterId, $currentSemesterId]);
    $courses = $stmt->fetchAll();

    $stmt = $pdo->prepare('SELECT lr.*, c.course_name, s.name AS semester_name FROM learning_records lr JOIN courses c ON lr.course_id = c.course_id LEFT JOIN semesters s ON lr.semester_id = s.semester_id WHERE c.user_id = ? AND (lr.topic LIKE ? OR lr.description LIKE ? OR lr.reflection LIKE ?) AND (? IS NULL OR c.semester_id = ?) ORDER BY lr.record_date DESC');
    $stmt->execute([current_user_id(), $like, $like, $like, $currentSemesterId, $currentSemesterId]);
    $records = $stmt->fetchAll();

    $stmt = $pdo->prepare('SELECT d.*, c.course_name, s.name AS semester_name FROM documents d JOIN courses c ON d.course_id = c.course_id LEFT JOIN semesters s ON c.semester_id = s.semester_id WHERE c.user_id = ? AND d.file_name LIKE ? AND (? IS NULL OR c.semester_id = ?) ORDER BY d.upload_date DESC');
    $stmt->execute([current_user_id(), $like, $currentSemesterId, $currentSemesterId]);
    $documents = $stmt->fetchAll();
}
require_once __DIR__ . '/../app/header.php';
?>
<h1 class="page-title mb-3">Search</h1>
<div class="card stat-card mb-4"><div class="card-body">
    <form class="row g-2" method="get">
        <div class="col-md-10"><input class="form-control" name="q" value="<?= e($keyword) ?>" placeholder="Search courses, learning records, and documents"></div>
        <div class="col-md-2"><button class="btn btn-primary w-100">Search</button></div>
    </form>
</div></div>
<?php if ($keyword !== ''): ?>
<div class="row g-4">
    <div class="col-lg-4"><div class="card stat-card"><div class="card-body"><h2 class="h5">Courses</h2><?php foreach ($courses as $item): ?><div class="border-bottom py-2"><div><?= e($item['course_name']) ?></div><?php if (!empty($item['semester_name'])): ?><div class="text-muted small"><?= e($item['semester_name']) ?></div><?php endif; ?></div><?php endforeach; ?><?php if (!$courses): ?><div class="empty-state">No courses found.</div><?php endif; ?></div></div></div>
    <div class="col-lg-4"><div class="card stat-card"><div class="card-body"><h2 class="h5">Learning Records</h2><?php foreach ($records as $item): ?><div class="border-bottom py-2"><strong><?= e($item['topic']) ?></strong><div class="text-muted"><?= e($item['course_name']) ?></div><?php if (!empty($item['semester_name'])): ?><div class="text-muted small"><?= e($item['semester_name']) ?></div><?php endif; ?></div><?php endforeach; ?><?php if (!$records): ?><div class="empty-state">No records found.</div><?php endif; ?></div></div></div>
    <div class="col-lg-4"><div class="card stat-card"><div class="card-body"><h2 class="h5">Documents</h2><?php foreach ($documents as $item): ?><div class="border-bottom py-2"><a href="<?= e($item['file_path']) ?>" download><?= e($item['file_name']) ?></a><div class="text-muted"><?= e($item['course_name']) ?></div><?php if (!empty($item['semester_name'])): ?><div class="text-muted small"><?= e($item['semester_name']) ?></div><?php endif; ?></div><?php endforeach; ?><?php if (!$documents): ?><div class="empty-state">No documents found.</div><?php endif; ?></div></div></div>
</div>
<?php endif; ?>
<?php require_once __DIR__ . '/../app/footer.php'; ?>
