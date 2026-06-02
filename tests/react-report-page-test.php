<?php
declare(strict_types=1);

$root = getenv('QR_REDIRECT_ROOT') ?: dirname(__DIR__);

function fail_react_report(string $message): void
{
    fwrite(STDERR, $message . "\n");
    exit(1);
}

function assert_react_report_file_exists(string $path, string $message): void
{
    if (!is_file($path)) {
        fail_react_report($message . "\nMissing file: " . $path);
    }
}

function assert_react_report_contains(string $needle, string $haystack, string $message): void
{
    if (strpos($haystack, $needle) === false) {
        fail_react_report($message . "\nMissing: " . $needle);
    }
}

function assert_react_report_not_contains(string $needle, string $haystack, string $message): void
{
    if (strpos($haystack, $needle) !== false) {
        fail_react_report($message . "\nUnexpected: " . $needle);
    }
}

$apiPath = $root . '/api/admin/report.php';
$accountApiPath = $root . '/api/account/report.php';
$apiHelperPath = $root . '/admin-react/src/api.ts';
$appPath = $root . '/admin-react/src/App.tsx';
$pagePath = $root . '/admin-react/src/features/report/ReportPage.tsx';
$reportHostPath = $root . '/report.php';

assert_react_report_file_exists($apiPath, 'React report API should exist.');
$api = (string)file_get_contents($apiPath);
assert_react_report_contains("require __DIR__ . '/_bootstrap.php'", $api, 'Report API should use admin API bootstrap.');
assert_react_report_contains('qr_ensure_submission_form_month_column($mysqli)', $api, 'Report API should ensure dynamic submission columns.');
foreach (['unique_counts', 'scans_raw', 'lead_submissions', 'first_seen', 'submitted_at'] as $source) {
    assert_react_report_contains($source, $api, 'Report API should preserve report data source: ' . $source);
}
foreach (['currentUnique', 'currentRaw', 'currentSubmissions', 'previousUnique', 'previousRaw', 'previousSubmissions', 'conversionRate', 'chartMonths', 'chartSeries', 'exportUrl'] as $field) {
    assert_react_report_contains($field, $api, 'Report API should return field: ' . $field);
}
assert_react_report_not_contains('smtp_password', $api, 'Report API must not expose SMTP password.');

assert_react_report_file_exists($accountApiPath, 'Account-level React report API should exist.');
$accountApi = (string)file_get_contents($accountApiPath);
assert_react_report_contains('qr_require_login()', $accountApi, 'Account report API should require any logged-in account.');
assert_react_report_contains('qr_current_role()', $accountApi, 'Account report API should branch by current role.');
assert_react_report_contains('qr_current_counselor_code()', $accountApi, 'Account report API should filter counselors by current account code.');
assert_react_report_contains('qr_ensure_submission_form_month_column($mysqli)', $accountApi, 'Account report API should ensure dynamic submission columns.');
foreach (['unique_counts', 'scans_raw', 'lead_submissions', 'first_seen', 'submitted_at', 'scope' => 'scope'] as $source) {
    assert_react_report_contains((string)$source, $accountApi, 'Account report API should preserve report data source or scope: ' . (string)$source);
}

assert_react_report_file_exists($apiHelperPath, 'React API helper should exist.');
$apiHelper = (string)file_get_contents($apiHelperPath);
assert_react_report_contains('fetchReport', $apiHelper, 'React API helper should fetch reports.');
assert_react_report_contains('/qr-redirect/api/admin/report.php', $apiHelper, 'React API helper should call report API.');
assert_react_report_contains('fetchAccountReport', $apiHelper, 'React API helper should fetch account-scoped reports.');
assert_react_report_contains('/qr-redirect/api/account/report.php', $apiHelper, 'React API helper should call account report API for standalone pages.');

assert_react_report_file_exists($pagePath, 'React report page should exist.');
$page = (string)file_get_contents($pagePath);
foreach (['报表统计', '月份', '本月唯一扫码', '本月总扫码', '本月报名数', '转化率', '报名数趋势', '顾问月度对比', '导出报名表'] as $label) {
    assert_react_report_contains($label, $page, 'React report page should include UI label: ' . $label);
}
foreach (['Table', 'DatePicker', 'Statistic', 'Progress', 'Card', 'Button'] as $component) {
    assert_react_report_contains($component, $page, 'React report page should use AntD component: ' . $component);
}
assert_react_report_not_contains('查看', $page, 'React report page should not require an extra view button after choosing a month.');
assert_react_report_contains('applyMonthFilter', $page, 'React report page should auto-apply the selected month.');
assert_react_report_contains('onChange={(_, value) => applyMonthFilter(value)}', $page, 'React report DatePicker should load data when month changes.');
assert_react_report_contains('dataLoader', $page, 'React report page should allow standalone pages to use account-scoped data.');

assert_react_report_file_exists($appPath, 'React app should exist.');
$app = (string)file_get_contents($appPath);
assert_react_report_contains('ReportPage', $app, 'React app should render the report page.');
assert_react_report_contains("mountMode === 'report'", $app, 'React app should route the standalone report host.');
assert_react_report_contains('fetchAccountReport', $app, 'Standalone report mode should use account-scoped report API.');
assert_react_report_contains('StandalonePageShell', $app, 'Standalone pages should render their full shell in React.');

$reportHost = (string)file_get_contents($reportHostPath);
assert_react_report_contains("qr_react_mount_html('report')", $reportHost, 'Legacy report.php should mount React report mode.');
assert_react_report_contains('qr_react_asset_tags()', $reportHost, 'Legacy report.php should load React assets.');
foreach (['qr_app_shell_start(', 'function qr_report_month', 'chart-svg', '本页同时统计扫码数据'] as $legacyNeedle) {
    assert_react_report_not_contains($legacyNeedle, $reportHost, 'React report host should not contain legacy PHP report UI.');
}
foreach (['unique_counts', 'scans_raw', 'lead_submissions', 'prepare($sql)'] as $legacyNeedle) {
    assert_react_report_not_contains($legacyNeedle, $reportHost, 'React report host should not contain account report query logic.');
}

echo "react report page tests passed\n";
