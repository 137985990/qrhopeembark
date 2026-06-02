<?php
declare(strict_types=1);

require __DIR__ . '/_bootstrap.php';

$body = qr_api_read_json_body();
qr_api_require_csrf($body);
$id = (int)($body['id'] ?? 0);
if ($id <= 0) {
    qr_api_json_response(['ok' => false, 'error' => '请选择要删除的模板。'], 400);
}

try {
    $db = qr_db();
    qr_ensure_mail_campaign_tables($db);
    $stmt = $db->prepare('DELETE FROM mail_templates WHERE id = ? LIMIT 1');
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $stmt->close();
    $db->close();

    qr_api_json_response(['ok' => true, 'message' => '邮件模板已删除。']);
} catch (Throwable $throwable) {
    qr_api_json_response(['ok' => false, 'error' => '邮件模板删除失败，请稍后刷新。'], 500);
}
