<?php
declare(strict_types=1);

require __DIR__ . '/_bootstrap.php';

try {
    $db = qr_db();
    $payload = qr_fetch_mail_send_logs($db, [
        'source' => $_GET['source'] ?? '',
        'status' => $_GET['status'] ?? '',
        'dateFrom' => $_GET['dateFrom'] ?? '',
        'dateTo' => $_GET['dateTo'] ?? '',
        'search' => $_GET['search'] ?? '',
        'page' => $_GET['page'] ?? 1,
        'pageSize' => $_GET['pageSize'] ?? 20,
    ]);
    $db->close();

    qr_api_json_response([
        'ok' => true,
        'rows' => $payload['rows'],
        'pagination' => $payload['pagination'],
        'filters' => $payload['filters'],
        'options' => $payload['options'],
    ]);
} catch (Throwable $throwable) {
    if (isset($db) && $db instanceof mysqli) {
        $db->close();
    }
    qr_api_json_response(['ok' => false, 'error' => '邮件发送日志暂时不可用，请稍后刷新。'], 500);
}
