<?php
declare(strict_types=1);

require __DIR__ . '/../../bootstrap.php';

qr_require_admin();

function qr_api_json_response(array $payload, int $statusCode = 200): void
{
    http_response_code($statusCode);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function qr_api_read_json_body(): array
{
    $raw = file_get_contents('php://input');
    if (!is_string($raw) || trim($raw) === '') {
        return [];
    }

    $decoded = json_decode($raw, true);
    if (!is_array($decoded)) {
        qr_api_json_response(['ok' => false, 'error' => '请求内容不是有效 JSON。'], 400);
    }

    return $decoded;
}

function qr_api_request_token(array $body = []): ?string
{
    $headerToken = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null;
    if (is_string($headerToken) && $headerToken !== '') {
        return $headerToken;
    }

    $bodyToken = $body['csrf_token'] ?? $body['csrfToken'] ?? null;
    return is_string($bodyToken) ? $bodyToken : null;
}

function qr_api_require_csrf(array $body = []): void
{
    if (!qr_verify_csrf(qr_api_request_token($body))) {
        qr_api_json_response(['ok' => false, 'error' => '会话已过期，请刷新页面后重试。'], 419);
    }
}
