<?php
/**
 * POST /api/swipe.php
 * Records a user swipe ('like' or 'nope') and atomically creates a mutual match
 * when both users have liked each other.
 */

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/config/db.php';
require_once dirname(__DIR__, 2) . '/config/helpers.php';

auri_require_method('POST');
auri_require_csrf();
$myId = auri_require_auth($conn);

$data = auri_get_json_body();
$targetId = isset($data['target_user_id']) ? (int) $data['target_user_id'] : 0;
$action   = trim((string) ($data['action'] ?? ''));

if ($targetId <= 0 || $targetId === $myId || !in_array($action, ['like', 'nope'], true)) {
    auri_json_response(['status' => 'error', 'message' => 'Invalid swipe parameters'], 400);
}

try {
    $conn->beginTransaction();

    $stmt = $conn->prepare('
        INSERT INTO user_likes (user_id, target_user_id, action)
        VALUES (?, ?, ?)
        ON DUPLICATE KEY UPDATE action = VALUES(action)
    ');
    $stmt->execute([$myId, $targetId, $action]);

    $isMatch = false;

    if ($action === 'like') {
        $stmtCheck = $conn->prepare("SELECT id FROM user_likes WHERE user_id = ? AND target_user_id = ? AND action = 'like' LIMIT 1");
        $stmtCheck->execute([$targetId, $myId]);

        if ($stmtCheck->fetch()) {
            $isMatch = true;

            $stmtCheckMatch = $conn->prepare('
                SELECT id FROM matches
                WHERE (user1_id = ? AND user2_id = ?) OR (user1_id = ? AND user2_id = ?)
                LIMIT 1
            ');
            $stmtCheckMatch->execute([$myId, $targetId, $targetId, $myId]);

            if (!$stmtCheckMatch->fetch()) {
                $u1 = min($myId, $targetId);
                $u2 = max($myId, $targetId);
                $stmtInsertMatch = $conn->prepare('INSERT IGNORE INTO matches (user1_id, user2_id) VALUES (?, ?)');
                $stmtInsertMatch->execute([$u1, $u2]);
            }
        }
    }

    $conn->commit();
    auri_json_response(['status' => 'success', 'is_match' => $isMatch]);
} catch (Exception $e) {
    if ($conn->inTransaction()) {
        $conn->rollBack();
    }
    error_log('[AURI Swipe Error] ' . $e->getMessage());
    auri_json_response(['status' => 'error', 'message' => 'Unable to process swipe.'], 500);
}
