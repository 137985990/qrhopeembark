<?php
declare(strict_types=1);

require __DIR__ . '/../../bootstrap.php';

qr_require_login();

http_response_code(200);
header('Content-Type: application/json; charset=utf-8');
echo json_encode([
    'role' => qr_current_role(),
    'displayName' => qr_current_display_name(),
    'csrfToken' => qr_csrf_token(),
    'basePath' => qr_base_path(),
    'adminPath' => qr_admin_path(),
    'paths' => [
        'dashboard' => qr_dashboard_path(),
        'adminDashboard' => qr_admin_react_path() . '#report',
        'report' => qr_report_path(),
        'changePassword' => qr_is_admin() ? qr_admin_react_path() . '#change-password' : qr_change_password_path(),
    ],
    'features' => [],
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
