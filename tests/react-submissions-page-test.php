<?php
declare(strict_types=1);

$root = getenv('QR_REDIRECT_ROOT') ?: dirname(__DIR__);

function fail_react_submissions(string $message): void
{
    fwrite(STDERR, $message . "\n");
    exit(1);
}

function assert_react_submissions_file_exists(string $path, string $message): void
{
    if (!is_file($path)) {
        fail_react_submissions($message . "\nMissing file: " . $path);
    }
}

function assert_react_submissions_contains(string $needle, string $haystack, string $message): void
{
    if (strpos($haystack, $needle) === false) {
        fail_react_submissions($message . "\nMissing: " . $needle);
    }
}

function assert_react_submissions_not_contains(string $needle, string $haystack, string $message): void
{
    if (strpos($haystack, $needle) !== false) {
        fail_react_submissions($message . "\nUnexpected: " . $needle);
    }
}

$bootstrapPath = $root . '/bootstrap.php';
$listApiPath = $root . '/api/admin/submissions.php';
$deleteApiPath = $root . '/api/admin/submission-delete.php';
$apiHelperPath = $root . '/admin-react/src/api.ts';
$appPath = $root . '/admin-react/src/App.tsx';
$pagePath = $root . '/admin-react/src/features/submissions/SubmissionsPage.tsx';

assert_react_submissions_file_exists($listApiPath, 'React submissions list API should exist.');
$listApi = (string)file_get_contents($listApiPath);
assert_react_submissions_contains("require __DIR__ . '/_bootstrap.php'", $listApi, 'List API should use admin API bootstrap.');
assert_react_submissions_contains('qr_ensure_submission_form_month_column($mysqli)', $listApi, 'List API should ensure dynamic submission columns.');
assert_react_submissions_contains('qr_submission_form_month_expr()', $listApi, 'List API should use legacy-safe month expression.');
assert_react_submissions_contains('qr_submission_channel_expr()', $listApi, 'List API should use legacy-safe channel expression.');
assert_react_submissions_contains('LIMIT ? OFFSET ?', $listApi, 'List API should support server-side pagination.');
assert_react_submissions_contains('answer_summary', $listApi, 'List API should return dynamic answer summaries.');
assert_react_submissions_contains('qr_channel_options($channelSettings)', $listApi, 'List API should expose active channel filters only.');
assert_react_submissions_contains('SELECT code, name, active FROM counselors', $listApi, 'List API should expose counselor filters.');
assert_react_submissions_contains('exportUrl', $listApi, 'List API should return export URL for current filters.');
assert_react_submissions_not_contains('smtp_password', $listApi, 'List API must not expose SMTP password.');

assert_react_submissions_file_exists($deleteApiPath, 'React submissions delete API should exist.');
$deleteApi = (string)file_get_contents($deleteApiPath);
assert_react_submissions_contains("require __DIR__ . '/_bootstrap.php'", $deleteApi, 'Delete API should use admin API bootstrap.');
assert_react_submissions_contains('qr_api_require_csrf($body)', $deleteApi, 'Delete API should require CSRF.');
assert_react_submissions_contains('DELETE FROM lead_submissions WHERE submission_no = ? LIMIT 1', $deleteApi, 'Delete API should delete one row by submission number only.');

$bootstrap = (string)file_get_contents($bootstrapPath);
assert_react_submissions_contains('qr_normalize_api_page', $bootstrap, 'Bootstrap should provide API pagination normalization.');

assert_react_submissions_file_exists($apiHelperPath, 'React API helper should exist.');
$apiHelper = (string)file_get_contents($apiHelperPath);
assert_react_submissions_contains('fetchSubmissions', $apiHelper, 'React API helper should fetch submissions.');
assert_react_submissions_contains('deleteSubmission', $apiHelper, 'React API helper should delete submissions.');
assert_react_submissions_contains('/qr-redirect/api/admin/submissions.php', $apiHelper, 'React API helper should call submissions API.');
assert_react_submissions_contains('/qr-redirect/api/admin/submission-delete.php', $apiHelper, 'React API helper should call delete API.');

assert_react_submissions_file_exists($pagePath, 'React submissions page should exist.');
$page = (string)file_get_contents($pagePath);
foreach (['报名记录', '月份', '顾问', '通道', '关键词', '导出报名表', '报名详情', '删除'] as $label) {
    assert_react_submissions_contains($label, $page, 'React submissions page should include UI label: ' . $label);
}
foreach (['Table', 'Drawer', 'Popconfirm', 'Pagination', 'DatePicker', 'Select', 'Input'] as $component) {
    assert_react_submissions_contains($component, $page, 'React submissions page should use AntD component: ' . $component);
}

$app = (string)file_get_contents($appPath);
assert_react_submissions_contains('SubmissionsPage', $app, 'React app should render the submissions page.');

echo "react submissions page tests passed\n";
