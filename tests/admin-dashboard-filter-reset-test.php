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

$reactPage = (string)file_get_contents($root . '/admin-react/src/features/counselors/CounselorsPage.tsx');
$api = (string)file_get_contents($root . '/api/admin/counselors.php');
$actionApi = (string)file_get_contents($root . '/api/admin/counselor-action.php');

assert_contains_text('筛选顾问', $reactPage, 'React counselor page should include a counselor dropdown filter.');
assert_contains_text('<Select', $reactPage, 'Counselor filter should be an AntD dropdown.');
assert_contains_text("value: '', label: '全部顾问'", $reactPage, 'Counselor dropdown should include all counselors.');
assert_contains_text('filteredRows', $reactPage, 'React counselor page should filter rows client-side.');
assert_contains_text('dataSource={filteredRows}', $reactPage, 'Filtered rows should feed the counselor table.');
assert_contains_text('FROM counselors c', $api, 'Counselor API should load counselor rows.');
assert_contains_text('LEFT JOIN (SELECT counselor_code, COUNT(*) AS unique_count FROM unique_counts', $api, 'Counselor API should include unique scan totals.');
assert_contains_text('LEFT JOIN (SELECT counselor_code, COUNT(*) AS raw_count FROM scans_raw', $api, 'Counselor API should include raw scan totals.');
assert_contains_text('LEFT JOIN (SELECT counselor_code, COUNT(*) AS submission_count FROM lead_submissions', $api, 'Counselor API should include submission totals.');
assert_not_contains_text('clear_scan_counts', $actionApi, 'React counselor API should not keep the removed clear-scan-counts operation.');

echo "admin dashboard filter and reset tests passed\n";
