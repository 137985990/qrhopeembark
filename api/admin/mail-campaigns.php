<?php
declare(strict_types=1);

require __DIR__ . '/_bootstrap.php';

try {
    $db = qr_db();
    qr_ensure_mail_campaign_tables($db);
    $result = $db->query('SELECT c.id, c.name, c.template_id, t.name AS template_name, c.status, c.total_count, c.pending_count, c.sent_count, c.failed_count, c.created_by, c.created_at, c.updated_at FROM mail_campaigns c LEFT JOIN mail_templates t ON t.id = c.template_id ORDER BY c.created_at DESC, c.id DESC LIMIT 100');
    $campaigns = [];
    while ($row = $result->fetch_assoc()) {
        $campaigns[] = [
            'id' => (int)$row['id'],
            'name' => (string)$row['name'],
            'templateId' => (int)$row['template_id'],
            'templateName' => (string)($row['template_name'] ?? ''),
            'status' => (string)$row['status'],
            'totalCount' => (int)$row['total_count'],
            'pendingCount' => (int)$row['pending_count'],
            'sentCount' => (int)$row['sent_count'],
            'failedCount' => (int)$row['failed_count'],
            'createdBy' => (string)($row['created_by'] ?? ''),
            'createdAt' => (string)$row['created_at'],
            'updatedAt' => (string)$row['updated_at'],
        ];
    }
    $result->free();
    $db->close();

    qr_api_json_response(['ok' => true, 'campaigns' => $campaigns]);
} catch (Throwable $throwable) {
    qr_api_json_response(['ok' => false, 'error' => '群发任务暂时不可用，请稍后刷新。'], 500);
}
