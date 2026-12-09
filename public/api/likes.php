<?php
/**
 * GET /api/likes.php
 * Returns incoming likes from unswiped, non-blocked, non-banned users.
 * Enforces server-side Premium gating: free users (`is_premium = 0`) receive
 * redacted teaser cards only (no admirer IDs, names, bios, or unblurred photo URLs).
 */

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/config/db.php';
require_once dirname(__DIR__, 2) . '/config/helpers.php';

auri_require_method('GET');
$myId = auri_require_auth($conn);

try {
    $stmtMe = $conn->prepare('SELECT latitude, longitude, looking_for, is_premium FROM users WHERE id = ? LIMIT 1');
    $stmtMe->execute([$myId]);
    $me = $stmtMe->fetch();

    $myLat        = $me['latitude'] ?? null;
    $myLng        = $me['longitude'] ?? null;
    $myLookingFor = (string) ($me['looking_for'] ?? '');
    $isPremium    = (int) ($me['is_premium'] ?? 0) === 1;

    // For free users, return redacted teaser placeholders without leaking admirer PII
    if (!$isPremium) {
        $stmtCount = $conn->prepare("
            SELECT ul.created_at AS liked_at
            FROM user_likes ul
            JOIN users u ON ul.user_id = u.id
            WHERE ul.target_user_id = ? AND ul.action = 'like'
              AND u.is_banned = 0
              AND u.id NOT IN (SELECT blocked_user_id FROM user_blocks WHERE user_id = ?)
              AND u.id NOT IN (SELECT user_id FROM user_blocks WHERE blocked_user_id = ?)
              AND u.id NOT IN (SELECT target_user_id FROM user_likes WHERE user_id = ?)
            ORDER BY ul.created_at DESC
        ");
        $stmtCount->execute([$myId, $myId, $myId, $myId]);
        $rows = $stmtCount->fetchAll();

        $teasers = [];
        foreach ($rows as $row) {
            $teasers[] = [
                'id'       => null,
                'locked'   => true,
                'name'     => 'Premium Member View',
                'img'      => AURI_DEFAULT_AVATAR,
                'liked_at' => $row['liked_at'],
            ];
        }

        auri_json_response([
            'status'     => 'success',
            'is_premium' => false,
            'count'      => count($teasers),
            'data'       => $teasers,
        ]);
    }

    $stmtMyInt = $conn->prepare('SELECT interest_name FROM user_interests WHERE user_id = ?');
    $stmtMyInt->execute([$myId]);
    $myInterests = $stmtMyInt->fetchAll(PDO::FETCH_COLUMN);

    $params = [$myLookingFor];
    $scoreFormula = "
        (COALESCE(u.is_premium, 0) * 500) +
        (CASE
            WHEN u.last_active >= NOW() - INTERVAL 1 DAY THEN 100
            WHEN u.last_active >= NOW() - INTERVAL 3 DAY THEN 50
            ELSE 0
        END) +
        (CASE WHEN u.looking_for = ? AND u.looking_for != '' THEN 50 ELSE 0 END) +
        ((SELECT COUNT(*) FROM user_likes WHERE target_user_id = u.id AND action = 'like') * 2)
    ";

    if (!empty($myInterests)) {
        $intPlaceholders = implode(',', array_fill(0, count($myInterests), '?'));
        $scoreFormula .= " + ((SELECT COUNT(*) FROM user_interests WHERE user_id = u.id AND interest_name IN ($intPlaceholders)) * 20)";
        foreach ($myInterests as $interest) {
            $params[] = $interest;
        }
    }

    $sql = "
        SELECT u.id, u.display_name, u.first_name, u.bio, u.dob, u.latitude, u.longitude,
               ul.created_at AS liked_at, u.gender, u.job_title, u.education, u.looking_for,
               ($scoreFormula) AS base_score
        FROM user_likes ul
        JOIN users u ON ul.user_id = u.id
        WHERE ul.target_user_id = ? AND ul.action = 'like'
          AND u.is_banned = 0
          AND u.id NOT IN (SELECT blocked_user_id FROM user_blocks WHERE user_id = ?)
          AND u.id NOT IN (SELECT user_id FROM user_blocks WHERE blocked_user_id = ?)
          AND u.id NOT IN (SELECT target_user_id FROM user_likes WHERE user_id = ?)
        ORDER BY ul.created_at DESC
    ";

    $params[] = $myId;
    $params[] = $myId;
    $params[] = $myId;
    $params[] = $myId;

    $stmt = $conn->prepare($sql);
    $stmt->execute($params);
    $likers = $stmt->fetchAll();

    $likerIds = array_column($likers, 'id');
    $batch = auri_fetch_user_media_and_interests($conn, $likerIds);

    $likesData = [];
    foreach ($likers as $u) {
        $uid = (int) $u['id'];
        $age = auri_calculate_age($u['dob'] ?? null, 24);
        $distance = auri_calculate_distance_km($myLat, $myLng, $u['latitude'], $u['longitude']);
        $photosArr = $batch['photos'][$uid] ?? [];
        $interestsArr = $batch['interests'][$uid] ?? [];
        $finalScore = (float) $u['base_score'] - $distance;
        $dispName = !empty($u['display_name']) ? $u['display_name'] : (!empty($u['first_name']) ? $u['first_name'] : 'User');

        $likesData[] = [
            'id'          => $uid,
            'locked'      => false,
            'name'        => $dispName . ', ' . $age,
            'dist'        => $distance < 1 ? '< 1 km away' : $distance . ' km away',
            'img'         => !empty($photosArr) ? $photosArr[0] : AURI_DEFAULT_AVATAR,
            'photos'      => $photosArr,
            'bio'         => (string) ($u['bio'] ?? ''),
            'gender'      => (string) ($u['gender'] ?? ''),
            'job'         => (string) ($u['job_title'] ?? ''),
            'edu'         => (string) ($u['education'] ?? ''),
            'looking_for' => (string) ($u['looking_for'] ?? ''),
            'interests'   => $interestsArr,
            'liked_at'    => $u['liked_at'],
            'match_score' => round($finalScore, 2),
        ];
    }

    auri_json_response([
        'status'     => 'success',
        'is_premium' => true,
        'count'      => count($likesData),
        'data'       => $likesData,
    ]);
} catch (Exception $e) {
    error_log('[AURI Likes Error] ' . $e->getMessage());
    auri_json_response(['status' => 'error', 'message' => 'Unable to load likes.'], 500);
}
