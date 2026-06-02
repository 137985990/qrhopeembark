<?php
declare(strict_types=1);

$root = getenv('QR_REDIRECT_ROOT') ?: dirname(__DIR__);

function fail_react_password_dashboard(string $message): void
{
    fwrite(STDERR, $message . "\n");
    exit(1);
}

function assert_react_password_dashboard_file_exists(string $path, string $message): void
{
    if (!is_file($path)) {
        fail_react_password_dashboard($message . "\nMissing file: " . $path);
    }
}

function assert_react_password_dashboard_contains(string $needle, string $haystack, string $message): void
{
    if (strpos($haystack, $needle) === false) {
        fail_react_password_dashboard($message . "\nMissing: " . $needle);
    }
}

function assert_react_password_dashboard_not_contains(string $needle, string $haystack, string $message): void
{
    if (strpos($haystack, $needle) !== false) {
        fail_react_password_dashboard($message . "\nUnexpected: " . $needle);
    }
}

$app = (string)file_get_contents($root . '/admin-react/src/App.tsx');
$api = (string)file_get_contents($root . '/admin-react/src/api.ts');
$bootstrap = (string)file_get_contents($root . '/bootstrap.php');
$changePassword = (string)file_get_contents($root . '/change-password.php');
$dashboard = (string)file_get_contents($root . '/dashboard.php');
$changePasswordComponent = is_file($root . '/admin-react/src/features/account/ChangePasswordPage.tsx') ? (string)file_get_contents($root . '/admin-react/src/features/account/ChangePasswordPage.tsx') : '';
$counselorDashboardComponent = is_file($root . '/admin-react/src/features/counselorDashboard/CounselorDashboardPage.tsx') ? (string)file_get_contents($root . '/admin-react/src/features/counselorDashboard/CounselorDashboardPage.tsx') : '';

foreach ([
    'function qr_react_asset_tags',
    'function qr_react_mount_html',
    'data-react-mode',
] as $needle) {
    assert_react_password_dashboard_contains($needle, $bootstrap, 'Bootstrap should expose reusable React host helpers: ' . $needle);
}

foreach ([
    "qr_is_admin() && !qr_user_must_change_password()",
    "qr_redirect(qr_admin_react_path() . '#change-password')",
    "qr_react_mount_html('change-password')",
    'qr_react_asset_tags()',
] as $needle) {
    assert_react_password_dashboard_contains($needle, $changePassword, 'Change password page should be hosted by React: ' . $needle);
}
foreach (['$_POST', 'password_hash(', 'UPDATE users SET password_hash'] as $legacyNeedle) {
    assert_react_password_dashboard_not_contains($legacyNeedle, $changePassword, 'Change password host should not keep password mutation logic.');
}

foreach ([
    "qr_react_mount_html('counselor-dashboard')",
    'qr_react_asset_tags()',
] as $needle) {
    assert_react_password_dashboard_contains($needle, $dashboard, 'Counselor dashboard page should be hosted by React: ' . $needle);
}
foreach (['lead_submissions', 'unique_counts', 'scans_raw', 'prepare($sql)'] as $legacyNeedle) {
    assert_react_password_dashboard_not_contains($legacyNeedle, $dashboard, 'Counselor dashboard host should not keep dashboard query logic.');
}

foreach ([
    '/qr-redirect/api/admin/change-password.php',
    '/qr-redirect/api/account/context.php',
    '/qr-redirect/api/counselor/dashboard.php',
    'changePassword',
    'fetchAccountContext',
    'fetchCounselorDashboard',
    'CounselorDashboardResponse',
] as $needle) {
    assert_react_password_dashboard_contains($needle, $api, 'React API helper should include: ' . $needle);
}

foreach ([
    'ChangePasswordPage',
    'CounselorDashboardPage',
    'dataset.reactMode',
] as $needle) {
    assert_react_password_dashboard_contains($needle, $app, 'React app should route hosted pages: ' . $needle);
}

assert_react_password_dashboard_contains('修改密码', $changePasswordComponent, 'React change password component should render the page title.');
assert_react_password_dashboard_contains('顾问工作台', $counselorDashboardComponent, 'React counselor dashboard component should render the page title.');

foreach ([
    'admin-react/src/features/account/ChangePasswordPage.tsx',
    'admin-react/src/features/counselorDashboard/CounselorDashboardPage.tsx',
    'api/admin/change-password.php',
    'api/account/context.php',
    'api/counselor/dashboard.php',
] as $relativePath) {
    assert_react_password_dashboard_file_exists($root . '/' . $relativePath, 'Expected new React/API file.');
}

$accountContext = (string)file_get_contents($root . '/api/account/context.php');
assert_react_password_dashboard_contains(
    "qr_is_admin() ? qr_admin_react_path() . '#change-password' : qr_change_password_path()",
    $accountContext,
    'Account context should route admin password changes into the integrated React admin module while preserving counselor forced-password flow.'
);

echo "react password and counselor dashboard tests passed\n";
