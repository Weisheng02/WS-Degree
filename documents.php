<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../app/helpers.php';
require_login();

$currentSemester = current_semester($pdo);
$currentSemesterId = current_semester_id($pdo);
$courses = fetch_courses($pdo);
$uploadDir = __DIR__ . '/uploads/';

if (isset($_GET['delete'])) {
    $stmt = $pdo->prepare('SELECT d.* FROM documents d JOIN courses c ON d.course_id = c.course_id WHERE d.document_id = ? AND c.user_id = ?');
    $stmt->execute([(int) $_GET['delete'], current_user_id()]);
    $document = $stmt->fetch();
    if ($document) {
        $file = __DIR__ . '/' . $document['file_path'];
        if (is_file($file)) {
            unlink($file);
        }
        $pdo->prepare('DELETE FROM documents WHERE document_id = ?')->execute([(int) $_GET['delete']]);
        flash('Document deleted.');
    }
    redirect('documents.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['document'])) {
    $allowed = ['pdf', 'png', 'jpg', 'jpeg', 'doc', 'docx', 'ppt', 'pptx'];
    $original = $_FILES['document']['name'];
    $ext = strtolower(pathinfo($original, PATHINFO_EXTENSION));

    if (!in_array($ext, $allowed, true)) {
        flash('Unsupported file type.', 'danger');
    } elseif ($_FILES['document']['error'] === UPLOAD_ERR_OK) {
        $safeName = time() . '_' . preg_replace('/[^A-Za-z0-9._-]/', '_', $original);
        $target = $uploadDir . $safeName;
        move_uploaded_file($_FILES['document']['tmp_name'], $target);
        $stmt = $pdo->prepare('INSERT INTO documents (course_id, file_name, file_path) VALUES (?, ?, ?)');
        $stmt->execute([$_POST['course_id'], $original, 'uploads/' . $safeName]);
        flash('Document uploaded.');
        redirect('documents.php');
    }
}

$stmt = $pdo->prepare('SELECT d.*, c.course_name, s.name AS semester_name FROM documents d JOIN courses c ON d.course_id = c.course_id LEFT JOIN semesters s ON c.semester_id = s.semester_id WHERE c.user_id = ? AND (? IS NULL OR c.semester_id = ?) ORDER BY d.upload_date DESC');
$stmt->execute([current_user_id(), $currentSemesterId, $currentSemesterId]);
$documents = $stmt->fetchAll();
require_once __DIR__ . '/../app/header.php';
?>
<div class="mb-4">
    <h1 class="page-title mb-1">Document Management</h1>
    <p class="page-subtitle">Manage files for <?= e($currentSemester['name'] ?? 'the selected semester') ?></p>
</div>
<div class="row g-4">
    <div class="col-lg-4">
        <div class="card stat-card"><div class="card-body">
            <h2 class="h5">Upload Document</h2>
            <form method="post" enctype="multipart/form-data">
                <div class="mb-3"><label class="form-label">Course</label><select class="form-select" name="course_id" required><?php foreach ($courses as $course): ?><option value="<?= e((string) $course['course_id']) ?>"><?= e($course['course_name']) ?></option><?php endforeach; ?></select></div>
                <div class="mb-3"><label class="form-label">File</label><input class="form-control" type="file" name="document" required></div>
                <button class="btn btn-primary">Upload</button>
            </form>
        </div></div>
    </div>
    <div class="col-lg-8">
        <div class="card stat-card"><div class="card-body table-responsive">
            <table class="table">
                <thead><tr><th>File</th><th>Course</th><th>Semester</th><th>Uploaded</th><th>Action</th></tr></thead>
                <tbody><?php foreach ($documents as $document): ?><tr>
                    <td><?= e($document['file_name']) ?></td><td><?= e($document['course_name']) ?></td><td><?= e($document['semester_name'] ?? '-') ?></td><td><?= e($document['upload_date']) ?></td>
                    <td><a class="btn btn-sm btn-outline-primary" href="<?= e($document['file_path']) ?>" download>Download</a> <a class="btn btn-sm btn-outline-danger" href="?delete=<?= e((string) $document['document_id']) ?>" onclick="return confirm('Delete this document?')">Delete</a></td>
                </tr><?php endforeach; ?></tbody>
            </table>
            <?php if (!$documents): ?><div class="empty-state">No documents uploaded.</div><?php endif; ?>
        </div></div>
    </div>
</div>
<?php require_once __DIR__ . '/../app/footer.php'; ?>
