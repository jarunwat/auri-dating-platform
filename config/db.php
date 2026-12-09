<?php
/**
 * Database connection bootstrap (PDO MySQL).
 * Reads credentials exclusively from environment variables (.env).
 */

declare(strict_types=1);

require_once __DIR__ . '/env.php';

$dbHost = auri_env('DB_HOST', '127.0.0.1');
$dbPort = auri_env('DB_PORT', '3306');
$dbName = auri_env('DB_NAME', 'auri_dating');
$dbUser = auri_env('DB_USER', 'root');
$dbPass = auri_env('DB_PASS', '');

try {
    $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4', $dbHost, $dbPort, $dbName);
    $conn = new PDO($dsn, (string) $dbUser, (string) $dbPass, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);
} catch (PDOException $e) {
    error_log('[AURI DB Error] ' . $e->getMessage());

    if (!headers_sent()) {
        $isApi = isset($_SERVER['SCRIPT_NAME']) && strpos((string) $_SERVER['SCRIPT_NAME'], '/api/') !== false;
        http_response_code(500);
        if ($isApi) {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode([
                'status'  => 'error',
                'message' => 'Database connection unavailable. Please check server configuration.',
            ]);
        } else {
            header('Content-Type: text/plain; charset=utf-8');
            echo 'Database connection unavailable. Please check .env configuration and ensure MySQL is running.';
        }
    }
    exit;
}
