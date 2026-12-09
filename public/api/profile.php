<?php
/**
 * GET /api/profile.php
 * Fetches the authenticated user's profile, or a target partner's public profile via ?user_id=<id>.
 */

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/config/db.php';
require_once dirname(__DIR__, 2) . '/config/helpers.php';

auri_require_method('GET');
$myId = auri_require_auth($conn);

$requestedId = isset($_GET['user_id']) ? (int) $_GET['user_id'] : $myId;
$isSelf = ($requestedId === $myId);

if ($requestedId <= 0) {
    auri_json_response(['status' => 'error', 'message' => 'Invalid user ID'], 400);
}

try {
    if ($isSelf) {
        $stmt = $conn->prepare('
            SELECT display_name, bio, dob, job_title, education, gender,
                   pref_show_me, pref_age_max, pref_distance, looking_for, is_premium
            FROM users
            WHERE id = ?
            LIMIT 1
        ');
    } else {
        $stmt = $conn->prepare('
            SELECT display_name, bio, dob, job_title, education, gender, looking_for
            FROM users
            WHERE id = ? AND is_banned = 0
            LIMIT 1
        ');
    }

    $stmt->execute([$requestedId]);
    $user = $stmt->fetch();

    if (!$user) {
        auri_json_response(['status' => 'error', 'message' => 'User not found'], 404);
    }

    $stmtInt = $conn->prepare('SELECT interest_name FROM user_interests WHERE user_id = ? ORDER BY id ASC');
    $stmtInt->execute([$requestedId]);
    $interests = $stmtInt->fetchAll(PDO::FETCH_COLUMN);

    $stmtPhoto = $conn->prepare('SELECT photo_url FROM user_photos WHERE user_id = ? ORDER BY is_main DESC, id ASC');
    $stmtPhoto->execute([$requestedId]);
    $photos = $stmtPhoto->fetchAll(PDO::FETCH_COLUMN);

    $user['age'] = auri_calculate_age($user['dob'] ?? null, 0);
    $user['interests'] = $interests;
    $user['photos'] = $photos;

    $response = [
        'status'     => 'success',
        'data'       => $user,
        'is_premium' => $isSelf ? (int) ($user['is_premium'] ?? 0) : 0,
    ];

    auri_json_response($response);
} catch (Exception $e) {
    error_log('[AURI Profile Error] ' . $e->getMessage());
    auri_json_response(['status' => 'error', 'message' => 'Unable to load profile.'], 500);
}
