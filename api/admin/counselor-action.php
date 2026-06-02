<?php
declare(strict_types=1);

require __DIR__ . '/_bootstrap.php';

function qr_api_counselor_bool($value): bool
{
    return $value === true || $value === 1 || $value === '1' || $value === 'On' || $value === 'true';
}

function qr_api_counselor_text($value, int $maxLength): string
{
    $text = trim((string)$value);
    if (function_exists('mb_substr')) {
        return mb_substr($text, 0, $maxLength, 'UTF-8');
    }

    return substr($text, 0, $maxLength);
}

function qr_api_counselor_payload(array $body): array
{
    $payload = isset($body['counselor']) && is_array($body['counselor']) ? $body['counselor'] : $body;
    return [
        'originalCode' => qr_counselor_code((string)($payload['originalCode'] ?? $payload['original_code'] ?? '')),
        'code' => qr_counselor_code((string)($payload['code'] ?? '')),
        'name' => qr_api_counselor_text($payload['name'] ?? '', 128),
        'remarks' => qr_api_counselor_text($payload['remarks'] ?? '', 2000),
        'active' => qr_api_counselor_bool($payload['active'] ?? true),
    ];
}

$body = qr_api_read_json_body();
qr_api_require_csrf($body);
$action = (string)($body['action'] ?? '');

try {
    $mysqli = qr_db();
    qr_ensure_submission_form_month_column($mysqli);

    if ($action === 'saveCounselor') {
        $form = qr_api_counselor_payload($body);
        $isEdit = $form['originalCode'] !== '';
        $errors = [];
        if ($form['code'] === '' || preg_match('/^[A-Z0-9]{1,16}$/', $form['code']) !== 1) {
            $errors[] = '顾问 Code 需为 1-16 位字母或数字。';
        }
        if ($form['name'] === '') {
            $errors[] = '请填写顾问姓名。';
        }

        if ($errors === []) {
            $stmt = $mysqli->prepare('SELECT COUNT(*) FROM counselors WHERE code = ? AND code <> ?');
            $excludeCode = $isEdit ? $form['originalCode'] : '';
            $stmt->bind_param('ss', $form['code'], $excludeCode);
            $stmt->execute();
            $stmt->bind_result($duplicateCount);
            $stmt->fetch();
            $stmt->close();
            if ((int)$duplicateCount > 0) {
                $errors[] = '该顾问 Code 已存在。';
            }
        }

        if ($errors !== []) {
            qr_api_json_response(['ok' => false, 'error' => implode("\n", $errors)], 422);
        }

        $active = $form['active'] ? 1 : 0;
        if ($isEdit) {
            $mysqli->begin_transaction();
            $stmt = $mysqli->prepare('UPDATE counselors SET code = ?, name = ?, remarks = ?, active = ? WHERE code = ?');
            $stmt->bind_param('sssis', $form['code'], $form['name'], $form['remarks'], $active, $form['originalCode']);
            $stmt->execute();
            $stmt->close();

            if ($form['code'] !== $form['originalCode']) {
                foreach (['scans_raw', 'unique_counts', 'lead_submissions'] as $table) {
                    $stmt = $mysqli->prepare('UPDATE ' . $table . ' SET counselor_code = ? WHERE counselor_code = ?');
                    $stmt->bind_param('ss', $form['code'], $form['originalCode']);
                    $stmt->execute();
                    $stmt->close();
                }
            }
            $mysqli->commit();
            qr_touch_refresh_version();
            qr_api_json_response(['ok' => true, 'message' => '顾问信息已更新。']);
        }

        $hash = qr_default_password_hash();
        $mustChange = 1;
        $stmt = $mysqli->prepare('INSERT INTO counselors (code, name, remarks, active, password_hash, must_change_password) VALUES (?, ?, ?, ?, ?, ?)');
        $stmt->bind_param('sssisi', $form['code'], $form['name'], $form['remarks'], $active, $hash, $mustChange);
        $stmt->execute();
        $stmt->close();
        qr_touch_refresh_version();
        qr_api_json_response(['ok' => true, 'message' => '顾问已新增，默认密码为 123456。']);
    }

    if ($action === 'toggleCounselor') {
        $targetCode = qr_counselor_code((string)($body['code'] ?? ''));
        if ($targetCode === '') {
            qr_api_json_response(['ok' => false, 'error' => '请选择要更新的顾问。'], 422);
        }
        $stmt = $mysqli->prepare('UPDATE counselors SET active = CASE WHEN active = 1 THEN 0 ELSE 1 END WHERE code = ?');
        $stmt->bind_param('s', $targetCode);
        $stmt->execute();
        $affected = $stmt->affected_rows;
        $stmt->close();
        qr_touch_refresh_version();
        qr_api_json_response(['ok' => true, 'message' => $affected > 0 ? '顾问状态已更新。' : '未找到这个顾问。']);
    }

    if ($action === 'resetPassword') {
        $targetCode = qr_counselor_code((string)($body['code'] ?? ''));
        if ($targetCode === '') {
            qr_api_json_response(['ok' => false, 'error' => '请选择要重置密码的顾问。'], 422);
        }
        $hash = qr_default_password_hash();
        $stmt = $mysqli->prepare('UPDATE counselors SET password_hash = ?, must_change_password = 1 WHERE code = ?');
        $stmt->bind_param('ss', $hash, $targetCode);
        $stmt->execute();
        $stmt->close();
        qr_touch_refresh_version();
        qr_api_json_response(['ok' => true, 'message' => '已重置为默认密码 123456，下次登录必须修改。']);
    }

    if ($action === 'saveCounselorChannels') {
        $targetCodes = [];
        if (isset($body['codes']) && is_array($body['codes'])) {
            foreach ($body['codes'] as $rawCode) {
                $code = qr_counselor_code((string)$rawCode);
                if ($code !== '') {
                    $targetCodes[] = $code;
                }
            }
        } else {
            $targetCode = qr_counselor_code((string)($body['code'] ?? ''));
            if ($targetCode !== '') {
                $targetCodes[] = $targetCode;
            }
        }
        $targetCodes = array_values(array_unique($targetCodes));
        $rawKeys = isset($body['channelKeys']) && is_array($body['channelKeys']) ? $body['channelKeys'] : [];
        $channelSettings = qr_load_channel_settings();
        $channelKeys = [];
        foreach ($rawKeys as $rawKey) {
            $channelKey = qr_normalize_channel_key((string)$rawKey);
            if (isset($channelSettings['channels'][$channelKey]) && ($channelSettings['channels'][$channelKey]['active'] ?? 'On') === 'On') {
                $channelKeys[] = $channelKey;
            }
        }
        $channelKeys = array_values(array_unique($channelKeys));

        if ($targetCodes === []) {
            qr_api_json_response(['ok' => false, 'error' => '请选择要更新的顾问。'], 422);
        }
        if ($channelKeys === []) {
            qr_api_json_response(['ok' => false, 'error' => '请至少选择一个启用中的报名表。'], 422);
        }

        foreach ($targetCodes as $targetCode) {
            $channelSettings['counselor_channels'][$targetCode] = $channelKeys;
        }
        $saved = qr_save_channel_settings($channelSettings);
        if ($saved) {
            qr_touch_refresh_version();
        }
        qr_api_json_response([
            'ok' => $saved,
            'message' => $saved ? (count($targetCodes) > 1 ? '顾问报名表通道已批量更新。' : '顾问报名表通道已更新。') : '顾问报名表通道保存失败，请检查文件权限。',
            'error' => $saved ? null : '顾问报名表通道保存失败，请检查文件权限。',
        ], $saved ? 200 : 500);
    }

    qr_api_json_response(['ok' => false, 'error' => '未知的顾问操作。'], 400);
} catch (Throwable $throwable) {
    if (isset($mysqli) && $mysqli instanceof mysqli) {
        try {
            $mysqli->rollback();
        } catch (Throwable $rollbackError) {
        }
        $mysqli->close();
    }

    qr_api_json_response(['ok' => false, 'error' => '顾问操作暂时不可用，请稍后刷新。'], 500);
}
