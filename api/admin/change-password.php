<?php
declare(strict_types=1);

require __DIR__ . '/../../bootstrap.php';

qr_require_login();

function qr_account_api_json_response(array $payload, int $statusCode = 200): void
{
    http_response_code($statusCode);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function qr_account_api_read_json_body(): array
{
    $raw = file_get_contents('php://input');
    if (!is_string($raw) || trim($raw) === '') {
        return [];
    }

    $decoded = json_decode($raw, true);
    if (!is_array($decoded)) {
        qr_account_api_json_response(['ok' => false, 'error' => '请求内容不是有效 JSON。'], 400);
    }

    return $decoded;
}

$body = qr_account_api_read_json_body();
$token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($body['csrfToken'] ?? $body['csrf_token'] ?? null);
if (!qr_verify_csrf(is_string($token) ? $token : null)) {
    qr_account_api_json_response(['ok' => false, 'error' => '会话已过期，请刷新页面后重试。'], 419);
}

$currentPassword = (string)($body['currentPassword'] ?? $body['current_password'] ?? '');
$newPassword = (string)($body['newPassword'] ?? $body['new_password'] ?? '');
$confirmPassword = (string)($body['confirmPassword'] ?? $body['confirm_password'] ?? '');

if (strlen($newPassword) < 6) {
    qr_account_api_json_response(['ok' => false, 'error' => '新密码至少需要 6 位。'], 400);
}
if ($newPassword !== $confirmPassword) {
    qr_account_api_json_response(['ok' => false, 'error' => '两次输入的新密码不一致。'], 400);
}
if ($currentPassword === $newPassword) {
    qr_account_api_json_response(['ok' => false, 'error' => '新密码不能与当前密码相同。'], 400);
}

if (qr_is_admin()) {
    if (!hash_equals(ADMIN_PASS, $currentPassword)) {
        qr_account_api_json_response(['ok' => false, 'error' => '当前管理员密码不正确。'], 400);
    }
    if (!qr_update_admin_password($newPassword)) {
        qr_account_api_json_response(['ok' => false, 'error' => '管理员密码更新失败，请稍后重试。'], 500);
    }
    qr_account_api_json_response(['ok' => true, 'message' => '管理员密码已更新。', 'redirectUrl' => qr_admin_react_path() . '#report']);
}

try {
    $db = qr_db();
    $code = qr_current_counselor_code();
    $stmt = $db->prepare('SELECT password_hash FROM counselors WHERE code = ? LIMIT 1');
    $stmt->bind_param('s', $code);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    $result->free();
    $stmt->close();

    if (!$row || !password_verify($currentPassword, (string)($row['password_hash'] ?? ''))) {
        $db->close();
        qr_account_api_json_response(['ok' => false, 'error' => '当前密码不正确。'], 400);
    }

    $hash = password_hash($newPassword, PASSWORD_DEFAULT);
    $update = $db->prepare('UPDATE counselors SET password_hash = ?, must_change_password = 0 WHERE code = ?');
    $update->bind_param('ss', $hash, $code);
    $update->execute();
    $update->close();
    $db->close();

    $_SESSION['qr_must_change_password'] = false;
    qr_account_api_json_response(['ok' => true, 'message' => '密码修改成功。', 'redirectUrl' => qr_dashboard_path()]);
} catch (Throwable $throwable) {
    if (isset($db) && $db instanceof mysqli) {
        $db->close();
    }
    qr_account_api_json_response(['ok' => false, 'error' => '密码暂时无法修改，请稍后再试。'], 500);
}
