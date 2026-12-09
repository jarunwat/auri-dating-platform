<?php
/**
 * POST /api/request_otp.php
 * Issues a server-side 6-digit OTP challenge bound to phone + purpose with 5-minute TTL.
 * In local demo mode (APP_ENV=local), returns `demo_otp` so reviewers can test without an SMS gateway.
 * Fails closed (503) when APP_ENV is not 'local' until a real SMS provider is integrated.
 */

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/config/env.php';
require_once dirname(__DIR__, 2) . '/config/helpers.php';

auri_start_session(AURI_USER_SESSION_NAME);
auri_require_method('POST');
auri_require_csrf();

$appEnv = strtolower((string) auri_env('APP_ENV', 'local'));
if ($appEnv !== 'local') {
    auri_json_response([
        'status'  => 'error',
        'message' => 'SMS OTP gateway is not configured for production mode.',
    ], 503);
}

$data = auri_get_json_body();
$phone = trim((string) ($data['phone'] ?? ''));
$purpose = trim((string) ($data['purpose'] ?? 'login'));

if ($phone === '' || preg_match('/^[0-9+\-\s]{9,20}$/', $phone) !== 1) {
    auri_json_response(['status' => 'error', 'message' => 'Valid phone number required'], 400);
}

if (!in_array($purpose, ['login', 'signup'], true)) {
    auri_json_response(['status' => 'error', 'message' => 'Invalid OTP purpose'], 400);
}

// Lightweight per-session rate limit: max 10 OTP requests per 15 minutes
$now = time();
$window = array_values(array_filter(
    (array) ($_SESSION['otp_request_timestamps'] ?? []),
    static function ($ts) use ($now): bool {
        return is_int($ts) && ($now - $ts) < 900;
    }
));

if (count($window) >= 10) {
    auri_json_response([
        'status'  => 'error',
        'message' => 'Too many OTP requests. Please wait a few minutes and try again.',
    ], 429);
}

$window[] = $now;
$_SESSION['otp_request_timestamps'] = $window;

$otpCode = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

$_SESSION['otp_challenge'] = [
    'phone'      => $phone,
    'purpose'    => $purpose,
    'code_hash'  => password_hash($otpCode, PASSWORD_DEFAULT),
    'expires_at' => $now + 300,
    'attempts'   => 0,
];

auri_json_response([
    'status'     => 'success',
    'message'    => 'Verification code issued (local demo mode).',
    'demo_otp'   => $otpCode,
    'expires_in' => 300,
]);
