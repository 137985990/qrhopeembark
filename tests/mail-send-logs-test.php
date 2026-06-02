<?php
declare(strict_types=1);

$root = getenv('QR_REDIRECT_ROOT') ?: dirname(__DIR__);

function fail_mail_send_logs(string $message): void
{
    fwrite(STDERR, $message . "\n");
    exit(1);
}

function assert_mail_send_logs_file_exists(string $path, string $message): void
{
    if (!is_file($path)) {
        fail_mail_send_logs($message . "\nMissing file: " . $path);
    }
}

function assert_mail_send_logs_contains(string $needle, string $haystack, string $message): void
{
    if (strpos($haystack, $needle) === false) {
        fail_mail_send_logs($message . "\nMissing: " . $needle);
    }
}

$bootstrap = (string)file_get_contents($root . '/bootstrap.php');
$schema = (string)file_get_contents($root . '/sql/schema.sql');
$apiPath = $root . '/api/admin/mail-send-logs.php';

foreach ([
    'function qr_ensure_mail_send_log_table',
    'function qr_record_mail_send_log',
    'function qr_fetch_mail_send_logs',
    'mail_send_logs',
    "'post_submit_auto'",
    "'template_test'",
    "'campaign'",
    "'post_submit_queue'",
    'qr_record_mail_send_log([',
    'qr_send_campaign_mail_row(array $mailRow, string $source = \'campaign\'',
    'html_body MEDIUMTEXT NULL',
    'text_body MEDIUMTEXT NULL',
    'ALTER TABLE mail_send_logs ADD COLUMN html_body MEDIUMTEXT NULL',
    'ALTER TABLE mail_send_logs ADD COLUMN text_body MEDIUMTEXT NULL',
    'html_body, text_body',
    "'htmlBody' =>",
    "'textBody' =>",
    "'html_body' => \$mail->Body",
    "'text_body' => \$mail->AltBody",
    "'html_body' => (string)(\$mailRow['html_body'] ?? '')",
    "'text_body' => (string)(\$mailRow['text_body'] ?? '')",
] as $needle) {
    assert_mail_send_logs_contains($needle, $bootstrap, 'Mail send log helper should include: ' . $needle);
}

foreach ([
    'CREATE TABLE IF NOT EXISTS mail_send_logs',
    'source VARCHAR(32) NOT NULL',
    'status VARCHAR(24) NOT NULL',
    'recipient_email VARCHAR(255) NOT NULL',
    'subject_line VARCHAR(255) NULL',
    'submission_no VARCHAR(32) NULL',
    'campaign_id BIGINT NULL',
    'campaign_recipient_id BIGINT NULL',
    'html_body MEDIUMTEXT NULL',
    'text_body MEDIUMTEXT NULL',
    'INDEX idx_mail_send_logs_created_at',
] as $needle) {
    assert_mail_send_logs_contains($needle, $schema, 'Mail send log schema should include: ' . $needle);
}

assert_mail_send_logs_file_exists($apiPath, 'Mail send logs API should exist.');
$api = (string)file_get_contents($apiPath);
foreach ([
    "require __DIR__ . '/_bootstrap.php'",
    'qr_fetch_mail_send_logs',
    'source',
    'status',
    'dateFrom',
    'dateTo',
    'search',
    'pagination',
] as $needle) {
    assert_mail_send_logs_contains($needle, $api, 'Mail send logs API should include: ' . $needle);
}
assert_mail_send_logs_contains('smtp_password', $bootstrap, 'Bootstrap may use SMTP password for sending mail.');
if (strpos($api, 'smtp_password') !== false) {
    fail_mail_send_logs('Mail send logs API must not expose SMTP password.');
}

echo "mail send logs tests passed\n";
