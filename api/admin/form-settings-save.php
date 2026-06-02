<?php
declare(strict_types=1);

require __DIR__ . '/_bootstrap.php';

function qr_api_form_text($value, int $maxLength): string
{
    $text = trim((string)$value);
    if (function_exists('mb_substr')) {
        return mb_substr($text, 0, $maxLength, 'UTF-8');
    }

    return substr($text, 0, $maxLength);
}

function qr_api_on_off($value): string
{
    return ($value === true || $value === 1 || $value === '1' || $value === 'On' || $value === 'true') ? 'On' : 'Off';
}

$body = qr_api_read_json_body();
qr_api_require_csrf($body);
$channelSettings = qr_load_channel_settings();
$selectedChannel = qr_normalize_channel_key((string)($body['channel'] ?? $body['selectedChannel'] ?? ''));
if (!isset($channelSettings['channels'][$selectedChannel]) || ($channelSettings['channels'][$selectedChannel]['active'] ?? 'On') === 'Off') {
    $selectedChannel = qr_active_channel_key($channelSettings);
}
$config = isset($body['config']) && is_array($body['config']) ? $body['config'] : [];

$introCards = [];
foreach (isset($config['intro_cards']) && is_array($config['intro_cards']) ? $config['intro_cards'] : [] as $card) {
    if (!is_array($card)) {
        continue;
    }
    $introCards[] = [
        'text' => qr_api_form_text($card['text'] ?? '', 600),
        'visible' => qr_api_on_off($card['visible'] ?? 'On'),
    ];
}

$questions = [];
foreach (isset($config['questions']) && is_array($config['questions']) ? $config['questions'] : [] as $question) {
    if (!is_array($question)) {
        continue;
    }
    $questions[] = [
        'key' => qr_api_form_text($question['key'] ?? '', 64),
        'type' => qr_api_form_text($question['type'] ?? 'text', 32),
        'label' => qr_api_form_text($question['label'] ?? '', 240),
        'placeholder' => qr_api_form_text($question['placeholder'] ?? '', 300),
        'visible' => qr_api_on_off($question['visible'] ?? 'On'),
        'required' => qr_api_on_off($question['required'] ?? 'Off'),
        'options' => isset($question['options']) && is_array($question['options']) ? $question['options'] : [],
    ];
}

$settings = qr_form_config([
    'title' => qr_api_form_text($config['title'] ?? '', 240),
    'headline' => qr_api_form_text($config['headline'] ?? '', 1000),
    'description' => qr_api_form_text($config['description'] ?? '', 2000),
    'show_advisor_code' => qr_api_on_off($config['show_advisor_code'] ?? 'On'),
    'advisor_label' => qr_api_form_text($config['advisor_label'] ?? '', 120),
    'intro_cards' => $introCards,
    'questions' => $questions,
]);

try {
    $saved = qr_save_form_settings($settings, $selectedChannel);
    qr_api_json_response([
        'ok' => $saved,
        'message' => $saved ? '报名表设置已保存。' : '报名表设置保存失败，请检查文件权限。',
        'error' => $saved ? null : '报名表设置保存失败，请检查文件权限。',
        'config' => $settings,
    ], $saved ? 200 : 500);
} catch (Throwable $throwable) {
    qr_api_json_response(['ok' => false, 'error' => '报名表设置保存失败，请稍后刷新。'], 500);
}
