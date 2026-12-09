<?php
/**
 * GET /api/messages.php?match_id=<id>
 * Retrieves chat history, partner online status, and directional block status
 * after verifying the caller is a participant of the requested match.
 */

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/config/db.php';
require_once dirname(__DIR__, 2) . '/config/helpers.php';

auri_require_method('GET');
$myId = auri_require_auth($conn);
$matchId = isset($_GET['match_id']) ? (int) $_GET['match_id'] : 0;

try {
    $matchInfo = auri_require_match_participant($conn, $matchId, $myId);
    $partnerId = $matchInfo['partner_id'];

    $stmtUpdate = $conn->prepare('UPDATE users SET last_active = NOW() WHERE id = ?');
    $stmtUpdate->execute([$myId]);

    $blockStatus = auri_get_block_status($conn, $myId, $partnerId);

    $stmtMsgs = $conn->prepare('
        SELECT sender_id, message, msg_type, created_at
        FROM messages
        WHERE match_id = ?
        ORDER BY created_at ASC, id ASC
    ');
    $stmtMsgs->execute([$matchId]);
    $messages = $stmtMsgs->fetchAll();

    $formattedMessages = [];
    foreach ($messages as $m) {
        $formattedMessages[] = [
            'type'     => ((int) $m['sender_id'] === $myId) ? 'sent' : 'received',
            'text'     => (string) $m['message'],
            'msg_type' => (string) ($m['msg_type'] ?? 'text'),
            'time'     => date('H:i', strtotime((string) $m['created_at']) ?: time()),
        ];
    }

    $stmtStatus = $conn->prepare('SELECT last_active FROM users WHERE id = ? LIMIT 1');
    $stmtStatus->execute([$partnerId]);
    $partnerData = $stmtStatus->fetch();

    auri_json_response([
        'status'              => 'success',
        'data'                => $formattedMessages,
        'is_blocked'          => $blockStatus['is_blocked'],
        'i_blocked'           => $blockStatus['i_blocked'],
        'partner_last_active' => $partnerData['last_active'] ?? null,
    ]);
} catch (Throwable $e) {
    error_log('[AURI Messages Error] ' . $e->getMessage());
    auri_json_response(['status' => 'error', 'message' => 'Unable to load messages.'], 500);
}
