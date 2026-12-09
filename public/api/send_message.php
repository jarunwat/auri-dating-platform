<?php
/**
 * POST /api/send_message.php
 * Sends a text message inside an authorized, non-blocked match conversation.
 */

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/config/db.php';
require_once dirname(__DIR__, 2) . '/config/helpers.php';

auri_require_method('POST');
auri_require_csrf();
$myId = auri_require_auth($conn);

$data = auri_get_json_body();
$matchId = isset($data['match_id']) ? (int) $data['match_id'] : 0;
$message = trim((string) ($data['message'] ?? ''));

if ($matchId <= 0 || $message === '') {
    auri_json_response(['status' => 'error', 'message' => 'Missing match ID or message'], 400);
}

if (mb_strlen($message, 'UTF-8') > 2000) {
    auri_json_response(['status' => 'error', 'message' => 'Message exceeds 2,000 characters'], 400);
}

try {
    $matchInfo = auri_require_match_participant($conn, $matchId, $myId);
    $blockStatus = auri_get_block_status($conn, $myId, $matchInfo['partner_id']);

    if ($blockStatus['is_blocked']) {
        auri_json_response(['status' => 'error', 'message' => 'You cannot send messages to a blocked user'], 403);
    }

    $stmt = $conn->prepare("INSERT INTO messages (match_id, sender_id, message, msg_type) VALUES (?, ?, ?, 'text')");
    $stmt->execute([$matchId, $myId, $message]);

    auri_json_response(['status' => 'success', 'message' => 'Message sent']);
} catch (Exception $e) {
    error_log('[AURI Send Message Error] ' . $e->getMessage());
    auri_json_response(['status' => 'error', 'message' => 'Unable to send message.'], 500);
}
