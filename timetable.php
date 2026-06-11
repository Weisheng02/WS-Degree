<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../app/helpers.php';
require_login();

ensure_academic_schema($pdo);
$currentSemester = current_semester($pdo);
$semesterOptions = semesters_for_user($pdo);
$courses = fetch_courses($pdo);
$days = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];

if (isset($_GET['delete'])) {
    $stmt = $pdo->prepare('DELETE t FROM timetable t JOIN courses c ON t.course_id = c.course_id WHERE t.timetable_id = ? AND c.user_id = ?');
    $stmt->execute([(int) $_GET['delete'], current_user_id()]);
    flash('Timetable entry deleted.');
    redirect('timetable.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $stmt = $pdo->prepare('INSERT INTO timetable (course_id, semester_id, day_of_week, start_time, end_time, venue) VALUES (?, ?, ?, ?, ?, ?)');
    $stmt->execute([
        $_POST['course_id'],
        (int) ($_POST['semester_id'] ?? ($currentSemester['semester_id'] ?? 0)) ?: null,
        $_POST['day_of_week'],
        $_POST['start_time'],
        $_POST['end_time'],
        trim($_POST['venue'])
    ]);
    flash('Timetable entry added.');
    redirect('timetable.php');
}

$stmt = $pdo->prepare('SELECT t.*, c.course_name, s.name AS semester_name FROM timetable t JOIN courses c ON t.course_id = c.course_id LEFT JOIN semesters s ON t.semester_id = s.semester_id WHERE c.user_id = ? ORDER BY COALESCE(s.start_date, CURDATE()) DESC, FIELD(t.day_of_week, "Monday", "Tuesday", "Wednesday", "Thursday", "Friday", "Saturday", "Sunday"), t.start_time');
$stmt->execute([current_user_id()]);
$entries = $stmt->fetchAll();
require_once __DIR__ . '/../app/header.php';
?>
<div class="mb-4">
    <h1 class="page-title mb-1">Timetable and Calendar</h1>
    <p class="page-subtitle">Current semester: <?= e($currentSemester['name'] ?? 'None') ?></p>
</div>
<div class="row g-4">
    <div class="col-lg-4">
        <div class="card stat-card"><div class="card-body">
            <h2 class="h5">Add Scheduled Class</h2>
            <form method="post">
                <div class="mb-3"><label class="form-label">Semester</label><select class="form-select" name="semester_id" required><?php foreach ($semesterOptions as $semester): ?><option value="<?= e((string) $semester['semester_id']) ?>" <?= (int) ($currentSemester['semester_id'] ?? 0) === (int) $semester['semester_id'] ? 'selected' : '' ?>><?= e($semester['name']) ?> (<?= e($semester['start_date']) ?> to <?= e($semester['end_date']) ?>)</option><?php endforeach; ?></select></div>
                <div class="mb-3"><label class="form-label">Course</label><select class="form-select" name="course_id" required><?php foreach ($courses as $course): ?><option value="<?= e((string) $course['course_id']) ?>"><?= e($course['course_name']) ?></option><?php endforeach; ?></select></div>
                <div class="mb-3"><label class="form-label">Day</label><select class="form-select" name="day_of_week"><?php foreach ($days as $day): ?><option><?= e($day) ?></option><?php endforeach; ?></select></div>
                <div class="mb-3"><label class="form-label">Start Time</label><input class="form-control" type="time" name="start_time" required></div>
                <div class="mb-3"><label class="form-label">End Time</label><input class="form-control" type="time" name="end_time" required></div>
                <div class="mb-3"><label class="form-label">Venue</label><input class="form-control" name="venue"></div>
                <button class="btn btn-primary">Add</button>
            </form>
        </div></div>
    </div>
    <div class="col-lg-8">
        <div class="card stat-card"><div class="card-body table-responsive">
            <table class="table">
                <thead><tr><th>Semester</th><th>Day</th><th>Time</th><th>Course</th><th>Venue</th><th>Action</th></tr></thead>
                <tbody><?php foreach ($entries as $entry): ?><tr>
                    <td><?= e($entry['semester_name'] ?? '-') ?></td><td><?= e($entry['day_of_week']) ?></td><td><?= e(substr($entry['start_time'], 0, 5)) ?> - <?= e(substr($entry['end_time'], 0, 5)) ?></td><td><?= e($entry['course_name']) ?></td><td><?= e($entry['venue']) ?></td>
                    <td><a class="btn btn-sm btn-outline-danger" href="?delete=<?= e((string) $entry['timetable_id']) ?>" onclick="return confirm('Delete this schedule?')">Delete</a></td>
                </tr><?php endforeach; ?></tbody>
            </table>
            <?php if (!$entries): ?><div class="empty-state">No timetable entries found.</div><?php endif; ?>
        </div></div>
    </div>
</div>
<?php require_once __DIR__ . '/../app/footer.php'; ?>
