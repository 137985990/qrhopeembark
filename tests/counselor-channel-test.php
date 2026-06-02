<?php
declare(strict_types=1);

$root = getenv('QR_REDIRECT_ROOT') ?: dirname(__DIR__);

function fail_counselor_channel(string $message): void
{
    fwrite(STDERR, $message . "\n");
    exit(1);
}

function assert_counselor_channel_contains(string $needle, string $haystack, string $message): void
{
    if (strpos($haystack, $needle) === false) {
        fail_counselor_channel($message . "\nMissing: " . $needle);
    }
}

function assert_counselor_channel_not_contains(string $needle, string $haystack, string $message): void
{
    if (strpos($haystack, $needle) !== false) {
        fail_counselor_channel($message . "\nUnexpected: " . $needle);
    }
}

$bootstrap = (string)file_get_contents($root . '/bootstrap.php');
$counselorActionApi = (string)file_get_contents($root . '/api/admin/counselor-action.php');
$counselorsReact = (string)file_get_contents($root . '/admin-react/src/features/counselors/CounselorsPage.tsx');
$channelsReact = (string)file_get_contents($root . '/admin-react/src/features/channels/ChannelsPage.tsx');
$intakeApi = (string)file_get_contents($root . '/api/public/intake.php');
$successApi = (string)file_get_contents($root . '/api/public/success.php');

assert_counselor_channel_contains("'counselor_channels' => []", $bootstrap, 'Channel settings should store per-counselor channel assignments.');
assert_counselor_channel_contains('function qr_channel_key_for_counselor', $bootstrap, 'Bootstrap should resolve a counselor-specific channel.');
assert_counselor_channel_contains('qr_counselor_code($code)', $bootstrap, 'Counselor channel resolution should normalize counselor codes.');

assert_counselor_channel_contains("action === 'saveCounselorChannels'", $counselorActionApi, 'Counselor API should save counselor channel choices.');
assert_counselor_channel_contains('counselor_channels', $counselorActionApi, 'Counselor API should write counselor channel assignments.');
assert_counselor_channel_contains('channelKeys', $counselorsReact, 'Counselor rows should include multi-channel selectors.');
assert_counselor_channel_contains('报名表通道', $counselorsReact, 'Counselor table should show the current channel column.');
assert_counselor_channel_contains('学生扫码后会先选择要填写的报名表', $counselorsReact, 'Counselor table should explain multi-channel behavior.');

assert_counselor_channel_contains('qr_channel_key_for_counselor($channelSettings, $code', $intakeApi, 'Public intake API should route by the scanned counselor code.');
assert_counselor_channel_contains('qr_channel_key_for_counselor($channelSettings, $code', $successApi, 'Success API should fall back to the counselor channel.');

assert_counselor_channel_contains('默认通道', $channelsReact, 'Channel management page should describe the fallback default channel.');
assert_counselor_channel_not_contains('所有现有顾问二维码都会进入选中的通道', $channelsReact, 'Channel management page must not imply a global switch for every counselor.');

echo "counselor channel tests passed\n";
