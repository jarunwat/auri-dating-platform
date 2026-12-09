<?php
/**
 * POST /api/update_profile.php
 * Updates the authenticated user's profile fields, interests, and photo gallery.
 */

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/config/db.php';
require_once dirname(__DIR__, 2) . '/config/helpers.php';

auri_require_method('POST');
auri_require_csrf();
$myId = auri_require_auth($conn);

$data = auri_get_json_body();
if (empty($data)) {
    auri_json_response(['status' => 'error', 'message' => 'No profile data provided'], 400);
}

$displayName = trim((string) ($data['display_name'] ?? ''));
$bio         = trim((string) ($data['bio'] ?? ''));
$jobTitle    = trim((string) ($data['job_title'] ?? ''));
$education   = trim((string) ($data['education'] ?? ''));
$gender      = trim((string) ($data['gender'] ?? ''));
$prefShowMe  = trim((string) ($data['pref_show_me'] ?? ''));
$lookingFor  = trim((string) ($data['looking_for'] ?? ''));

try {
    $conn->beginTransaction();

    $sql = '
        UPDATE users
        SET display_name = :dname,
            bio          = :bio,
            gender       = :gender,
            looking_for  = :looking_for,
            job_title    = :job,
            education    = :edu,
            pref_show_me = COALESCE(NULLIF(:pref_show_me, ""), pref_show_me)
        WHERE id = :id
    ';

    $stmt = $conn->prepare($sql);
    $stmt->execute([
        ':dname'        => substr($displayName, 0, 100),
        ':bio'          => substr($bio, 0, 500),
        ':gender'       => substr($gender, 0, 30),
        ':looking_for'  => substr($lookingFor, 0, 100),
        ':job'          => substr($jobTitle, 0, 100),
        ':edu'          => substr($education, 0, 150),
        ':pref_show_me' => substr($prefShowMe, 0, 30),
        ':id'           => $myId,
    ]);

    if (isset($data['interests']) && is_array($data['interests'])) {
        $stmtDel = $conn->prepare('DELETE FROM user_interests WHERE user_id = ?');
        $stmtDel->execute([$myId]);

        $stmtIns = $conn->prepare('INSERT IGNORE INTO user_interests (user_id, interest_name) VALUES (?, ?)');
        foreach (array_slice($data['interests'], 0, 5) as $interest) {
            $cleanInterest = trim((string) $interest);
            if ($cleanInterest !== '') {
                $stmtIns->execute([$myId, substr($cleanInterest, 0, 50)]);
            }
        }
    }

    if (isset($data['photos']) && is_array($data['photos'])) {
        $validPhotos = [];
        foreach (array_slice($data['photos'], 0, 6) as $photoUrl) {
            $src = (string) $photoUrl;
            if (auri_is_valid_photo_source($src)) {
                $validPhotos[] = $src;
            }
        }

        if (!empty($validPhotos)) {
            $stmtDelPhotos = $conn->prepare('DELETE FROM user_photos WHERE user_id = ?');
            $stmtDelPhotos->execute([$myId]);

            $stmtInsPhoto = $conn->prepare('INSERT INTO user_photos (user_id, photo_url, is_main) VALUES (?, ?, ?)');
            foreach ($validPhotos as $index => $photoUrl) {
                $stmtInsPhoto->execute([$myId, $photoUrl, $index === 0 ? 1 : 0]);
            }
        }
    }

    $conn->commit();
    auri_json_response(['status' => 'success', 'message' => 'Profile saved successfully!']);
} catch (Exception $e) {
    if ($conn->inTransaction()) {
        $conn->rollBack();
    }
    error_log('[AURI Update Profile Error] ' . $e->getMessage());
    auri_json_response(['status' => 'error', 'message' => 'Unable to save profile changes.'], 500);
}
