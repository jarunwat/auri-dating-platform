<?php
/**
 * AURI Trust & Safety Control Center (Admin Moderation Dashboard).
 * Protected by environment-backed credentials, CSRF tokens, and PRG flash redirects.
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/config/db.php';
require_once dirname(__DIR__) . '/config/helpers.php';

auri_start_session(AURI_ADMIN_SESSION_NAME);
auri_send_security_headers();

$adminUser = (string) auri_env('ADMIN_USERNAME', 'admin');
$adminPassHash = (string) auri_env('ADMIN_PASSWORD_HASH', '');
$adminDemoPass = (string) auri_env('ADMIN_DEMO_PASSWORD', '');
$appEnv = strtolower((string) auri_env('APP_ENV', 'local'));

$isConfigured = ($adminPassHash !== '') || ($appEnv === 'local' && $adminDemoPass !== '');

function auri_verify_admin_credentials(
    string $inputUser,
    string $inputPass,
    string $expectedUser,
    string $passHash,
    string $demoPass,
    string $appEnv
): bool {
    if (!hash_equals($expectedUser, $inputUser)) {
        return false;
    }
    if ($passHash !== '') {
        return password_verify($inputPass, $passHash);
    }
    if ($appEnv === 'local' && $demoPass !== '') {
        return hash_equals($demoPass, $inputPass);
    }
    return false;
}

$loginError = '';

// Handle POST actions (Login, Logout, Ban, Unban)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $submittedToken = isset($_POST['csrf_token']) ? (string) $_POST['csrf_token'] : null;
    if (!auri_verify_csrf_token($submittedToken, AURI_ADMIN_SESSION_NAME)) {
        $_SESSION['admin_flash'] = [
            'type'    => 'error',
            'message' => 'Invalid security token. Please retry your request.',
        ];
        header('Location: admin.php');
        exit;
    }

    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'admin_login') {
        $now = time();
        $failedAttempts = array_values(array_filter(
            (array) ($_SESSION['admin_login_failures'] ?? []),
            static function ($ts) use ($now): bool {
                return is_int($ts) && ($now - $ts) < 900;
            }
        ));
        $_SESSION['admin_login_failures'] = $failedAttempts;

        $inputUser = trim((string) ($_POST['username'] ?? ''));
        $inputPass = (string) ($_POST['password'] ?? '');

        if (count($failedAttempts) >= 5) {
            $loginError = 'Too many failed sign-in attempts. Please wait 15 minutes before trying again.';
        } elseif (!$isConfigured) {
            $loginError = 'Admin credentials are not configured in .env. Set ADMIN_PASSWORD_HASH (or ADMIN_DEMO_PASSWORD in local mode).';
        } elseif (auri_verify_admin_credentials($inputUser, $inputPass, $adminUser, $adminPassHash, $adminDemoPass, $appEnv)) {
            unset($_SESSION['admin_login_failures']);
            session_regenerate_id(true);
            $_SESSION['is_admin'] = true;
            $_SESSION['admin_username'] = $adminUser;
            $_SESSION['admin_flash'] = [
                'type'    => 'success',
                'message' => 'Signed in to Trust & Safety Control Center.',
            ];
            header('Location: admin.php');
            exit;
        } else {
            $failedAttempts[] = $now;
            $_SESSION['admin_login_failures'] = $failedAttempts;
            $loginError = 'Invalid admin username or password.';
        }
    } elseif ($action === 'admin_logout') {
        $_SESSION = [];
        session_regenerate_id(true);
        header('Location: admin.php');
        exit;
    } elseif (!empty($_SESSION['is_admin'])) {
        if ($action === 'ban_user' && isset($_POST['ban_user_id'])) {
            $banId = filter_var($_POST['ban_user_id'], FILTER_VALIDATE_INT);
            if ($banId !== false && $banId > 0) {
                try {
                    $conn->beginTransaction();
                    $conn->prepare('UPDATE users SET is_banned = 1 WHERE id = ?')->execute([$banId]);
                    $conn->prepare('UPDATE reports SET is_resolved = 1 WHERE reported_user_id = ?')->execute([$banId]);
                    $conn->commit();
                    $_SESSION['admin_flash'] = [
                        'type'    => 'success',
                        'message' => "User ID #{$banId} has been suspended and all open reports resolved.",
                    ];
                } catch (Exception $e) {
                    if ($conn->inTransaction()) {
                        $conn->rollBack();
                    }
                    error_log('[AURI Admin Ban Error] ' . $e->getMessage());
                    $_SESSION['admin_flash'] = [
                        'type'    => 'error',
                        'message' => 'Failed to suspend user due to a database error.',
                    ];
                }
            }
            header('Location: admin.php');
            exit;
        }

        if ($action === 'unban_user' && isset($_POST['unban_user_id'])) {
            $unbanId = filter_var($_POST['unban_user_id'], FILTER_VALIDATE_INT);
            if ($unbanId !== false && $unbanId > 0) {
                try {
                    $conn->prepare('UPDATE users SET is_banned = 0 WHERE id = ?')->execute([$unbanId]);
                    $_SESSION['admin_flash'] = [
                        'type'    => 'success',
                        'message' => "User ID #{$unbanId} has been reinstated and can access the platform again.",
                    ];
                } catch (Exception $e) {
                    error_log('[AURI Admin Unban Error] ' . $e->getMessage());
                    $_SESSION['admin_flash'] = [
                        'type'    => 'error',
                        'message' => 'Failed to reinstate user due to a database error.',
                    ];
                }
            }
            header('Location: admin.php');
            exit;
        }
    }
}

$isAuthenticated = !empty($_SESSION['is_admin']);
$csrf = auri_csrf_token(AURI_ADMIN_SESSION_NAME);
$flash = $_SESSION['admin_flash'] ?? null;
unset($_SESSION['admin_flash']);

$reports = [];
$bannedUsers = [];

if ($isAuthenticated) {
    $stmtReports = $conn->prepare('
        SELECT r.id AS report_id, r.reason, r.details, r.created_at,
               u1.display_name AS reporter_name,
               u2.id AS reported_id, u2.display_name AS reported_name, u2.is_banned
        FROM reports r
        JOIN users u1 ON r.reporter_id = u1.id
        JOIN users u2 ON r.reported_user_id = u2.id
        WHERE r.is_resolved = 0 AND u2.is_banned = 0
        ORDER BY r.created_at DESC
    ');
    $stmtReports->execute();
    $reports = $stmtReports->fetchAll();

    $stmtBanned = $conn->prepare('SELECT id, display_name, first_name FROM users WHERE is_banned = 1 ORDER BY id DESC');
    $stmtBanned->execute();
    $bannedUsers = $stmtBanned->fetchAll();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AURI — Trust &amp; Safety Control Center</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary-pink: #E11D48;
            --primary-purple: #B258F4;
            --gradient-btn: linear-gradient(90deg, #F361A6 0%, #B258F4 100%);
            --text-dark: #1A1A1A;
            --text-gray: #666666;
            --text-light: #999999;
            --bg-body: #F3F4F6;
            --bg-card: #FFFFFF;
        }

        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Inter', sans-serif; }
        body { background: var(--bg-body); color: var(--text-dark); padding: 40px 20px; min-height: 100vh; }
        .container { max-width: 1120px; margin: 0 auto; }

        .header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 32px; gap: 16px; flex-wrap: wrap; }
        .logo-area { display: flex; align-items: center; gap: 16px; }
        .logo-icon { width: 56px; height: 56px; background: var(--gradient-btn); border-radius: 16px; display: flex; justify-content: center; align-items: center; color: white; font-size: 28px; box-shadow: 0 8px 24px rgba(243, 97, 166, 0.3); }
        .header h1 { font-size: 28px; font-weight: 800; color: var(--text-dark); }
        .header p { color: var(--text-gray); font-size: 15px; margin-top: 4px; }
        .header-actions { display: flex; align-items: center; gap: 12px; }
        .admin-badge { background: #1A1A1A; color: white; padding: 8px 16px; border-radius: 20px; font-size: 13px; font-weight: 700; display: flex; align-items: center; gap: 6px; box-shadow: 0 4px 12px rgba(0,0,0,0.1); }
        .btn-logout { background: white; color: var(--text-dark); border: 1.5px solid #E5E7EB; padding: 8px 16px; border-radius: 20px; font-size: 13px; font-weight: 600; cursor: pointer; transition: all 0.2s; }
        .btn-logout:hover { border-color: var(--primary-pink); color: var(--primary-pink); }

        .flash { padding: 14px 20px; border-radius: 14px; margin-bottom: 24px; font-size: 14px; font-weight: 600; }
        .flash-success { background: #ECFDF5; color: #065F46; border: 1px solid #A7F3D0; }
        .flash-error { background: #FEF2F2; color: #991B1B; border: 1px solid #FECACA; }

        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 16px; margin-bottom: 28px; }
        .stat-card { background: var(--bg-card); border-radius: 18px; padding: 20px 24px; box-shadow: 0 6px 20px rgba(0,0,0,0.03); }
        .stat-label { font-size: 12px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; color: var(--text-light); }
        .stat-value { font-size: 32px; font-weight: 800; color: var(--text-dark); margin-top: 6px; }

        .card { background: var(--bg-card); border-radius: 24px; padding: 32px; box-shadow: 0 10px 30px rgba(0,0,0,0.03); margin-bottom: 30px; overflow-x: auto; }
        .card-title { font-size: 20px; font-weight: 700; margin-bottom: 24px; display: flex; align-items: center; gap: 10px; border-bottom: 2px solid #F3F4F6; padding-bottom: 16px; }

        .login-card { max-width: 420px; margin: 60px auto; background: var(--bg-card); border-radius: 24px; padding: 36px 32px; box-shadow: 0 16px 40px rgba(0,0,0,0.06); }
        .login-card h2 { font-size: 22px; font-weight: 800; margin-bottom: 8px; }
        .login-card p.sub { font-size: 14px; color: var(--text-gray); margin-bottom: 24px; }
        .field { margin-bottom: 18px; }
        .field label { display: block; font-size: 13px; font-weight: 600; margin-bottom: 6px; color: var(--text-dark); }
        .field input { width: 100%; padding: 12px 14px; border-radius: 12px; border: 1.5px solid #E5E7EB; font-size: 14px; outline: none; }
        .field input:focus { border-color: var(--primary-purple); }
        .btn-primary { width: 100%; background: var(--gradient-btn); color: white; border: none; padding: 14px; border-radius: 14px; font-size: 15px; font-weight: 700; cursor: pointer; }
        .btn-primary:hover { filter: brightness(1.05); }

        table { width: 100%; border-collapse: collapse; }
        th { text-align: left; padding: 14px 16px; font-size: 12px; color: var(--text-light); font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; border-bottom: 2px solid #F3F4F6; }
        td { padding: 18px 16px; border-bottom: 1px solid #F3F4F6; vertical-align: middle; }
        tr:last-child td { border-bottom: none; }
        tr:hover { background: #FCFAFF; }

        .user-info { display: flex; align-items: center; gap: 14px; }
        .user-avatar { width: 44px; height: 44px; border-radius: 50%; background: #F3F4F6; display: flex; justify-content: center; align-items: center; font-size: 20px; flex-shrink: 0; }
        .avatar-red { background: #FFF0F6; color: var(--primary-pink); }
        .avatar-gray { background: #E5E7EB; color: #6B7280; }
        .user-name { font-weight: 700; font-size: 15px; color: var(--text-dark); }
        .user-id { font-size: 12px; color: var(--text-gray); margin-top: 4px; }
        .reason-badge { display: inline-block; background: #FFF0F6; color: var(--primary-pink); padding: 4px 10px; border-radius: 10px; font-size: 12px; font-weight: 700; margin-bottom: 6px; }
        .reason-details { font-size: 13px; color: var(--text-gray); max-width: 280px; line-height: 1.4; }
        .date-text { font-size: 14px; color: var(--text-gray); font-weight: 500; }

        .btn-ban { background: white; color: #EF4444; border: 1.5px solid #EF4444; padding: 10px 20px; border-radius: 12px; font-size: 14px; font-weight: 700; cursor: pointer; transition: all 0.2s; display: inline-flex; align-items: center; gap: 8px; }
        .btn-ban:hover { background: #EF4444; color: white; transform: translateY(-2px); box-shadow: 0 6px 16px rgba(239, 68, 68, 0.2); }
        .btn-unban { background: white; color: #10B981; border: 1.5px solid #10B981; padding: 10px 20px; border-radius: 12px; font-size: 14px; font-weight: 700; cursor: pointer; transition: all 0.2s; display: inline-flex; align-items: center; gap: 8px; }
        .btn-unban:hover { background: #10B981; color: white; transform: translateY(-2px); box-shadow: 0 6px 16px rgba(16, 185, 129, 0.2); }

        .empty-state { text-align: center; padding: 50px 20px; }
        .empty-icon { width: 80px; height: 80px; background: #FCFAFF; color: var(--primary-purple); border-radius: 50%; display: flex; justify-content: center; align-items: center; font-size: 32px; margin: 0 auto 20px auto; box-shadow: 0 0 0 10px rgba(178, 88, 244, 0.05); }
        .empty-state h3 { font-size: 20px; font-weight: 700; color: var(--text-dark); margin-bottom: 8px; }
        .empty-state p { color: var(--text-gray); font-size: 14px; }
    </style>
</head>
<body>
    <div class="container">
        <?php if (!$isAuthenticated): ?>
            <div class="login-card">
                <div class="logo-area" style="margin-bottom: 24px;">
                    <div class="logo-icon">🤍</div>
                    <div>
                        <h1>AURI</h1>
                        <p>Trust &amp; Safety Control Center</p>
                    </div>
                </div>
                <h2>Admin Sign In</h2>
                <p class="sub">Sign in with your administrator credentials configured in <code>.env</code>.</p>

                <?php if ($loginError !== ''): ?>
                    <div class="flash flash-error"><?= auri_escape_html($loginError) ?></div>
                <?php endif; ?>

                <?php if ($flash): ?>
                    <div class="flash <?= $flash['type'] === 'success' ? 'flash-success' : 'flash-error' ?>">
                        <?= auri_escape_html($flash['message']) ?>
                    </div>
                <?php endif; ?>

                <form method="POST" autocomplete="off">
                    <input type="hidden" name="csrf_token" value="<?= auri_escape_html($csrf) ?>">
                    <input type="hidden" name="action" value="admin_login">
                    <div class="field">
                        <label for="username">Admin Username</label>
                        <input id="username" name="username" type="text" required value="<?= auri_escape_html($_POST['username'] ?? '') ?>">
                    </div>
                    <div class="field">
                        <label for="password">Password</label>
                        <input id="password" name="password" type="password" required>
                    </div>
                    <button type="submit" class="btn-primary">Sign In</button>
                </form>
            </div>
        <?php else: ?>
            <div class="header">
                <div class="logo-area">
                    <div class="logo-icon">🤍</div>
                    <div>
                        <h1>AURI</h1>
                        <p>Trust &amp; Safety Control Center</p>
                    </div>
                </div>
                <div class="header-actions">
                    <div class="admin-badge">
                        <span style="color: #4ADE80;">●</span> <?= auri_escape_html((string) ($_SESSION['admin_username'] ?? 'Admin')) ?>
                    </div>
                    <form method="POST" style="display:inline;">
                        <input type="hidden" name="csrf_token" value="<?= auri_escape_html($csrf) ?>">
                        <input type="hidden" name="action" value="admin_logout">
                        <button type="submit" class="btn-logout">Sign Out</button>
                    </form>
                </div>
            </div>

            <?php if ($flash): ?>
                <div class="flash <?= $flash['type'] === 'success' ? 'flash-success' : 'flash-error' ?>">
                    <?= auri_escape_html($flash['message']) ?>
                </div>
            <?php endif; ?>

            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-label">Pending Reports</div>
                    <div class="stat-value"><?= count($reports) ?></div>
                </div>
                <div class="stat-card">
                    <div class="stat-label">Suspended Accounts</div>
                    <div class="stat-value"><?= count($bannedUsers) ?></div>
                </div>
            </div>

            <div class="card">
                <div class="card-title">⚠️ User Reports &amp; Moderation</div>

                <?php if (empty($reports)): ?>
                    <div class="empty-state">
                        <div class="empty-icon">🎉</div>
                        <h3>All clear!</h3>
                        <p>The community is safe. There are no pending reports to review right now.</p>
                    </div>
                <?php else: ?>
                    <table>
                        <thead>
                            <tr>
                                <th>Reported User</th>
                                <th>Reason &amp; Details</th>
                                <th>Reported By</th>
                                <th>Date &amp; Time</th>
                                <th style="text-align: right;">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($reports as $r): ?>
                            <tr>
                                <td>
                                    <div class="user-info">
                                        <div class="user-avatar avatar-red">🚫</div>
                                        <div>
                                            <div class="user-name"><?= auri_escape_html($r['reported_name']) ?></div>
                                            <div class="user-id">User ID: <?= (int) $r['reported_id'] ?></div>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <div class="reason-badge"><?= auri_escape_html($r['reason'] ?? 'Not specified') ?></div>
                                    <?php if (!empty($r['details'])): ?>
                                        <div class="reason-details"><?= auri_escape_html($r['details']) ?></div>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="user-info">
                                        <div class="user-avatar">👤</div>
                                        <div class="user-name" style="font-weight: 500;"><?= auri_escape_html($r['reporter_name']) ?></div>
                                    </div>
                                </td>
                                <td>
                                    <div class="date-text"><?= date('M d, Y', strtotime((string) $r['created_at'])) ?></div>
                                    <div style="font-size: 11px; color: var(--text-light); margin-top: 4px;"><?= date('H:i', strtotime((string) $r['created_at'])) ?></div>
                                </td>
                                <td style="text-align: right;">
                                    <form method="POST" onsubmit="return confirm('Are you sure you want to suspend this user?');">
                                        <input type="hidden" name="csrf_token" value="<?= auri_escape_html($csrf) ?>">
                                        <input type="hidden" name="action" value="ban_user">
                                        <input type="hidden" name="ban_user_id" value="<?= (int) $r['reported_id'] ?>">
                                        <button type="submit" class="btn-ban"><span>🔨</span> Ban User</button>
                                    </form>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>

            <div class="card">
                <div class="card-title">🔒 Suspended Users</div>

                <?php if (empty($bannedUsers)): ?>
                    <div class="empty-state" style="padding: 30px;">
                        <p style="color: var(--text-light);">No users are currently suspended.</p>
                    </div>
                <?php else: ?>
                    <table>
                        <thead>
                            <tr>
                                <th>Suspended User</th>
                                <th style="text-align: right;">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($bannedUsers as $bu): ?>
                            <tr>
                                <td>
                                    <div class="user-info">
                                        <div class="user-avatar avatar-gray">👻</div>
                                        <div>
                                            <div class="user-name" style="color: #6B7280;"><del><?= auri_escape_html($bu['display_name'] ?: $bu['first_name']) ?></del></div>
                                            <div class="user-id">User ID: <?= (int) $bu['id'] ?></div>
                                        </div>
                                    </div>
                                </td>
                                <td style="text-align: right;">
                                    <form method="POST" onsubmit="return confirm('Reinstate this user and restore platform access?');">
                                        <input type="hidden" name="csrf_token" value="<?= auri_escape_html($csrf) ?>">
                                        <input type="hidden" name="action" value="unban_user">
                                        <input type="hidden" name="unban_user_id" value="<?= (int) $bu['id'] ?>">
                                        <button type="submit" class="btn-unban"><span>✨</span> Unban User</button>
                                    </form>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>
