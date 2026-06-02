<?php
declare(strict_types=1);

$root = getenv('QR_REDIRECT_ROOT') ?: dirname(__DIR__);
require $root . '/bootstrap.php';

function fail_channel_mail_inheritance(string $message): void
{
    fwrite(STDERR, $message . "\n");
    exit(1);
}

function assert_channel_mail_inheritance_same($expected, $actual, string $message): void
{
    if ($expected !== $actual) {
        fail_channel_mail_inheritance($message . "\nExpected: " . var_export($expected, true) . "\nActual: " . var_export($actual, true));
    }
}

$settings = qr_channel_settings([
    'active_channel' => 'project',
    'channels' => [
        'project' => [
            'name' => '科研项目报名',
            'active' => 'On',
            'post_submit' => [
                'smtp_server' => 'smtp.example.test',
                'smtp_port' => '465',
                'smtp_auth' => 'ssl',
                'smtp_username' => 'sender@example.test',
                'smtp_password' => 'server-side-secret',
                'default_envelope_sender' => 'sender@example.test',
                'from_name' => '发件人',
                'success_title' => '项目报名成功',
            ],
        ],
    ],
]);

$newChannelPostSubmit = qr_new_channel_post_submit_settings($settings);
assert_channel_mail_inheritance_same('smtp.example.test', $newChannelPostSubmit['smtp_server'] ?? null, 'New channels should inherit SMTP server from the current channel.');
assert_channel_mail_inheritance_same('server-side-secret', $newChannelPostSubmit['smtp_password'] ?? null, 'New channels should inherit the server-side SMTP password without exposing it to the browser.');
assert_channel_mail_inheritance_same('信息已提交', $newChannelPostSubmit['success_title'] ?? null, 'New channels should keep default success-page copy instead of copying activity-specific content.');

$apiChannelAction = (string)file_get_contents($root . '/api/admin/channel-action.php');
if (strpos($apiChannelAction, 'qr_new_channel_post_submit_settings($channelSettings)') === false) {
    fail_channel_mail_inheritance('New channel creation should use qr_new_channel_post_submit_settings($channelSettings).');
}

echo "channel post-submit mail inheritance tests passed\n";
