<?php
declare(strict_types=1);

$root = getenv('QR_REDIRECT_ROOT') ?: dirname(__DIR__);

function fail_public_counselor_code(string $message): void
{
    fwrite(STDERR, $message . "\n");
    exit(1);
}

function assert_public_code_contains(string $needle, string $haystack, string $message): void
{
    if (strpos($haystack, $needle) === false) {
        fail_public_counselor_code($message . "\nMissing: " . $needle);
    }
}

function assert_public_code_not_contains(string $needle, string $haystack, string $message): void
{
    if (strpos($haystack, $needle) !== false) {
        fail_public_counselor_code($message . "\nUnexpected: " . $needle);
    }
}

$intakeApiPath = $root . '/api/public/intake.php';
$submitApiPath = $root . '/api/public/intake-submit.php';
if (!is_file($intakeApiPath)) {
    fail_public_counselor_code('Public intake API should exist.' . "\nMissing file: " . $intakeApiPath);
}
if (!is_file($submitApiPath)) {
    fail_public_counselor_code('Public intake submit API should exist.' . "\nMissing file: " . $submitApiPath);
}
$publicHost = (string)file_get_contents($root . '/r.php');
$intakeApi = (string)file_get_contents($intakeApiPath);
$submitApi = (string)file_get_contents($submitApiPath);
$success = (string)file_get_contents($root . '/success.php');

assert_public_code_contains("qr_react_mount_html('intake')", $publicHost, 'Public r.php should only host the React intake flow.');
assert_public_code_not_contains('招生顾问：<?php echo qr_h($code); ?>。请选择本次活动或项目对应的报名表。', $intakeApi, 'Channel chooser should not lead with counselor Code copy.');
assert_public_code_contains('advisor_label', $intakeApi, 'Public intake API should expose the configured advisor Code label.');
assert_public_code_contains('show_advisor_code', $intakeApi, 'Public intake API should preserve advisor Code visibility setting.');
assert_public_code_contains('code', $intakeApi, 'Public intake API should return the counselor Code needed by the React form.');
assert_public_code_contains('$studentName = qr_submission_student_name($submissionAnswers);', $submitApi, 'Post-submit email recipient name should be read from the submitted student name.');
assert_public_code_contains('qr_send_post_submit_email($email, $recipientName, $submissionNo, $code, $channelKey)', $submitApi, 'Post-submit email log recipient should use the submitted student name, while counselor Code stays in the counselor field.');
assert_public_code_not_contains('qr_send_post_submit_email($email, $code, $submissionNo, $code, $channelKey)', $submitApi, 'Post-submit email log recipient should not use the counselor Code as the recipient name.');
assert_public_code_not_contains('$displayName = trim((string)($counselor[\'name\']', $intakeApi, 'Public QR flow must not expose counselor real names.');
assert_public_code_not_contains('当前顾问', $intakeApi, 'Channel chooser should not render counselor display names.');
assert_public_code_not_contains('$displayName = trim((string)($row[\'name\']', $success, 'Success page should not fetch counselor real names for display.');

echo "public counselor code tests passed\n";
