<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../app/helpers.php';
require_login();

$calendarToken = current_user_calendar_token($pdo);
$feedUrl = app_base_url() . '/calendar_feed.php';
if (!APP_PRIVATE_MODE) {
    $feedUrl .= '?token=' . urlencode($calendarToken);
}
$webcalUrl = preg_replace('/^https?:\/\//', 'webcal://', $feedUrl);
$today = new DateTimeImmutable('today');

$stmt = $pdo->prepare(
    'SELECT a.assignment_id, a.title, a.description, a.due_date, a.status, c.course_name
     FROM assignments a
     JOIN courses c ON a.course_id = c.course_id
     WHERE c.user_id = ?
     ORDER BY a.due_date'
);
$stmt->execute([current_user_id()]);
$assignments = $stmt->fetchAll();

$stmt = $pdo->prepare(
    'SELECT t.timetable_id, t.day_of_week, t.start_time, t.end_time, t.venue, c.course_name, s.start_date, s.end_date
     FROM timetable t
     JOIN courses c ON t.course_id = c.course_id
     LEFT JOIN semesters s ON t.semester_id = s.semester_id
     WHERE c.user_id = ? AND (? IS NULL OR t.semester_id = ?)
     ORDER BY FIELD(t.day_of_week, "Monday", "Tuesday", "Wednesday", "Thursday", "Friday", "Saturday", "Sunday"), t.start_time'
);
$stmt->execute([current_user_id(), current_semester_id($pdo), current_semester_id($pdo)]);
$timetable = $stmt->fetchAll();

$events = [];
$overdueCount = 0;
$todayCount = 0;
$weekCount = 0;
$completedCount = 0;

foreach ($assignments as $assignment) {
    $dueDate = new DateTimeImmutable($assignment['due_date']);
    $daysLeft = (int) $today->diff($dueDate)->format('%r%a');
    $isCompleted = $assignment['status'] === 'Completed';
    $color = '#2563eb';

    if ($isCompleted) {
        $completedCount++;
        $color = '#16a34a';
    } elseif ($daysLeft < 0) {
        $overdueCount++;
        $color = '#dc2626';
    } elseif ($daysLeft === 0) {
        $todayCount++;
        $color = '#f59e0b';
    } elseif ($daysLeft <= 7) {
        $weekCount++;
        $color = '#7c3aed';
    }

    $events[] = [
        'title' => $assignment['course_name'] . ': ' . $assignment['title'],
        'start' => $assignment['due_date'],
        'color' => $color,
        'extendedProps' => [
            'type' => 'Assignment',
            'status' => $assignment['status'],
            'description' => $assignment['description'],
        ],
    ];
}

$dayNumbers = [
    'Sunday' => 0,
    'Monday' => 1,
    'Tuesday' => 2,
    'Wednesday' => 3,
    'Thursday' => 4,
    'Friday' => 5,
    'Saturday' => 6,
];

foreach ($timetable as $slot) {
    $dayNumber = $dayNumbers[$slot['day_of_week']] ?? null;
    if ($dayNumber === null) {
        continue;
    }

    $events[] = [
        'title' => $slot['course_name'],
        'daysOfWeek' => [$dayNumber],
        'startTime' => substr($slot['start_time'], 0, 5),
        'endTime' => substr($slot['end_time'], 0, 5),
        'startRecur' => $slot['start_date'] ?? null,
        'endRecur' => !empty($slot['end_date']) ? (new DateTimeImmutable($slot['end_date']))->modify('+1 day')->format('Y-m-d') : null,
        'color' => '#0f766e',
        'extendedProps' => [
            'type' => 'Class',
            'venue' => $slot['venue'],
        ],
    ];
}

$conflicts = [];
$slotsByDay = [];
foreach ($timetable as $slot) {
    $slotsByDay[$slot['day_of_week']][] = $slot;
}

foreach ($slotsByDay as $day => $slots) {
    usort($slots, fn ($a, $b) => strcmp($a['start_time'], $b['start_time']));
    for ($i = 0; $i < count($slots) - 1; $i++) {
        $current = $slots[$i];
        $next = $slots[$i + 1];
        if ($current['end_time'] > $next['start_time']) {
            $conflicts[] = $day . ': ' . $current['course_name'] . ' overlaps with ' . $next['course_name'];
        }
    }
}

$nextAssignments = array_values(array_filter($assignments, function (array $assignment) use ($today): bool {
    return $assignment['status'] !== 'Completed'
        && new DateTimeImmutable($assignment['due_date']) >= $today;
}));
$nextAssignments = array_slice($nextAssignments, 0, 4);

require_once __DIR__ . '/../app/header.php';
?>
<link href="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.15/index.global.min.css" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.15/index.global.min.js"></script>

<div class="d-flex justify-content-between align-items-start flex-wrap gap-3 mb-4">
    <div>
        <h1 class="page-title mb-1">Smart Calendar</h1>
        <p class="page-subtitle mb-0">Assignments, classes, reminders, and Apple Calendar sync in one place.</p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a class="btn btn-dark" href="<?= e($webcalUrl) ?>">
            <i class="bi bi-calendar-plus me-1"></i> Add to Apple Calendar
        </a>
        <a class="btn btn-outline-primary" href="<?= e($feedUrl) ?>">
            <i class="bi bi-download me-1"></i> Download ICS
        </a>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-6 col-xl-3">
        <div class="stat-card h-100">
            <div class="card-body">
                <div class="text-muted small">Overdue</div>
                <div class="display-6 fw-bold text-danger"><?= $overdueCount ?></div>
            </div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="stat-card h-100">
            <div class="card-body">
                <div class="text-muted small">Due Today</div>
                <div class="display-6 fw-bold text-warning"><?= $todayCount ?></div>
            </div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="stat-card h-100">
            <div class="card-body">
                <div class="text-muted small">Next 7 Days</div>
                <div class="display-6 fw-bold text-primary"><?= $weekCount ?></div>
            </div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="stat-card h-100">
            <div class="card-body">
                <div class="text-muted small">Completed</div>
                <div class="display-6 fw-bold text-success"><?= $completedCount ?></div>
            </div>
        </div>
    </div>
</div>

<div class="row g-4">
    <div class="col-xl-8">
        <div class="stat-card">
            <div class="card-body">
                <div id="calendar"></div>
            </div>
        </div>
    </div>
    <div class="col-xl-4">
        <div class="stat-card mb-4">
            <div class="card-body">
                <h2 class="stat-card-title mb-3">
                    <i class="bi bi-apple text-dark"></i> Apple Calendar
                </h2>
                <label class="auth-form-label">Subscription URL</label>
                <div class="input-group mb-3">
                    <input class="form-control auth-form-control" id="calendarFeedUrl" value="<?= e($feedUrl) ?>" readonly>
                    <button class="btn btn-outline-secondary" type="button" id="copyCalendarUrl" title="Copy URL">
                        <i class="bi bi-clipboard"></i>
                    </button>
                </div>
                <div class="small text-muted">
                    Use this URL in Apple Calendar as a subscribed calendar. It includes assignment reminders 1 day before due dates and class reminders 30 minutes before lessons.
                </div>
            </div>
        </div>

        <div class="stat-card mb-4">
            <div class="card-body">
                <h2 class="stat-card-title mb-3">
                    <i class="bi bi-lightning-charge text-warning"></i> Smart Insights
                </h2>
                <?php if ($overdueCount > 0): ?>
                    <div class="alert alert-danger py-2 mb-2">You have <?= $overdueCount ?> overdue assignment<?= $overdueCount === 1 ? '' : 's' ?>.</div>
                <?php endif; ?>
                <?php if ($todayCount > 0): ?>
                    <div class="alert alert-warning py-2 mb-2"><?= $todayCount ?> assignment<?= $todayCount === 1 ? ' is' : 's are' ?> due today.</div>
                <?php endif; ?>
                <?php if ($conflicts): ?>
                    <?php foreach (array_slice($conflicts, 0, 3) as $conflict): ?>
                        <div class="alert alert-info py-2 mb-2"><?= e($conflict) ?></div>
                    <?php endforeach; ?>
                <?php endif; ?>
                <?php if ($overdueCount === 0 && $todayCount === 0 && !$conflicts): ?>
                    <div class="text-muted small">No urgent issues detected. Your calendar is looking steady.</div>
                <?php endif; ?>
            </div>
        </div>

        <div class="stat-card">
            <div class="card-body">
                <h2 class="stat-card-title mb-3">
                    <i class="bi bi-list-check text-primary"></i> Next Deadlines
                </h2>
                <?php if ($nextAssignments): ?>
                    <div class="list-group list-group-flush">
                        <?php foreach ($nextAssignments as $assignment): ?>
                            <div class="list-group-item px-0">
                                <div class="fw-semibold"><?= e($assignment['title']) ?></div>
                                <div class="small text-muted"><?= e($assignment['course_name']) ?> · <?= e($assignment['due_date']) ?></div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="text-muted small">No upcoming assignment deadlines.</div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const calendar = new FullCalendar.Calendar(document.getElementById('calendar'), {
        initialView: 'dayGridMonth',
        height: 680,
        headerToolbar: {
            left: 'prev,next today',
            center: 'title',
            right: 'dayGridMonth,timeGridWeek,listWeek'
        },
        nowIndicator: true,
        eventDisplay: 'block',
        events: <?= json_encode($events) ?>,
        eventDidMount: function(info) {
            const props = info.event.extendedProps;
            const details = [props.type, props.status, props.venue].filter(Boolean).join(' · ');
            if (details) {
                info.el.title = details;
            }
        }
    });
    calendar.render();

    const copyButton = document.getElementById('copyCalendarUrl');
    const feedInput = document.getElementById('calendarFeedUrl');
    copyButton.addEventListener('click', async function () {
        await navigator.clipboard.writeText(feedInput.value);
        copyButton.innerHTML = '<i class="bi bi-check-lg"></i>';
        setTimeout(function () {
            copyButton.innerHTML = '<i class="bi bi-clipboard"></i>';
        }, 1400);
    });
});
</script>
<?php require_once __DIR__ . '/../app/footer.php'; ?>
