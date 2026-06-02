<?php
declare(strict_types=1);

$root = getenv('QR_REDIRECT_ROOT') ?: dirname(__DIR__);

function fail_mail_campaign_schema(string $message): void
{
    fwrite(STDERR, $message . "\n");
    exit(1);
}

function assert_mail_campaign_schema_contains(string $needle, string $haystack, string $message): void
{
    if (strpos($haystack, $needle) === false) {
        fail_mail_campaign_schema($message . "\nMissing: " . $needle);
    }
}

$bootstrap = (string)file_get_contents($root . '/bootstrap.php');
$schema = (string)file_get_contents($root . '/sql/schema.sql');

foreach ([
    'function qr_ensure_mail_campaign_tables',
    'mail_templates',
    'mail_campaigns',
    'mail_campaign_recipients',
    'mail_send_logs',
    'qr_submission_answer_map',
    'qr_submission_parent_email',
    'qr_submission_student_name',
    'qr_fetch_mail_recipients',
    'qr_render_mail_template',
    'qr_process_mail_campaign',
    'qr_fetch_mail_send_logs',
    '$rawChannel = trim((string)($filters[\'channel\'] ?? \'\'));',
    'if ($rawChannel !== \'\') {',
] as $needle) {
    assert_mail_campaign_schema_contains($needle, $bootstrap, 'Mail campaign helper should include: ' . $needle);
}

foreach ([
    'mail_templates',
    'mail_campaigns',
    'mail_campaign_recipients',
    'mail_send_logs',
    'recipient_email',
    'status VARCHAR(24)',
    'attempts INT',
] as $needle) {
    assert_mail_campaign_schema_contains($needle, $schema, 'Mail campaign schema should include: ' . $needle);
}

echo "mail campaign schema tests passed\n";
