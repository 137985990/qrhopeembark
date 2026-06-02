<?php
declare(strict_types=1);

$root = getenv('QR_REDIRECT_ROOT') ?: dirname(__DIR__);
require $root . '/bootstrap.php';

function assert_same($expected, $actual, string $message): void
{
    if ($expected !== $actual) {
        fwrite(STDERR, $message . "\nExpected: " . var_export($expected, true) . "\nActual: " . var_export($actual, true) . "\n");
        exit(1);
    }
}

function assert_contains(string $needle, string $haystack, string $message): void
{
    if (strpos($haystack, $needle) === false) {
        fwrite(STDERR, $message . "\nMissing: " . $needle . "\nOutput: " . $haystack . "\n");
        exit(1);
    }
}

function assert_not_contains(string $needle, string $haystack, string $message): void
{
    if (strpos($haystack, $needle) !== false) {
        fwrite(STDERR, $message . "\nUnexpected: " . $needle . "\nOutput: " . $haystack . "\n");
        exit(1);
    }
}

$reactPostSubmit = (string)file_get_contents($root . '/admin-react/src/features/postSubmit/PostSubmitPage.tsx');
$postSubmitSaveApi = (string)file_get_contents($root . '/api/admin/post-submit-save.php');
$successApi = (string)file_get_contents($root . '/api/public/success.php');
$successReact = (string)file_get_contents($root . '/admin-react/src/features/publicSuccess/PublicSuccessPage.tsx');

$defaults = qr_default_post_submit_settings();
assert_same('', $defaults['meeting_info_label'] ?? null, 'Default meeting info label should be empty.');
assert_same('', $defaults['meeting_info_message'] ?? null, 'Default meeting info message should be empty.');

$settings = [
    'meeting_info_label' => '5月招生说明会',
    'meeting_info_message' => "会议时间：5月20日 20:00\n请提前 5 分钟进入等候室。",
];
assert_same("会议时间：5月20日 20:00\n请提前 5 分钟进入等候室。", qr_meeting_info_message($settings), 'Meeting info message should be trimmed.');
assert_same('', qr_meeting_info_message(['meeting_info_message' => '']), 'Empty meeting info message should be hidden.');

$emailHtml = qr_meeting_info_email_html($settings);
assert_contains('<li><strong>相关会议信息：</strong>', $emailHtml, 'Email meeting block should be a list item with the configured label.');
assert_contains('会议时间：5月20日 20:00', $emailHtml, 'Email meeting message should be escaped and visible.');
assert_not_contains('href=', $emailHtml, 'Email meeting block should not render as a hyperlink.');
assert_same('', qr_meeting_info_email_html(['meeting_info_message' => '']), 'Email meeting block should be omitted when empty.');

foreach (['meeting_info_label', 'meeting_info_message'] as $key) {
    assert_contains($key, $reactPostSubmit, 'React post-submit page should edit ' . $key . '.');
    assert_contains($key, $postSubmitSaveApi, 'Post-submit save API should save ' . $key . '.');
}
assert_contains('meetingInfo', $successApi, 'Success API should expose meeting info.');
assert_contains('setMeetingOpen(true)', $successReact, 'React success page should open the meeting info modal.');
assert_contains('data.meetingInfo.message', $successReact, 'React success page should render the configured meeting info message.');
assert_contains('settings.meeting_info_label', $reactPostSubmit, 'React post-submit preview should use the meeting button label.');
assert_contains('settings.meeting_info_message', $reactPostSubmit, 'React post-submit preview should use the meeting message setting.');

echo "meeting-info tests passed\n";
