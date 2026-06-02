<?php
declare(strict_types=1);

$root = getenv('QR_REDIRECT_ROOT') ?: dirname(__DIR__);

function fail_public_flow_copy(string $message): void
{
    fwrite(STDERR, $message . "\n");
    exit(1);
}

function assert_public_flow_copy_contains(string $needle, string $haystack, string $message): void
{
    if (strpos($haystack, $needle) === false) {
        fail_public_flow_copy($message . "\nMissing: " . $needle);
    }
}

function assert_public_flow_copy_not_contains(string $needle, string $haystack, string $message): void
{
    if (strpos($haystack, $needle) !== false) {
        fail_public_flow_copy($message . "\nUnexpected: " . $needle);
    }
}

$publicPagePath = $root . '/admin-react/src/features/publicIntake/PublicIntakePage.tsx';
if (!is_file($publicPagePath)) {
    fail_public_flow_copy('React public intake page should exist.' . "\nMissing file: " . $publicPagePath);
}
$publicPage = (string)file_get_contents($publicPagePath);

assert_public_flow_copy_contains('请选择本次活动或项目对应的报名表。', $publicPage, 'Channel chooser should use neutral activity/project copy.');
assert_public_flow_copy_contains('提交后可查看后续资料、二维码或活动信息。', $publicPage, 'Form helper should match the post-submit success flow.');
assert_public_flow_copy_not_contains('招生顾问', $publicPage, 'Channel chooser should not lead with counselor Code copy.');
assert_public_flow_copy_not_contains('提交后信息会同步给当前顾问', $publicPage, 'Form helper should not promise counselor sync as the visible user outcome.');
assert_public_flow_copy_not_contains('当前顾问', $publicPage, 'Public flow should avoid real-person oriented counselor wording.');

echo "public flow copy tests passed\n";
