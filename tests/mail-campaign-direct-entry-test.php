<?php
declare(strict_types=1);

$root = getenv('QR_REDIRECT_ROOT') ?: dirname(__DIR__);
$entryPath = $root . '/admin/mail-campaigns.php';

function fail_mail_campaign_direct_entry(string $message): void
{
    fwrite(STDERR, $message . "\n");
    exit(1);
}

if (!is_file($entryPath)) {
    fail_mail_campaign_direct_entry('Direct mail campaign admin entry should exist.');
}

$entry = (string)file_get_contents($entryPath);
foreach (['qr_require_admin()', "qr_redirect(qr_admin_mail_campaigns_path())"] as $needle) {
    if (strpos($entry, $needle) === false) {
        fail_mail_campaign_direct_entry('Direct mail campaign entry should redirect safely through the existing admin path.' . "\nMissing: " . $needle);
    }
}

echo "mail campaign direct entry tests passed\n";
