<?php
declare(strict_types=1);

$root = getenv('QR_REDIRECT_ROOT') ?: dirname(__DIR__);
$host = (string)file_get_contents($root . '/admin/react-admin.php');
$bootstrap = (string)file_get_contents($root . '/bootstrap.php');

function fail_react_admin_shell_compact(string $message): void
{
    fwrite(STDERR, $message . "\n");
    exit(1);
}

foreach (['后台升级', '这里是新的 React + Ant Design 后台入口', "qr_app_shell_start('react-admin', 'React 后台'"] as $needle) {
    if (strpos($host, $needle) !== false) {
        fail_react_admin_shell_compact('React admin host should not render the removed overview header copy.' . "\nUnexpected: " . $needle);
    }
}

foreach (["qr_react_mount_html('admin')", 'qr_react_asset_tags()'] as $needle) {
    if (strpos($host, $needle) === false) {
        fail_react_admin_shell_compact('React admin host should be a minimal React page.' . "\nMissing: " . $needle);
    }
}

foreach (['qr_app_shell_start(', 'qr_app_shell_end()'] as $needle) {
    if (strpos($host, $needle) !== false) {
        fail_react_admin_shell_compact('React admin host should not keep the PHP app shell.' . "\nUnexpected: " . $needle);
    }
}

echo "react admin shell compact tests passed\n";
