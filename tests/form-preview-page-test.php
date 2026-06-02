<?php
declare(strict_types=1);

$root = getenv('QR_REDIRECT_ROOT') ?: dirname(__DIR__);

function fail_form_preview_page(string $message): void
{
    fwrite(STDERR, $message . "\n");
    exit(1);
}

function assert_form_preview_page_contains(string $needle, string $haystack, string $message): void
{
    if (strpos($haystack, $needle) === false) {
        fail_form_preview_page($message . "\nMissing: " . $needle);
    }
}

function assert_form_preview_page_not_contains(string $needle, string $haystack, string $message): void
{
    if (strpos($haystack, $needle) !== false) {
        fail_form_preview_page($message . "\nUnexpected: " . $needle);
    }
}

$bootstrap = (string)file_get_contents($root . '/bootstrap.php');
$reactFormSettings = (string)file_get_contents($root . '/admin-react/src/features/forms/FormSettingsPage.tsx');
$formPreview = (string)@file_get_contents($root . '/admin/form-preview.php');

assert_form_preview_page_contains('qr_admin_form_preview_path', $bootstrap, 'Bootstrap should keep the legacy full form preview admin path helper for old links.');
assert_form_preview_page_contains("qr_admin_react_path() . '#forms'", $formPreview, 'Legacy form preview page should redirect to React form settings.');
assert_form_preview_page_contains('previewOpen', $reactFormSettings, 'React form settings should own preview modal state.');
assert_form_preview_page_contains('Modal title="报名表预览"', $reactFormSettings, 'React form settings should include an in-page preview modal.');
assert_form_preview_page_contains('<Preview config={config}', $reactFormSettings, 'React form settings should render preview from current settings.');
assert_form_preview_page_contains('react-admin-preview-field', $reactFormSettings, 'React preview should render dynamic questions.');
assert_form_preview_page_not_contains('打开完整预览', $reactFormSettings, 'React form settings should not send users to a PHP preview page.');
assert_form_preview_page_not_contains('method="post"', $formPreview, 'Legacy preview redirect must not submit data.');
assert_form_preview_page_not_contains('qr_capture_scan', $formPreview, 'Legacy preview redirect must not count scans.');

echo "form preview page tests passed\n";
