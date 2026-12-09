<?php
/**
 * GET /api/chat_list.php
 * Splits matches into New Matches (no messages yet) and Active Chats (sorted by most recent message).
 */

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/config/db.php';
require_once dirname(__DIR__, 2) . '/config/helpers.php';

auri_require_method('GET');
$myId = auri_require_auth($conn);

try {
    $sqlMatches = '
        SELECT m.id AS match_id,
               u.id AS partner_id,
               u.display_name,
               u.first_name,
               p.photo_url
        FROM matches m
        JOIN users u ON u.id = CASE WHEN m.user1_id = ? THEN m.user2_id ELSE m.user1_id END
        LEFT JOIN user_photos p ON p.user_id = u.id AND p.is_main = 1
        WHERE (m.user1_id = ? OR m.user2_id = ?) AND u.is_banned = 0
        ORDER BY m.created_at DESC
    ';
    $stmt = $conn->prepare($sqlMatches);
    $stmt->execute([$myId, $myId, $myId]);
    $matches = $stmt->fetchAll();

    $newMatches = [];
    $activeChats = [];

    $stmtLastMsg = $conn->prepare('
        SELECT sender_id, message, msg_type, created_at, is_read
        FROM messages
        WHERE match_id = ?
        ORDER BY created_at DESC, id DESC
        LIMIT 1
    ');

    foreach ($matches as $match) {
        $matchId = (int) $match['match_id'];
        $partnerName = $match['display_name'] ?: ($match['first_name'] ?: 'User');
        $partnerImg = $match['photo_url'] ?: AURI_DEFAULT_AVATAR;

        $stmtLastMsg->execute([$matchId]);
        $lastMsg = $stmtLastMsg->fetch();

        $matchData = [
            'match_id'   => $matchId,
            'partner_id' => (int) $match['partner_id'],
            'name'       => $partnerName,
            'img'        => $partnerImg,
        ];

        if ($lastMsg) {
            $isMe = ((int) $lastMsg['sender_id'] === $myId);
            $previewText = ($lastMsg['msg_type'] === 'image') ? '📷 Photo' : (string) $lastMsg['message'];
            $matchData['last_message'] = ($isMe ? 'You: ' : '') . $previewText;

            $msgTime = strtotime((string) $lastMsg['created_at']) ?: time();
            $matchData['time'] = (date('Y-m-d', $msgTime) === date('Y-m-d'))
                ? date('h:i A', $msgTime)
                : date('M d', $msgTime);

            $matchData['is_unread'] = (!$isMe && (int) $lastMsg['is_read'] === 0);
            $matchData['timestamp_sort'] = $msgTime;

            $activeChats[] = $matchData;
        } else {
            $newMatches[] = $matchData;
        }
    }

    usort($activeChats, static function (array $a, array $b): int {
        return $b['timestamp_sort'] <=> $a['timestamp_sort'];
    });

    auri_json_response([
        'status' => 'success',
        'data'   => [
            'newMatches'  => $newMatches,
            'activeChats' => $activeChats,
        ],
    ]);
} catch (Exception $e) {
    error_log('[AURI Chat List Error] ' . $e->getMessage());
    auri_json_response(['status' => 'error', 'message' => 'Unable to load conversations.'], 500);
}
