<?php
declare(strict_types=1);

require __DIR__ . '/_bootstrap.php';

$body = qr_api_read_json_body();
qr_api_require_csrf($body);
$toEmail = trim((string)($body['toEmail'] ?? ''));
$template = isset($body['template']) && is_array($body['template']) ? $body['template'] : [];
$variables = [
    'submission_no' => 'TEST-0001',
    'counselor_code' => 'TST',
    'channel_key' => 'test',
    'channel_name' => '测试通道',
    'submitted_at' => date('Y-m-d H:i:s'),
    'form_month' => date('Y-m'),
    'parent_email' => $toEmail,
    'student_name' => '测试学生',
    'q_student_name' => '测试学生',
    'q_parent_email' => $toEmail,
];

$result = qr_send_mail_campaign_test($toEmail, [
    'subject' => (string)($template['subject'] ?? ''),
    'html_body' => (string)($template['htmlBody'] ?? $template['html_body'] ?? ''),
    'text_body' => (string)($template['textBody'] ?? $template['text_body'] ?? ''),
], $variables);

qr_api_json_response([
    'ok' => (bool)$result['sent'],
    'message' => $result['sent'] ? '测试邮件已发送。' : '测试邮件发送失败。',
    'error' => $result['sent'] ? null : (string)$result['error'],
], $result['sent'] ? 200 : 500);
