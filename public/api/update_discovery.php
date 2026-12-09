<?php
/**
 * POST /api/update_discovery.php
 * Updates the authenticated user's age and distance discovery filters.
 */

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/config/db.php';
require_once dirname(__DIR__, 2) . '/config/helpers.php';

auri_require_method('POST');
auri_require_csrf();
$myId = auri_require_auth($conn);

$data = auri_get_json_body();
if (!isset($data['pref_age_max']) || !isset($data['pref_distance'])) {
    auri_json_response(['status' => 'error', 'message' => 'Discovery preference fields are required'], 400);
}

$prefAgeMax = max(18, min(120, (int) $data['pref_age_max']));
$prefDistance = max(1, min(500, (int) $data['pref_distance']));

try {
    $stmt = $conn->prepare('
        UPDATE users
        SET pref_age_max = :pref_age,
            pref_distance = :pref_dist
        WHERE id = :id
    ');
    $stmt->execute([
        ':pref_age'  => $prefAgeMax,
        ':pref_dist' => $prefDistance,
        ':id'        => $myId,
    ]);

    auri_json_response(['status' => 'success', 'message' => 'Discovery settings updated!']);
} catch (Exception $e) {
    error_log('[AURI Update Discovery Error] ' . $e->getMessage());
    auri_json_response(['status' => 'error', 'message' => 'Unable to update discovery settings.'], 500);
}
