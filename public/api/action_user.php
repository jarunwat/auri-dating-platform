<?php
/**
 * POST /api/action_user.php
 * Handles user safety actions: 'report', 'block', and 'unblock'.
 */

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/config/db.php';
require_once dirname(__DIR__, 2) . '/config/helpers.php';

auri_require_method('POST');
auri_require_csrf();
$myId = auri_require_auth($conn);

$data = auri_get_json_body();
$action = trim((string) ($data['action'] ?? ''));
$targetId = isset($data['target_user_id']) ? (int) $data['target_user_id'] : 0;

if ($targetId <= 0 || $targetId === $myId) {
    auri_json_response(['status' => 'error', 'message' => 'Invalid target user'], 400);
}

if (!in_array($action, ['report', 'block', 'unblock'], true)) {
    auri_json_response(['status' => 'error', 'message' => 'Unsupported action'], 400);
}

try {
    if ($action === 'report') {
        $reason = substr(trim((string) ($data['reason'] ?? 'Not specified')), 0, 100);
        $details = substr(trim((string) ($data['details'] ?? '')), 0, 1000);

        $stmt = $conn->prepare('
            INSERT INTO reports (reporter_id, reported_user_id, reason, details)
            VALUES (?, ?, ?, ?)
        ');
        $stmt->execute([$myId, $targetId, $reason !== '' ? $reason : 'Not specified', $details]);

        auri_json_response(['status' => 'success', 'message' => 'Reported successfully']);
    }

    if ($action === 'block') {
        $stmt = $conn->prepare('INSERT IGNORE INTO user_blocks (user_id, blocked_user_id) VALUES (?, ?)');
        $stmt->execute([$myId, $targetId]);

        auri_json_response(['status' => 'success', 'message' => 'Blocked successfully']);
    }

    $stmt = $conn->prepare('DELETE FROM user_blocks WHERE user_id = ? AND blocked_user_id = ?');
    $stmt->execute([$myId, $targetId]);

    auri_json_response(['status' => 'success', 'message' => 'User unblocked']);
} catch (Exception $e) {
    error_log('[AURI Action User Error] ' . $e->getMessage());
    auri_json_response(['status' => 'error', 'message' => 'Unable to process safety action.'], 500);
}
