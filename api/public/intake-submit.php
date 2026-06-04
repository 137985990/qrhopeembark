<?php
declare(strict_types=1);

require __DIR__ . '/../../bootstrap.php';

function qr_public_submit_install_json_error_guard(): void
{
    ob_start();
    register_shutdown_function(static function (): void {
        $error = error_get_last();
        $fatalTypes = [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR, E_USER_ERROR];
        if (!$error || !in_array((int)$error['type'], $fatalTypes, true)) {
            return;
        }

        while (ob_get_level() > 0) {
            ob_end_clean();
        }

        http_response_code(500);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['ok' => false, 'error' => '报名提交失败，请稍后重试。'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    });
}

function qr_public_submit_json_response(array $payload, int $statusCode = 200): void
{
    http_response_code($statusCode);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function qr_public_submit_read_json_body(): array
{
    $raw = file_get_contents('php://input');
    if (!is_string($raw) || trim($raw) === '') {
        return [];
    }

    $decoded = json_decode($raw, true);
    if (!is_array($decoded)) {
        qr_public_submit_json_response(['ok' => false, 'error' => '请求内容不是有效 JSON。'], 400);
    }

    return $decoded;
}

qr_public_submit_install_json_error_guard();

$body = qr_public_submit_read_json_body();
$code = qr_counselor_code((string)($body['code'] ?? ''));
$channelKey = qr_normalize_channel_key((string)($body['channelKey'] ?? ''));
$answers = isset($body['answers']) && is_array($body['answers']) ? $body['answers'] : [];
$csrfToken = isset($body['csrfToken']) ? (string)$body['csrfToken'] : '';

if ($code === '' || !preg_match('/^[A-Z0-9]{1,16}$/', $code)) {
    qr_public_submit_json_response(['ok' => false, 'error' => '无效的顾问编号。'], 400);
}

if (!qr_verify_csrf($csrfToken)) {
    qr_public_submit_json_response(['ok' => false, 'error' => '会话已过期，请刷新页面后重新提交。'], 419);
}

$channelSettings = qr_load_channel_settings();
$counselorChannelKeys = qr_channel_keys_for_counselor($channelSettings, $code);
if ($channelKey === '' || !in_array($channelKey, $counselorChannelKeys, true)) {
    qr_public_submit_json_response(['ok' => false, 'error' => '该报名表暂不可用，请返回重新选择。'], 400);
}

$formConfig = qr_form_config_for_channel($channelSettings, $channelKey);
$cleanAnswers = [];
$error = qr_validate_dynamic_submission($formConfig, $answers, $cleanAnswers);
if ($error !== '') {
    qr_public_submit_json_response(['ok' => false, 'error' => $error], 400);
}
$submissionAnswers = qr_submission_answers_from_form($formConfig, $cleanAnswers);

try {
    $mysqli = qr_db();
    $counselor = qr_fetch_counselor($mysqli, $code);
    if (!$counselor || (int)($counselor['active'] ?? 0) !== 1) {
        $mysqli->close();
        qr_public_submit_json_response(['ok' => false, 'error' => '该顾问链接暂不可用。'], 404);
    }

    qr_ensure_submission_form_month_column($mysqli);
    $formMonth = qr_normalize_form_month(null);
    $submissionNo = qr_next_submission_no($mysqli, $code);
    $answersJson = json_encode($submissionAnswers, JSON_UNESCAPED_UNICODE);
    $answerSummary = qr_submission_answers_to_text($submissionAnswers);
    $fid = qr_device_fingerprint();
    $ip = (string)($_SERVER['REMOTE_ADDR'] ?? '');
    $ua = (string)($_SERVER['HTTP_USER_AGENT'] ?? '');
    $stmt = $mysqli->prepare('INSERT INTO lead_submissions (submission_no, form_month, channel_key, counselor_code, answers_json, answer_summary, device_fingerprint, ip, user_agent) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)');
    $stmt->bind_param('sssssssss', $submissionNo, $formMonth, $channelKey, $code, $answersJson, $answerSummary, $fid, $ip, $ua);
    $stmt->execute();
    $successId = (int)$stmt->insert_id;
    $stmt->close();
    $mysqli->close();

    $email = qr_submission_email_from_answers($submissionAnswers);
    if ($email !== '') {
        $studentName = qr_submission_student_name($submissionAnswers);
        $recipientName = $studentName !== '' ? $studentName : '';
        qr_send_post_submit_email($email, $recipientName, $submissionNo, $code, $channelKey);
    }

    qr_public_submit_json_response([
        'ok' => true,
        'submissionNo' => $submissionNo,
        'successUrl' => qr_success_path() . '?c=' . rawurlencode($code) . '&sid=' . $successId . '&no=' . rawurlencode($submissionNo) . '&channel=' . rawurlencode($channelKey),
    ]);
} catch (Throwable $throwable) {
    if (isset($stmt) && $stmt instanceof mysqli_stmt) {
        $stmt->close();
    }
    if (isset($mysqli) && $mysqli instanceof mysqli) {
        $mysqli->close();
    }

    qr_public_submit_json_response(['ok' => false, 'error' => '报名提交失败，请稍后重试。'], 500);
}
