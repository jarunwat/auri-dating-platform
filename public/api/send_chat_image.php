<?php
/**
 * POST /api/send_chat_image.php
 * Uploads a validated image attachment into an authorized, non-blocked match room.
 * Hardened against arbitrary file upload / RCE via MIME magic-byte inspection,
 * getimagesize() verification, strict extension allowlisting, and random filenames.
 */

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/config/db.php';
require_once dirname(__DIR__, 2) . '/config/helpers.php';

auri_require_method('POST');
auri_require_csrf();
$myId = auri_require_auth($conn);

$matchId = isset($_POST['match_id']) ? (int) $_POST['match_id'] : 0;
if ($matchId <= 0 || !isset($_FILES['chat_image'])) {
    auri_json_response(['status' => 'error', 'message' => 'Missing match ID or image file'], 400);
}

$file = $_FILES['chat_image'];
if (!isset($file['error']) || (int) $file['error'] !== UPLOAD_ERR_OK) {
    auri_json_response(['status' => 'error', 'message' => 'Image upload failed'], 400);
}

$maxBytes = 5 * 1024 * 1024; // 5 MB
if ((int) ($file['size'] ?? 0) <= 0 || (int) $file['size'] > $maxBytes) {
    auri_json_response(['status' => 'error', 'message' => 'Image must be smaller than 5 MB'], 400);
}

$tmpPath = (string) $file['tmp_name'];
if (!is_uploaded_file($tmpPath)) {
    auri_json_response(['status' => 'error', 'message' => 'Invalid upload source'], 400);
}

// Validate real image MIME type via magic bytes and image header check
$allowedMimeToExt = [
    'image/jpeg' => 'jpg',
    'image/png'  => 'png',
    'image/webp' => 'webp',
    'image/gif'  => 'gif',
];

$detectedMime = null;
if (function_exists('finfo_open')) {
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    if ($finfo !== false) {
        $detectedMime = finfo_file($finfo, $tmpPath);
        finfo_close($finfo);
    }
}

$imageInfo = @getimagesize($tmpPath);
if ($imageInfo === false || empty($imageInfo['mime'])) {
    auri_json_response(['status' => 'error', 'message' => 'Uploaded file is not a valid image'], 400);
}

$mimeToCheck = is_string($detectedMime) ? $detectedMime : (string) $imageInfo['mime'];
if (!isset($allowedMimeToExt[$mimeToCheck])) {
    auri_json_response(['status' => 'error', 'message' => 'Only JPG, PNG, WEBP, and GIF images are allowed'], 400);
}

try {
    $matchInfo = auri_require_match_participant($conn, $matchId, $myId);
    $blockStatus = auri_get_block_status($conn, $myId, $matchInfo['partner_id']);

    if ($blockStatus['is_blocked']) {
        auri_json_response(['status' => 'error', 'message' => 'You cannot send images to a blocked user'], 403);
    }

    $ext = $allowedMimeToExt[$mimeToCheck];
    $filename = sprintf('chat_%d_%s.%s', $matchId, bin2hex(random_bytes(12)), $ext);

    $uploadDir = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'chat';
    if (!is_dir($uploadDir) && !mkdir($uploadDir, 0755, true) && !is_dir($uploadDir)) {
        auri_json_response(['status' => 'error', 'message' => 'Upload directory is not writable'], 500);
    }

    $diskPath = $uploadDir . DIRECTORY_SEPARATOR . $filename;
    $publicPath = 'uploads/chat/' . $filename;

    if (!move_uploaded_file($tmpPath, $diskPath)) {
        auri_json_response(['status' => 'error', 'message' => 'Failed to save uploaded image'], 500);
    }

    $stmt = $conn->prepare("
        INSERT INTO messages (match_id, sender_id, message, msg_type, created_at)
        VALUES (?, ?, ?, 'image', NOW())
    ");
    $stmt->execute([$matchId, $myId, $publicPath]);

    auri_json_response(['status' => 'success', 'message' => 'Image sent', 'path' => $publicPath]);
} catch (Exception $e) {
    error_log('[AURI Send Chat Image Error] ' . $e->getMessage());
    auri_json_response(['status' => 'error', 'message' => 'Unable to send image.'], 500);
}
