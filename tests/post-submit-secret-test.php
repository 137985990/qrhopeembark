<?php
declare(strict_types=1);

$root = getenv('QR_REDIRECT_ROOT') ?: dirname(__DIR__);
$reactPage = (string)file_get_contents($root . '/admin-react/src/features/postSubmit/PostSubmitPage.tsx');
$readApi = (string)file_get_contents($root . '/api/admin/post-submit.php');
$saveApi = (string)file_get_contents($root . '/api/admin/post-submit-save.php');
$legacyPage = (string)file_get_contents($root . '/admin/post-submit.php');

function fail_post_submit_secret(string $message): void
{
    fwrite(STDERR, $message . "\n");
    exit(1);
}

function assert_post_submit_secret_not_contains(string $needle, string $haystack, string $message): void
{
    if (strpos($haystack, $needle) !== false) {
        fail_post_submit_secret($message . "\nUnexpected: " . $needle);
    }
}

function assert_post_submit_secret_contains(string $needle, string $haystack, string $message): void
{
    if (strpos($haystack, $needle) === false) {
        fail_post_submit_secret($message . "\nMissing: " . $needle);
    }
}

foreach ([$reactPage, $readApi, $legacyPage] as $source) {
    assert_post_submit_secret_not_contains('smtp_password', $source, 'Post-submit browser-facing surfaces must not expose SMTP password.');
}
assert_post_submit_secret_not_contains('$_POST[\'smtp_password\']', $saveApi, 'Post-submit save API must not trust a browser-submitted SMTP password.');
assert_post_submit_secret_contains('$existing = qr_post_submit_settings_for_channel', $saveApi, 'Post-submit save API should preserve existing server-side settings.');
assert_post_submit_secret_contains('array_merge($existing, $editable)', $saveApi, 'Post-submit save API should merge editable fields into existing settings.');

echo "post-submit secret tests passed\n";
