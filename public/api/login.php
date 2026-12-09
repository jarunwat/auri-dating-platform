<?php
/**
 * POST /api/login.php
 * Authenticates a user via phone number + server-issued 6-digit OTP challenge.
 * Demo OTP authentication is restricted to APP_ENV=local (fails closed in production).
 */

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/config/db.php';
require_once dirname(__DIR__, 2) . '/config/helpers.php';

auri_start_session(AURI_USER_SESSION_NAME);
auri_require_method('POST');
auri_require_csrf();

$appEnv = strtolower((string) auri_env('APP_ENV', 'local'));
if ($appEnv !== 'local') {
    auri_json_response([
        'status'  => 'error',
        'message' => 'Demo OTP login is disabled outside local mode. Configure an SMS OTP provider for production.',
    ], 503);
}

$data = auri_get_json_body();
$phone = trim((string) ($data['phone'] ?? ''));
$otp = trim((string) ($data['otp'] ?? ''));

if ($phone === '' || preg_match('/^[0-9+\-\s]{9,20}$/', $phone) !== 1) {
    auri_json_response(['status' => 'error', 'message' => 'Valid phone number required'], 400);
}

$otpError = auri_verify_session_otp($phone, $otp, 'login');
if ($otpError !== null) {
    auri_json_response(['status' => 'error', 'message' => $otpError], 401);
}

try {
    $stmt = $conn->prepare('
        SELECT id, first_name, display_name, bio, dob, is_premium, is_banned
        FROM users
        WHERE phone = ?
        LIMIT 1
    ');
    $stmt->execute([$phone]);
    $user = $stmt->fetch();

    if (!$user) {
        auri_json_response(['status' => 'error', 'message' => 'Invalid phone number or verification code.'], 401);
    }

    if ((int) $user['is_banned'] === 1) {
        auri_json_response([
            'status'  => 'error',
            'message' => 'This account has been suspended by Trust & Safety.',
        ], 403);
    }

    session_regenerate_id(true);
    $_SESSION['user_id'] = (int) $user['id'];

    $stmtActive = $conn->prepare('UPDATE users SET last_active = NOW() WHERE id = ?');
    $stmtActive->execute([(int) $user['id']]);

    $stmtPhoto = $conn->prepare('SELECT photo_url FROM user_photos WHERE user_id = ? AND is_main = 1 LIMIT 1');
    $stmtPhoto->execute([(int) $user['id']]);
    $photo = $stmtPhoto->fetch();

    auri_json_response([
        'status'  => 'success',
        'message' => 'Login successful',
        'user'    => [
            'id'           => (int) $user['id'],
            'display_name' => $user['display_name'] ?: $user['first_name'],
            'bio'          => $user['bio'] ?? '',
            'dob'          => $user['dob'],
            'photo'        => $photo ? $photo['photo_url'] : null,
            'is_premium'   => (int) ($user['is_premium'] ?? 0),
        ],
    ]);
} catch (Exception $e) {
    error_log('[AURI Login Error] ' . $e->getMessage());
    auri_json_response(['status' => 'error', 'message' => 'Unable to complete login.'], 500);
}
