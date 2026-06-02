<?php
declare(strict_types=1);

require __DIR__ . '/_bootstrap.php';

try {
    $channelSettings = qr_load_channel_settings();
    $selectedChannel = isset($_GET['channel']) ? qr_normalize_channel_key((string)$_GET['channel']) : qr_active_channel_key($channelSettings);
    if (!isset($channelSettings['channels'][$selectedChannel]) || ($channelSettings['channels'][$selectedChannel]['active'] ?? 'On') === 'Off') {
        $selectedChannel = qr_active_channel_key($channelSettings);
    }

    $config = qr_form_config_for_channel($channelSettings, $selectedChannel);
    $channels = [];
    foreach (qr_channel_options($channelSettings) as $key => $name) {
        $channels[] = [
            'key' => (string)$key,
            'name' => (string)$name,
        ];
    }

    qr_api_json_response([
        'ok' => true,
        'selectedChannel' => $selectedChannel,
        'channels' => $channels,
        'config' => $config,
        'questionTypes' => qr_form_question_types(),
        'previewUrl' => qr_admin_form_preview_path() . '?channel=' . rawurlencode($selectedChannel),
    ]);
} catch (Throwable $throwable) {
    qr_api_json_response(['ok' => false, 'error' => '报名表设置暂时不可用，请稍后刷新。'], 500);
}
