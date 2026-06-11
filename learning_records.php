<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../app/helpers.php';
require_login();

ensure_academic_schema($pdo);
$currentSemester = current_semester($pdo);
$courses = fetch_courses($pdo);

if (isset($_GET['delete'])) {
    $stmt = $pdo->prepare('DELETE lr FROM learning_records lr JOIN courses c ON lr.course_id = c.course_id WHERE lr.record_id = ? AND c.user_id = ?');
    $stmt->execute([(int) $_GET['delete'], current_user_id()]);
    flash('Learning record deleted successfully.', 'success');
    redirect('learning_records.php');
}

$editRecord = null;
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare('SELECT lr.* FROM learning_records lr JOIN courses c ON lr.course_id = c.course_id WHERE lr.record_id = ? AND c.user_id = ?');
    $stmt->execute([(int) $_GET['edit'], current_user_id()]);
    $editRecord = $stmt->fetch();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $semesterId = (int) ($_POST['semester_id'] ?? ($currentSemester['semester_id'] ?? 0));
    $data = [$_POST['course_id'], $semesterId ?: null, $_POST['record_date'], trim($_POST['topic']), trim($_POST['description']), trim($_POST['reflection'])];
    if (!empty($_POST['record_id'])) {
        $stmt = $pdo->prepare('UPDATE learning_records SET course_id = ?, semester_id = ?, record_date = ?, topic = ?, description = ?, reflection = ? WHERE record_id = ?');
        $stmt->execute([...$data, (int) $_POST['record_id']]);
        flash('Learning record updated successfully.', 'success');
    } else {
        $stmt = $pdo->prepare('INSERT INTO learning_records (course_id, semester_id, record_date, topic, description, reflection) VALUES (?, ?, ?, ?, ?, ?)');
        $stmt->execute($data);
        flash('Learning record added successfully.', 'success');
    }
    redirect('learning_records.php');
}

$where = 'WHERE c.user_id = ?';
$params = [current_user_id()];
if (!empty($_GET['course_id'])) {
    $where .= ' AND lr.course_id = ?';
    $params[] = (int) $_GET['course_id'];
}
if (!empty($_GET['record_date'])) {
    $where .= ' AND lr.record_date = ?';
    $params[] = $_GET['record_date'];
}
$stmt = $pdo->prepare("SELECT lr.*, c.course_name, s.name AS semester_name FROM learning_records lr JOIN courses c ON lr.course_id = c.course_id LEFT JOIN semesters s ON lr.semester_id = s.semester_id {$where} ORDER BY lr.record_date DESC, lr.record_id DESC");
$stmt->execute($params);
$records = $stmt->fetchAll();

require_once __DIR__ . '/../app/header.php';
?>

<div class="mb-4">
    <h1 class="page-title mb-1">Learning Records</h1>
    <p class="page-subtitle">Browse and open each entry without scrolling through a wall of text</p>
</div>

<div class="row g-4">
    <div class="col-lg-4">
        <div class="stat-card sticky-top" style="top: 20px;">
            <div class="card-body">
                <h2 class="stat-card-title mb-3">
                    <i class="bi <?= $editRecord ? 'bi-pencil' : 'bi-plus-circle' ?> text-primary"></i>
                    <?= $editRecord ? 'Edit Record' : 'Add New Record' ?>
                </h2>
                <form method="post">
                    <input type="hidden" name="record_id" value="<?= e($editRecord['record_id'] ?? '') ?>">
                    <div class="mb-3">
                        <label class="auth-form-label">Course</label>
                        <select class="form-select auth-form-control" name="course_id" required>
                            <option value="">Select a course...</option>
                            <?php foreach ($courses as $course): ?>
                                <option value="<?= e((string) $course['course_id']) ?>" <?= ($editRecord['course_id'] ?? '') == $course['course_id'] ? 'selected' : '' ?>>
                                    <?= e($course['course_name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="auth-form-label">Date</label>
                        <input class="form-control auth-form-control" type="date" name="record_date" value="<?= e($editRecord['record_date'] ?? date('Y-m-d')) ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="auth-form-label">Semester</label>
                        <select class="form-select auth-form-control" name="semester_id" required>
                            <?php foreach (semesters_for_user($pdo) as $semester): ?>
                                <option value="<?= e((string) $semester['semester_id']) ?>" <?= (int) ($editRecord['semester_id'] ?? ($currentSemester['semester_id'] ?? 0)) === (int) $semester['semester_id'] ? 'selected' : '' ?>>
                                    <?= e($semester['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="auth-form-label">Topic</label>
                        <input class="form-control auth-form-control" name="topic" value="<?= e($editRecord['topic'] ?? '') ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="auth-form-label">Description</label>
                        <textarea class="form-control auth-form-control" name="description" rows="3"><?= e($editRecord['description'] ?? '') ?></textarea>
                    </div>
                    <div class="mb-3">
                        <label class="auth-form-label">Reflection</label>
                        <textarea class="form-control auth-form-control" name="reflection" rows="3"><?= e($editRecord['reflection'] ?? '') ?></textarea>
                    </div>
                    <button type="submit" class="btn auth-btn auth-btn-primary w-100">
                        <i class="bi <?= $editRecord ? 'bi-check-lg' : 'bi-plus-lg' ?> me-1"></i>
                        <?= $editRecord ? 'Update Record' : 'Save Record' ?>
                    </button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="stat-card mb-4">
            <div class="card-body">
                <form class="row g-2" method="get">
                    <div class="col-md-5">
                        <label class="auth-form-label">Filter by Course</label>
                        <select class="form-select auth-form-control" name="course_id">
                            <option value="">All Courses</option>
                            <?php foreach ($courses as $course): ?>
                                <option value="<?= e((string) $course['course_id']) ?>" <?= ($_GET['course_id'] ?? '') == $course['course_id'] ? 'selected' : '' ?>>
                                    <?= e($course['course_name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="auth-form-label">Filter by Date</label>
                        <input class="form-control auth-form-control" type="date" name="record_date" value="<?= e($_GET['record_date'] ?? '') ?>">
                    </div>
                    <div class="col-md-3 d-flex align-items-end">
                        <button type="submit" class="btn auth-btn auth-btn-primary w-100">
                            <i class="bi bi-funnel me-1"></i> Filter
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <?php if ($records): ?>
            <div class="row g-3">
                <?php foreach ($records as $record): ?>
                    <div class="col-12">
                        <div class="stat-card">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-start gap-3">
                                    <div style="flex:1;">
                                        <div class="d-flex flex-wrap gap-2 align-items-center mb-2">
                                            <span class="badge bg-light text-dark"><?= e($record['record_date']) ?></span>
                                            <span class="badge bg-primary"><?= e($record['course_name']) ?></span>
                                            <?php if (!empty($record['semester_name'])): ?>
                                                <span class="badge bg-success"><?= e($record['semester_name']) ?></span>
                                            <?php endif; ?>
                                        </div>
                                        <h4 class="mb-1"><?= e($record['topic']) ?></h4>
                                        <p class="text-muted small mb-0">
                                            <?= e(mb_strimwidth((string) ($record['description'] ?: $record['reflection'] ?: 'No details yet.'), 0, 140, '...')) ?>
                                        </p>
                                    </div>
                                    <div class="d-flex flex-column gap-2">
                                        <button class="btn btn-sm btn-outline-primary viewRecordBtn"
                                            data-topic="<?= e($record['topic']) ?>"
                                            data-course="<?= e($record['course_name']) ?>"
                                            data-date="<?= e($record['record_date']) ?>"
                                            data-description="<?= e($record['description'] ?? '') ?>"
                                            data-reflection="<?= e($record['reflection'] ?? '') ?>">
                                            <i class="bi bi-eye"></i> View
                                        </button>
                                        <a class="btn btn-sm btn-outline-secondary" href="?edit=<?= e((string) $record['record_id']) ?>">
                                            <i class="bi bi-pencil"></i> Edit
                                        </a>
                                        <a class="btn btn-sm btn-outline-danger" href="?delete=<?= e((string) $record['record_id']) ?>" onclick="return confirm('Are you sure?')">
                                            <i class="bi bi-trash"></i> Delete
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="stat-card">
                <div class="empty-state">
                    <div class="empty-state-icon"><i class="bi bi-pencil-square"></i></div>
                    <div class="empty-state-title">No Learning Records Yet</div>
                    <p style="font-size: 0.875rem;">Start documenting your learning journey using the form on the left</p>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<div class="modal fade" id="recordModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title h5" id="recordModalTitle">Learning Record</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="mb-2 text-muted small" id="recordModalMeta"></div>
                <div class="mb-3">
                    <h6 class="text-primary">Description</h6>
                    <div id="recordModalDescription" class="text-body"></div>
                </div>
                <div>
                    <h6 class="text-primary">Reflection</h6>
                    <div id="recordModalReflection" class="text-body"></div>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
    @media (max-width: 576px) {
        .stat-card.sticky-top {
            position: relative !important;
            top: auto !important;
        }
    }
</style>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const recordModal = new bootstrap.Modal(document.getElementById('recordModal'));
    document.querySelectorAll('.viewRecordBtn').forEach(btn => {
        btn.addEventListener('click', function () {
            document.getElementById('recordModalTitle').textContent = this.dataset.topic;
            document.getElementById('recordModalMeta').textContent = `${this.dataset.course} · ${this.dataset.date}`;
            document.getElementById('recordModalDescription').textContent = this.dataset.description || 'No description.';
            document.getElementById('recordModalReflection').textContent = this.dataset.reflection || 'No reflection.';
            recordModal.show();
        });
    });
});
</script>

<?php require_once __DIR__ . '/../app/footer.php'; ?>
