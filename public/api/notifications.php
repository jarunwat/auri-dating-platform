<?php
/**
 * GET /api/notifications.php
 * Polls counts of pending incoming likes and received chat messages for nav badges,
 * excluding banned and blocked users for both counters.
 */

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/config/db.php';
require_once dirname(__DIR__, 2) . '/config/helpers.php';

auri_require_method('GET');
$myId = auri_require_auth($conn);

try {
    $stmtLikes = $conn->prepare("
        SELECT COUNT(ul.id)
        FROM user_likes ul
        JOIN users u ON ul.user_id = u.id
        WHERE ul.target_user_id = ? AND ul.action = 'like'
          AND u.is_banned = 0
          AND u.id NOT IN (SELECT blocked_user_id FROM user_blocks WHERE user_id = ?)
          AND u.id NOT IN (SELECT user_id FROM user_blocks WHERE blocked_user_id = ?)
          AND u.id NOT IN (SELECT target_user_id FROM user_likes WHERE user_id = ?)
    ");
    $stmtLikes->execute([$myId, $myId, $myId, $myId]);
    $totalLikes = (int) $stmtLikes->fetchColumn();

    $stmtChats = $conn->prepare('
        SELECT COUNT(m.id)
        FROM messages m
        JOIN users u ON m.sender_id = u.id
        WHERE m.sender_id != ?
          AND u.is_banned = 0
          AND m.sender_id NOT IN (SELECT blocked_user_id FROM user_blocks WHERE user_id = ?)
          AND m.sender_id NOT IN (SELECT user_id FROM user_blocks WHERE blocked_user_id = ?)
          AND m.match_id IN (SELECT id FROM matches WHERE user1_id = ? OR user2_id = ?)
    ');
    $stmtChats->execute([$myId, $myId, $myId, $myId, $myId]);
    $totalChats = (int) $stmtChats->fetchColumn();

    auri_json_response([
        'status'      => 'success',
        'total_likes' => $totalLikes,
        'total_chats' => $totalChats,
    ]);
} catch (Exception $e) {
    error_log('[AURI Notifications Error] ' . $e->getMessage());
    auri_json_response(['status' => 'error', 'message' => 'Unable to check notifications.'], 500);
}
