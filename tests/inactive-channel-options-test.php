<?php
declare(strict_types=1);

$root = getenv('QR_REDIRECT_ROOT') ?: dirname(__DIR__);
require $root . '/bootstrap.php';

function fail_inactive_channel_options(string $message): void
{
    fwrite(STDERR, $message . "\n");
    exit(1);
}

function assert_inactive_channel_has_key(string $key, array $array, string $message): void
{
    if (!array_key_exists($key, $array)) {
        fail_inactive_channel_options($message . "\nMissing key: " . $key);
    }
}

function assert_inactive_channel_not_has_key(string $key, array $array, string $message): void
{
    if (array_key_exists($key, $array)) {
        fail_inactive_channel_options($message . "\nUnexpected key: " . $key);
    }
}

function assert_inactive_channel_contains(string $needle, string $haystack, string $message): void
{
    if (strpos($haystack, $needle) === false) {
        fail_inactive_channel_options($message . "\nMissing: " . $needle);
    }
}

function assert_inactive_channel_not_contains(string $needle, string $haystack, string $message): void
{
    if (strpos($haystack, $needle) !== false) {
        fail_inactive_channel_options($message . "\nUnexpected: " . $needle);
    }
}

$settings = qr_channel_settings([
    'active_channel' => 'active_one',
    'channels' => [
        'active_one' => ['name' => '启用通道', 'active' => 'On'],
        'inactive_one' => ['name' => '停用通道', 'active' => 'Off'],
    ],
]);

$activeOptions = qr_channel_options($settings);
$allOptions = qr_channel_options($settings, true);
assert_inactive_channel_has_key('active_one', $activeOptions, 'Default channel options should keep active channels.');
assert_inactive_channel_not_has_key('inactive_one', $activeOptions, 'Default channel options should hide inactive channels.');
assert_inactive_channel_has_key('active_one', $allOptions, 'Explicit full channel options should keep active channels.');
assert_inactive_channel_has_key('inactive_one', $allOptions, 'Explicit full channel options should still include inactive channels.');

$formSettingsApi = (string)file_get_contents($root . '/api/admin/form-settings.php');
$postSubmitApi = (string)file_get_contents($root . '/api/admin/post-submit.php');
$submissionsApi = (string)file_get_contents($root . '/api/admin/submissions.php');
$channelsApi = (string)file_get_contents($root . '/api/admin/channels.php');
$channelsReact = (string)file_get_contents($root . '/admin-react/src/features/channels/ChannelsPage.tsx');

foreach ([$formSettingsApi, $postSubmitApi, $submissionsApi] as $source) {
    assert_inactive_channel_not_contains('qr_channel_options($channelSettings, true)', $source, 'Admin editing/filter selectors should not include inactive channels.');
}

assert_inactive_channel_contains('qr_channel_options($channelSettings, true)', $channelsApi, 'Channel management API should still list all channels, including inactive ones.');
assert_inactive_channel_contains('filter((channel) => channel.active)', $channelsReact, 'Default channel selector should only offer active channels.');

echo "inactive channel options tests passed\n";
