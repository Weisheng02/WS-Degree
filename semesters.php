<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../app/helpers.php';
require_login();

ensure_academic_schema($pdo);

$editSemester = null;
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare('SELECT * FROM semesters WHERE semester_id = ? AND user_id = ?');
    $stmt->execute([(int) $_GET['edit'], current_user_id()]);
    $editSemester = $stmt->fetch();
}

if (isset($_GET['delete'])) {
    $stmt = $pdo->prepare('DELETE FROM semesters WHERE semester_id = ? AND user_id = ?');
    $stmt->execute([(int) $_GET['delete'], current_user_id()]);
    if ((int) ($_SESSION['semester_id'] ?? 0) === (int) $_GET['delete']) {
        unset($_SESSION['semester_id']);
    }
    flash('Semester deleted.', 'success');
    redirect('semesters.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $name = trim($_POST['name'] ?? '');
    $startDate = $_POST['start_date'] ?? '';
    $endDate = $_POST['end_date'] ?? '';
    $semesterId = (int) ($_POST['semester_id'] ?? 0);
    $isActive = isset($_POST['is_active']) ? 1 : 0;

    if ($action === 'save') {
        if ($name !== '' && $startDate !== '' && $endDate !== '' && $startDate <= $endDate) {
            if ($semesterId > 0) {
                $stmt = $pdo->prepare('UPDATE semesters SET name = ?, start_date = ?, end_date = ?, is_active = ? WHERE semester_id = ? AND user_id = ?');
                $stmt->execute([$name, $startDate, $endDate, $isActive, $semesterId, current_user_id()]);
                if ($isActive) {
                    set_current_semester($pdo, $semesterId);
                }
                flash('Semester updated.', 'success');
            } else {
                $stmt = $pdo->prepare('INSERT INTO semesters (user_id, name, start_date, end_date, is_active) VALUES (?, ?, ?, ?, ?)');
                $stmt->execute([current_user_id(), $name, $startDate, $endDate, $isActive]);
                $newId = (int) $pdo->lastInsertId();
                if ($isActive || current_semester_id($pdo) === null) {
                    set_current_semester($pdo, $newId);
                }
                flash('Semester added.', 'success');
            }
        } else {
            flash('Please enter a valid semester name and date range.', 'danger');
        }
    }

    if ($action === 'switch') {
        set_current_semester($pdo, (int) ($_POST['semester_id'] ?? 0));
        flash('Current semester changed.', 'success');
    }

    redirect('semesters.php');
}

$semesters = semesters_for_user($pdo);
$currentSemester = current_semester($pdo);

require_once __DIR__ . '/../app/header.php';
?>

<div class="mb-4 d-flex justify-content-between align-items-start flex-wrap gap-3">
    <div>
        <h1 class="page-title mb-1">Semesters</h1>
        <p class="page-subtitle">Edit dates, switch the active semester, and add the next one when the current term ends.</p>
    </div>
    <span class="badge bg-primary align-self-start">Current: <?= e($currentSemester['name'] ?? 'None') ?></span>
</div>

<div class="row g-4">
    <div class="col-lg-4">
        <div class="stat-card sticky-top" style="top: 20px;">
            <div class="card-body">
                <h2 class="stat-card-title mb-3">
                    <i class="bi <?= $editSemester ? 'bi-pencil' : 'bi-plus-circle' ?> text-primary"></i>
                    <?= $editSemester ? 'Edit Semester' : 'Add Semester' ?>
                </h2>
                <form method="post">
                    <input type="hidden" name="action" value="save">
                    <input type="hidden" name="semester_id" value="<?= e($editSemester['semester_id'] ?? '') ?>">
                    <div class="mb-3">
                        <label class="auth-form-label">Semester Name</label>
                        <input class="form-control auth-form-control" name="name" value="<?= e($editSemester['name'] ?? '') ?>" placeholder="e.g., Semester 2 2026" required>
                    </div>
                    <div class="row g-3">
                        <div class="col-sm-6">
                            <label class="auth-form-label">Start Date</label>
                            <input class="form-control auth-form-control" type="date" name="start_date" value="<?= e($editSemester['start_date'] ?? date('Y-m-d')) ?>" required>
                        </div>
                        <div class="col-sm-6">
                            <label class="auth-form-label">End Date</label>
                            <input class="form-control auth-form-control" type="date" name="end_date" value="<?= e($editSemester['end_date'] ?? date('Y-m-d', strtotime('+4 months'))) ?>" required>
                        </div>
                    </div>
                    <div class="form-check mt-3 mb-3">
                        <input class="form-check-input" type="checkbox" value="1" id="isActive" name="is_active" <?= ($editSemester ? (int) $editSemester['is_active'] : 1) ? 'checked' : '' ?>>
                        <label class="form-check-label" for="isActive">Set as active semester</label>
                    </div>
                    <button type="submit" class="btn auth-btn auth-btn-primary w-100">
                        <i class="bi bi-check-lg me-1"></i>
                        <?= $editSemester ? 'Update Semester' : 'Save Semester' ?>
                    </button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-8">
        <?php if ($semesters): ?>
            <div class="row g-3">
                <?php foreach ($semesters as $semester): ?>
                    <div class="col-12">
                        <div class="stat-card">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-start gap-3">
                                    <div>
                                        <div class="d-flex flex-wrap gap-2 align-items-center mb-2">
                                            <span class="badge <?= (int) $semester['is_active'] ? 'bg-success' : 'bg-light text-dark' ?>">
                                                <?= (int) $semester['is_active'] ? 'Active' : 'Saved' ?>
                                            </span>
                                            <span class="badge bg-primary">#<?= e((string) $semester['semester_id']) ?></span>
                                        </div>
                                        <h4 class="mb-1"><?= e($semester['name']) ?></h4>
                                        <p class="text-muted small mb-0"><?= e($semester['start_date']) ?> to <?= e($semester['end_date']) ?></p>
                                    </div>
                                    <div class="d-flex gap-2">
                                        <form method="post">
                                            <input type="hidden" name="action" value="switch">
                                            <input type="hidden" name="semester_id" value="<?= e((string) $semester['semester_id']) ?>">
                                            <button class="btn btn-sm btn-outline-success" type="submit">Use</button>
                                        </form>
                                        <a class="btn btn-sm btn-outline-primary" href="?edit=<?= e((string) $semester['semester_id']) ?>">Edit</a>
                                        <a class="btn btn-sm btn-outline-danger" href="?delete=<?= e((string) $semester['semester_id']) ?>" onclick="return confirm('Delete this semester?')">Delete</a>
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
                    <div class="empty-state-icon"><i class="bi bi-calendar-range"></i></div>
                    <div class="empty-state-title">No Semesters Yet</div>
                    <p style="font-size: 0.875rem;">Add your first semester on the left</p>
                </div>
            </div>
        <?php endif; ?>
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

<?php require_once __DIR__ . '/../app/footer.php'; ?>
