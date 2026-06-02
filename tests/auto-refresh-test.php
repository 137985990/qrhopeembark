<?php
declare(strict_types=1);

$root = getenv('QR_REDIRECT_ROOT') ?: dirname(__DIR__);

function fail_auto_refresh(string $message): void
{
    fwrite(STDERR, $message . "\n");
    exit(1);
}

function assert_auto_refresh_contains(string $needle, string $haystack, string $message): void
{
    if (strpos($haystack, $needle) === false) {
        fail_auto_refresh($message . "\nMissing: " . $needle);
    }
}

$bootstrap = (string)file_get_contents($root . '/bootstrap.php');
$js = (string)file_get_contents($root . '/admin/assets/admin.js');
$endpoint = (string)@file_get_contents($root . '/refresh-version.php');

assert_auto_refresh_contains('function qr_refresh_version()', $bootstrap, 'Bootstrap should expose a shared refresh version.');
assert_auto_refresh_contains('function qr_touch_refresh_version()', $bootstrap, 'Bootstrap should expose a refresh touch helper for writes.');
assert_auto_refresh_contains('function qr_auto_refresh_body_attrs()', $bootstrap, 'Bootstrap should expose body attributes for auto refresh.');
assert_auto_refresh_contains('data-refresh-version', $bootstrap, 'Auto refresh body helper should emit the current version.');
assert_auto_refresh_contains('refresh-version.php', $bootstrap, 'Auto refresh body helper should point at the version endpoint.');
assert_auto_refresh_contains("admin/assets/react-admin/.vite/manifest.json", $bootstrap, 'Shared refresh version should include the React build manifest.');
assert_auto_refresh_contains("admin.js?v=", $bootstrap, 'Shared admin script tag should include a cache-busting version.');
assert_auto_refresh_contains("?v=' . \$reactScriptVersion", $bootstrap, 'React script asset tag should include a cache-busting version.');
assert_auto_refresh_contains("?v=' . \$reactStyleVersion", $bootstrap, 'React style asset tag should include a cache-busting version.');

assert_auto_refresh_contains('qr_refresh_version()', $endpoint, 'Refresh endpoint should return the shared version.');
assert_auto_refresh_contains('application/json', $endpoint, 'Refresh endpoint should return JSON.');
assert_auto_refresh_contains('no-store', $endpoint, 'Refresh endpoint should avoid cached version checks.');

assert_auto_refresh_contains('data-refresh-version', $js, 'Admin JS should read the current page version.');
assert_auto_refresh_contains('fetch(refreshUrl', $js, 'Admin JS should poll the refresh endpoint.');
assert_auto_refresh_contains('window.location.reload()', $js, 'Admin JS should reload when the version changes.');
assert_auto_refresh_contains('data-refresh-dirty', $js, 'Admin JS should delay reloads while a form has unsaved input.');

foreach ([
    'index.php',
    'r.php',
    'success.php',
    'dashboard.php',
    'report.php',
    'change-password.php',
    'admin/react-admin.php',
] as $page) {
    $source = (string)file_get_contents($root . '/' . $page);
    assert_auto_refresh_contains('qr_auto_refresh_body_attrs()', $source, $page . ' should enable auto refresh metadata.');
    assert_auto_refresh_contains('qr_admin_script_tag()', $source, $page . ' should include the shared auto refresh script.');
}

foreach ([
    'admin/index.php',
    'admin/channels.php',
    'admin/form-preview.php',
    'admin/form-settings.php',
    'admin/post-submit.php',
    'admin/submissions.php',
] as $page) {
    $source = (string)file_get_contents($root . '/' . $page);
    assert_auto_refresh_contains('qr_redirect(qr_admin_react_path()', $source, $page . ' should redirect to the React admin host.');
}

echo "auto refresh tests passed\n";
