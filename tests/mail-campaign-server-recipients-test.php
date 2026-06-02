<?php
declare(strict_types=1);

$root = getenv('QR_REDIRECT_ROOT') ?: dirname(__DIR__);
$bootstrap = (string)file_get_contents($root . '/bootstrap.php');
$createApi = (string)file_get_contents($root . '/api/admin/mail-campaign-create.php');

function fail_mail_campaign_server_recipients(string $message): void
{
    fwrite(STDERR, $message . "\n");
    exit(1);
}

function assert_mail_campaign_server_recipients_contains(string $needle, string $haystack, string $message): void
{
    if (strpos($haystack, $needle) === false) {
        fail_mail_campaign_server_recipients($message . "\nMissing: " . $needle);
    }
}

function assert_mail_campaign_server_recipients_not_contains(string $needle, string $haystack, string $message): void
{
    if (strpos($haystack, $needle) !== false) {
        fail_mail_campaign_server_recipients($message . "\nUnexpected: " . $needle);
    }
}

assert_mail_campaign_server_recipients_contains('qr_fetch_mail_recipients($db, $filters)', $bootstrap, 'Campaign creation should derive allowed recipients from saved submission filters on the server.');
assert_mail_campaign_server_recipients_contains('$selectedSubmissionNos', $bootstrap, 'Campaign creation should only allow selected submission numbers from the server-derived recipient set.');
assert_mail_campaign_server_recipients_not_contains('$recipients = isset($body[\'recipients\'])', $createApi, 'Create API should not pass client-supplied recipient objects into campaign creation.');
assert_mail_campaign_server_recipients_contains('$selectedSubmissionNos', $createApi, 'Create API should accept selected submission numbers, not arbitrary recipient payloads.');

echo "mail campaign server recipient tests passed\n";
