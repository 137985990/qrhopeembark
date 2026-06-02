<?php
declare(strict_types=1);

$root = getenv('QR_REDIRECT_ROOT') ?: dirname(__DIR__);
$app = (string)file_get_contents($root . '/admin-react/src/App.tsx');

function fail_react_admin_no_overview(string $message): void
{
    fwrite(STDERR, $message . "\n");
    exit(1);
}

foreach ([
    'react-admin-hero',
    'react-admin-summary',
    'react-admin-userbar',
    'react-admin-card',
    'React + Ant Design',
    'React 后台</Title>',
    '个模块已上线',
    'PHP 继续负责登录、权限、数据库、上传和发信。',
    '打开现有页面',
] as $needle) {
    if (strpos($app, $needle) !== false) {
        fail_react_admin_no_overview('React admin should not render the old overview/cards block.' . "\nUnexpected: " . $needle);
    }
}

foreach (['react-admin-workbench', 'react-admin-module-menu', 'react-admin-module-main', 'react-admin-mobile-module'] as $needle) {
    if (strpos($app, $needle) === false) {
        fail_react_admin_no_overview('React admin should keep the functional module workspace.' . "\nMissing: " . $needle);
    }
}

echo "react admin no overview tests passed\n";
