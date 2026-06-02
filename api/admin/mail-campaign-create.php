<?php
declare(strict_types=1);

require __DIR__ . '/_bootstrap.php';

$body = qr_api_read_json_body();
qr_api_require_csrf($body);
$templateId = (int)($body['templateId'] ?? 0);
$name = trim((string)($body['name'] ?? ''));
$filters = isset($body['filters']) && is_array($body['filters']) ? $body['filters'] : [];
$selectedSubmissionNos = isset($body['selectedSubmissionNos']) && is_array($body['selectedSubmissionNos']) ? $body['selectedSubmissionNos'] : [];

try {
    $db = qr_db();
    $campaign = qr_create_mail_campaign($db, $templateId, $name, $filters, $selectedSubmissionNos);
    $db->close();
    qr_api_json_response(['ok' => true, 'campaign' => $campaign, 'message' => '群发任务已创建，邮件已进入队列。']);
} catch (Throwable $throwable) {
    qr_api_json_response(['ok' => false, 'error' => $throwable->getMessage() ?: '群发任务创建失败。'], 500);
}
