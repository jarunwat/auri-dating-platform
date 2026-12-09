<?php
/**
 * POST /api/upgrade_premium.php
 * Prototype endpoint simulating a Premium subscription upgrade (is_premium = 1).
 * Production deployments should verify payment gateway webhooks (e.g., Stripe/Omise)
 * before activating subscription flags.
 */

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/config/db.php';
require_once dirname(__DIR__, 2) . '/config/helpers.php';

auri_require_method('POST');
auri_require_csrf();
$myId = auri_require_auth($conn);

try {
    $stmt = $conn->prepare('UPDATE users SET is_premium = 1 WHERE id = ?');
    $stmt->execute([$myId]);

    auri_json_response([
        'status'  => 'success',
        'message' => 'Upgrade successful! You are now a Premium member.',
    ]);
} catch (Exception $e) {
    error_log('[AURI Upgrade Premium Error] ' . $e->getMessage());
    auri_json_response(['status' => 'error', 'message' => 'Unable to complete upgrade.'], 500);
}
