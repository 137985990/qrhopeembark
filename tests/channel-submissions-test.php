<?php
declare(strict_types=1);

$root = getenv('QR_REDIRECT_ROOT') ?: dirname(__DIR__);

function fail_channel_submissions(string $message): void
{
    fwrite(STDERR, $message . "\n");
    exit(1);
}

function assert_channel_submissions_contains(string $needle, string $haystack, string $message): void
{
    if (strpos($haystack, $needle) === false) {
        fail_channel_submissions($message . "\nMissing: " . $needle);
    }
}

$submissionsApi = (string)file_get_contents($root . '/api/admin/submissions.php');
$submissionsReact = (string)file_get_contents($root . '/admin-react/src/features/submissions/SubmissionsPage.tsx');
$counselorDashboardApi = (string)file_get_contents($root . '/api/counselor/dashboard.php');
$counselorDashboardReact = (string)file_get_contents($root . '/admin-react/src/features/counselorDashboard/CounselorDashboardPage.tsx');
$export = (string)file_get_contents($root . '/export-submissions.php');
$bootstrap = (string)file_get_contents($root . '/bootstrap.php');
$schema = (string)file_get_contents($root . '/sql/schema.sql');

assert_channel_submissions_contains('answers_json JSON NULL', $schema, 'Schema should store dynamic form answers as JSON.');
assert_channel_submissions_contains('answer_summary TEXT NULL', $schema, 'Schema should store a compact answer summary.');
assert_channel_submissions_contains("COLUMN_NAME = 'answers_json'", $bootstrap, 'Runtime migration should add missing answers_json column.');
assert_channel_submissions_contains("COLUMN_NAME = 'answer_summary'", $bootstrap, 'Runtime migration should add missing answer_summary column.');

foreach ([$submissionsApi, $counselorDashboardApi, $export] as $source) {
    assert_channel_submissions_contains('qr_load_channel_settings()', $source, 'Submission surfaces should load channel settings.');
    assert_channel_submissions_contains('qr_submission_channel_expr()', $source, 'Submission surfaces should use the legacy-safe channel expression.');
    assert_channel_submissions_contains('selectedChannel', $source, 'Submission surfaces should track the selected channel filter.');
}

assert_channel_submissions_contains('全部通道', $submissionsReact, 'Admin submissions should support all-channel view.');
assert_channel_submissions_contains('channel', $submissionsReact, 'Admin submissions should render a channel selector.');
assert_channel_submissions_contains('AS channel_key', $submissionsApi, 'Admin submissions query should select channel_key.');
assert_channel_submissions_contains('qr_channel_name($channelSettings', $submissionsApi, 'Admin submissions should display channel names.');
assert_channel_submissions_contains('exportUrl', $submissionsApi, 'Admin submissions API should return an export URL.');
assert_channel_submissions_contains('通道', $submissionsReact, 'Admin submissions table should include channel column.');

assert_channel_submissions_contains('全部通道', $counselorDashboardReact, 'Counselor dashboard should support all-channel view.');
assert_channel_submissions_contains('channel', $counselorDashboardReact, 'Counselor dashboard should render a channel selector.');
assert_channel_submissions_contains('AS channel_key', $counselorDashboardApi, 'Counselor dashboard query should select channel_key.');
assert_channel_submissions_contains('qr_channel_name($channelSettings', $counselorDashboardApi, 'Counselor dashboard should display channel names.');
assert_channel_submissions_contains('通道', $counselorDashboardReact, 'Counselor dashboard table should include channel column.');

assert_channel_submissions_contains('$channelFilter', $export, 'Export should accept the selected channel filter.');
assert_channel_submissions_contains('$_GET[\'channel\']', $export, 'Export should read the selected channel filter.');
assert_channel_submissions_contains('AS channel_key', $export, 'Export query should select channel_key.');
assert_channel_submissions_contains('通道', $export, 'Export should include channel column.');
assert_channel_submissions_contains('报名内容', $export, 'Export should include dynamic answer content.');

echo "channel submissions tests passed\n";
