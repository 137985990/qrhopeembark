<?php
declare(strict_types=1);

require __DIR__ . '/_bootstrap.php';

try {
    $channelSettings = qr_load_channel_settings();
    $activeChannel = qr_active_channel_key($channelSettings);
    $channelOptions = qr_channel_options($channelSettings, true);
    $channels = [];

    foreach ($channelOptions as $key => $name) {
        $channel = $channelSettings['channels'][$key] ?? [];
        $channels[] = [
            'key' => (string)$key,
            'name' => (string)$name,
            'description' => (string)($channel['description'] ?? ''),
            'active' => (($channel['active'] ?? 'On') === 'On'),
            'isDefault' => (string)$key === $activeChannel,
            'previewUrl' => qr_public_link('CLG') . '&channel=' . rawurlencode((string)$key),
        ];
    }

    qr_api_json_response([
        'ok' => true,
        'activeChannel' => $activeChannel,
        'channels' => $channels,
    ]);
} catch (Throwable $throwable) {
    qr_api_json_response(['ok' => false, 'error' => '通道数据暂时不可用，请稍后刷新。'], 500);
}
