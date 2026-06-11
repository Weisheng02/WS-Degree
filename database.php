<?php
declare(strict_types=1);

$host = 'localhost';
$dbName = 'student_academic_portal';
$username = 'root';
$password = '';

if (!defined('APP_PRIVATE_MODE')) {
    define('APP_PRIVATE_MODE', true);
}

try {
    $pdo = new PDO(
        "mysql:host={$host};dbname={$dbName};charset=utf8mb4",
        $username,
        $password,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]
    );

    if (APP_PRIVATE_MODE) {
        try {
            $pdo->exec(
                "INSERT INTO users (user_id, username, email, password)
                 VALUES (1, 'Owner', 'owner@local.test', '')
                 ON DUPLICATE KEY UPDATE username = username"
            );
        } catch (PDOException $ignored) {
            // The schema may not be imported yet.
        }
    }
} catch (PDOException $e) {
    die('Database connection failed. Please check config/database.php and import database/schema.sql.');
}
