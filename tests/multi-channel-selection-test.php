<?php
declare(strict_types=1);

$root = getenv('QR_REDIRECT_ROOT') ?: dirname(__DIR__);

function fail_multi_channel(string $message): void
{
    fwrite(STDERR, $message . "\n");
    exit(1);
}

function assert_multi_channel_contains(string $needle, string $haystack, string $message): void
{
    if (strpos($haystack, $needle) === false) {
        fail_multi_channel($message . "\nMissing: " . $needle);
    }
}

$bootstrap = (string)file_get_contents($root . '/bootstrap.php');
$counselorActionApi = (string)file_get_contents($root . '/api/admin/counselor-action.php');
$counselorsReact = (string)file_get_contents($root . '/admin-react/src/features/counselors/CounselorsPage.tsx');
$intakeApiPath = $root . '/api/public/intake.php';
if (!is_file($intakeApiPath)) {
    fail_multi_channel('Public intake API should exist.' . "\nMissing file: " . $intakeApiPath);
}
$publicIntakeApi = (string)file_get_contents($intakeApiPath);
$css = (string)file_get_contents($root . '/admin/assets/admin.css');

assert_multi_channel_contains('function qr_channel_keys_for_counselor', $bootstrap, 'Bootstrap should resolve multiple channels per counselor.');
assert_multi_channel_contains('function qr_primary_channel_key_for_counselor', $bootstrap, 'Bootstrap should resolve the direct form channel.');
assert_multi_channel_contains('array_values(array_unique($keys))', $bootstrap, 'Counselor channel assignments should normalize duplicate selections.');
assert_multi_channel_contains('is_array($assigned)', $bootstrap, 'Old single-channel assignments should remain compatible.');

assert_multi_channel_contains("action === 'saveCounselorChannels'", $counselorActionApi, 'Counselor API should save counselor channel choices.');
assert_multi_channel_contains('channelKeys', $counselorsReact, 'React counselor page should allow selecting multiple channels.');
assert_multi_channel_contains('mode="multiple"', $counselorsReact, 'Counselor channel choices should use a multi-select control.');

assert_multi_channel_contains('qr_channel_keys_for_counselor($channelSettings, $code)', $publicIntakeApi, 'Public intake API should inspect all counselor channels.');
assert_multi_channel_contains('channelChoices', $publicIntakeApi, 'Public intake API should return channel choices for the React chooser.');
assert_multi_channel_contains('count($counselorChannelKeys) > 1', $publicIntakeApi, 'Public intake API should only return a chooser state when multiple channels are enabled.');

assert_multi_channel_contains('.channel-choice-grid', $css, 'CSS should style the channel chooser grid.');
assert_multi_channel_contains('.channel-choice-card', $css, 'CSS should style each large channel card.');

echo "multi channel selection tests passed\n";
