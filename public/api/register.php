<?php
/**
 * POST /api/register.php
 * Creates a new user account, interests, and profile photos inside a transaction
 * after verifying the server-issued signup OTP challenge.
 */

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/config/db.php';
require_once dirname(__DIR__, 2) . '/config/helpers.php';

auri_start_session(AURI_USER_SESSION_NAME);
auri_require_method('POST');
auri_require_csrf();

$appEnv = strtolower((string) auri_env('APP_ENV', 'local'));
if ($appEnv !== 'local') {
    auri_json_response([
        'status'  => 'error',
        'message' => 'Demo OTP signup is disabled outside local mode. Configure an SMS OTP provider for production.',
    ], 503);
}

$data = auri_get_json_body();
if (empty($data)) {
    auri_json_response([
        'status'  => 'error',
        'message' => 'Invalid request payload or uploaded images exceed server size limit.',
    ], 400);
}

$phone       = trim((string) ($data['phone'] ?? ''));
$otp         = trim((string) ($data['otp'] ?? ''));
$firstName   = trim((string) ($data['first_name'] ?? ''));
$lastName    = trim((string) ($data['last_name'] ?? ''));
$displayName = trim((string) ($data['display_name'] ?? ''));
$dob         = trim((string) ($data['dob'] ?? ''));
$gender      = trim((string) ($data['gender'] ?? ''));
$bio         = trim((string) ($data['bio'] ?? ''));
$jobTitle    = trim((string) ($data['job_title'] ?? ''));
$education   = trim((string) ($data['education'] ?? ''));
$prefShowMe  = trim((string) ($data['pref_show_me'] ?? 'Everyone'));
$prefAgeMax  = max(18, min(120, (int) ($data['pref_age_max'] ?? 35)));
$prefDist    = max(1, min(500, (int) ($data['pref_distance'] ?? 50)));
$lookingFor  = trim((string) ($data['looking_for'] ?? ''));

if ($phone === '' || preg_match('/^[0-9+\-\s]{9,20}$/', $phone) !== 1) {
    auri_json_response(['status' => 'error', 'message' => 'Please enter a valid phone number.'], 400);
}

$otpError = auri_verify_session_otp($phone, $otp, 'signup');
if ($otpError !== null) {
    auri_json_response(['status' => 'error', 'message' => $otpError], 401);
}

if ($firstName === '' || $lastName === '' || $displayName === '') {
    auri_json_response(['status' => 'error', 'message' => 'First name, last name, and display name are required.'], 400);
}

$dobValue = (preg_match('/^\d{4}-\d{2}-\d{2}$/', $dob) === 1) ? $dob : null;

try {
    $conn->beginTransaction();

    $sqlUser = '
        INSERT INTO users
            (phone, first_name, last_name, display_name, dob, gender, bio, job_title, education, pref_show_me, pref_age_max, pref_distance, looking_for)
        VALUES
            (:phone, :first_name, :last_name, :display_name, :dob, :gender, :bio, :job_title, :education, :pref_show_me, :pref_age_max, :pref_distance, :looking_for)
    ';
    $stmtUser = $conn->prepare($sqlUser);
    $stmtUser->execute([
        ':phone'         => $phone,
        ':first_name'    => substr($firstName, 0, 100),
        ':last_name'     => substr($lastName, 0, 100),
        ':display_name'  => substr($displayName, 0, 100),
        ':dob'           => $dobValue,
        ':gender'        => substr($gender, 0, 30),
        ':bio'           => substr($bio, 0, 500),
        ':job_title'     => substr($jobTitle, 0, 100),
        ':education'     => substr($education, 0, 150),
        ':pref_show_me'  => substr($prefShowMe !== '' ? $prefShowMe : 'Everyone', 0, 30),
        ':pref_age_max'  => $prefAgeMax,
        ':pref_distance' => $prefDist,
        ':looking_for'   => substr($lookingFor, 0, 100),
    ]);

    $newUserId = (int) $conn->lastInsertId();

    if (!empty($data['interests']) && is_array($data['interests'])) {
        $stmtInterest = $conn->prepare('INSERT IGNORE INTO user_interests (user_id, interest_name) VALUES (?, ?)');
        foreach (array_slice($data['interests'], 0, 5) as $interest) {
            $cleanInterest = trim((string) $interest);
            if ($cleanInterest !== '') {
                $stmtInterest->execute([$newUserId, substr($cleanInterest, 0, 50)]);
            }
        }
    }

    if (!empty($data['photos']) && is_array($data['photos'])) {
        $stmtPhoto = $conn->prepare('INSERT INTO user_photos (user_id, photo_url, is_main) VALUES (?, ?, ?)');
        $validIndex = 0;
        foreach (array_slice($data['photos'], 0, 6) as $photoSource) {
            $src = (string) $photoSource;
            if (auri_is_valid_photo_source($src)) {
                $stmtPhoto->execute([$newUserId, $src, $validIndex === 0 ? 1 : 0]);
                $validIndex++;
            }
        }
    }

    $conn->commit();

    session_regenerate_id(true);
    $_SESSION['user_id'] = $newUserId;

    auri_json_response([
        'status'  => 'success',
        'message' => 'Account created successfully!',
        'user_id' => $newUserId,
    ], 201);
} catch (PDOException $e) {
    if ($conn->inTransaction()) {
        $conn->rollBack();
    }
    if ((string) $e->getCode() === '23000') {
        auri_json_response(['status' => 'error', 'message' => 'Phone number already registered.'], 409);
    }
    error_log('[AURI Register Error] ' . $e->getMessage());
    auri_json_response(['status' => 'error', 'message' => 'Unable to create account.'], 500);
} catch (Exception $e) {
    if ($conn->inTransaction()) {
        $conn->rollBack();
    }
    error_log('[AURI Register Error] ' . $e->getMessage());
    auri_json_response(['status' => 'error', 'message' => 'Unable to create account.'], 500);
}
