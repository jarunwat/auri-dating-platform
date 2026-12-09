<?php
/**
 * GET /api/matches.php
 * Lists mutual matches for the authenticated user ordered by newest first.
 */

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/config/db.php';
require_once dirname(__DIR__, 2) . '/config/helpers.php';

auri_require_method('GET');
$myId = auri_require_auth($conn);

try {
    $sql = '
        SELECT m.id AS match_id,
               u.id AS user_id,
               u.display_name,
               u.first_name,
               p.photo_url
        FROM matches m
        JOIN users u ON u.id = CASE WHEN m.user1_id = ? THEN m.user2_id ELSE m.user1_id END
        LEFT JOIN user_photos p ON p.user_id = u.id AND p.is_main = 1
        WHERE (m.user1_id = ? OR m.user2_id = ?) AND u.is_banned = 0
        ORDER BY m.created_at DESC
    ';

    $stmt = $conn->prepare($sql);
    $stmt->execute([$myId, $myId, $myId]);
    $matches = $stmt->fetchAll();

    $formattedMatches = [];
    foreach ($matches as $match) {
        $formattedMatches[] = [
            'match_id' => (int) $match['match_id'],
            'user_id'  => (int) $match['user_id'],
            'name'     => $match['display_name'] ?: ($match['first_name'] ?: 'User'),
            'img'      => $match['photo_url'] ?: AURI_DEFAULT_AVATAR,
        ];
    }

    auri_json_response(['status' => 'success', 'data' => $formattedMatches]);
} catch (Exception $e) {
    error_log('[AURI Matches Error] ' . $e->getMessage());
    auri_json_response(['status' => 'error', 'message' => 'Unable to load matches.'], 500);
}
