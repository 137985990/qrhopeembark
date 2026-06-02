<?php
declare(strict_types=1);

$root = getenv('QR_REDIRECT_ROOT') ?: dirname(__DIR__);

function fail_react_post_submit(string $message): void
{
    fwrite(STDERR, $message . "\n");
    exit(1);
}

function assert_react_post_submit_file_exists(string $path, string $message): void
{
    if (!is_file($path)) {
        fail_react_post_submit($message . "\nMissing file: " . $path);
    }
}

function assert_react_post_submit_contains(string $needle, string $haystack, string $message): void
{
    if (strpos($haystack, $needle) === false) {
        fail_react_post_submit($message . "\nMissing: " . $needle);
    }
}

function assert_react_post_submit_not_contains(string $needle, string $haystack, string $message): void
{
    if (strpos($haystack, $needle) !== false) {
        fail_react_post_submit($message . "\nUnexpected: " . $needle);
    }
}

$settingsApiPath = $root . '/api/admin/post-submit.php';
$saveApiPath = $root . '/api/admin/post-submit-save.php';
$apiHelperPath = $root . '/admin-react/src/api.ts';
$appPath = $root . '/admin-react/src/App.tsx';
$pagePath = $root . '/admin-react/src/features/postSubmit/PostSubmitPage.tsx';

assert_react_post_submit_file_exists($settingsApiPath, 'React post-submit settings API should exist.');
$settingsApi = (string)file_get_contents($settingsApiPath);
assert_react_post_submit_contains("require __DIR__ . '/_bootstrap.php'", $settingsApi, 'Post-submit settings API should use admin API bootstrap.');
foreach ([
    'qr_load_channel_settings()',
    'qr_post_submit_settings_for_channel',
    'qr_service_qr_public_url',
    'qr_group_qr_public_url',
    'qr_plan_pdf_public_url',
    'selectedChannel',
] as $needle) {
    assert_react_post_submit_contains($needle, $settingsApi, 'Post-submit settings API should include: ' . $needle);
}
assert_react_post_submit_not_contains('previewHtml', $settingsApi, 'Post-submit settings API should not return PHP-rendered preview HTML.');
assert_react_post_submit_not_contains('smtp_password', $settingsApi, 'Post-submit settings read API must not expose SMTP password.');

assert_react_post_submit_file_exists($saveApiPath, 'React post-submit settings save API should exist.');
$saveApi = (string)file_get_contents($saveApiPath);
assert_react_post_submit_contains("require __DIR__ . '/_bootstrap.php'", $saveApi, 'Post-submit save API should use admin API bootstrap.');
assert_react_post_submit_contains('qr_api_require_csrf($body)', $saveApi, 'Post-submit save API should require CSRF.');
foreach ([
    'qr_post_submit_settings([',
    'qr_save_post_submit_settings($settings, $selectedChannel)',
    'success_title',
    'success_body',
    'show_plan_pdf',
    'show_paper_links',
    'paper_cases',
    'show_website_link',
    'show_service_qr',
    'show_group_qr',
    'show_meeting_info',
    'meeting_info_label',
    'meeting_info_message',
    'email_enabled',
    'email_subject',
    'email_intro',
    'email_custom_body',
    'email_include_plan_pdf',
    'email_include_paper_links',
    'email_include_website_link',
    'email_include_service_qr',
    'email_include_group_qr',
    'email_include_meeting_info',
] as $needle) {
    assert_react_post_submit_contains($needle, $saveApi, 'Post-submit save API should include: ' . $needle);
}
assert_react_post_submit_not_contains('smtp_password', $saveApi, 'Post-submit save API should preserve SMTP settings without exposing password literals.');

assert_react_post_submit_file_exists($apiHelperPath, 'React API helper should exist.');
$apiHelper = (string)file_get_contents($apiHelperPath);
foreach (['fetchPostSubmitSettings', 'savePostSubmitSettings', '/qr-redirect/api/admin/post-submit.php', '/qr-redirect/api/admin/post-submit-save.php'] as $needle) {
    assert_react_post_submit_contains($needle, $apiHelper, 'React API helper should include: ' . $needle);
}
assert_react_post_submit_not_contains('smtp_password', $apiHelper, 'React API helper must not include SMTP password fields.');

assert_react_post_submit_file_exists($pagePath, 'React post-submit settings page should exist.');
$page = (string)file_get_contents($pagePath);
foreach ([
    '提交表单后的内容管理',
    '选择通道',
    '成功页内容',
    '论文案例',
    '相关会议信息',
    '添加论文案例',
    '预览提交后页面',
    '保存文字与开关设置',
] as $label) {
    assert_react_post_submit_contains($label, $page, 'React post-submit page should include UI label: ' . $label);
}
foreach (['自动回复邮件', '开启提交后自动发邮件', '邮件标题', '邮件开头说明', '邮件补充内容', '邮件包含 PDF 下载'] as $label) {
    assert_react_post_submit_not_contains($label, $page, 'React post-submit page should move auto-reply mail controls to the mail module: ' . $label);
}
foreach (['Form', 'Input', 'Switch', 'Card', 'Button', 'Modal', 'Popconfirm', 'Select'] as $component) {
    assert_react_post_submit_contains($component, $page, 'React post-submit page should use AntD component: ' . $component);
}
assert_react_post_submit_not_contains('smtp_password', $page, 'React post-submit page must not handle SMTP password.');
assert_react_post_submit_contains('PostSubmitPreview', $page, 'React post-submit page should render preview in React.');
assert_react_post_submit_not_contains('dangerouslySetInnerHTML', $page, 'React post-submit page should not inject PHP preview HTML.');

assert_react_post_submit_file_exists($appPath, 'React app should exist.');
$app = (string)file_get_contents($appPath);
assert_react_post_submit_contains('PostSubmitPage', $app, 'React app should render the post-submit settings page.');

echo "react post-submit page tests passed\n";
