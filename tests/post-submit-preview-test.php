<?php
declare(strict_types=1);

$root = getenv('QR_REDIRECT_ROOT') ?: dirname(__DIR__);

function fail_post_submit_preview(string $message): void
{
    fwrite(STDERR, $message . "\n");
    exit(1);
}

function assert_post_submit_preview_contains(string $needle, string $haystack, string $message): void
{
    if (strpos($haystack, $needle) === false) {
        fail_post_submit_preview($message . "\nMissing: " . $needle);
    }
}

function assert_post_submit_preview_not_contains(string $needle, string $haystack, string $message): void
{
    if (strpos($haystack, $needle) !== false) {
        fail_post_submit_preview($message . "\nUnexpected: " . $needle);
    }
}

$reactPage = (string)file_get_contents($root . '/admin-react/src/features/postSubmit/PostSubmitPage.tsx');
$postSubmitApi = (string)file_get_contents($root . '/api/admin/post-submit.php');
$postSubmitSaveApi = (string)file_get_contents($root . '/api/admin/post-submit-save.php');
$bootstrap = (string)file_get_contents($root . '/bootstrap.php');
$css = (string)file_get_contents($root . '/admin-react/src/styles.css');

assert_post_submit_preview_contains('PostSubmitPreview', $reactPage, 'React post-submit page should render the success-page preview in React.');
assert_post_submit_preview_contains('预览提交后页面', $reactPage, 'React post-submit page should label the preview button clearly.');
assert_post_submit_preview_contains('setPreviewOpen(true)', $reactPage, 'Preview button should open the preview modal.');
assert_post_submit_preview_contains('Modal title="预览提交后页面"', $reactPage, 'Post-submit preview should be rendered in a modal layer.');
assert_post_submit_preview_not_contains('dangerouslySetInnerHTML', $reactPage, 'React post-submit preview should not inject server-rendered HTML.');
assert_post_submit_preview_not_contains('previewHtml', $postSubmitApi, 'Post-submit API should not return PHP-rendered preview HTML.');
assert_post_submit_preview_not_contains('previewHtml', $postSubmitSaveApi, 'Post-submit save API should not return PHP-rendered preview HTML.');
assert_post_submit_preview_not_contains('qr_admin_post_submit_preview', $bootstrap, 'Bootstrap should not keep a PHP-rendered post-submit preview helper.');
assert_post_submit_preview_not_contains('qr_meeting_info_success_html', $bootstrap, 'Bootstrap should not keep PHP success-page meeting modal HTML.');
assert_post_submit_preview_contains('qr_paper_case_links_inline_html', $bootstrap, 'Email rendering should still reuse paper-case link rendering.');
assert_post_submit_preview_not_contains('预览填表后页面', $reactPage, 'Post-submit admin page should not restore the removed top-right preview shortcut.');

foreach ([
    'settings.success_title',
    'settings.success_body',
    'settings.show_plan_pdf',
    'settings.show_paper_links',
    'settings.show_website_link',
    'settings.show_service_qr',
    'settings.show_group_qr',
    'settings.show_meeting_info',
    'settings.meeting_info_label',
    'settings.meeting_info_message',
    'data?.assets.serviceQrUrl',
    'data?.assets.groupQrUrl',
    'data?.assets.planPdfUrl',
] as $needle) {
    assert_post_submit_preview_contains($needle, $reactPage, 'React preview should render from structured setting: ' . $needle);
}

assert_post_submit_preview_contains('.react-admin-success-preview-card', $css, 'React CSS should style the success preview card.');
assert_post_submit_preview_contains('.react-admin-success-preview-qr-grid', $css, 'React CSS should style preview QR sections.');
assert_post_submit_preview_contains('.react-admin-preview-frame-modal', $css, 'React CSS should style the second-level preview modal.');

echo "post-submit preview tests passed\n";
