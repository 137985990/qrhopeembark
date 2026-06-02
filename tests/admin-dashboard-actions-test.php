<?php
declare(strict_types=1);

$root = getenv('QR_REDIRECT_ROOT') ?: dirname(__DIR__);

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

$adminHost = (string)file_get_contents($root . '/admin/react-admin.php');
$app = (string)file_get_contents($root . '/admin-react/src/App.tsx');
$legacyIndex = (string)file_get_contents($root . '/admin/index.php');

assert_contains_text("qr_react_mount_html('admin')", $adminHost, 'Admin dashboard should render through the React host.');
assert_contains_text('moduleOrder', $app, 'React app should own admin module ordering.');
assert_contains_text('counselors', $app, 'React app should include counselor management module.');
assert_not_contains_text("['label' => '导出报名表'", $legacyIndex, 'Legacy admin redirect should not show export shortcut.');
assert_not_contains_text('<a class=', $legacyIndex, 'Legacy admin redirect should not render top-right action links.');

echo "admin dashboard actions tests passed\n";
