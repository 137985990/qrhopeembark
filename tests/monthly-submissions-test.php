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

$schema = (string)file_get_contents($root . '/sql/schema.sql');
$submissionsApi = (string)file_get_contents($root . '/api/admin/submissions.php');
$submissionsReact = (string)file_get_contents($root . '/admin-react/src/features/submissions/SubmissionsPage.tsx');
$deleteApi = (string)file_get_contents($root . '/api/admin/submission-delete.php');
$export = (string)file_get_contents($root . '/export-submissions.php');
$counselorDashboardApi = (string)file_get_contents($root . '/api/counselor/dashboard.php');
$counselorDashboardReact = (string)file_get_contents($root . '/admin-react/src/features/counselorDashboard/CounselorDashboardPage.tsx');

assert_contains_text('form_month', $schema, 'Schema should include form_month for monthly grouping.');
assert_contains_text('answers_json', $schema, 'Schema should include answers_json for dynamic question responses.');
assert_contains_text('answer_summary', $schema, 'Schema should include answer_summary for compact record display.');
assert_contains_text('qr_submission_form_month_expr()', $submissionsApi, 'Admin submissions API should use a form month expression.');
assert_contains_text('selectedMonth', $submissionsApi, 'Admin submissions API should track the selected month.');
assert_contains_text('month', $submissionsReact, 'Admin submissions should include a month selector.');
assert_contains_text("\$exportParams = ['scope' => 'all', 'month' => \$selectedMonth]", $submissionsApi, 'Admin submissions export link should include month.');
assert_contains_text('counselor', $submissionsReact, 'Admin submissions should include a counselor filter.');
assert_contains_text('SELECT code, name, active FROM counselors', $submissionsApi, 'Counselor filter should load current counselor accounts.');
assert_contains_text('counselor_code = ?', $submissionsApi, 'Admin submissions should filter selected counselor inside a selected month.');
assert_contains_text('DELETE FROM lead_submissions WHERE submission_no = ?', $deleteApi, 'Admin submissions should delete by one submission number only.');
assert_contains_text('Popconfirm', $submissionsReact, 'Admin submissions delete action should require a confirmation prompt.');
assert_contains_text('submissionNo', $deleteApi, 'Admin submissions delete API should accept the target submission number.');
assert_contains_text('qr_api_require_csrf', $deleteApi, 'Admin submissions delete API should include CSRF protection.');
assert_contains_text('操作', $submissionsReact, 'Admin submissions table should include an action column.');
assert_contains_text('报名内容', $submissionsReact, 'Admin submissions table should show dynamic answer content.');
assert_contains_text('qr_submission_answers_to_text', $submissionsApi, 'Admin submissions API should format dynamic answers in rows.');

assert_contains_text('qr_submission_form_month_expr()', $export, 'Export should filter by form month expression.');
assert_contains_text('表单月份', $export, 'Export should include the form month column.');
assert_contains_text('报名内容', $export, 'Export should include dynamic question answers.');
assert_contains_text('$month === \'\'', $export, 'Export should default a missing month instead of mixing all months.');

assert_contains_text('selectedMonth', $counselorDashboardApi, 'Counselor dashboard API should track selected month.');
assert_contains_text('picker="month"', $counselorDashboardReact, 'Counselor dashboard should include a month selector.');
assert_contains_text('qr_submission_form_month_expr()', $counselorDashboardApi, 'Counselor dashboard should filter submissions by month.');
assert_contains_text('报名内容', $counselorDashboardReact, 'Counselor dashboard should show dynamic question answers.');

echo "monthly submissions tests passed\n";
