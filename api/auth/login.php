<?php
declare(strict_types=1);

require __DIR__ . '/../../bootstrap.php';

function qr_auth_api_json_response(array $payload, int $statusCode = 200): void
{
    http_response_code($statusCode);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function qr_auth_api_read_json_body(): array
{
    $raw = file_get_contents('php://input');
    if (!is_string($raw) || trim($raw) === '') {
        return [];
    }

    $decoded = json_decode($raw, true);
    if (!is_array($decoded)) {
        qr_auth_api_json_response(['ok' => false, 'error' => '请求内容不是有效 JSON。'], 400);
    }

    return $decoded;
}

if (qr_is_admin() || qr_is_counselor()) {
    qr_auth_api_json_response([
        'ok' => true,
        'redirectUrl' => qr_user_must_change_password()
            ? qr_change_password_path()
            : (qr_is_admin() ? qr_admin_react_path() . '#report' : qr_dashboard_path()),
    ]);
}

$body = qr_auth_api_read_json_body();
$csrfToken = isset($body['csrfToken']) ? (string)$body['csrfToken'] : (string)($body['csrf_token'] ?? '');
if (!qr_verify_csrf($csrfToken)) {
    qr_auth_api_json_response(['ok' => false, 'error' => '会话已过期，请刷新页面后重试。'], 419);
}

$username = trim((string)($body['username'] ?? ''));
$password = (string)($body['password'] ?? '');
$loginCode = qr_counselor_code($username);

if ($username === '' || $password === '') {
    qr_auth_api_json_response(['ok' => false, 'error' => '请输入账号和密码。'], 400);
}

if (strcasecmp($username, ADMIN_USER) === 0 && hash_equals(ADMIN_PASS, $password)) {
    qr_login_admin();
    qr_auth_api_json_response([
        'ok' => true,
        'role' => 'admin',
        'redirectUrl' => qr_admin_react_path() . '#report',
    ]);
}

try {
    $mysqli = qr_db();
    $stmt = $mysqli->prepare('SELECT code, name, active, password_hash, must_change_password FROM counselors WHERE code = ? LIMIT 1');
    $stmt->bind_param('s', $loginCode);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    $result->free();
    $stmt->close();

    if (!$row) {
        $mysqli->close();
        qr_auth_api_json_response(['ok' => false, 'error' => '账号或密码错误。'], 401);
    }

    if ((int)($row['active'] ?? 0) !== 1) {
        $mysqli->close();
        qr_auth_api_json_response(['ok' => false, 'error' => '该账号已停用，请联系管理员。'], 403);
    }

    if (!is_string($row['password_hash'] ?? null) || $row['password_hash'] === '' || !password_verify($password, (string)$row['password_hash'])) {
        $mysqli->close();
        qr_auth_api_json_response(['ok' => false, 'error' => '账号或密码错误。'], 401);
    }

    $update = $mysqli->prepare('UPDATE counselors SET last_login_at = NOW() WHERE code = ?');
    $update->bind_param('s', $loginCode);
    $update->execute();
    $update->close();
    $mysqli->close();

    qr_login_counselor($row);
    qr_auth_api_json_response([
        'ok' => true,
        'role' => 'counselor',
        'redirectUrl' => qr_user_must_change_password() ? qr_change_password_path() : qr_dashboard_path(),
    ]);
} catch (Throwable $throwable) {
    if (isset($stmt) && $stmt instanceof mysqli_stmt) {
        $stmt->close();
    }
    if (isset($mysqli) && $mysqli instanceof mysqli) {
        $mysqli->close();
    }

    qr_auth_api_json_response(['ok' => false, 'error' => '登录服务暂时不可用，请稍后重试。'], 500);
}
