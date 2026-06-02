<?php
declare(strict_types=1);

$root = getenv('QR_REDIRECT_ROOT') ?: dirname(__DIR__);

function fail_channel_routing(string $message): void
{
    fwrite(STDERR, $message . "\n");
    exit(1);
}

function assert_channel_routing_contains(string $needle, string $haystack, string $message): void
{
    if (strpos($haystack, $needle) === false) {
        fail_channel_routing($message . "\nMissing: " . $needle);
    }
}

function assert_channel_routing_not_contains(string $needle, string $haystack, string $message): void
{
    if (strpos($haystack, $needle) !== false) {
        fail_channel_routing($message . "\nUnexpected: " . $needle);
    }
}

$intakeApiPath = $root . '/api/public/intake.php';
$submitApiPath = $root . '/api/public/intake-submit.php';
$successApiPath = $root . '/api/public/success.php';

foreach ([$intakeApiPath, $submitApiPath, $successApiPath] as $path) {
    if (!is_file($path)) {
        fail_channel_routing('Required public API is missing: ' . $path);
    }
}

$r = (string)file_get_contents($root . '/r.php');
$intakeApi = (string)file_get_contents($intakeApiPath);
$submitApi = (string)file_get_contents($submitApiPath);
$success = (string)file_get_contents($root . '/success.php');
$successApi = (string)file_get_contents($successApiPath);

assert_channel_routing_contains("qr_react_mount_html('intake')", $r, 'Public r.php should be a React intake host.');
assert_channel_routing_contains('qr_react_asset_tags()', $r, 'Public r.php should load React assets.');
assert_channel_routing_contains('qr_auto_refresh_body_attrs()', $r, 'Public r.php should retain auto-refresh metadata.');
foreach (['function qr_validate_dynamic_submission', 'function qr_public_render_question', 'INSERT INTO lead_submissions'] as $legacyNeedle) {
    assert_channel_routing_not_contains($legacyNeedle, $r, 'Public r.php host should not keep legacy intake business logic.');
}

assert_channel_routing_contains('qr_load_channel_settings()', $intakeApi, 'Public intake API should load channel settings.');
assert_channel_routing_contains('qr_channel_key_for_counselor($channelSettings, $code', $intakeApi, 'Public intake API should capture the scanned counselor channel when opened.');
assert_channel_routing_contains('qr_form_config_for_channel($channelSettings, $channelKey)', $intakeApi, 'Public intake API should return channel-specific form settings.');
assert_channel_routing_contains('qr_channel_keys_for_counselor($channelSettings, $code)', $intakeApi, 'Public intake API should expose all counselor channel choices.');

assert_channel_routing_contains('channel_key', $submitApi, 'Public intake submit API should accept the captured channel key.');
assert_channel_routing_contains('qr_validate_dynamic_submission', $submitApi, 'Public intake submit API should validate dynamic answers.');
assert_channel_routing_contains('INSERT INTO lead_submissions (submission_no, form_month, channel_key, counselor_code', $submitApi, 'Public intake submit API should save channel_key with each submission.');
assert_channel_routing_contains("'&channel=' . rawurlencode(\$channelKey)", $submitApi, 'Success redirect should preserve channel context.');

assert_channel_routing_contains("qr_react_mount_html('success')", $success, 'Success page should be a React host.');
assert_channel_routing_contains('qr_load_channel_settings()', $successApi, 'Success API should load channel settings.');
assert_channel_routing_contains('qr_post_submit_settings_for_channel($channelSettings, $channelKey)', $successApi, 'Success API should use channel-specific post-submit content.');
assert_channel_routing_contains('qr_form_config_for_channel($channelSettings, $channelKey)', $successApi, 'Success API should use channel-specific form copy.');
assert_channel_routing_contains('returnFormUrl', $successApi, 'Success API should provide a return-to-form link with channel context.');

echo "channel routing tests passed\n";
