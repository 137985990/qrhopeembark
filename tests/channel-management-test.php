<?php
declare(strict_types=1);

$root = getenv('QR_REDIRECT_ROOT') ?: dirname(__DIR__);
require $root . '/bootstrap.php';

function fail_channel_test(string $message): void
{
    fwrite(STDERR, $message . "\n");
    exit(1);
}

function assert_channel_same($expected, $actual, string $message): void
{
    if ($expected !== $actual) {
        fail_channel_test($message . "\nExpected: " . var_export($expected, true) . "\nActual: " . var_export($actual, true));
    }
}

function assert_channel_contains(string $needle, string $haystack, string $message): void
{
    if (strpos($haystack, $needle) === false) {
        fail_channel_test($message . "\nMissing: " . $needle);
    }
}

$defaults = qr_default_channel_settings();
assert_channel_same('project', $defaults['active_channel'] ?? null, 'Default active channel should be project.');
assert_channel_same('科研项目报名', $defaults['channels']['project']['name'] ?? null, 'Default project channel should exist.');
assert_channel_same('On', $defaults['channels']['project']['active'] ?? null, 'Default project channel should be active.');

$normalized = qr_channel_settings([
    'active_channel' => 'ai_lecture',
    'channels' => [
        'project' => ['name' => '科研项目报名', 'active' => 'On'],
        'ai_lecture' => [
            'name' => 'AI 公益讲座',
            'description' => '面向高中生家长的公益讲座报名',
            'active' => 'On',
            'form' => ['title' => 'AI 公益讲座报名表'],
            'post_submit' => ['meeting_info_message' => '讲座时间：周六晚 8 点'],
        ],
    ],
]);
assert_channel_same('ai_lecture', qr_active_channel_key($normalized), 'Active channel should use configured channel.');
assert_channel_same('AI 公益讲座', qr_channel_name($normalized, 'ai_lecture'), 'Channel name should be readable.');
assert_channel_same('project', qr_normalize_channel_key('Project!'), 'Channel keys should normalize to lowercase slugs.');
assert_channel_same('ai_lecture_2026', qr_normalize_channel_key('AI Lecture 2026'), 'Channel keys should allow underscores and numbers.');

$form = qr_form_config_for_channel($normalized, 'ai_lecture');
assert_channel_same('AI 公益讲座报名表', $form['title'] ?? null, 'Channel form settings should override the default form.');

$postSubmit = qr_post_submit_settings_for_channel($normalized, 'ai_lecture');
assert_channel_same('讲座时间：周六晚 8 点', $postSubmit['meeting_info_message'] ?? null, 'Channel post-submit settings should override default success content.');

$schema = (string)file_get_contents($root . '/sql/schema.sql');
assert_channel_contains('channel_key VARCHAR(64)', $schema, 'Schema should include a channel_key column.');
assert_channel_contains('idx_lead_channel', $schema, 'Schema should index channel_key.');

echo "channel management tests passed\n";
