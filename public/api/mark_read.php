<?php
/**
 * POST /api/mark_read.php
 * Marks unread incoming messages in an authorized match room as read.
 */

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/config/db.php';
require_once dirname(__DIR__, 2) . '/config/helpers.php';

auri_require_method('POST');
auri_require_csrf();
$myId = auri_require_auth($conn);

$data = auri_get_json_body();
$matchId = isset($data['match_id']) ? (int) $data['match_id'] : 0;

if ($matchId <= 0) {
    auri_json_response(['status' => 'error', 'message' => 'Missing match_id'], 400);
}

try {
    auri_require_match_participant($conn, $matchId, $myId);

    $stmt = $conn->prepare('
        UPDATE messages
        SET is_read = 1
        WHERE match_id = ? AND sender_id != ? AND is_read = 0
    ');
    $stmt->execute([$matchId, $myId]);

    auri_json_response(['status' => 'success', 'message' => 'Messages marked as read']);
} catch (Exception $e) {
    error_log('[AURI Mark Read Error] ' . $e->getMessage());
    auri_json_response(['status' => 'error', 'message' => 'Unable to update read status.'], 500);
}
