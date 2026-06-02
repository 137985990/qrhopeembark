<?php
declare(strict_types=1);

require __DIR__ . '/_bootstrap.php';

try {
    $db = qr_db();
    qr_ensure_submission_form_month_column($db);
    $channelSettings = qr_load_channel_settings();
    $monthExpr = qr_submission_form_month_expr();

    $counselors = [];
    $counselorResult = $db->query('SELECT code, name, active FROM counselors ORDER BY active DESC, code ASC');
    while ($row = $counselorResult->fetch_assoc()) {
        $counselors[] = ['code' => (string)$row['code'], 'name' => (string)($row['name'] ?? ''), 'active' => (int)$row['active'] === 1];
    }
    $counselorResult->free();

    $months = [];
    $monthResult = $db->query('SELECT DISTINCT ' . $monthExpr . ' AS month_key FROM lead_submissions ORDER BY month_key DESC LIMIT 48');
    while ($row = $monthResult->fetch_assoc()) {
        $month = (string)($row['month_key'] ?? '');
        if ($month !== '') {
            $months[] = $month;
        }
    }
    $monthResult->free();
    $db->close();

    qr_api_json_response([
        'ok' => true,
        'channels' => array_map(static fn($key, $name): array => ['key' => (string)$key, 'name' => (string)$name], array_keys(qr_channel_options($channelSettings)), array_values(qr_channel_options($channelSettings))),
        'counselors' => $counselors,
        'months' => $months,
    ]);
} catch (Throwable $throwable) {
    qr_api_json_response(['ok' => false, 'error' => '收件人筛选选项暂时不可用，请稍后刷新。'], 500);
}
