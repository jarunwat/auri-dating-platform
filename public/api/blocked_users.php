<?php
/**
 * GET /api/blocked_users.php
 * Lists users currently blocked by the authenticated user.
 */

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/config/db.php';
require_once dirname(__DIR__, 2) . '/config/helpers.php';

auri_require_method('GET');
$myId = auri_require_auth($conn);

try {
    $stmt = $conn->prepare('
        SELECT u.id,
               COALESCE(NULLIF(u.display_name, ""), u.first_name) AS name,
               (SELECT photo_url FROM user_photos WHERE user_id = u.id ORDER BY is_main DESC, id ASC LIMIT 1) AS img
        FROM user_blocks b
        JOIN users u ON b.blocked_user_id = u.id
        WHERE b.user_id = ?
        ORDER BY b.created_at DESC
    ');
    $stmt->execute([$myId]);
    $blockedUsers = $stmt->fetchAll();

    foreach ($blockedUsers as &$row) {
        $row['id'] = (int) $row['id'];
        $row['img'] = $row['img'] ?: AURI_DEFAULT_AVATAR;
    }
    unset($row);

    auri_json_response(['status' => 'success', 'data' => $blockedUsers]);
} catch (Exception $e) {
    error_log('[AURI Blocked Users Error] ' . $e->getMessage());
    auri_json_response(['status' => 'error', 'message' => 'Unable to load blocked users.'], 500);
}
