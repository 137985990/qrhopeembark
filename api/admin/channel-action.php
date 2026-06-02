<?php
declare(strict_types=1);

require __DIR__ . '/_bootstrap.php';

function qr_api_channel_bool($value): bool
{
    return $value === true || $value === 1 || $value === '1' || $value === 'On' || $value === 'true';
}

function qr_api_channel_text($value, int $maxLength): string
{
    $text = trim((string)$value);
    if (function_exists('mb_substr')) {
        return mb_substr($text, 0, $maxLength, 'UTF-8');
    }

    return substr($text, 0, $maxLength);
}

$body = qr_api_read_json_body();
qr_api_require_csrf($body);
$action = (string)($body['action'] ?? '');
$channelSettings = qr_load_channel_settings();

try {
    if ($action === 'saveActiveChannel') {
        $selected = qr_normalize_channel_key((string)($body['activeChannel'] ?? ''));
        if (!isset($channelSettings['channels'][$selected]) || ($channelSettings['channels'][$selected]['active'] ?? 'On') === 'Off') {
            qr_api_json_response(['ok' => false, 'error' => '请选择一个启用中的通道。'], 422);
        }

        $channelSettings['active_channel'] = $selected;
        $saved = qr_save_channel_settings($channelSettings);
        qr_api_json_response([
            'ok' => $saved,
            'message' => $saved ? '默认通道已更新。' : '通道保存失败，请检查文件权限。',
            'error' => $saved ? null : '通道保存失败，请检查文件权限。',
        ], $saved ? 200 : 500);
    }

    if ($action === 'saveChannel') {
        $channel = isset($body['channel']) && is_array($body['channel']) ? $body['channel'] : $body;
        $originalKey = qr_normalize_channel_key((string)($channel['originalKey'] ?? $channel['original_key'] ?? ''));
        $newKey = qr_normalize_channel_key((string)($channel['key'] ?? $channel['channel_key'] ?? ''));
        $name = qr_api_channel_text($channel['name'] ?? '', 160);
        $description = qr_api_channel_text($channel['description'] ?? '', 2000);
        $isActive = qr_api_channel_bool($channel['active'] ?? true);

        if ($newKey === '' || $name === '') {
            qr_api_json_response(['ok' => false, 'error' => '请填写通道编号和通道名称。'], 422);
        }
        if ($originalKey !== '' && $originalKey !== $newKey && isset($channelSettings['channels'][$newKey])) {
            qr_api_json_response(['ok' => false, 'error' => '这个通道编号已存在，请换一个。'], 422);
        }

        $existing = $originalKey !== '' && isset($channelSettings['channels'][$originalKey])
            ? $channelSettings['channels'][$originalKey]
            : [
                'form' => qr_default_form_settings(),
                'post_submit' => qr_new_channel_post_submit_settings($channelSettings),
            ];
        $existing['name'] = $name;
        $existing['description'] = $description;
        $existing['active'] = $isActive ? 'On' : 'Off';

        if ($originalKey !== '' && $originalKey !== $newKey) {
            unset($channelSettings['channels'][$originalKey]);
            if (($channelSettings['active_channel'] ?? 'project') === $originalKey) {
                $channelSettings['active_channel'] = $newKey;
            }
            foreach ($channelSettings['counselor_channels'] as $code => $keys) {
                if (!is_array($keys)) {
                    continue;
                }
                $channelSettings['counselor_channels'][$code] = array_values(array_map(
                    static fn($key): string => (string)$key === $originalKey ? $newKey : (string)$key,
                    $keys
                ));
            }
        }

        $channelSettings['channels'][$newKey] = $existing;
        $saved = qr_save_channel_settings($channelSettings);
        qr_api_json_response([
            'ok' => $saved,
            'message' => $saved ? '通道已保存。' : '通道保存失败，请检查文件权限。',
            'error' => $saved ? null : '通道保存失败，请检查文件权限。',
        ], $saved ? 200 : 500);
    }

    qr_api_json_response(['ok' => false, 'error' => '未知的通道操作。'], 400);
} catch (Throwable $throwable) {
    qr_api_json_response(['ok' => false, 'error' => '通道操作暂时不可用，请稍后刷新。'], 500);
}
