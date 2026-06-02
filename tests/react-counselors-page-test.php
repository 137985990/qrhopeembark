<?php
declare(strict_types=1);

$root = getenv('QR_REDIRECT_ROOT') ?: dirname(__DIR__);

function fail_react_counselors(string $message): void
{
    fwrite(STDERR, $message . "\n");
    exit(1);
}

function assert_react_counselors_file_exists(string $path, string $message): void
{
    if (!is_file($path)) {
        fail_react_counselors($message . "\nMissing file: " . $path);
    }
}

function assert_react_counselors_contains(string $needle, string $haystack, string $message): void
{
    if (strpos($haystack, $needle) === false) {
        fail_react_counselors($message . "\nMissing: " . $needle);
    }
}

function assert_react_counselors_not_contains(string $needle, string $haystack, string $message): void
{
    if (strpos($haystack, $needle) !== false) {
        fail_react_counselors($message . "\nUnexpected: " . $needle);
    }
}

$listApiPath = $root . '/api/admin/counselors.php';
$actionApiPath = $root . '/api/admin/counselor-action.php';
$apiHelperPath = $root . '/admin-react/src/api.ts';
$appPath = $root . '/admin-react/src/App.tsx';
$pagePath = $root . '/admin-react/src/features/counselors/CounselorsPage.tsx';
$stylesPath = $root . '/admin-react/src/styles.css';

assert_react_counselors_file_exists($listApiPath, 'React counselors list API should exist.');
$listApi = (string)file_get_contents($listApiPath);
assert_react_counselors_contains("require __DIR__ . '/_bootstrap.php'", $listApi, 'Counselors API should use admin API bootstrap.');
assert_react_counselors_contains('qr_ensure_submission_form_month_column($mysqli)', $listApi, 'Counselors API should ensure dynamic submission columns.');
foreach (['unique_counts', 'scans_raw', 'lead_submissions', 'qr_channel_options($channelSettings)', 'qr_channel_keys_for_counselor', 'qr_public_link($code)', 'qr_qr_image_url($link)'] as $source) {
    assert_react_counselors_contains($source, $listApi, 'Counselors API should preserve data/source: ' . $source);
}
foreach (['summary', 'counselors', 'channels', 'publicLink', 'qrImageUrl', 'channelKeys', 'uniqueCount', 'rawCount', 'submissionCount'] as $field) {
    assert_react_counselors_contains($field, $listApi, 'Counselors API should return field: ' . $field);
}
assert_react_counselors_not_contains('password_hash', $listApi, 'Counselors API must not expose password hashes.');
assert_react_counselors_not_contains('smtp_password', $listApi, 'Counselors API must not expose SMTP password.');

assert_react_counselors_file_exists($actionApiPath, 'React counselors action API should exist.');
$actionApi = (string)file_get_contents($actionApiPath);
assert_react_counselors_contains("require __DIR__ . '/_bootstrap.php'", $actionApi, 'Counselor action API should use admin API bootstrap.');
assert_react_counselors_contains('qr_api_require_csrf($body)', $actionApi, 'Counselor action API should require CSRF.');
foreach (['saveCounselor', 'toggleCounselor', 'resetPassword', 'saveCounselorChannels'] as $action) {
    assert_react_counselors_contains($action, $actionApi, 'Counselor action API should support action: ' . $action);
}
foreach (['$targetCodes', 'codes', 'foreach ($targetCodes as $targetCode)', "'顾问报名表通道已批量更新。'", 'qr_touch_refresh_version()'] as $needle) {
    assert_react_counselors_contains($needle, $actionApi, 'Counselor channel action should support bulk updates: ' . $needle);
}
assert_react_counselors_not_contains('clearScanCounts', $actionApi, 'React counselor action API should not expose scan count clearing.');
foreach (['DELETE FROM scans_raw', 'DELETE FROM unique_counts'] as $operation) {
    assert_react_counselors_not_contains($operation, $actionApi, 'React counselor action API should not include scan count clearing operation: ' . $operation);
}
foreach (['qr_default_password_hash()', 'qr_save_channel_settings($channelSettings)'] as $operation) {
    assert_react_counselors_contains($operation, $actionApi, 'Counselor action API should include operation: ' . $operation);
}
assert_react_counselors_not_contains('DELETE FROM lead_submissions', $actionApi, 'Counselor actions must not delete submissions.');

assert_react_counselors_file_exists($apiHelperPath, 'React API helper should exist.');
$apiHelper = (string)file_get_contents($apiHelperPath);
foreach (['fetchCounselors', 'runCounselorAction', '/qr-redirect/api/admin/counselors.php', '/qr-redirect/api/admin/counselor-action.php'] as $needle) {
    assert_react_counselors_contains($needle, $apiHelper, 'React API helper should include: ' . $needle);
}

assert_react_counselors_file_exists($pagePath, 'React counselors page should exist.');
$page = (string)file_get_contents($pagePath);
foreach (['顾问管理与报名数据总览', '新增顾问', '筛选顾问', '顾问账号与二维码', '报名表通道', '重置密码', '启用', '停用', '编辑顾问', '批量设置报名表', '已选'] as $label) {
    assert_react_counselors_contains($label, $page, 'React counselors page should include UI label: ' . $label);
}
foreach (['清空扫码累计', 'clearScanCounts'] as $needle) {
    assert_react_counselors_not_contains($needle, $page, 'React counselors page should remove scan count clearing UI and actions.');
}
foreach (['Table', 'Modal', 'Form', 'Select', 'Popconfirm', 'Statistic', 'QRCode', 'Switch', 'rowSelection'] as $component) {
    assert_react_counselors_contains($component, $page, 'React counselors page should use AntD component: ' . $component);
}
foreach (['selectedCounselorCodes', 'batchChannelOpen', 'submitBatchChannels', 'codes: selectedCounselorCodes', 'className="react-admin-table-scroll"'] as $needle) {
    assert_react_counselors_contains($needle, $page, 'React counselors page should support bulk form-channel editing: ' . $needle);
}

assert_react_counselors_file_exists($stylesPath, 'React styles should exist.');
$styles = (string)file_get_contents($stylesPath);
foreach (['.react-admin-table-scroll', 'overflow-x: auto', '.react-admin-counselor-actions'] as $needle) {
    assert_react_counselors_contains($needle, $styles, 'React styles should keep counselor table controls within the page: ' . $needle);
}

assert_react_counselors_file_exists($appPath, 'React app should exist.');
$app = (string)file_get_contents($appPath);
assert_react_counselors_contains('CounselorsPage', $app, 'React app should render the counselors page.');

echo "react counselors page tests passed\n";
