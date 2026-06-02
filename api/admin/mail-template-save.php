<?php
declare(strict_types=1);

require __DIR__ . '/_bootstrap.php';

$body = qr_api_read_json_body();
qr_api_require_csrf($body);
$template = isset($body['template']) && is_array($body['template']) ? $body['template'] : [];

$id = (int)($template['id'] ?? 0);
$name = trim((string)($template['name'] ?? ''));
$subject = trim((string)($template['subject'] ?? ''));
$htmlBody = trim((string)($template['htmlBody'] ?? $template['html_body'] ?? ''));
$textBody = trim((string)($template['textBody'] ?? $template['text_body'] ?? ''));
$active = !empty($template['active']) ? 1 : 0;

if ($name === '' || $subject === '' || $htmlBody === '') {
    qr_api_json_response(['ok' => false, 'error' => '请填写模板名称、邮件标题和邮件正文。'], 400);
}

try {
    $db = qr_db();
    qr_ensure_mail_campaign_tables($db);
    if ($id > 0) {
        $stmt = $db->prepare('UPDATE mail_templates SET name = ?, subject = ?, html_body = ?, text_body = ?, active = ? WHERE id = ?');
        $stmt->bind_param('ssssii', $name, $subject, $htmlBody, $textBody, $active, $id);
        $stmt->execute();
        $stmt->close();
    } else {
        $stmt = $db->prepare('INSERT INTO mail_templates (name, subject, html_body, text_body, active) VALUES (?, ?, ?, ?, ?)');
        $stmt->bind_param('ssssi', $name, $subject, $htmlBody, $textBody, $active);
        $stmt->execute();
        $id = (int)$db->insert_id;
        $stmt->close();
    }
    $db->close();

    qr_api_json_response(['ok' => true, 'id' => $id, 'message' => '邮件模板已保存。']);
} catch (Throwable $throwable) {
    qr_api_json_response(['ok' => false, 'error' => '邮件模板保存失败，请稍后刷新。'], 500);
}
