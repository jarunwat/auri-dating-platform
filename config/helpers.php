<?php
/**
 * Shared security, session, validation, and response helpers for AURI endpoints.
 */

declare(strict_types=1);

const AURI_DEFAULT_AVATAR = 'https://images.unsplash.com/photo-1517841905240-472988babdf9?w=500&q=80';
const AURI_USER_SESSION_NAME = 'AURI_USER_SESSION';
const AURI_ADMIN_SESSION_NAME = 'AURI_ADMIN_SESSION';

function auri_start_session(string $sessionName = AURI_USER_SESSION_NAME): void
{
    if (session_status() === PHP_SESSION_NONE) {
        $isHttps = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
        session_name($sessionName);
        session_set_cookie_params([
            'lifetime' => 0,
            'path'     => '/',
            'secure'   => $isHttps,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_start();
    }
}

function auri_send_security_headers(): void
{
    if (!headers_sent()) {
        header('X-Frame-Options: DENY');
        header('X-Content-Type-Options: nosniff');
        header('Referrer-Policy: strict-origin-when-cross-origin');
    }
}

function auri_json_response(array $payload, int $statusCode = 200): void
{
    if (!headers_sent()) {
        http_response_code($statusCode);
        header('Content-Type: application/json; charset=utf-8');
        header('X-Content-Type-Options: nosniff');
    }
    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    exit;
}

function auri_require_method(string $method): void
{
    if (strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET') !== strtoupper($method)) {
        auri_json_response(['status' => 'error', 'message' => 'Method not allowed'], 405);
    }
}

function auri_get_json_body(): array
{
    $raw = file_get_contents('php://input');
    if ($raw === false || trim($raw) === '') {
        return [];
    }
    $decoded = json_decode($raw, true);
    return is_array($decoded) ? $decoded : [];
}

function auri_csrf_token(string $sessionName = AURI_USER_SESSION_NAME): string
{
    auri_start_session($sessionName);
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return (string) $_SESSION['csrf_token'];
}

function auri_verify_csrf_token(?string $token, string $sessionName = AURI_USER_SESSION_NAME): bool
{
    auri_start_session($sessionName);
    if (empty($_SESSION['csrf_token']) || !is_string($token) || $token === '') {
        return false;
    }
    return hash_equals((string) $_SESSION['csrf_token'], $token);
}

/**
 * Enforces CSRF token validation via X-CSRF-Token header (or POST csrf_token field)
 * for state-changing user API endpoints.
 */
function auri_require_csrf(): void
{
    auri_start_session(AURI_USER_SESSION_NAME);
    $headerToken = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null;
    $postToken = isset($_POST['csrf_token']) ? (string) $_POST['csrf_token'] : null;
    $token = is_string($headerToken) && $headerToken !== '' ? $headerToken : $postToken;

    if (!auri_verify_csrf_token($token, AURI_USER_SESSION_NAME)) {
        auri_json_response(['status' => 'error', 'message' => 'Invalid or missing CSRF token'], 403);
    }
}

/**
 * Ensures an authenticated, non-banned user session and returns user ID.
 */
function auri_require_auth(PDO $conn): int
{
    auri_start_session(AURI_USER_SESSION_NAME);
    if (empty($_SESSION['user_id'])) {
        auri_json_response(['status' => 'error', 'message' => 'Unauthorized'], 401);
    }

    $userId = (int) $_SESSION['user_id'];
    $stmt = $conn->prepare('SELECT id, is_banned FROM users WHERE id = ? LIMIT 1');
    $stmt->execute([$userId]);
    $user = $stmt->fetch();

    if (!$user) {
        unset($_SESSION['user_id']);
        auri_json_response(['status' => 'error', 'message' => 'Unauthorized'], 401);
    }

    if ((int) $user['is_banned'] === 1) {
        unset($_SESSION['user_id']);
        auri_json_response([
            'status'  => 'error',
            'message' => 'This account has been suspended by Trust & Safety.',
        ], 403);
    }

    return $userId;
}

/**
 * Verifies the authenticated user is a participant of the given match room.
 * Prevents Insecure Direct Object Reference (IDOR) across chat endpoints.
 */
function auri_require_match_participant(PDO $conn, int $matchId, int $userId): array
{
    if ($matchId <= 0) {
        auri_json_response(['status' => 'error', 'message' => 'Invalid match ID'], 400);
    }

    $stmt = $conn->prepare('SELECT id, user1_id, user2_id FROM matches WHERE id = ? LIMIT 1');
    $stmt->execute([$matchId]);
    $match = $stmt->fetch();

    if (!$match) {
        auri_json_response(['status' => 'error', 'message' => 'Match not found'], 404);
    }

    $user1 = (int) $match['user1_id'];
    $user2 = (int) $match['user2_id'];
    if ($user1 !== $userId && $user2 !== $userId) {
        auri_json_response(['status' => 'error', 'message' => 'Forbidden'], 403);
    }

    return [
        'id'         => (int) $match['id'],
        'user1_id'   => $user1,
        'user2_id'   => $user2,
        'partner_id' => ($user1 === $userId) ? $user2 : $user1,
    ];
}

/**
 * Checks directional and mutual block status between two users.
 */
function auri_get_block_status(PDO $conn, int $userId, int $partnerId): array
{
    $stmt1 = $conn->prepare('SELECT 1 FROM user_blocks WHERE user_id = ? AND blocked_user_id = ? LIMIT 1');
    $stmt1->execute([$userId, $partnerId]);
    $iBlockedThem = (bool) $stmt1->fetchColumn();

    $stmt2 = $conn->prepare('SELECT 1 FROM user_blocks WHERE user_id = ? AND blocked_user_id = ? LIMIT 1');
    $stmt2->execute([$partnerId, $userId]);
    $theyBlockedMe = (bool) $stmt2->fetchColumn();

    return [
        'i_blocked'       => $iBlockedThem,
        'they_blocked_me' => $theyBlockedMe,
        'is_blocked'      => $iBlockedThem || $theyBlockedMe,
    ];
}

/**
 * Normalizes UI preference labels ("Men", "Women") to stored gender values ("Male", "Female").
 */
function auri_normalize_show_me_gender(?string $prefShowMe): ?string
{
    $normalized = trim((string) $prefShowMe);
    if ($normalized === '' || strcasecmp($normalized, 'Everyone') === 0) {
        return null;
    }

    $map = [
        'men'        => 'Male',
        'male'       => 'Male',
        'women'      => 'Female',
        'female'     => 'Female',
        'non-binary' => 'Non-Binary',
        'other'      => 'Other',
    ];

    $key = strtolower($normalized);
    return $map[$key] ?? $normalized;
}

/**
 * Validates photo sources (base64 image data URI or http/https URL).
 */
function auri_is_valid_photo_source(string $src): bool
{
    $src = trim($src);
    if ($src === '') {
        return false;
    }

    if (preg_match('#^data:image/(jpeg|jpg|png|webp|gif);base64,[A-Za-z0-9+/=\s]+$#i', $src) === 1) {
        return strlen($src) <= 8 * 1024 * 1024;
    }

    if (filter_var($src, FILTER_VALIDATE_URL) !== false) {
        $scheme = strtolower((string) parse_url($src, PHP_URL_SCHEME));
        return in_array($scheme, ['http', 'https'], true);
    }

    return false;
}

function auri_calculate_age(?string $dob, int $fallback = 24): int
{
    if (empty($dob)) {
        return $fallback;
    }
    try {
        $birthDate = new DateTime($dob);
        $today = new DateTime('today');
        return (int) $birthDate->diff($today)->y;
    } catch (Exception $e) {
        return $fallback;
    }
}

function auri_calculate_distance_km($lat1, $lon1, $lat2, $lon2): int
{
    if ($lat1 === null || $lon1 === null || $lat2 === null || $lon2 === null) {
        return 0;
    }
    $fLat1 = (float) $lat1;
    $fLon1 = (float) $lon1;
    $fLat2 = (float) $lat2;
    $fLon2 = (float) $lon2;

    if ($fLat1 === 0.0 && $fLon1 === 0.0) {
        return 0;
    }

    $theta = $fLon1 - $fLon2;
    $cosVal = sin(deg2rad($fLat1)) * sin(deg2rad($fLat2))
            + cos(deg2rad($fLat1)) * cos(deg2rad($fLat2)) * cos(deg2rad($theta));
    $dist = acos(min(max($cosVal, -1.0), 1.0));
    $km = rad2deg($dist) * 60 * 1.1515 * 1.609344;

    return (int) round($km);
}

/**
 * Batch-fetches user_interests and user_photos to avoid N+1 query overhead.
 */
function auri_fetch_user_media_and_interests(PDO $conn, array $userIds): array
{
    $interestsByUser = [];
    $photosByUser = [];

    $cleanIds = array_values(array_unique(array_map('intval', $userIds)));
    if (empty($cleanIds)) {
        return ['interests' => $interestsByUser, 'photos' => $photosByUser];
    }

    $placeholders = implode(',', array_fill(0, count($cleanIds), '?'));

    $stmtInt = $conn->prepare("SELECT user_id, interest_name FROM user_interests WHERE user_id IN ($placeholders) ORDER BY id ASC");
    $stmtInt->execute($cleanIds);
    foreach ($stmtInt->fetchAll() as $row) {
        $interestsByUser[(int) $row['user_id']][] = $row['interest_name'];
    }

    $stmtPhotos = $conn->prepare("SELECT user_id, photo_url FROM user_photos WHERE user_id IN ($placeholders) ORDER BY is_main DESC, id ASC");
    $stmtPhotos->execute($cleanIds);
    foreach ($stmtPhotos->fetchAll() as $row) {
        $photosByUser[(int) $row['user_id']][] = $row['photo_url'];
    }

    return ['interests' => $interestsByUser, 'photos' => $photosByUser];
}

/**
 * Verifies a server-issued 6-digit OTP challenge stored in the active user session.
 * Returns null on success, or an error string on failure.
 */
function auri_verify_session_otp(string $phone, string $otp, string $purpose): ?string
{
    auri_start_session(AURI_USER_SESSION_NAME);

    $challenge = $_SESSION['otp_challenge'] ?? null;
    if (!is_array($challenge)) {
        return 'Verification code expired or not requested. Please request a new code.';
    }

    if ((string) ($challenge['purpose'] ?? '') !== $purpose || (string) ($challenge['phone'] ?? '') !== $phone) {
        return 'Verification code does not match this phone number.';
    }

    if (time() > (int) ($challenge['expires_at'] ?? 0)) {
        unset($_SESSION['otp_challenge']);
        return 'Verification code has expired. Please request a new code.';
    }

    $attempts = (int) ($challenge['attempts'] ?? 0);
    if ($attempts >= 5) {
        unset($_SESSION['otp_challenge']);
        return 'Too many incorrect verification attempts. Please request a new code.';
    }

    $_SESSION['otp_challenge']['attempts'] = $attempts + 1;

    if (!preg_match('/^\d{6}$/', $otp) || !password_verify($otp, (string) ($challenge['code_hash'] ?? ''))) {
        return 'Invalid verification code.';
    }

    unset($_SESSION['otp_challenge']);
    return null;
}

function auri_escape_html(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
