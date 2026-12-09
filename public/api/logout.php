<?php
/**
 * POST /api/logout.php
 * Clears the isolated user session cleanly without affecting any admin session.
 */

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/config/helpers.php';

auri_start_session(AURI_USER_SESSION_NAME);
auri_require_method('POST');
auri_require_csrf();

unset($_SESSION['user_id'], $_SESSION['otp_challenge']);
session_regenerate_id(true);

auri_json_response([
    'status'  => 'success',
    'message' => 'Logged out successfully',
]);
