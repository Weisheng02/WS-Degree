<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../app/helpers.php';
require_login();

$userId = current_user_id();
$currentSemester = current_semester($pdo);
$currentSemesterId = current_semester_id($pdo);
$today = date('l');

$counts = [];
foreach (['courses', 'learning_records', 'assignments', 'documents'] as $table) {
    if ($table === 'courses') {
        $stmt = $pdo->prepare('SELECT COUNT(*) total FROM courses WHERE user_id = ? AND (? IS NULL OR semester_id = ?)');
        $stmt->execute([$userId, $currentSemesterId, $currentSemesterId]);
    } else {
        $stmt = $pdo->prepare("SELECT COUNT(*) total FROM {$table} t JOIN courses c ON t.course_id = c.course_id WHERE c.user_id = ? AND (? IS NULL OR c.semester_id = ?)");
        $stmt->execute([$userId, $currentSemesterId, $currentSemesterId]);
    }
    $counts[$table] = $stmt->fetch()['total'];
}

$stmt = $pdo->prepare('SELECT t.*, c.course_name, s.name AS semester_name FROM timetable t JOIN courses c ON t.course_id = c.course_id LEFT JOIN semesters s ON t.semester_id = s.semester_id WHERE c.user_id = ? AND t.day_of_week = ? AND (? IS NULL OR t.semester_id = ?) ORDER BY t.start_time');
$stmt->execute([$userId, $today, $currentSemesterId, $currentSemesterId]);
$todaysCourses = $stmt->fetchAll();

$stmt = $pdo->prepare("SELECT a.*, c.course_name, s.name AS semester_name FROM assignments a JOIN courses c ON a.course_id = c.course_id LEFT JOIN semesters s ON c.semester_id = s.semester_id WHERE c.user_id = ? AND a.status <> 'Completed' AND (? IS NULL OR c.semester_id = ?) ORDER BY a.due_date LIMIT 5");
$stmt->execute([$userId, $currentSemesterId, $currentSemesterId]);
$assignments = $stmt->fetchAll();

$stmt = $pdo->prepare('SELECT lr.*, c.course_name, s.name AS semester_name FROM learning_records lr JOIN courses c ON lr.course_id = c.course_id LEFT JOIN semesters s ON lr.semester_id = s.semester_id WHERE c.user_id = ? AND (? IS NULL OR c.semester_id = ?) ORDER BY lr.record_date DESC LIMIT 5');
$stmt->execute([$userId, $currentSemesterId, $currentSemesterId]);
$records = $stmt->fetchAll();

$announcements = $pdo->query('SELECT * FROM announcements ORDER BY created_at DESC LIMIT 5')->fetchAll();

require_once __DIR__ . '/../app/header.php';
$displayName = APP_PRIVATE_MODE ? 'Owner' : ($_SESSION['username'] ?? 'Student');
?>

<div class="mb-4">
    <h1 class="page-title mb-1">Welcome back, <?= e($displayName) ?> 👋</h1>
    <p class="page-subtitle">Here's what's happening in <?= e($currentSemester['name'] ?? 'your selected semester') ?></p>
</div>

<!-- Quick Action Buttons -->
<div class="row g-3 mb-5">
    <div class="col-6 col-sm-4 col-md-3 col-lg-2">
        <a href="courses.php?action=add" class="quick-action-btn">
            <i class="bi bi-plus-circle quick-action-icon"></i>
            New Course
        </a>
    </div>
    <div class="col-6 col-sm-4 col-md-3 col-lg-2">
        <a href="assignments.php?action=add" class="quick-action-btn">
            <i class="bi bi-clipboard-plus quick-action-icon"></i>
            New Assignment
        </a>
    </div>
    <div class="col-6 col-sm-4 col-md-3 col-lg-2">
        <a href="learning_records.php?action=add" class="quick-action-btn">
            <i class="bi bi-pencil-square quick-action-icon"></i>
            Add Learning Record
        </a>
    </div>
    <div class="col-6 col-sm-4 col-md-3 col-lg-2">
        <a href="documents.php" class="quick-action-btn">
            <i class="bi bi-cloud-upload quick-action-icon"></i>
            Upload Document
        </a>
    </div>
    <div class="col-6 col-sm-4 col-md-3 col-lg-2">
        <a href="calendar.php" class="quick-action-btn">
            <i class="bi bi-calendar-event quick-action-icon"></i>
            View Calendar
        </a>
    </div>
    <div class="col-6 col-sm-4 col-md-3 col-lg-2">
        <a href="search.php" class="quick-action-btn">
            <i class="bi bi-search quick-action-icon"></i>
            Search
        </a>
    </div>
</div>

<!-- Statistics Cards -->
<div class="row g-3 mb-5">
    <div class="col-6 col-md-3">
        <div class="stat-card">
            <div class="card-body">
                <div class="stat-card-label">Total Courses</div>
                <div class="stat-card-value"><?= e((string) $counts['courses']) ?></div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="stat-card">
            <div class="card-body">
                <div class="stat-card-label">Learning Records</div>
                <div class="stat-card-value"><?= e((string) $counts['learning_records']) ?></div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="stat-card">
            <div class="card-body">
                <div class="stat-card-label">Pending Tasks</div>
                <div class="stat-card-value text-warning"><?= e((string) $counts['assignments']) ?></div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="stat-card">
            <div class="card-body">
                <div class="stat-card-label">Documents</div>
                <div class="stat-card-value text-info"><?= e((string) $counts['documents']) ?></div>
            </div>
        </div>
    </div>
</div>

<!-- Main Content -->
<div class="row g-4">
    <!-- Today's Classes -->
    <div class="col-lg-6">
        <div class="stat-card">
            <div class="card-body">
                <div class="stat-card-header">
                    <h2 class="stat-card-title">
                        <i class="bi bi-calendar-event text-primary"></i> Today's Classes
                    </h2>
                </div>
                <?php if (!$todaysCourses): ?>
                    <div class="empty-state">
                        <div class="empty-state-icon"><i class="bi bi-calendar-x"></i></div>
                        <div class="empty-state-title">No classes today</div>
                        <p style="font-size: 0.875rem;">Enjoy your free day!</p>
                    </div>
                <?php else: ?>
                    <div class="list-group list-group-flush">
                        <?php foreach ($todaysCourses as $item): ?>
                            <div class="list-group-item d-flex justify-content-between align-items-start">
                                <div>
                                        <h6 class="mb-1"><?= e($item['course_name']) ?></h6>
                                        <?php if (!empty($item['semester_name'])): ?>
                                            <div class="small text-muted mb-1"><?= e($item['semester_name']) ?></div>
                                        <?php endif; ?>
                                        <small class="text-muted">
                                            <i class="bi bi-geo-alt"></i> <?= e($item['venue']) ?>
                                        </small>
                                </div>
                                <span class="badge bg-primary">
                                    <?= e(substr($item['start_time'], 0, 5)) ?> - <?= e(substr($item['end_time'], 0, 5)) ?>
                                </span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Upcoming Assignments -->
    <div class="col-lg-6">
        <div class="stat-card">
            <div class="card-body">
                <div class="stat-card-header">
                    <h2 class="stat-card-title">
                        <i class="bi bi-clipboard-check text-warning"></i> Upcoming Assignments
                    </h2>
                    <a href="assignments.php" class="btn btn-sm btn-outline-primary">View All</a>
                </div>
                <?php if (!$assignments): ?>
                    <div class="empty-state">
                        <div class="empty-state-icon"><i class="bi bi-check-circle"></i></div>
                        <div class="empty-state-title">All caught up!</div>
                        <p style="font-size: 0.875rem;">No pending assignments</p>
                    </div>
                <?php else: ?>
                    <div class="list-group list-group-flush">
                        <?php foreach ($assignments as $item): ?>
                            <div class="list-group-item">
                                <div class="d-flex justify-content-between align-items-start">
                                    <div style="flex: 1;">
                                        <h6 class="mb-1"><?= e($item['title']) ?></h6>
                                        <?php if (!empty($item['semester_name'])): ?>
                                            <div class="small text-muted mb-1"><?= e($item['semester_name']) ?></div>
                                        <?php endif; ?>
                                        <small class="text-muted">
                                            <i class="bi bi-book"></i> <?= e($item['course_name']) ?>
                                        </small>
                                    </div>
                                    <span class="badge badge-status-<?= strtolower($item['status']) ?>">
                                        <?= e($item['status']) ?>
                                    </span>
                                </div>
                                <small class="text-danger mt-2 d-block">
                                    <i class="bi bi-calendar-event"></i> Due: <?= e($item['due_date']) ?>
                                </small>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Recent Learning Records -->
    <div class="col-lg-6">
        <div class="stat-card">
            <div class="card-body">
                <div class="stat-card-header">
                    <h2 class="stat-card-title">
                        <i class="bi bi-pencil-square text-success"></i> Recent Learning Records
                    </h2>
                    <a href="learning_records.php" class="btn btn-sm btn-outline-primary">View All</a>
                </div>
                <?php if (!$records): ?>
                    <div class="empty-state">
                        <div class="empty-state-icon"><i class="bi bi-pencil"></i></div>
                        <div class="empty-state-title">No records yet</div>
                        <p style="font-size: 0.875rem;">Start by adding your first learning record</p>
                    </div>
                <?php else: ?>
                    <div class="list-group list-group-flush">
                        <?php foreach ($records as $item): ?>
                            <div class="list-group-item">
                                <div class="d-flex justify-content-between align-items-start">
                                    <div style="flex: 1;">
                                        <h6 class="mb-1"><?= e($item['topic']) ?></h6>
                                        <?php if (!empty($item['semester_name'])): ?>
                                            <div class="small text-muted mb-1"><?= e($item['semester_name']) ?></div>
                                        <?php endif; ?>
                                        <small class="text-muted">
                                            <i class="bi bi-book"></i> <?= e($item['course_name']) ?>
                                        </small>
                                    </div>
                                    <span class="badge bg-light text-dark">
                                        <?= e($item['record_date']) ?>
                                    </span>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Announcements -->
    <div class="col-lg-6">
        <div class="stat-card">
            <div class="card-body">
                <div class="stat-card-header">
                    <h2 class="stat-card-title">
                        <i class="bi bi-megaphone text-info"></i> Latest Announcements
                    </h2>
                    <a href="announcements.php" class="btn btn-sm btn-outline-primary">View All</a>
                </div>
                <?php if (!$announcements): ?>
                    <div class="empty-state">
                        <div class="empty-state-icon"><i class="bi bi-megaphone"></i></div>
                        <div class="empty-state-title">No announcements</div>
                    </div>
                <?php else: ?>
                    <div class="list-group list-group-flush">
                        <?php foreach ($announcements as $item): ?>
                            <div class="list-group-item">
                                <h6 class="mb-1"><?= e($item['title']) ?></h6>
                                <p class="mb-2 small text-muted"><?= e(substr($item['content'], 0, 100)) ?>...</p>
                                <small class="text-muted">
                                    <i class="bi bi-calendar"></i> <?= e($item['created_at']) ?>
                                </small>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../app/footer.php'; ?>
