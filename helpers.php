<?php
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!defined('APP_PRIVATE_MODE')) {
    define('APP_PRIVATE_MODE', true);
}

function e(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

function is_logged_in(): bool
{
    if (APP_PRIVATE_MODE) {
        return true;
    }

    return isset($_SESSION['user_id']);
}

function require_login(): void
{
    if (APP_PRIVATE_MODE) {
        return;
    }

    if (!is_logged_in()) {
        header('Location: login.php');
        exit;
    }
}

function current_user_id(): int
{
    if (APP_PRIVATE_MODE) {
        return 1;
    }

    return (int) ($_SESSION['user_id'] ?? 0);
}

function table_exists(PDO $pdo, string $table): bool
{
    $stmt = $pdo->prepare('SHOW TABLES LIKE ?');
    $stmt->execute([$table]);
    return (bool) $stmt->fetchColumn();
}

function column_exists(PDO $pdo, string $table, string $column): bool
{
    $stmt = $pdo->prepare("SHOW COLUMNS FROM {$table} LIKE ?");
    $stmt->execute([$column]);
    return (bool) $stmt->fetchColumn();
}

function flash(string $message, string $type = 'success'): void
{
    $_SESSION['flash'] = ['message' => $message, 'type' => $type];
}

function show_flash(): void
{
    if (!isset($_SESSION['flash'])) {
        return;
    }

    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    echo '<div class="alert alert-' . e($flash['type']) . ' alert-dismissible fade show" role="alert">'
        . e($flash['message'])
        . '<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>';
}

function redirect(string $path): void
{
    header("Location: {$path}");
    exit;
}

function fetch_courses(PDO $pdo): array
{
    ensure_academic_schema($pdo);

    $semesterId = current_semester_id($pdo);
    $stmt = $pdo->prepare(
        'SELECT c.*, s.name AS semester_name, s.start_date AS semester_start_date, s.end_date AS semester_end_date
         FROM courses c
         LEFT JOIN semesters s ON c.semester_id = s.semester_id
         WHERE c.user_id = ? AND (? IS NULL OR c.semester_id = ?)
         ORDER BY c.course_name'
    );
    $stmt->execute([current_user_id(), $semesterId, $semesterId]);
    return $stmt->fetchAll();
}

function is_current_page(string $page): bool
{
    return basename($_SERVER['PHP_SELF']) === $page;
}

function ensure_calendar_token_column(PDO $pdo): void
{
    if (column_exists($pdo, 'users', 'calendar_token')) {
        return;
    }

    $pdo->exec('ALTER TABLE users ADD calendar_token VARCHAR(64) NULL UNIQUE');
}

function current_user_calendar_token(PDO $pdo): string
{
    ensure_calendar_token_column($pdo);

    if (APP_PRIVATE_MODE) {
        $stmt = $pdo->prepare('UPDATE users SET calendar_token = COALESCE(calendar_token, ?) WHERE user_id = ?');
        $stmt->execute(['personal-calendar', current_user_id()]);
        return 'personal-calendar';
    }

    $stmt = $pdo->prepare('SELECT calendar_token FROM users WHERE user_id = ?');
    $stmt->execute([current_user_id()]);
    $token = (string) ($stmt->fetchColumn() ?: '');

    if ($token !== '') {
        return $token;
    }

    $token = bin2hex(random_bytes(32));
    $stmt = $pdo->prepare('UPDATE users SET calendar_token = ? WHERE user_id = ?');
    $stmt->execute([$token, current_user_id()]);

    return $token;
}

function app_base_url(): string
{
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $path = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '')), '/');

    return $scheme . '://' . $host . ($path === '' ? '' : $path);
}

function ensure_academic_schema(PDO $pdo): void
{
    if (!table_exists($pdo, 'semesters')) {
        $pdo->exec(
            'CREATE TABLE semesters (
                semester_id INT AUTO_INCREMENT PRIMARY KEY,
                user_id INT NOT NULL,
                name VARCHAR(120) NOT NULL,
                start_date DATE NOT NULL,
                end_date DATE NOT NULL,
                is_active TINYINT(1) DEFAULT 0,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE
            )'
        );
    }

    if (!column_exists($pdo, 'courses', 'semester_id')) {
        $pdo->exec('ALTER TABLE courses ADD semester_id INT NULL');
    }

    if (!column_exists($pdo, 'timetable', 'semester_id')) {
        $pdo->exec('ALTER TABLE timetable ADD semester_id INT NULL');
    }

    if (!column_exists($pdo, 'learning_records', 'semester_id')) {
        $pdo->exec('ALTER TABLE learning_records ADD semester_id INT NULL');
    }

    $stmt = $pdo->prepare('SELECT COUNT(*) FROM semesters WHERE user_id = ?');
    $stmt->execute([current_user_id()]);
    if ((int) $stmt->fetchColumn() === 0) {
        $startDate = date('Y-m-d');
        $endDate = date('Y-m-d', strtotime('+4 months'));
        $stmt = $pdo->prepare('INSERT INTO semesters (user_id, name, start_date, end_date, is_active) VALUES (?, ?, ?, ?, 1)');
        $stmt->execute([current_user_id(), 'Current Semester', $startDate, $endDate]);
    }

    $semesterId = current_semester_id($pdo, false);
    if ($semesterId !== null) {
        $stmt = $pdo->prepare('UPDATE courses SET semester_id = ? WHERE user_id = ? AND semester_id IS NULL');
        $stmt->execute([$semesterId, current_user_id()]);

        $stmt = $pdo->prepare(
            'UPDATE learning_records lr
             JOIN courses c ON lr.course_id = c.course_id
             SET lr.semester_id = c.semester_id
             WHERE c.user_id = ? AND lr.semester_id IS NULL'
        );
        $stmt->execute([current_user_id()]);
    }
}

function semesters_for_user(PDO $pdo): array
{
    ensure_academic_schema($pdo);

    $stmt = $pdo->prepare('SELECT * FROM semesters WHERE user_id = ? ORDER BY start_date DESC, semester_id DESC');
    $stmt->execute([current_user_id()]);
    return $stmt->fetchAll();
}

function current_semester(PDO $pdo): ?array
{
    ensure_academic_schema($pdo);

    $semesterId = current_semester_id($pdo);
    if ($semesterId === null) {
        return null;
    }

    $stmt = $pdo->prepare('SELECT * FROM semesters WHERE semester_id = ? AND user_id = ?');
    $stmt->execute([$semesterId, current_user_id()]);
    $semester = $stmt->fetch();

    return $semester ?: null;
}

function current_semester_id(PDO $pdo, bool $ensure = true): ?int
{
    if ($ensure) {
        ensure_academic_schema($pdo);
    }

    $selected = (int) ($_SESSION['semester_id'] ?? 0);
    if ($selected > 0) {
        $stmt = $pdo->prepare('SELECT semester_id FROM semesters WHERE semester_id = ? AND user_id = ?');
        $stmt->execute([$selected, current_user_id()]);
        if ($stmt->fetchColumn()) {
            return $selected;
        }
    }

    $stmt = $pdo->prepare(
        'SELECT semester_id
         FROM semesters
         WHERE user_id = ?
         ORDER BY is_active DESC, (CURDATE() BETWEEN start_date AND end_date) DESC, start_date DESC
         LIMIT 1'
    );
    $stmt->execute([current_user_id()]);
    $semesterId = $stmt->fetchColumn();

    if (!$semesterId) {
        return null;
    }

    $_SESSION['semester_id'] = (int) $semesterId;
    return (int) $semesterId;
}

function set_current_semester(PDO $pdo, int $semesterId): void
{
    ensure_academic_schema($pdo);

    $stmt = $pdo->prepare('SELECT semester_id FROM semesters WHERE semester_id = ? AND user_id = ?');
    $stmt->execute([$semesterId, current_user_id()]);
    if (!$stmt->fetchColumn()) {
        return;
    }

    $_SESSION['semester_id'] = $semesterId;
    $pdo->prepare('UPDATE semesters SET is_active = 0 WHERE user_id = ?')->execute([current_user_id()]);
    $pdo->prepare('UPDATE semesters SET is_active = 1 WHERE semester_id = ? AND user_id = ?')->execute([$semesterId, current_user_id()]);
}

function semester_end_exclusive(array $semester): string
{
    return (new DateTimeImmutable($semester['end_date']))->modify('+1 day')->format('Y-m-d');
}
