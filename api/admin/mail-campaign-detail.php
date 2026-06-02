<?php
declare(strict_types=1);

require __DIR__ . '/_bootstrap.php';

$campaignId = (int)($_GET['id'] ?? 0);
if ($campaignId <= 0) {
    qr_api_json_response(['ok' => false, 'error' => '请选择要查看的群发任务。'], 400);
}

try {
    $db = qr_db();
    qr_ensure_mail_campaign_tables($db);
    qr_update_mail_campaign_counts($db, $campaignId);

    $stmt = $db->prepare('SELECT c.id, c.name, c.template_id, t.name AS template_name, c.status, c.total_count, c.pending_count, c.sent_count, c.failed_count, c.created_by, c.created_at, c.updated_at FROM mail_campaigns c LEFT JOIN mail_templates t ON t.id = c.template_id WHERE c.id = ? LIMIT 1');
    $stmt->bind_param('i', $campaignId);
    $stmt->execute();
    $result = $stmt->get_result();
    $campaignRow = $result->fetch_assoc();
    $result->free();
    $stmt->close();
    if (!$campaignRow) {
        qr_api_json_response(['ok' => false, 'error' => '群发任务不存在。'], 404);
    }

    $stmt = $db->prepare('SELECT id, submission_no, channel_key, counselor_code, recipient_email, recipient_name, status, attempts, last_error, sent_at, created_at FROM mail_campaign_recipients WHERE campaign_id = ? ORDER BY id ASC LIMIT 1000');
    $stmt->bind_param('i', $campaignId);
    $stmt->execute();
    $rowsResult = $stmt->get_result();
    $recipients = [];
    while ($row = $rowsResult->fetch_assoc()) {
        $recipients[] = [
            'id' => (int)$row['id'],
            'submissionNo' => (string)($row['submission_no'] ?? ''),
            'channelKey' => (string)($row['channel_key'] ?? ''),
            'counselorCode' => (string)($row['counselor_code'] ?? ''),
            'recipientEmail' => (string)$row['recipient_email'],
            'recipientName' => (string)($row['recipient_name'] ?? ''),
            'status' => (string)$row['status'],
            'attempts' => (int)$row['attempts'],
            'lastError' => (string)($row['last_error'] ?? ''),
            'sentAt' => (string)($row['sent_at'] ?? ''),
            'createdAt' => (string)$row['created_at'],
        ];
    }
    $rowsResult->free();
    $stmt->close();
    $db->close();

    qr_api_json_response([
        'ok' => true,
        'campaign' => [
            'id' => (int)$campaignRow['id'],
            'name' => (string)$campaignRow['name'],
            'templateId' => (int)$campaignRow['template_id'],
            'templateName' => (string)($campaignRow['template_name'] ?? ''),
            'status' => (string)$campaignRow['status'],
            'totalCount' => (int)$campaignRow['total_count'],
            'pendingCount' => (int)$campaignRow['pending_count'],
            'sentCount' => (int)$campaignRow['sent_count'],
            'failedCount' => (int)$campaignRow['failed_count'],
            'createdBy' => (string)($campaignRow['created_by'] ?? ''),
            'createdAt' => (string)$campaignRow['created_at'],
            'updatedAt' => (string)$campaignRow['updated_at'],
        ],
        'recipients' => $recipients,
    ]);
} catch (Throwable $throwable) {
    qr_api_json_response(['ok' => false, 'error' => '群发任务详情暂时不可用，请稍后刷新。'], 500);
}
