<?php
declare(strict_types=1);

require __DIR__ . '/../../bootstrap.php';

function qr_public_api_json_response(array $payload, int $statusCode = 200): void
{
    http_response_code($statusCode);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

$code = isset($_GET['c']) ? qr_counselor_code((string)$_GET['c']) : '';
if ($code === '' || !preg_match('/^[A-Z0-9]{1,16}$/', $code)) {
    qr_public_api_json_response(['ok' => false, 'error' => '无效的顾问编号。'], 400);
}

$channelSettings = qr_load_channel_settings();
$requestedChannel = isset($_GET['channel']) ? qr_normalize_channel_key((string)$_GET['channel']) : '';
$counselorChannelKeys = qr_channel_keys_for_counselor($channelSettings, $code);

try {
    $mysqli = qr_db();
    $counselor = qr_fetch_counselor($mysqli, $code);
    $mysqli->close();
    if (!$counselor || (int)($counselor['active'] ?? 0) !== 1) {
        qr_public_api_json_response(['ok' => false, 'error' => '该顾问链接暂不可用。'], 404);
    }

    if ($requestedChannel === '') {
        qr_capture_scan($code);
    } elseif (!in_array($requestedChannel, $counselorChannelKeys, true)) {
        qr_public_api_json_response(['ok' => false, 'error' => '该报名表暂不可用。'], 404);
    }
} catch (Throwable $throwable) {
    if (isset($mysqli) && $mysqli instanceof mysqli) {
        $mysqli->close();
    }
    qr_public_api_json_response(['ok' => false, 'error' => '页面暂时不可用，请稍后再试。'], 500);
}

if ($requestedChannel === '' && count($counselorChannelKeys) > 1) {
    $choices = [];
    foreach ($counselorChannelKeys as $choiceKey) {
        $choice = $channelSettings['channels'][$choiceKey] ?? [];
        $choiceForm = qr_form_config_for_channel($channelSettings, $choiceKey);
        $choices[] = [
            'key' => $choiceKey,
            'name' => (string)($choice['name'] ?? $choiceKey),
            'description' => trim((string)($choice['description'] ?? '')) !== '' ? (string)$choice['description'] : (string)$choiceForm['description'],
        ];
    }

    qr_public_api_json_response([
        'ok' => true,
        'mode' => 'chooser',
        'code' => $code,
        'copy' => [
            'eyebrow' => '报名入口',
            'title' => '请选择要填写的报名表',
            'description' => '请选择本次活动或项目对应的报名表。',
        ],
        'channelChoices' => $choices,
        'csrfToken' => qr_csrf_token(),
    ]);
}

$channelKey = qr_channel_key_for_counselor($channelSettings, $code, $requestedChannel !== '' ? $requestedChannel : null);
$formConfig = qr_form_config_for_channel($channelSettings, $channelKey);

qr_public_api_json_response([
    'ok' => true,
    'mode' => 'form',
    'code' => $code,
    'channelKey' => $channelKey,
    'channelName' => qr_channel_name($channelSettings, $channelKey),
    'formMonth' => qr_normalize_form_month(null),
    'csrfToken' => qr_csrf_token(),
    'config' => [
        'title' => (string)$formConfig['title'],
        'headline' => (string)$formConfig['headline'],
        'description' => (string)$formConfig['description'],
        'show_advisor_code' => (string)($formConfig['show_advisor_code'] ?? 'On'),
        'advisor_label' => (string)($formConfig['advisor_label'] ?? '招生顾问'),
        'showAdvisorCode' => ($formConfig['show_advisor_code'] ?? 'On') === 'On',
        'advisorLabel' => (string)($formConfig['advisor_label'] ?? '招生顾问'),
        'introCards' => qr_visible_intro_cards($formConfig),
        'questions' => qr_visible_form_questions($formConfig),
    ],
]);
