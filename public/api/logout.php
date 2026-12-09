<?php
/**
 * POST /api/logout.php
 * Clears the active user session cleanly.
 */

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/config/helpers.php';

auri_start_session();
auri_require_method('POST');

unset($_SESSION['user_id']);
session_regenerate_id(true);

auri_json_response([
    'status'  => 'success',
    'message' => 'Logged out successfully',
]);
