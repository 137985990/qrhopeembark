<?php
declare(strict_types=1);

$root = getenv('QR_REDIRECT_ROOT') ?: dirname(__DIR__);

function fail_react_channels(string $message): void
{
    fwrite(STDERR, $message . "\n");
    exit(1);
}

function assert_react_channels_file_exists(string $path, string $message): void
{
    if (!is_file($path)) {
        fail_react_channels($message . "\nMissing file: " . $path);
    }
}

function assert_react_channels_contains(string $needle, string $haystack, string $message): void
{
    if (strpos($haystack, $needle) === false) {
        fail_react_channels($message . "\nMissing: " . $needle);
    }
}

function assert_react_channels_not_contains(string $needle, string $haystack, string $message): void
{
    if (strpos($haystack, $needle) !== false) {
        fail_react_channels($message . "\nUnexpected: " . $needle);
    }
}

$listApiPath = $root . '/api/admin/channels.php';
$actionApiPath = $root . '/api/admin/channel-action.php';
$apiHelperPath = $root . '/admin-react/src/api.ts';
$appPath = $root . '/admin-react/src/App.tsx';
$pagePath = $root . '/admin-react/src/features/channels/ChannelsPage.tsx';

assert_react_channels_file_exists($listApiPath, 'React channels list API should exist.');
$listApi = (string)file_get_contents($listApiPath);
assert_react_channels_contains("require __DIR__ . '/_bootstrap.php'", $listApi, 'Channels API should use admin API bootstrap.');
foreach (['qr_load_channel_settings()', 'qr_active_channel_key($channelSettings)', 'qr_channel_options($channelSettings, true)', 'activeChannel', 'channels'] as $needle) {
    assert_react_channels_contains($needle, $listApi, 'Channels API should include: ' . $needle);
}
assert_react_channels_not_contains('smtp_password', $listApi, 'Channels API must not expose SMTP password.');

assert_react_channels_file_exists($actionApiPath, 'React channel action API should exist.');
$actionApi = (string)file_get_contents($actionApiPath);
assert_react_channels_contains("require __DIR__ . '/_bootstrap.php'", $actionApi, 'Channel action API should use admin API bootstrap.');
assert_react_channels_contains('qr_api_require_csrf($body)', $actionApi, 'Channel action API should require CSRF.');
foreach (['saveActiveChannel', 'saveChannel', 'qr_save_channel_settings($channelSettings)', 'qr_default_form_settings()', 'qr_new_channel_post_submit_settings($channelSettings)'] as $needle) {
    assert_react_channels_contains($needle, $actionApi, 'Channel action API should include: ' . $needle);
}

assert_react_channels_file_exists($apiHelperPath, 'React API helper should exist.');
$apiHelper = (string)file_get_contents($apiHelperPath);
foreach (['fetchChannels', 'runChannelAction', '/qr-redirect/api/admin/channels.php', '/qr-redirect/api/admin/channel-action.php'] as $needle) {
    assert_react_channels_contains($needle, $apiHelper, 'React API helper should include: ' . $needle);
}

assert_react_channels_file_exists($pagePath, 'React channels page should exist.');
$page = (string)file_get_contents($pagePath);
foreach (['通道管理', '默认通道', '通道列表', '新建通道', '编辑通道', '保存默认通道', '启用这个通道', '预览当前通道'] as $label) {
    assert_react_channels_contains($label, $page, 'React channels page should include UI label: ' . $label);
}
foreach (['Table', 'Modal', 'Form', 'Select', 'Switch', 'Tag', 'Button'] as $component) {
    assert_react_channels_contains($component, $page, 'React channels page should use AntD component: ' . $component);
}

assert_react_channels_file_exists($appPath, 'React app should exist.');
$app = (string)file_get_contents($appPath);
assert_react_channels_contains('ChannelsPage', $app, 'React app should render the channels page.');

echo "react channels page tests passed\n";
