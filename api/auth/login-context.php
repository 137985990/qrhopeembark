<?php
declare(strict_types=1);

require __DIR__ . '/../../bootstrap.php';

qr_start_session();

$notice = qr_get_flash('notice');

http_response_code(200);
header('Content-Type: application/json; charset=utf-8');
echo json_encode([
    'ok' => true,
    'csrfToken' => qr_csrf_token(),
    'notice' => $notice,
    'basePath' => qr_base_path(),
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
