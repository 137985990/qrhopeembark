<?php
declare(strict_types=1);

require __DIR__ . '/_bootstrap.php';

$body = qr_api_read_json_body();
qr_api_require_csrf($body);

$submissionNo = trim((string)($body['submissionNo'] ?? $body['submission_no'] ?? ''));
if ($submissionNo === '') {
    qr_api_json_response(['ok' => false, 'error' => '请选择要删除的报名记录。'], 400);
}

try {
    $mysqli = qr_db();
    $stmt = $mysqli->prepare('DELETE FROM lead_submissions WHERE submission_no = ? LIMIT 1');
    $stmt->bind_param('s', $submissionNo);
    $stmt->execute();
    $deleted = $stmt->affected_rows;
    $stmt->close();
    $mysqli->close();

    qr_api_json_response([
        'ok' => $deleted === 1,
        'deleted' => $deleted,
        'message' => $deleted === 1 ? '报名记录已删除。' : '未找到要删除的报名记录。',
    ], $deleted === 1 ? 200 : 404);
} catch (Throwable $throwable) {
    if (isset($stmt) && $stmt instanceof mysqli_stmt) {
        $stmt->close();
    }
    if (isset($mysqli) && $mysqli instanceof mysqli) {
        $mysqli->close();
    }
    qr_api_json_response(['ok' => false, 'error' => '报名记录删除失败，请稍后重试。'], 500);
}
