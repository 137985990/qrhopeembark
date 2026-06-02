<?php
declare(strict_types=1);

$root = getenv('QR_REDIRECT_ROOT') ?: dirname(__DIR__);

function fail_test(string $message): void
{
    fwrite(STDERR, $message . "\n");
    exit(1);
}

function assert_contains_text(string $needle, string $haystack, string $message): void
{
    if (strpos($haystack, $needle) === false) {
        fail_test($message . "\nMissing: " . $needle);
    }
}

function assert_not_contains_text(string $needle, string $haystack, string $message): void
{
    if (strpos($haystack, $needle) !== false) {
        fail_test($message . "\nUnexpected: " . $needle);
    }
}

$bootstrap = (string)file_get_contents($root . '/bootstrap.php');
$legacyPage = (string)@file_get_contents($root . '/admin/form-settings.php');
$reactPage = (string)file_get_contents($root . '/admin-react/src/features/forms/FormSettingsPage.tsx');
$saveApi = (string)file_get_contents($root . '/api/admin/form-settings-save.php');

assert_contains_text('qr_admin_form_settings_path', $bootstrap, 'Bootstrap should expose the form settings admin path.');
assert_contains_text('报名表设置', $reactPage, 'React form settings page should exist.');
assert_contains_text("qr_admin_react_path() . '#forms'", $legacyPage, 'Legacy form settings page should redirect to React.');
assert_not_contains_text('name="month"', $reactPage, 'Form settings page should not distinguish monthly forms.');
assert_not_contains_text('copy_month', $reactPage, 'Form settings page should not copy monthly forms.');
assert_not_contains_text('设为当前启用', $reactPage, 'Form settings page should not have monthly activation.');
assert_contains_text('required', $reactPage, 'Form settings page should edit required flags.');
assert_contains_text('visible', $reactPage, 'Form settings page should edit visibility flags.');
assert_contains_text('options', $reactPage, 'Form settings page should edit options.');
assert_contains_text('添加问题', $reactPage, 'Form settings page should support adding questions.');
assert_contains_text('questionUsesOptions', $reactPage, 'Form settings page should track question type changes.');
assert_contains_text('questions', $saveApi, 'Form settings save API should save dynamic questions.');
assert_not_contains_text('qr_form_field_definitions()', $reactPage, 'Form settings page should not render locked fixed fields.');
assert_not_contains_text('学生姓名</h3>', $reactPage, 'Student name should not be a locked editor card.');
foreach (['文本框', '段落', '单选', '多选', '下拉菜单'] as $label) {
    assert_contains_text($label, $reactPage, 'Question editor should include type: ' . $label);
}
assert_not_contains_text('问题 8', $reactPage, 'Form settings page should not render the old fixed eight-question design.');
assert_contains_text('预览', $reactPage, 'Form settings page should include a preview panel.');
assert_not_contains_text('预览报名页', $reactPage, 'Form settings page should not show the old top-right public preview shortcut.');
assert_contains_text('保存报名表设置', $reactPage, 'Form settings page should provide save buttons.');

echo "form settings page tests passed\n";
