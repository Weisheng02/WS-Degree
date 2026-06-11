<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../app/helpers.php';

ensure_calendar_token_column($pdo);

if (APP_PRIVATE_MODE) {
    current_user_calendar_token($pdo);
    $userId = current_user_id();
} else {
    $token = trim((string) ($_GET['token'] ?? ''));
    if ($token === '') {
        http_response_code(404);
        exit('Calendar feed not found.');
    }

    $stmt = $pdo->prepare('SELECT user_id, username FROM users WHERE calendar_token = ?');
    $stmt->execute([$token]);
    $user = $stmt->fetch();

    if (!$user) {
        http_response_code(404);
        exit('Calendar feed not found.');
    }

    $userId = (int) $user['user_id'];
}
$timezone = 'Asia/Kuala_Lumpur';

function ics_escape(string $value): string
{
    $value = str_replace('\\', '\\\\', $value);
    $value = str_replace(["\r\n", "\r", "\n"], '\\n', $value);
    $value = str_replace(',', '\\,', $value);
    return str_replace(';', '\\;', $value);
}

function ics_date(string $date): string
{
    return str_replace('-', '', $date);
}

function ics_timestamp(DateTimeInterface $date): string
{
    return $date->format('Ymd\THis');
}

function ics_line(string $line): string
{
    $result = '';
    while (strlen($line) > 73) {
        $result .= substr($line, 0, 73) . "\r\n ";
        $line = substr($line, 73);
    }
    return $result . $line;
}

function emit_line(array &$lines, string $line): void
{
    $lines[] = ics_line($line);
}

function weekday_offset(string $day): ?int
{
    $map = [
        'monday' => 1,
        'tuesday' => 2,
        'wednesday' => 3,
        'thursday' => 4,
        'friday' => 5,
        'saturday' => 6,
        'sunday' => 7,
    ];

    return $map[strtolower($day)] ?? null;
}

function weekday_rrule(string $day): string
{
    $map = [
        'monday' => 'MO',
        'tuesday' => 'TU',
        'wednesday' => 'WE',
        'thursday' => 'TH',
        'friday' => 'FR',
        'saturday' => 'SA',
        'sunday' => 'SU',
    ];

    return $map[strtolower($day)] ?? 'MO';
}

$assignmentStmt = $pdo->prepare(
    'SELECT a.assignment_id, a.title, a.description, a.due_date, a.status, c.course_name
     FROM assignments a
     JOIN courses c ON a.course_id = c.course_id
     WHERE c.user_id = ?
     ORDER BY a.due_date'
);
$assignmentStmt->execute([$userId]);
$assignments = $assignmentStmt->fetchAll();

$timetableStmt = $pdo->prepare(
    'SELECT t.timetable_id, t.day_of_week, t.start_time, t.end_time, t.venue, c.course_name, s.start_date, s.end_date
     FROM timetable t
     JOIN courses c ON t.course_id = c.course_id
     LEFT JOIN semesters s ON t.semester_id = s.semester_id
     WHERE c.user_id = ?
     ORDER BY FIELD(t.day_of_week, "Monday", "Tuesday", "Wednesday", "Thursday", "Friday", "Saturday", "Sunday"), t.start_time'
);
$timetableStmt->execute([$userId]);
$timetable = $timetableStmt->fetchAll();

$now = new DateTimeImmutable('now', new DateTimeZone($timezone));
$lines = [];

emit_line($lines, 'BEGIN:VCALENDAR');
emit_line($lines, 'VERSION:2.0');
emit_line($lines, 'PRODID:-//Student Academic Portal//Smart Calendar//EN');
emit_line($lines, 'CALSCALE:GREGORIAN');
emit_line($lines, 'METHOD:PUBLISH');
emit_line($lines, 'X-WR-CALNAME:' . ics_escape('Academic Portal'));
emit_line($lines, 'X-WR-TIMEZONE:' . $timezone);

foreach ($assignments as $assignment) {
    $dueDate = new DateTimeImmutable($assignment['due_date'], new DateTimeZone($timezone));
    $endDate = $dueDate->modify('+1 day');
    $summary = $assignment['course_name'] . ': ' . $assignment['title'];
    $description = 'Status: ' . $assignment['status'];

    if (!empty($assignment['description'])) {
        $description .= "\n" . $assignment['description'];
    }

    emit_line($lines, 'BEGIN:VEVENT');
    emit_line($lines, 'UID:assignment-' . $assignment['assignment_id'] . '@academic-portal');
    emit_line($lines, 'DTSTAMP:' . $now->setTimezone(new DateTimeZone('UTC'))->format('Ymd\THis\Z'));
    emit_line($lines, 'DTSTART;VALUE=DATE:' . ics_date($dueDate->format('Y-m-d')));
    emit_line($lines, 'DTEND;VALUE=DATE:' . ics_date($endDate->format('Y-m-d')));
    emit_line($lines, 'SUMMARY:' . ics_escape($summary));
    emit_line($lines, 'DESCRIPTION:' . ics_escape($description));
    emit_line($lines, 'CATEGORIES:Assignment');
    emit_line($lines, 'BEGIN:VALARM');
    emit_line($lines, 'TRIGGER:-P1D');
    emit_line($lines, 'ACTION:DISPLAY');
    emit_line($lines, 'DESCRIPTION:' . ics_escape('Assignment due tomorrow: ' . $summary));
    emit_line($lines, 'END:VALARM');
    emit_line($lines, 'END:VEVENT');
}

$weekStart = $now->modify('monday this week')->setTime(0, 0);
foreach ($timetable as $slot) {
    $offset = weekday_offset($slot['day_of_week']);
    if ($offset === null) {
        continue;
    }

    $date = $weekStart->modify('+' . ($offset - 1) . ' days');
    $start = new DateTimeImmutable($date->format('Y-m-d') . ' ' . $slot['start_time'], new DateTimeZone($timezone));
    $end = new DateTimeImmutable($date->format('Y-m-d') . ' ' . $slot['end_time'], new DateTimeZone($timezone));
    $description = 'Weekly class';

    if (!empty($slot['venue'])) {
        $description .= "\nVenue: " . $slot['venue'];
    }

    emit_line($lines, 'BEGIN:VEVENT');
    emit_line($lines, 'UID:timetable-' . $slot['timetable_id'] . '@academic-portal');
    emit_line($lines, 'DTSTAMP:' . $now->setTimezone(new DateTimeZone('UTC'))->format('Ymd\THis\Z'));
    emit_line($lines, 'DTSTART;TZID=' . $timezone . ':' . ics_timestamp($start));
    emit_line($lines, 'DTEND;TZID=' . $timezone . ':' . ics_timestamp($end));
    if (!empty($slot['end_date'])) {
        $until = (new DateTimeImmutable($slot['end_date'], new DateTimeZone($timezone)))->setTime(23, 59, 59)->setTimezone(new DateTimeZone('UTC'));
        emit_line($lines, 'RRULE:FREQ=WEEKLY;BYDAY=' . weekday_rrule($slot['day_of_week']) . ';UNTIL=' . $until->format('Ymd\THis\Z'));
    } else {
        emit_line($lines, 'RRULE:FREQ=WEEKLY;BYDAY=' . weekday_rrule($slot['day_of_week']));
    }
    emit_line($lines, 'SUMMARY:' . ics_escape($slot['course_name']));
    emit_line($lines, 'DESCRIPTION:' . ics_escape($description));
    if (!empty($slot['venue'])) {
        emit_line($lines, 'LOCATION:' . ics_escape($slot['venue']));
    }
    emit_line($lines, 'CATEGORIES:Class');
    emit_line($lines, 'BEGIN:VALARM');
    emit_line($lines, 'TRIGGER:-PT30M');
    emit_line($lines, 'ACTION:DISPLAY');
    emit_line($lines, 'DESCRIPTION:' . ics_escape('Class starts in 30 minutes: ' . $slot['course_name']));
    emit_line($lines, 'END:VALARM');
    emit_line($lines, 'END:VEVENT');
}

emit_line($lines, 'END:VCALENDAR');

header('Content-Type: text/calendar; charset=utf-8');
header('Content-Disposition: inline; filename="academic-portal-calendar.ics"');
header('Cache-Control: private, max-age=300');
echo implode("\r\n", $lines) . "\r\n";
