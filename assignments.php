<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../app/helpers.php';
require_login();

$currentSemester = current_semester($pdo);
$currentSemesterId = current_semester_id($pdo);
$courses = fetch_courses($pdo);

if (isset($_GET['delete'])) {
    $stmt = $pdo->prepare('DELETE a FROM assignments a JOIN courses c ON a.course_id = c.course_id WHERE a.assignment_id = ? AND c.user_id = ?');
    $stmt->execute([(int) $_GET['delete'], current_user_id()]);
    flash('Assignment deleted successfully.', 'success');
    redirect('assignments.php');
}

$editAssignment = null;
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare('SELECT a.* FROM assignments a JOIN courses c ON a.course_id = c.course_id WHERE a.assignment_id = ? AND c.user_id = ?');
    $stmt->execute([(int) $_GET['edit'], current_user_id()]);
    $editAssignment = $stmt->fetch();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = [$_POST['course_id'], trim($_POST['title']), trim($_POST['description']), $_POST['due_date'], $_POST['status']];
    if (!empty($_POST['assignment_id'])) {
        $stmt = $pdo->prepare('UPDATE assignments SET course_id = ?, title = ?, description = ?, due_date = ?, status = ? WHERE assignment_id = ?');
        $stmt->execute([...$data, (int) $_POST['assignment_id']]);
        flash('Assignment updated successfully.', 'success');
    } else {
        $stmt = $pdo->prepare('INSERT INTO assignments (course_id, title, description, due_date, status) VALUES (?, ?, ?, ?, ?)');
        $stmt->execute($data);
        flash('Assignment added successfully.', 'success');
    }
    redirect('assignments.php');
}

$stmt = $pdo->prepare('SELECT a.*, c.course_name, s.name AS semester_name FROM assignments a JOIN courses c ON a.course_id = c.course_id LEFT JOIN semesters s ON c.semester_id = s.semester_id WHERE c.user_id = ? AND (? IS NULL OR c.semester_id = ?) ORDER BY a.due_date');
$stmt->execute([current_user_id(), $currentSemesterId, $currentSemesterId]);
$assignments = $stmt->fetchAll();
require_once __DIR__ . '/../app/header.php';
?>

<div class="mb-4">
    <h1 class="page-title mb-1">Assignment Tracking</h1>
    <p class="page-subtitle">Keep track of assignments for <?= e($currentSemester['name'] ?? 'the selected semester') ?></p>
</div>

<div class="row g-4">
    <!-- Add/Edit Form -->
    <div class="col-lg-4">
        <div class="stat-card sticky-top" style="top: 20px;">
            <div class="card-body">
                <h2 class="stat-card-title mb-3">
                    <i class="bi <?= $editAssignment ? 'bi-pencil' : 'bi-plus-circle' ?> text-primary"></i>
                    <?= $editAssignment ? 'Edit Assignment' : 'Add New Assignment' ?>
                </h2>
                <form method="post">
                    <input type="hidden" name="assignment_id" value="<?= e($editAssignment['assignment_id'] ?? '') ?>">
                    <div class="mb-3">
                        <label class="auth-form-label">Course <span class="text-danger">*</span></label>
                        <select class="form-select auth-form-control" name="course_id" required>
                            <option value="">Select a course...</option>
                            <?php foreach ($courses as $course): ?>
                                <option value="<?= e((string) $course['course_id']) ?>" <?= ($editAssignment['course_id'] ?? '') == $course['course_id'] ? 'selected' : '' ?>>
                                    <?= e($course['course_name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="auth-form-label">Title <span class="text-danger">*</span></label>
                        <input class="form-control auth-form-control" name="title" placeholder="Assignment title" value="<?= e($editAssignment['title'] ?? '') ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="auth-form-label">Description</label>
                        <textarea class="form-control auth-form-control" name="description" rows="3" placeholder="Assignment details..."><?= e($editAssignment['description'] ?? '') ?></textarea>
                    </div>
                    <div class="mb-3">
                        <label class="auth-form-label">Due Date <span class="text-danger">*</span></label>
                        <input class="form-control auth-form-control" type="date" name="due_date" value="<?= e($editAssignment['due_date'] ?? date('Y-m-d')) ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="auth-form-label">Status</label>
                        <select class="form-select auth-form-control" name="status">
                            <option <?= ($editAssignment['status'] ?? '') === 'Pending' ? 'selected' : '' ?>>Pending</option>
                            <option <?= ($editAssignment['status'] ?? '') === 'In Progress' ? 'selected' : '' ?>>In Progress</option>
                            <option <?= ($editAssignment['status'] ?? '') === 'Completed' ? 'selected' : '' ?>>Completed</option>
                        </select>
                    </div>
                    <button type="submit" class="btn auth-btn auth-btn-primary w-100">
                        <i class="bi <?= $editAssignment ? 'bi-check-lg' : 'bi-plus-lg' ?> me-1"></i>
                        <?= $editAssignment ? 'Update Assignment' : 'Add Assignment' ?>
                    </button>
                </form>
            </div>
        </div>
    </div>

    <!-- Assignments List -->
    <div class="col-lg-8">
        <?php if ($assignments): ?>
            <div class="row g-3">
                <?php foreach ($assignments as $assignment): 
                    $statusClass = match(strtolower($assignment['status'])) {
                        'completed' => 'completed',
                        'in progress' => 'pending',
                        default => 'pending'
                    };
                    $isDueToday = $assignment['due_date'] === date('Y-m-d');
                    $isOverdue = strtotime($assignment['due_date']) < time() && $assignment['status'] !== 'Completed';
                ?>
                    <div class="col-12">
                        <div class="stat-card <?= $isOverdue ? 'border-danger border-2' : '' ?>">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-start mb-2">
                                    <div style="flex: 1;">
                                        <h4 class="mb-1"><?= e($assignment['title']) ?></h4>
                                        <?php if (!empty($assignment['semester_name'])): ?>
                                            <div class="small text-muted mb-1"><?= e($assignment['semester_name']) ?></div>
                                        <?php endif; ?>
                                        <p class="text-muted small mb-2">
                                            <i class="bi bi-book"></i> <?= e($assignment['course_name']) ?>
                                        </p>
                                    </div>
                                    <span class="badge badge-status-<?= $statusClass ?>">
                                        <?= e($assignment['status']) ?>
                                    </span>
                                </div>
                                
                                <?php if ($assignment['description']): ?>
                                    <p class="small text-muted mb-3"><?= e($assignment['description']) ?></p>
                                <?php endif; ?>

                                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                                    <div>
                                        <span class="<?= $isOverdue ? 'text-danger fw-bold' : ($isDueToday ? 'text-warning fw-bold' : 'text-muted small') ?>">
                                            <i class="bi bi-calendar-event"></i>
                                            Due: <?= e($assignment['due_date']) ?>
                                            <?php if ($isOverdue): ?><span class="badge bg-danger ms-1">OVERDUE</span><?php endif; ?>
                                            <?php if ($isDueToday): ?><span class="badge bg-warning ms-1">TODAY</span><?php endif; ?>
                                        </span>
                                    </div>
                                    <div class="d-flex gap-2">
                                        <a class="btn btn-sm btn-outline-primary" href="?edit=<?= e((string) $assignment['assignment_id']) ?>">
                                            <i class="bi bi-pencil"></i> Edit
                                        </a>
                                        <a class="btn btn-sm btn-outline-danger" href="?delete=<?= e((string) $assignment['assignment_id']) ?>" onclick="return confirm('Are you sure?')">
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
                    <div class="empty-state-icon"><i class="bi bi-clipboard-check"></i></div>
                    <div class="empty-state-title">No Assignments Yet</div>
                    <p style="font-size: 0.875rem;">Add your first assignment using the form on the left</p>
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
