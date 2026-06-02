<?php
declare(strict_types=1);

require __DIR__ . '/_bootstrap.php';

$body = qr_api_read_json_body();
qr_api_require_csrf($body);
$filters = isset($body['filters']) && is_array($body['filters']) ? $body['filters'] : [];

try {
    $db = qr_db();
    $result = qr_fetch_mail_recipients($db, $filters);
    $db->close();
    qr_api_json_response(['ok' => true] + $result);
} catch (Throwable $throwable) {
    qr_api_json_response(['ok' => false, 'error' => '收件人预览暂时不可用，请稍后刷新。'], 500);
}
