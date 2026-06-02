<?php
declare(strict_types=1);

require __DIR__ . '/_bootstrap.php';

try {
    $db = qr_db();
    qr_ensure_mail_campaign_tables($db);
    $result = $db->query('SELECT id, name, subject, html_body, text_body, active, created_at, updated_at FROM mail_templates ORDER BY updated_at DESC, id DESC');
    $templates = [];
    while ($row = $result->fetch_assoc()) {
        $templates[] = [
            'id' => (int)$row['id'],
            'name' => (string)$row['name'],
            'subject' => (string)$row['subject'],
            'htmlBody' => (string)$row['html_body'],
            'textBody' => (string)($row['text_body'] ?? ''),
            'active' => (int)$row['active'] === 1,
            'createdAt' => (string)$row['created_at'],
            'updatedAt' => (string)$row['updated_at'],
        ];
    }
    $result->free();
    $db->close();

    qr_api_json_response([
        'ok' => true,
        'templates' => $templates,
        'variables' => qr_mail_campaign_template_variables(),
    ]);
} catch (Throwable $throwable) {
    qr_api_json_response(['ok' => false, 'error' => '邮件模板暂时不可用，请稍后刷新。'], 500);
}
