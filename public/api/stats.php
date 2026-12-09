<?php
/**
 * GET /api/stats.php
 * Returns aggregate profile statistics (incoming likes, total matches, active chats).
 */

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/config/db.php';
require_once dirname(__DIR__, 2) . '/config/helpers.php';

auri_require_method('GET');
$myId = auri_require_auth($conn);

try {
    $stmtLikes = $conn->prepare("SELECT COUNT(*) FROM user_likes WHERE target_user_id = ? AND action = 'like'");
    $stmtLikes->execute([$myId]);
    $likesCount = (int) $stmtLikes->fetchColumn();

    $stmtMatches = $conn->prepare('SELECT COUNT(*) FROM matches WHERE user1_id = ? OR user2_id = ?');
    $stmtMatches->execute([$myId, $myId]);
    $matchesCount = (int) $stmtMatches->fetchColumn();

    $stmtChats = $conn->prepare('
        SELECT COUNT(DISTINCT match_id)
        FROM messages
        WHERE match_id IN (SELECT id FROM matches WHERE user1_id = ? OR user2_id = ?)
    ');
    $stmtChats->execute([$myId, $myId]);
    $chatsCount = (int) $stmtChats->fetchColumn();

    auri_json_response([
        'status' => 'success',
        'data'   => [
            'likes'   => $likesCount,
            'matches' => $matchesCount,
            'chats'   => $chatsCount,
        ],
    ]);
} catch (Exception $e) {
    error_log('[AURI Stats Error] ' . $e->getMessage());
    auri_json_response(['status' => 'error', 'message' => 'Unable to load statistics.'], 500);
}
