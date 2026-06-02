<?php
declare(strict_types=1);

$root = getenv('QR_REDIRECT_ROOT') ?: dirname(__DIR__);
require $root . '/bootstrap.php';

function fail_test(string $message): void
{
    fwrite(STDERR, $message . "\n");
    exit(1);
}

function assert_contains_text(string $needle, string $haystack, string $message): void
{
    if (strpos($haystack, $needle) === false) {
        fail_test($message . "\nMissing: " . $needle);
    }
}

function assert_not_contains_text(string $needle, string $haystack, string $message): void
{
    if (strpos($haystack, $needle) !== false) {
        fail_test($message . "\nUnexpected: " . $needle);
    }
}

$cssPath = $root . '/admin/assets/admin.css';
$css = is_file($cssPath) ? (string)file_get_contents($cssPath) : '';
foreach (['backdrop-filter', '.public-shell', '.glass-card'] as $marker) {
    assert_contains_text($marker, $css, 'Shared CSS should include ' . $marker . '.');
}

$reactCss = (string)file_get_contents($root . '/admin-react/src/styles.css');
foreach (['.react-admin-workbench', '.react-admin-module-menu', '.react-admin-mobile-module', '.react-admin-section'] as $marker) {
    assert_contains_text($marker, $reactCss, 'React CSS should include ' . $marker . '.');
}

$reactApp = (string)file_get_contents($root . '/admin-react/src/App.tsx');
foreach (['报名记录', '报名表设置', '提交后内容', '退出登录', 'selectedKeys', 'adminMenuItems'] as $marker) {
    assert_contains_text($marker, $reactApp, 'React shell should include navigation marker: ' . $marker);
}
assert_not_contains_text('导出报名表', $reactApp, 'React sidebar should not include export.');

$reactHostPages = [
    'index.php' => "qr_react_mount_html('login')",
    'dashboard.php' => "qr_react_mount_html('counselor-dashboard')",
    'report.php' => "qr_react_mount_html('report')",
    'change-password.php' => "qr_react_mount_html('change-password')",
    'success.php' => "qr_react_mount_html('success')",
    'admin/react-admin.php' => "qr_react_mount_html('admin')",
];

foreach ($reactHostPages as $page => $mountMarker) {
    $source = (string)file_get_contents($root . '/' . $page);
    assert_contains_text($mountMarker, $source, $page . ' should mount the React app.');
    assert_contains_text('qr_react_asset_tags()', $source, $page . ' should load React assets.');
    assert_not_contains_text('qr_app_shell_start(', $source, $page . ' should not keep the PHP app shell after React migration.');
}

$publicExpectations = [
    'r.php' => ["qr_react_mount_html('intake')"],
];

foreach ($publicExpectations as $page => $markers) {
    $source = (string)file_get_contents($root . '/' . $page);
    foreach ($markers as $marker) {
        assert_contains_text($marker, $source, $page . ' should include ' . $marker . '.');
    }
}

$bootstrapSource = (string)file_get_contents($root . '/bootstrap.php');
assert_contains_text('qr_meeting_info_email_html', $bootstrapSource, 'Meeting info should remain available for backend email rendering.');
foreach (['function qr_app_shell_start', 'function qr_app_sidebar_html', 'function qr_app_page_header'] as $legacyFunction) {
    assert_not_contains_text($legacyFunction, $bootstrapSource, 'Bootstrap should not keep legacy PHP UI helper: ' . $legacyFunction);
}

foreach ([
    'admin/index.php',
    'admin/submissions.php',
    'admin/form-settings.php',
    'admin/post-submit.php',
] as $page) {
    $source = (string)file_get_contents($root . '/' . $page);
    assert_contains_text('qr_redirect(qr_admin_react_path()', $source, $page . ' should redirect to React admin.');
    assert_not_contains_text('qr_app_shell_start(', $source, $page . ' should not keep the PHP app shell.');
}

echo "glass layout tests passed\n";
