<?php
/**
 * GET /api/discover.php
 * Returns ranked candidate profiles using geospatial Haversine distance and
 * a weighted multi-factor compatibility score (Premium boost, activity recency,
 * relationship intent alignment, incoming likes popularity, shared interests, minus distance).
 */

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/config/db.php';
require_once dirname(__DIR__, 2) . '/config/helpers.php';

auri_require_method('GET');
$myId = auri_require_auth($conn);

try {
    $stmtMe = $conn->prepare('
        SELECT gender, pref_show_me, pref_age_max, pref_distance, latitude, longitude, looking_for
        FROM users
        WHERE id = ?
        LIMIT 1
    ');
    $stmtMe->execute([$myId]);
    $me = $stmtMe->fetch();

    if (!$me) {
        auri_json_response(['status' => 'error', 'message' => 'User not found'], 404);
    }

    $myLat        = $me['latitude'];
    $myLng        = $me['longitude'];
    $maxDist      = (int) ($me['pref_distance'] ?? 50);
    $prefGender   = auri_normalize_show_me_gender($me['pref_show_me'] ?? 'Everyone');
    $prefAgeMax   = isset($me['pref_age_max']) ? (int) $me['pref_age_max'] : 100;
    $myLookingFor = (string) ($me['looking_for'] ?? '');

    $stmtMyInt = $conn->prepare('SELECT interest_name FROM user_interests WHERE user_id = ?');
    $stmtMyInt->execute([$myId]);
    $myInterests = $stmtMyInt->fetchAll(PDO::FETCH_COLUMN);

    // Build weighted compatibility scoring expression with bound parameters
    $scoreParams = [$myLookingFor];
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
            $scoreParams[] = $interest;
        }
    }

    $blockBanFilter = '
        AND u.is_banned = 0
        AND u.id NOT IN (SELECT blocked_user_id FROM user_blocks WHERE user_id = ?)
        AND u.id NOT IN (SELECT user_id FROM user_blocks WHERE blocked_user_id = ?)
        AND u.id NOT IN (SELECT target_user_id FROM user_likes WHERE user_id = ?)
    ';

    $params = [];

    if ($myLat !== null && $myLng !== null) {
        // Clamped Haversine distance in kilometers (prevents acos domain errors on identical coordinates)
        $distFormula = '(6371 * ACOS(LEAST(1.0, GREATEST(-1.0, COS(RADIANS(?)) * COS(RADIANS(u.latitude)) * COS(RADIANS(u.longitude) - RADIANS(?)) + SIN(RADIANS(?)) * SIN(RADIANS(u.latitude))))))';

        $sqlMatch = "
            SELECT u.id, u.display_name, u.first_name, u.dob, u.bio, u.job_title,
                   u.education, u.gender, u.looking_for,
                   $distFormula AS real_distance,
                   (($scoreFormula) - $distFormula) AS match_score
            FROM users u
            WHERE u.id != ? AND u.latitude IS NOT NULL AND u.longitude IS NOT NULL
            $blockBanFilter
        ";

        // 1) real_distance params
        $params[] = (float) $myLat;
        $params[] = (float) $myLng;
        $params[] = (float) $myLat;
        // 2) scoreFormula params
        foreach ($scoreParams as $sp) {
            $params[] = $sp;
        }
        // 3) distance subtraction in match_score
        $params[] = (float) $myLat;
        $params[] = (float) $myLng;
        $params[] = (float) $myLat;
        // 4) WHERE u.id != ? and blockBanFilter (3x $myId)
        $params[] = $myId;
        $params[] = $myId;
        $params[] = $myId;
        $params[] = $myId;

        if ($prefGender !== null) {
            $sqlMatch .= ' AND u.gender = ?';
            $params[] = $prefGender;
        }

        if ($prefAgeMax < 100) {
            $sqlMatch .= ' AND (u.dob IS NULL OR TIMESTAMPDIFF(YEAR, u.dob, CURDATE()) <= ?)';
            $params[] = $prefAgeMax;
        }

        $sqlMatch .= ' HAVING real_distance <= ? ORDER BY match_score DESC LIMIT 10';
        $params[] = $maxDist;
    } else {
        $sqlMatch = "
            SELECT u.id, u.display_name, u.first_name, u.dob, u.bio, u.job_title,
                   u.education, u.gender, u.looking_for,
                   0 AS real_distance,
                   ($scoreFormula) AS match_score
            FROM users u
            WHERE u.id != ?
            $blockBanFilter
        ";

        foreach ($scoreParams as $sp) {
            $params[] = $sp;
        }
        $params[] = $myId;
        $params[] = $myId;
        $params[] = $myId;
        $params[] = $myId;

        if ($prefGender !== null) {
            $sqlMatch .= ' AND u.gender = ?';
            $params[] = $prefGender;
        }

        if ($prefAgeMax < 100) {
            $sqlMatch .= ' AND (u.dob IS NULL OR TIMESTAMPDIFF(YEAR, u.dob, CURDATE()) <= ?)';
            $params[] = $prefAgeMax;
        }

        $sqlMatch .= ' ORDER BY match_score DESC LIMIT 10';
    }

    $stmt = $conn->prepare($sqlMatch);
    $stmt->execute($params);
    $users = $stmt->fetchAll();

    $userIds = array_column($users, 'id');
    $batch = auri_fetch_user_media_and_interests($conn, $userIds);

    $formattedUsers = [];
    foreach ($users as $u) {
        $uid = (int) $u['id'];
        $age = auri_calculate_age($u['dob'] ?? null, 24);
        $photosArr = $batch['photos'][$uid] ?? [];
        $interestsList = $batch['interests'][$uid] ?? [];

        $distKm = (float) ($u['real_distance'] ?? 0);
        $displayDist = $distKm >= 1.0 ? round($distKm) . ' km away' : 'Nearby';
        $dispName = !empty($u['display_name']) ? $u['display_name'] : (!empty($u['first_name']) ? $u['first_name'] : 'User');

        $formattedUsers[] = [
            'id'          => $uid,
            'name'        => $dispName . ', ' . $age,
            'dist'        => $displayDist,
            'img'         => !empty($photosArr) ? $photosArr[0] : AURI_DEFAULT_AVATAR,
            'photos'      => $photosArr,
            'bio'         => (string) ($u['bio'] ?? ''),
            'interests'   => $interestsList,
            'job'         => (string) ($u['job_title'] ?? ''),
            'edu'         => (string) ($u['education'] ?? ''),
            'gender'      => (string) ($u['gender'] ?? ''),
            'looking_for' => (string) ($u['looking_for'] ?? ''),
            'match_score' => round((float) ($u['match_score'] ?? 0), 2),
        ];
    }

    auri_json_response(['status' => 'success', 'data' => $formattedUsers]);
} catch (Exception $e) {
    error_log('[AURI Discover Error] ' . $e->getMessage());
    auri_json_response(['status' => 'error', 'message' => 'Unable to load discovery profiles.'], 500);
}
