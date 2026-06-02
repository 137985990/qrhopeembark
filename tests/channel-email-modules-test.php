<?php
declare(strict_types=1);

$root = getenv('QR_REDIRECT_ROOT') ?: dirname(__DIR__);

function fail_email_modules(string $message): void
{
    fwrite(STDERR, $message . "\n");
    exit(1);
}

function assert_email_modules_contains(string $needle, string $haystack, string $message): void
{
    if (strpos($haystack, $needle) === false) {
        fail_email_modules($message . "\nMissing: " . $needle);
    }
}

$bootstrap = (string)file_get_contents($root . '/bootstrap.php');
$postSubmitReact = (string)file_get_contents($root . '/admin-react/src/features/postSubmit/PostSubmitPage.tsx');
$mailReact = (string)file_get_contents($root . '/admin-react/src/features/mailCampaigns/MailCampaignsPage.tsx');
$postSubmitSaveApi = (string)file_get_contents($root . '/api/admin/post-submit-save.php');

foreach (['email_subject', 'email_intro', 'email_custom_body', 'email_include_plan_pdf', 'email_include_paper_links', 'email_include_website_link', 'email_include_service_qr', 'email_include_group_qr', 'email_include_meeting_info'] as $key) {
    assert_email_modules_contains("'" . $key . "'", $bootstrap, 'Default post-submit settings should include ' . $key . '.');
    assert_email_modules_contains($key, $mailReact, 'React mail page should edit auto-reply setting ' . $key . '.');
    assert_email_modules_contains($key, $postSubmitSaveApi, 'Post-submit save API should persist ' . $key . '.');
}
foreach (['email_subject', 'email_intro', 'email_custom_body'] as $key) {
    if (strpos($postSubmitReact, $key) !== false) {
        fail_email_modules('React post-submit page should not keep auto-reply setting ' . $key . '.');
    }
}

assert_email_modules_contains('qr_format_post_submit_template', $bootstrap, 'Email should support simple templates.');
assert_email_modules_contains("email_subject'", $bootstrap, 'Send mail should use configured email subject.');
assert_email_modules_contains("email_include_plan_pdf", $bootstrap, 'Email body should conditionally include PDF.');
assert_email_modules_contains("email_include_paper_links", $bootstrap, 'Email body should conditionally include paper links.');
assert_email_modules_contains("email_include_website_link", $bootstrap, 'Email body should conditionally include website link.');
assert_email_modules_contains("email_include_meeting_info", $bootstrap, 'Email body should conditionally include meeting info.');

$schema = (string)file_get_contents($root . '/sql/schema.sql');
foreach ([
    'CREATE TABLE IF NOT EXISTS mail_templates',
    'CREATE TABLE IF NOT EXISTS mail_campaigns',
    'CREATE TABLE IF NOT EXISTS mail_campaign_recipients',
    'idx_campaign_recipients_status',
] as $needle) {
    assert_email_modules_contains($needle, $schema, 'Mail campaign schema should include: ' . $needle);
}

echo "channel email modules tests passed\n";
