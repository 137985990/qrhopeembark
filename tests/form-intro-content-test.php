<?php
declare(strict_types=1);

$root = getenv('QR_REDIRECT_ROOT') ?: dirname(__DIR__);
require $root . '/bootstrap.php';

function fail_intro_content(string $message): void
{
    fwrite(STDERR, $message . "\n");
    exit(1);
}

function assert_intro_contains(string $needle, string $haystack, string $message): void
{
    if (strpos($haystack, $needle) === false) {
        fail_intro_content($message . "\nMissing: " . $needle);
    }
}

function assert_intro_not_contains(string $needle, string $haystack, string $message): void
{
    if (strpos($haystack, $needle) !== false) {
        fail_intro_content($message . "\nUnexpected: " . $needle);
    }
}

$defaults = qr_default_form_settings();
if (($defaults['show_advisor_code'] ?? null) !== 'On') {
    fail_intro_content('Default form settings should show advisor Code.');
}
if (($defaults['advisor_label'] ?? null) !== '招生顾问') {
    fail_intro_content('Default advisor label should be configurable and default to 招生顾问.');
}
if (!isset($defaults['intro_cards']) || count($defaults['intro_cards']) !== 3) {
    fail_intro_content('Default form settings should include three editable intro cards.');
}

$custom = qr_form_config([
    'title' => '公益讲座报名表',
    'headline' => 'AI 讲座',
    'description' => '讲座说明',
    'show_advisor_code' => 'Off',
    'advisor_label' => '报名渠道',
    'intro_cards' => [
        ['text' => '获取 Zoom 链接', 'visible' => 'On'],
        ['text' => '加入讲座交流群', 'visible' => 'On'],
        ['text' => '隐藏卡片', 'visible' => 'Off'],
        ['text' => '', 'visible' => 'On'],
    ],
    'questions' => qr_default_form_questions(),
]);
if (($custom['show_advisor_code'] ?? null) !== 'Off') {
    fail_intro_content('Form config should save advisor Code visibility.');
}
if (($custom['advisor_label'] ?? null) !== '报名渠道') {
    fail_intro_content('Form config should save advisor label.');
}
if (count($custom['intro_cards']) !== 3) {
    fail_intro_content('Form config should keep visible cards and hidden non-empty cards, dropping blank cards.');
}

$saveApi = (string)file_get_contents($root . '/api/admin/form-settings-save.php');
$intakeApi = (string)file_get_contents($root . '/api/public/intake.php');
$publicPage = (string)file_get_contents($root . '/admin-react/src/features/publicIntake/PublicIntakePage.tsx');
$reactFormSettings = (string)file_get_contents($root . '/admin-react/src/features/forms/FormSettingsPage.tsx');

foreach (['show_advisor_code', 'advisor_label', 'intro_cards'] as $key) {
    assert_intro_contains($key, $saveApi, 'Form settings save API should persist ' . $key . '.');
    assert_intro_contains($key, $reactFormSettings, 'React form settings should edit ' . $key . '.');
}
assert_intro_contains('添加展示内容', $reactFormSettings, 'React form settings should support dynamic intro card rows.');
assert_intro_contains('删除展示内容', $reactFormSettings, 'React form settings should include remove intro card controls.');
assert_intro_contains('show_advisor_code', $intakeApi, 'Public intake API should expose advisor Code visibility.');
assert_intro_contains('advisor_label', $intakeApi, 'Public intake API should expose the configured advisor label.');
assert_intro_contains('qr_visible_intro_cards($formConfig)', $intakeApi, 'Public intake API should return configured intro cards.');
assert_intro_contains('introCards.map', $publicPage, 'React public page should render configured intro cards.');
assert_intro_not_contains('<li>学生论文案例</li>', $publicPage, 'Public form should not hard-code old intro card copy.');

echo "form intro content tests passed\n";
