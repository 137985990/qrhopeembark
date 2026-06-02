<?php
declare(strict_types=1);

require __DIR__ . '/_bootstrap.php';

$body = qr_api_read_json_body();
qr_api_require_csrf($body);
$campaignId = (int)($body['campaignId'] ?? $body['id'] ?? 0);
$limit = (int)($body['limit'] ?? 20);
if ($campaignId <= 0) {
    qr_api_json_response(['ok' => false, 'error' => '请选择要处理的群发任务。'], 400);
}

try {
    $db = qr_db();
    $result = qr_process_mail_campaign($db, $campaignId, $limit);
    $db->close();
    qr_api_json_response(['ok' => true, 'result' => $result, 'message' => '已处理下一批邮件。']);
} catch (Throwable $throwable) {
    qr_api_json_response(['ok' => false, 'error' => '群发队列处理失败，请稍后重试。'], 500);
}
