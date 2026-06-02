<?php
declare(strict_types=1);

$root = getenv('QR_REDIRECT_ROOT') ?: dirname(__DIR__);

function fail_react_forms(string $message): void
{
    fwrite(STDERR, $message . "\n");
    exit(1);
}

function assert_react_forms_file_exists(string $path, string $message): void
{
    if (!is_file($path)) {
        fail_react_forms($message . "\nMissing file: " . $path);
    }
}

function assert_react_forms_contains(string $needle, string $haystack, string $message): void
{
    if (strpos($haystack, $needle) === false) {
        fail_react_forms($message . "\nMissing: " . $needle);
    }
}

function assert_react_forms_not_contains(string $needle, string $haystack, string $message): void
{
    if (strpos($haystack, $needle) !== false) {
        fail_react_forms($message . "\nUnexpected: " . $needle);
    }
}

$settingsApiPath = $root . '/api/admin/form-settings.php';
$saveApiPath = $root . '/api/admin/form-settings-save.php';
$apiHelperPath = $root . '/admin-react/src/api.ts';
$appPath = $root . '/admin-react/src/App.tsx';
$pagePath = $root . '/admin-react/src/features/forms/FormSettingsPage.tsx';

assert_react_forms_file_exists($settingsApiPath, 'React form settings API should exist.');
$settingsApi = (string)file_get_contents($settingsApiPath);
assert_react_forms_contains("require __DIR__ . '/_bootstrap.php'", $settingsApi, 'Form settings API should use admin API bootstrap.');
foreach (['qr_load_channel_settings()', 'qr_form_config_for_channel', 'qr_form_question_types()', 'qr_admin_form_preview_path()', 'selectedChannel', 'questionTypes'] as $needle) {
    assert_react_forms_contains($needle, $settingsApi, 'Form settings API should include: ' . $needle);
}
assert_react_forms_not_contains('smtp_password', $settingsApi, 'Form settings API must not expose SMTP password.');

assert_react_forms_file_exists($saveApiPath, 'React form settings save API should exist.');
$saveApi = (string)file_get_contents($saveApiPath);
assert_react_forms_contains("require __DIR__ . '/_bootstrap.php'", $saveApi, 'Form settings save API should use admin API bootstrap.');
assert_react_forms_contains('qr_api_require_csrf($body)', $saveApi, 'Form settings save API should require CSRF.');
foreach (['qr_form_config([', 'qr_save_form_settings($settings, $selectedChannel)', 'intro_cards', 'questions'] as $needle) {
    assert_react_forms_contains($needle, $saveApi, 'Form settings save API should include: ' . $needle);
}

assert_react_forms_file_exists($apiHelperPath, 'React API helper should exist.');
$apiHelper = (string)file_get_contents($apiHelperPath);
foreach (['fetchFormSettings', 'saveFormSettings', '/qr-redirect/api/admin/form-settings.php', '/qr-redirect/api/admin/form-settings-save.php'] as $needle) {
    assert_react_forms_contains($needle, $apiHelper, 'React API helper should include: ' . $needle);
}

assert_react_forms_file_exists($pagePath, 'React form settings page should exist.');
$page = (string)file_get_contents($pagePath);
foreach (['报名表设置', '选择通道', '当前报名表', '扫码页展示内容', '添加展示内容', '问题列表', '添加问题', '文本框', '段落', '单选', '多选', '下拉菜单', '保存报名表设置', '预览'] as $label) {
    assert_react_forms_contains($label, $page, 'React form settings page should include UI label: ' . $label);
}
assert_react_forms_not_contains('打开完整预览', $page, 'React form settings page should not route preview through the legacy PHP page.');
foreach (['Form', 'Input', 'Select', 'Switch', 'Card', 'Button', 'Popconfirm', 'Modal'] as $component) {
    assert_react_forms_contains($component, $page, 'React form settings page should use AntD component: ' . $component);
}
assert_react_forms_not_contains('问题 8', $page, 'React form settings page should not recreate old fixed eight-question design.');

assert_react_forms_file_exists($appPath, 'React app should exist.');
$app = (string)file_get_contents($appPath);
assert_react_forms_contains('FormSettingsPage', $app, 'React app should render the form settings page.');

echo "react form settings page tests passed\n";
