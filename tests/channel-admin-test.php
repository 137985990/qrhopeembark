<?php
declare(strict_types=1);

$root = getenv('QR_REDIRECT_ROOT') ?: dirname(__DIR__);

function fail_channel_admin(string $message): void
{
    fwrite(STDERR, $message . "\n");
    exit(1);
}

function assert_channel_admin_contains(string $needle, string $haystack, string $message): void
{
    if (strpos($haystack, $needle) === false) {
        fail_channel_admin($message . "\nMissing: " . $needle);
    }
}

function assert_channel_admin_not_contains(string $needle, string $haystack, string $message): void
{
    if (strpos($haystack, $needle) !== false) {
        fail_channel_admin($message . "\nUnexpected: " . $needle);
    }
}

$bootstrap = (string)file_get_contents($root . '/bootstrap.php');
$channelsApi = (string)file_get_contents($root . '/api/admin/channels.php');
$channelActionApi = (string)file_get_contents($root . '/api/admin/channel-action.php');
$formSettingsApi = (string)file_get_contents($root . '/api/admin/form-settings.php');
$formSaveApi = (string)file_get_contents($root . '/api/admin/form-settings-save.php');
$postSubmitApi = (string)file_get_contents($root . '/api/admin/post-submit.php');
$postSubmitSaveApi = (string)file_get_contents($root . '/api/admin/post-submit-save.php');
$channelsReact = (string)file_get_contents($root . '/admin-react/src/features/channels/ChannelsPage.tsx');
$formsReact = (string)file_get_contents($root . '/admin-react/src/features/forms/FormSettingsPage.tsx');
$postSubmitReact = (string)file_get_contents($root . '/admin-react/src/features/postSubmit/PostSubmitPage.tsx');

assert_channel_admin_contains('通道管理', $channelsReact, 'React channels page should render channel management.');
assert_channel_admin_contains('qr_admin_channels_path()', $bootstrap, 'Bootstrap should expose the legacy channel admin path for redirects.');
assert_channel_admin_contains('qr_load_channel_settings()', $channelsApi, 'Channel API should load channel settings.');
assert_channel_admin_contains("action === 'saveActiveChannel'", $channelActionApi, 'Channel action API should save the active channel switch.');
assert_channel_admin_contains("action === 'saveChannel'", $channelActionApi, 'Channel action API should create or update channels.');
assert_channel_admin_contains('activeChannel', $channelActionApi, 'Channel action API should accept active channel selection.');
assert_channel_admin_contains('AI 公益讲座', $channelsReact, 'React channels page should provide an activity example.');

assert_channel_admin_contains('selectedChannel', $formSettingsApi, 'Form settings API should support editing a selected channel.');
assert_channel_admin_contains('qr_form_config_for_channel', $formSettingsApi, 'Form settings API should load selected channel form settings.');
assert_channel_admin_contains('qr_save_form_settings($settings, $selectedChannel)', $formSaveApi, 'Form settings save API should save to selected channel.');
assert_channel_admin_contains('选择通道', $formsReact, 'React form settings page should include channel selector.');

assert_channel_admin_contains('selectedChannel', $postSubmitApi, 'Post-submit API should support editing a selected channel.');
assert_channel_admin_contains('qr_post_submit_settings_for_channel', $postSubmitApi, 'Post-submit API should load selected channel post-submit settings.');
assert_channel_admin_contains('qr_save_post_submit_settings($settings, $selectedChannel)', $postSubmitSaveApi, 'Post-submit save API should save to selected channel.');
assert_channel_admin_contains('选择通道', $postSubmitReact, 'React post-submit page should include channel selector.');
assert_channel_admin_not_contains('<form', (string)file_get_contents($root . '/admin/channels.php'), 'Legacy channel page should no longer render forms.');

echo "channel admin tests passed\n";
