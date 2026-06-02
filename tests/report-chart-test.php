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

$source = (string)file_get_contents($root . '/report.php');
$reactPage = (string)file_get_contents($root . '/admin-react/src/features/report/ReportPage.tsx');

assert_contains_text("qr_react_mount_html('report')", $source, 'Monthly report should now be rendered by the React report mode.');
assert_contains_text('qr_react_asset_tags()', $source, 'Monthly report host should load React assets.');
assert_contains_text('qr_auto_refresh_body_attrs()', $source, 'Monthly report host should retain auto-refresh metadata.');
foreach ([
    'function qr_chart_points',
    'function qr_report_month',
    'unique_counts',
    'scans_raw',
    'lead_submissions',
    'chart-svg',
    '本页同时统计扫码数据',
    '报名数折线图（多顾问）',
] as $legacyNeedle) {
    assert_not_contains_text($legacyNeedle, $source, 'Monthly report host should not keep legacy PHP chart UI.');
}

assert_contains_text('TrendBars', $reactPage, 'React report page should own the chart rendering.');
assert_contains_text('maxValue', $reactPage, 'React trend chart should scale bars by a shared maximum.');
assert_contains_text('报名数趋势', $reactPage, 'React report page should retain the trend chart section.');

echo "report chart tests passed\n";
