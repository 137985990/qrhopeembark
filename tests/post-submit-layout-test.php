<?php
declare(strict_types=1);

$root = getenv('QR_REDIRECT_ROOT') ?: dirname(__DIR__);

function fail_post_submit_layout(string $message): void
{
    fwrite(STDERR, $message . "\n");
    exit(1);
}

function assert_post_submit_contains(string $needle, string $haystack, string $message): void
{
    if (strpos($haystack, $needle) === false) {
        fail_post_submit_layout($message . "\nMissing: " . $needle);
    }
}

function assert_post_submit_not_contains(string $needle, string $haystack, string $message): void
{
    if (strpos($haystack, $needle) !== false) {
        fail_post_submit_layout($message . "\nUnexpected: " . $needle);
    }
}

$reactPage = (string)file_get_contents($root . '/admin-react/src/features/postSubmit/PostSubmitPage.tsx');
$css = (string)file_get_contents($root . '/admin-react/src/styles.css');
$legacy = (string)file_get_contents($root . '/admin/post-submit.php');

assert_post_submit_contains('react-admin-post-submit-layout', $reactPage, 'React post-submit page should use a clear two-column workspace.');
assert_post_submit_contains('选择通道', $reactPage, 'Post-submit page should have a compact channel selector.');
assert_post_submit_not_contains('切换通道</button>', $reactPage, 'Post-submit channel selector should not require a separate switch button.');
assert_post_submit_contains('react-admin-post-submit-editor', $reactPage, 'Post-submit page should group text and switches in the main editor.');
assert_post_submit_contains('react-admin-post-submit-preview', $reactPage, 'Post-submit page should place preview and upload tools in a dedicated rail.');
foreach (['成功页内容', '相关会议信息', '素材', '保存文字与开关设置'] as $label) {
    assert_post_submit_contains($label, $reactPage, 'React post-submit page should include section label: ' . $label);
}
foreach (['自动回复邮件', '开启提交后自动发邮件', '邮件包含相关会议信息'] as $label) {
    assert_post_submit_not_contains($label, $reactPage, 'React post-submit page should not keep mail settings after moving them to the mail module: ' . $label);
}
assert_post_submit_contains('react-admin-asset-card', $reactPage, 'Each upload tool should be presented as an asset card.');
assert_post_submit_contains('Upload', $reactPage, 'React post-submit page should directly upload assets.');
assert_post_submit_contains("qr_admin_react_path() . '#post-submit'", $legacy, 'Legacy post-submit page should redirect to React.');
assert_post_submit_not_contains('<form', $legacy, 'Legacy post-submit page should not render PHP forms.');

assert_post_submit_contains('.react-admin-post-submit-layout', $css, 'React CSS should define the post-submit workspace.');
assert_post_submit_contains('.react-admin-post-submit-preview', $css, 'React CSS should define the asset rail.');
assert_post_submit_contains('.react-admin-asset-card', $css, 'React CSS should define reusable asset cards.');
assert_post_submit_contains('@media (max-width: 720px)', $css, 'React post-submit layout should collapse on smaller screens.');

echo "post-submit layout tests passed\n";
