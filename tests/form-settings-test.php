<?php
declare(strict_types=1);

$root = getenv('QR_REDIRECT_ROOT') ?: dirname(__DIR__);
require $root . '/bootstrap.php';

function fail_test(string $message): void
{
    fwrite(STDERR, $message . "\n");
    exit(1);
}

function assert_true($condition, string $message): void
{
    if (!$condition) {
        fail_test($message);
    }
}

function assert_same($expected, $actual, string $message): void
{
    if ($expected !== $actual) {
        fail_test($message . "\nExpected: " . var_export($expected, true) . "\nActual: " . var_export($actual, true));
    }
}

function assert_contains_text(string $needle, string $haystack, string $message): void
{
    if (strpos($haystack, $needle) === false) {
        fail_test($message . "\nMissing: " . $needle);
    }
}

foreach ([
    'qr_admin_form_settings_path',
    'qr_default_form_settings',
    'qr_load_form_settings',
    'qr_save_form_settings',
    'qr_normalize_form_month',
    'qr_form_config',
    'qr_default_form_questions',
    'qr_normalize_form_questions',
    'qr_visible_form_questions',
    'qr_submission_answers_to_text',
    'qr_parse_option_lines',
    'qr_submission_form_month_expr',
] as $functionName) {
    assert_true(function_exists($functionName), $functionName . ' should exist.');
}

assert_same('2026-05', qr_normalize_form_month('2026-05'), 'Valid form month should be kept.');
assert_true((bool)preg_match('/^\d{4}-\d{2}$/', qr_normalize_form_month('bad')), 'Invalid form month should fall back to a month key.');
assert_same(['AI', 'Business', 'STEM'], qr_parse_option_lines("AI\nBusiness\nAI\n\nSTEM"), 'Option parser should trim, dedupe, and drop blanks.');

$defaults = qr_default_form_settings();
assert_true(!isset($defaults['fields']), 'Default settings should not expose locked fixed fields.');
assert_same('学生姓名', $defaults['questions'][0]['label'], 'Default form should seed editable dynamic questions.');
assert_same('text', $defaults['questions'][0]['type'], 'Default student name question should be a text box.');
assert_same('select', $defaults['questions'][3]['type'], 'Default grade question should use the dropdown type.');
assert_same('checkboxes', $defaults['questions'][4]['type'], 'Default interest question should support multiple choice.');
assert_contains_text('AI/计算机', implode("\n", $defaults['questions'][4]['options']), 'Default interest options should be preserved as editable dynamic options.');

$customSettings = [
    'title' => '统一报名表',
    'headline' => '统一说明',
    'description' => '统一描述',
    'questions' => [
        ['label' => '学生姓名', 'type' => 'text', 'placeholder' => '请输入姓名', 'required' => 'On'],
        ['label' => '年级', 'type' => 'select', 'options' => "G9\nG10\nG11", 'required' => 'On'],
        ['label' => '想补充什么？', 'type' => 'textarea', 'placeholder' => '可填写目标方向', 'required' => 'On', 'visible' => 'On'],
        ['label' => '参加方式', 'type' => 'radio', 'options' => "线上\n线下", 'required' => 'On', 'visible' => 'On'],
        ['label' => '关注主题', 'type' => 'checkboxes', 'options' => ['AI', '升学'], 'required' => 'Off', 'visible' => 'On'],
        ['label' => '', 'placeholder' => '空问题会被忽略', 'required' => 'On'],
    ],
];
$config = qr_form_config($customSettings);
assert_same('统一报名表', $config['title'], 'Form config should use one global title.');
assert_same('学生姓名', $config['questions'][0]['label'], 'Dynamic questions should keep labels.');
assert_same('select', $config['questions'][1]['type'], 'Dynamic questions should support dropdown menus.');
assert_same(['G9', 'G10', 'G11'], $config['questions'][1]['options'], 'Dropdown options should normalize from lines.');
assert_same('textarea', $config['questions'][2]['type'], 'Dynamic questions should support paragraphs.');
assert_same(['线上', '线下'], $config['questions'][3]['options'], 'Radio options should normalize from lines.');
assert_same('checkboxes', $config['questions'][4]['type'], 'Dynamic questions should support multiple choice.');
assert_true(function_exists('qr_form_question_by_key'), 'Question lookup helper should exist.');
assert_same('参加方式', qr_form_question_by_key($config, $config['questions'][3]['key'])['label'], 'Question lookup should find configured questions.');
assert_same("想补充什么？：目标是 AI\n关注主题：AI、升学", qr_submission_answers_to_text([['label' => '想补充什么？', 'answer' => '目标是 AI'], ['label' => '关注主题', 'answer' => ['AI', '升学']]]), 'Submission answers should export as readable text.');

$bootstrapSource = (string)file_get_contents($root . '/bootstrap.php');
$intakeApi = (string)file_get_contents($root . '/api/public/intake.php');
$submitApi = (string)file_get_contents($root . '/api/public/intake-submit.php');
$publicPage = (string)file_get_contents($root . '/admin-react/src/features/publicIntake/PublicIntakePage.tsx');

assert_contains_text('function qr_validate_dynamic_submission', $bootstrapSource, 'Shared backend should validate dynamic questions.');
assert_contains_text('function qr_submission_answers_from_form', $bootstrapSource, 'Shared backend should convert dynamic answers for storage.');
assert_contains_text('qr_form_config_for_channel($channelSettings, $channelKey)', $intakeApi, 'Public intake API should load channel-specific dynamic form config.');
assert_contains_text('qr_visible_form_questions($formConfig)', $intakeApi, 'Public intake API should return visible dynamic questions.');
assert_contains_text('qr_validate_dynamic_submission', $submitApi, 'Public submit API should validate dynamic questions.');
assert_contains_text('form_month', $submitApi, 'Public submit API should save form_month.');
assert_contains_text('answers_json', $submitApi, 'Public submit API should save dynamic answers.');
assert_contains_text('PublicQuestion', $publicPage, 'React public page should render dynamic answer inputs.');
assert_true(strpos($publicPage . $intakeApi . $submitApi, 'qr_form_field_definitions()') === false, 'Public React flow should not render locked fixed fields.');

echo "form settings tests passed\n";
