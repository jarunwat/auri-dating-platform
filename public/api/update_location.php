<?php
/**
 * POST /api/update_location.php
 * Stores the authenticated user's GPS coordinates (latitude/longitude).
 */

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/config/db.php';
require_once dirname(__DIR__, 2) . '/config/helpers.php';

auri_require_method('POST');
auri_require_csrf();
$myId = auri_require_auth($conn);

$data = auri_get_json_body();
if (!isset($data['lat']) || !isset($data['lng']) || !is_numeric($data['lat']) || !is_numeric($data['lng'])) {
    auri_json_response(['status' => 'error', 'message' => 'Valid coordinates are required'], 400);
}

$lat = (float) $data['lat'];
$lng = (float) $data['lng'];

if ($lat < -90.0 || $lat > 90.0 || $lng < -180.0 || $lng > 180.0) {
    auri_json_response(['status' => 'error', 'message' => 'Coordinates out of range'], 400);
}

try {
    $stmt = $conn->prepare('UPDATE users SET latitude = :lat, longitude = :lng WHERE id = :id');
    $stmt->execute([
        ':lat' => $lat,
        ':lng' => $lng,
        ':id'  => $myId,
    ]);

    auri_json_response(['status' => 'success', 'message' => 'Location updated']);
} catch (Exception $e) {
    error_log('[AURI Update Location Error] ' . $e->getMessage());
    auri_json_response(['status' => 'error', 'message' => 'Unable to update location.'], 500);
}
