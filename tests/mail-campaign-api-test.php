<?php
declare(strict_types=1);

$root = getenv('QR_REDIRECT_ROOT') ?: dirname(__DIR__);

function fail_mail_campaign_api(string $message): void
{
    fwrite(STDERR, $message . "\n");
    exit(1);
}

function assert_mail_campaign_api_file_exists(string $path, string $message): void
{
    if (!is_file($path)) {
        fail_mail_campaign_api($message . "\nMissing file: " . $path);
    }
}

function assert_mail_campaign_api_contains(string $needle, string $haystack, string $message): void
{
    if (strpos($haystack, $needle) === false) {
        fail_mail_campaign_api($message . "\nMissing: " . $needle);
    }
}

function assert_mail_campaign_api_not_contains(string $needle, string $haystack, string $message): void
{
    if (strpos($haystack, $needle) !== false) {
        fail_mail_campaign_api($message . "\nUnexpected: " . $needle);
    }
}

$endpoints = [
    'api/admin/mail-templates.php' => ['qr_ensure_mail_campaign_tables', 'SELECT id, name, subject'],
    'api/admin/mail-template-save.php' => ['qr_api_require_csrf($body)', 'INSERT INTO mail_templates', 'UPDATE mail_templates'],
    'api/admin/mail-template-delete.php' => ['qr_api_require_csrf($body)', 'DELETE FROM mail_templates'],
    'api/admin/mail-template-preview.php' => ['qr_api_require_csrf($body)', 'qr_render_mail_template'],
    'api/admin/mail-template-test.php' => ['qr_api_require_csrf($body)', 'qr_send_mail_campaign_test'],
    'api/admin/mail-recipient-options.php' => ['qr_load_channel_settings', 'SELECT code, name, active FROM counselors', 'lead_submissions'],
    'api/admin/mail-recipient-preview.php' => ['qr_api_require_csrf($body)', 'qr_fetch_mail_recipients'],
    'api/admin/mail-campaigns.php' => ['qr_ensure_mail_campaign_tables', 'mail_campaigns'],
    'api/admin/mail-campaign-create.php' => ['qr_api_require_csrf($body)', 'qr_create_mail_campaign'],
    'api/admin/mail-campaign-detail.php' => ['mail_campaign_recipients', 'campaign_id'],
    'api/admin/mail-campaign-process.php' => ['qr_api_require_csrf($body)', 'qr_process_mail_campaign'],
    'api/admin/mail-send-logs.php' => ['qr_fetch_mail_send_logs', 'mail_send_logs', 'pagination'],
];

foreach ($endpoints as $relativePath => $needles) {
    $path = $root . '/' . $relativePath;
    assert_mail_campaign_api_file_exists($path, $relativePath . ' should exist.');
    $source = (string)file_get_contents($path);
    assert_mail_campaign_api_contains("require __DIR__ . '/_bootstrap.php'", $source, $relativePath . ' should use admin API bootstrap.');
    assert_mail_campaign_api_not_contains('smtp_password', $source, $relativePath . ' must not expose SMTP password.');
    foreach ($needles as $needle) {
        assert_mail_campaign_api_contains($needle, $source, $relativePath . ' should include: ' . $needle);
    }
}

$contextApi = (string)file_get_contents($root . '/api/admin/context.php');
assert_mail_campaign_api_contains('mailCampaigns', $contextApi, 'Context API should list mail campaign feature.');

echo "mail campaign API tests passed\n";
