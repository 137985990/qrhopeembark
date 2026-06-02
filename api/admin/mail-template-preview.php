<?php
declare(strict_types=1);

require __DIR__ . '/_bootstrap.php';

$body = qr_api_read_json_body();
qr_api_require_csrf($body);
$template = isset($body['template']) && is_array($body['template']) ? $body['template'] : [];
$variables = isset($body['variables']) && is_array($body['variables']) ? $body['variables'] : [
    'submission_no' => 'GNC-0001',
    'counselor_code' => 'GNC',
    'channel_key' => 'project',
    'channel_name' => '默认通道',
    'submitted_at' => date('Y-m-d H:i:s'),
    'form_month' => date('Y-m'),
    'parent_email' => 'parent@example.com',
    'student_name' => '学生姓名',
    'q_student_name' => '学生姓名',
    'q_parent_email' => 'parent@example.com',
];

qr_api_json_response([
    'ok' => true,
    'rendered' => qr_render_mail_template([
        'subject' => (string)($template['subject'] ?? ''),
        'html_body' => (string)($template['htmlBody'] ?? $template['html_body'] ?? ''),
        'text_body' => (string)($template['textBody'] ?? $template['text_body'] ?? ''),
    ], $variables),
]);
