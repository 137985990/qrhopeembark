<?php
declare(strict_types=1);

$root = getenv('QR_REDIRECT_ROOT') ?: dirname(__DIR__);

function fail_react_admin_shell_nav(string $message): void
{
    fwrite(STDERR, $message . "\n");
    exit(1);
}

function assert_react_admin_shell_nav_contains(string $needle, string $haystack, string $message): void
{
    if (strpos($haystack, $needle) === false) {
        fail_react_admin_shell_nav($message . "\nMissing: " . $needle);
    }
}

function assert_react_admin_shell_nav_not_contains(string $needle, string $haystack, string $message): void
{
    if (strpos($haystack, $needle) !== false) {
        fail_react_admin_shell_nav($message . "\nUnexpected: " . $needle);
    }
}

$app = (string)file_get_contents($root . '/admin-react/src/App.tsx');
$styles = (string)file_get_contents($root . '/admin-react/src/styles.css');
$bootstrap = (string)file_get_contents($root . '/bootstrap.php');
$adminContext = (string)file_get_contents($root . '/api/admin/context.php');
$mailCampaignsPage = (string)file_get_contents($root . '/admin-react/src/features/mailCampaigns/MailCampaignsPage.tsx');

foreach ([
    'activeModule',
    'moduleHashByKey',
    'hashToModuleKey',
    'Sider',
    'Menu',
    'adminMenuItems',
    'selectedKeys',
    'react-admin-workbench',
    'react-admin-module-menu',
    'react-admin-brand',
    'HD学术',
    '招生后台',
    'react-admin-mobile-module',
    'window.location.hash',
    'hashchange',
] as $needle) {
    assert_react_admin_shell_nav_contains($needle, $app, 'React admin shell should include module navigation behavior: ' . $needle);
}

foreach ([
    'report',
    'counselors',
    'channels',
    'forms',
    'postSubmit',
    'mailCampaigns',
    'submissions',
    'changePassword',
] as $key) {
    assert_react_admin_shell_nav_contains("key: '" . $key . "'", $app, 'AntD admin menu should include module key: ' . $key);
}

foreach ([
    "key: 'changePassword'",
    "changePassword: <LockOutlined />",
    "changePassword: 'change-password'",
    "'changePassword'",
    'changePassword: <ChangePasswordPage context={context as AdminContext} />',
] as $needle) {
    assert_react_admin_shell_nav_contains($needle, $app, 'React admin shell should include change password as an integrated module: ' . $needle);
}

assert_react_admin_shell_nav_not_contains(
    'window.location.href = `${context?.basePath ?? \'/qr-redirect\'}/change-password.php`',
    $app,
    'Main React admin sidebar should switch to the change password module instead of leaving the admin shell.'
);

assert_react_admin_shell_nav_not_contains(
    '<button',
    $app,
    'Main React admin sidebar should use AntD Menu items instead of custom button elements.'
);

assert_react_admin_shell_nav_contains(
    'onClick={({ key }) => selectModule(String(key))}',
    $app,
    'AntD Menu should switch modules through React state/hash without full page navigation.'
);

assert_react_admin_shell_nav_not_contains(
    'id="mail-campaigns"',
    $mailCampaignsPage,
    'Mail module root should not reuse the route hash as a DOM id, because browser anchor scrolling shifts the sticky sidebar.'
);

foreach ([
    '.react-admin-workbench',
    '.react-admin-module-menu',
    '.react-admin-brand',
    '.react-admin-brand-mark',
    '.react-admin-brand-text',
    '.react-admin-module-main',
    '.react-admin-mobile-module',
    '@media (max-width: 720px)',
] as $needle) {
    assert_react_admin_shell_nav_contains($needle, $styles, 'React admin shell should include responsive navigation style: ' . $needle);
}

assert_react_admin_shell_nav_contains(
    'top: 0;',
    $styles,
    'Sticky admin sidebar should align to the top consistently across short and long modules.'
);

assert_react_admin_shell_nav_not_contains(
    ".react-admin-module-menu {\n  position: sticky;\n  top: 16px;",
    $styles,
    'Sticky admin sidebar should not use a positive top offset, because long modules shift the sidebar down while short modules do not.'
);

assert_react_admin_shell_nav_contains("qr_admin_react_path() . '#mail-campaigns'", $bootstrap, 'Sidebar mail campaign entry should deep-link to React mail campaign module.');
assert_react_admin_shell_nav_contains("qr_admin_react_path() . '#change-password'", $adminContext, 'Admin account links should deep-link to the integrated change password module.');

echo "react admin shell navigation tests passed\n";
