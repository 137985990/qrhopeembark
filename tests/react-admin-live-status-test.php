<?php
declare(strict_types=1);

$root = getenv('QR_REDIRECT_ROOT') ?: dirname(__DIR__);
$contextApi = (string)file_get_contents($root . '/api/admin/context.php');

function fail_react_admin_live_status(string $message): void
{
    fwrite(STDERR, $message . "\n");
    exit(1);
}

foreach (['已上线', '可用'] as $needle) {
    if (strpos($contextApi, $needle) === false) {
        fail_react_admin_live_status('React admin status should show live modules.' . "\nMissing: " . $needle);
    }
}

foreach (['已规划', '第一期', '第二期', '第三期', '迁移计划', '后台基础壳'] as $needle) {
    if (strpos($contextApi, $needle) !== false) {
        fail_react_admin_live_status('React admin status should not show old planning copy.' . "\nUnexpected: " . $needle);
    }
}

echo "react admin live status tests passed\n";
