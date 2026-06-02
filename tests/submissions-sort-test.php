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

$api = (string)file_get_contents($root . '/api/admin/submissions.php');
$reactPage = (string)file_get_contents($root . '/admin-react/src/features/submissions/SubmissionsPage.tsx');
$export = (string)file_get_contents($root . '/export-submissions.php');

assert_contains_text('$_GET[\'counselor\']', $api, 'Submissions API should read a counselor filter.');
assert_contains_text('$selectedCounselor', $api, 'Submissions API should track the selected counselor.');
assert_contains_text('$counselors', $api, 'Submissions API should load counselor options dynamically.');
assert_contains_text('SELECT code, name, active FROM counselors', $api, 'Counselor filter options should come from current counselor accounts.');
assert_contains_text('全部顾问', $reactPage, 'Counselor filter should allow returning to all counselors.');
assert_contains_text('counselor_code = ?', $api, 'Submissions query should filter by counselor when selected.');
assert_contains_text('submitted_at DESC', $api, 'Filtered rows should keep newest submissions first.');
assert_contains_text('$exportParams[\'counselor\']', $api, 'Export link should preserve the selected counselor filter.');
assert_not_contains_text('sort=counselor', $reactPage, 'Counselor column should no longer be a sort link.');
assert_not_contains_text('table-sort-link', $reactPage, 'Submissions page should not show table sorting controls for counselor filtering.');

assert_contains_text('$_GET[\'counselor\']', $export, 'Export should read the selected counselor filter.');
assert_contains_text('$counselorFilter', $export, 'Export should track the selected counselor filter.');
assert_contains_text('counselor_code = ?', $export, 'Export should filter all-admin exports by selected counselor.');

echo "submissions counselor filter tests passed\n";
