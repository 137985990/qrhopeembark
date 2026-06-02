<?php
declare(strict_types=1);

$root = getenv('QR_REDIRECT_ROOT') ?: dirname(__DIR__);

function fail_react_admin_foundation(string $message): void
{
    fwrite(STDERR, $message . "\n");
    exit(1);
}

function assert_react_admin_file_exists(string $path, string $message): void
{
    if (!is_file($path)) {
        fail_react_admin_foundation($message . "\nMissing file: " . $path);
    }
}

function assert_react_admin_contains(string $needle, string $haystack, string $message): void
{
    if (strpos($haystack, $needle) === false) {
        fail_react_admin_foundation($message . "\nMissing: " . $needle);
    }
}

function assert_react_admin_not_contains(string $needle, string $haystack, string $message): void
{
    if (strpos($haystack, $needle) !== false) {
        fail_react_admin_foundation($message . "\nUnexpected: " . $needle);
    }
}

$bootstrapPath = $root . '/bootstrap.php';
$hostPath = $root . '/admin/react-admin.php';
$apiBootstrapPath = $root . '/api/admin/_bootstrap.php';
$contextApiPath = $root . '/api/admin/context.php';
$packagePath = $root . '/admin-react/package.json';
$vitePath = $root . '/admin-react/vite.config.ts';
$appPath = $root . '/admin-react/src/App.tsx';
$apiPath = $root . '/admin-react/src/api.ts';

assert_react_admin_file_exists($bootstrapPath, 'Bootstrap should exist.');
$bootstrap = (string)file_get_contents($bootstrapPath);
assert_react_admin_contains('function qr_admin_react_path()', $bootstrap, 'Bootstrap should expose React admin path.');
assert_react_admin_contains('React 后台', $bootstrap, 'Sidebar should include the React admin entry.');

assert_react_admin_file_exists($hostPath, 'React admin host page should exist.');
$host = (string)file_get_contents($hostPath);
assert_react_admin_contains('qr_require_admin()', $host, 'React admin host must require admin permission.');
assert_react_admin_contains("qr_react_mount_html('admin')", $host, 'React admin host should provide a root mount element through the shared helper.');
assert_react_admin_contains('qr_react_asset_tags()', $host, 'React admin host should load built React assets through the shared helper.');

assert_react_admin_file_exists($apiBootstrapPath, 'Admin API bootstrap should exist.');
$apiBootstrap = (string)file_get_contents($apiBootstrapPath);
assert_react_admin_contains('qr_require_admin()', $apiBootstrap, 'Admin API bootstrap must require admin permission.');
assert_react_admin_contains('function qr_api_json_response', $apiBootstrap, 'Admin API bootstrap should provide JSON response helper.');
assert_react_admin_contains('function qr_api_require_csrf', $apiBootstrap, 'Admin API bootstrap should provide CSRF guard for writes.');

assert_react_admin_file_exists($contextApiPath, 'Admin context API should exist.');
$contextApi = (string)file_get_contents($contextApiPath);
assert_react_admin_contains('qr_api_json_response', $contextApi, 'Context API should return JSON through the shared helper.');
assert_react_admin_contains('qr_csrf_token()', $contextApi, 'Context API should expose CSRF token for React write requests.');
assert_react_admin_not_contains('smtp_password', $contextApi, 'Context API must not expose SMTP password.');

assert_react_admin_file_exists($packagePath, 'React package file should exist.');
$package = (string)file_get_contents($packagePath);
assert_react_admin_contains('"antd"', $package, 'React package should include Ant Design.');
assert_react_admin_contains('"@vitejs/plugin-react"', $package, 'React package should include Vite React plugin.');

assert_react_admin_file_exists($vitePath, 'Vite config should exist.');
$vite = (string)file_get_contents($vitePath);
assert_react_admin_contains('../admin/assets/react-admin', $vite, 'Vite should output built assets to admin assets.');

assert_react_admin_file_exists($appPath, 'React app should exist.');
$app = (string)file_get_contents($appPath);
foreach (['报名记录', '报表统计', '顾问管理', '通道管理', '报名表设置', '提交后内容', '邮件'] as $moduleName) {
    assert_react_admin_contains($moduleName, $app, 'React app should list planned module: ' . $moduleName);
}

assert_react_admin_file_exists($apiPath, 'React API helper should exist.');
$api = (string)file_get_contents($apiPath);
assert_react_admin_contains('/qr-redirect/api/admin/context.php', $api, 'React API helper should fetch admin context.');

$manifestPath = $root . '/admin/assets/react-admin/.vite/manifest.json';
if (is_file($manifestPath)) {
    $manifest = json_decode((string)file_get_contents($manifestPath), true);
    if (!is_array($manifest) || !isset($manifest['src/main.tsx']['file'])) {
        fail_react_admin_foundation('React build manifest should include src/main.tsx file entry.');
    }
}

echo "react admin foundation tests passed\n";
