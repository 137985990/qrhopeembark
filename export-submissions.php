<?php
declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

qr_require_login();

$month = isset($_GET['month']) && preg_match('/^\d{4}-\d{2}$/', (string)$_GET['month']) ? (string)$_GET['month'] : '';
$scope = isset($_GET['scope']) ? (string)$_GET['scope'] : '';
$counselorFilter = isset($_GET['counselor']) ? qr_counselor_code((string)$_GET['counselor']) : '';
if ($counselorFilter !== '' && !preg_match('/^[A-Z0-9]{1,16}$/', $counselorFilter)) {
    $counselorFilter = '';
}
$channelSettings = qr_load_channel_settings();
$selectedChannel = isset($_GET['channel']) ? qr_normalize_channel_key((string)$_GET['channel']) : '';
if ($selectedChannel !== '' && !isset($channelSettings['channels'][$selectedChannel])) {
    $selectedChannel = '';
}
$channelFilter = $selectedChannel;
$isAdmin = qr_is_admin();
$code = qr_current_counselor_code();
if ($month === '') {
    $month = qr_normalize_form_month(null);
}

$monthExpr = qr_submission_form_month_expr();
$channelExpr = qr_submission_channel_expr();
$sql = 'SELECT submission_no, ' . $monthExpr . ' AS form_month, ' . $channelExpr . ' AS channel_key, counselor_code, answers_json, answer_summary, submitted_at FROM lead_submissions WHERE ' . $monthExpr . ' = ?';
$types = 's';
$params = [$month];

if (!$isAdmin || $scope === 'mine') {
    $sql .= ' AND counselor_code = ?';
    $types .= 's';
    $params[] = $code;
} elseif ($counselorFilter !== '') {
    $sql .= ' AND counselor_code = ?';
    $types .= 's';
    $params[] = $counselorFilter;
}
if ($channelFilter !== '') {
    $sql .= ' AND ' . $channelExpr . ' = ?';
    $types .= 's';
    $params[] = $channelFilter;
}

$sql .= ' ORDER BY submitted_at DESC';

try {
    $mysqli = qr_db();
    qr_ensure_submission_form_month_column($mysqli);
    $stmt = $mysqli->prepare($sql);
    if ($types !== '') {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $result = $stmt->get_result();

    $fileScope = $isAdmin && $scope !== 'mine' ? ($counselorFilter !== '' ? strtolower($counselorFilter) : 'all') : strtolower($code);
    $filename = 'qr-submissions-' . $fileScope . '-' . $month . '.csv';
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Cache-Control: max-age=0');

    $out = fopen('php://output', 'wb');
    fwrite($out, "\xEF\xBB\xBF");
    fputcsv($out, ['报名编号', '表单月份', '通道', '顾问Code', '报名内容', '提交时间']);
    while ($row = $result->fetch_assoc()) {
        $answerText = trim((string)($row['answer_summary'] ?? ''));
        if ($answerText === '') {
            $answerText = qr_submission_answers_to_text((string)($row['answers_json'] ?? ''));
        }
        fputcsv($out, [
            (string)($row['submission_no'] ?? ''),
            (string)($row['form_month'] ?? ''),
            qr_channel_name($channelSettings, (string)($row['channel_key'] ?? 'project')),
            (string)$row['counselor_code'],
            $answerText,
            (string)$row['submitted_at'],
        ]);
    }
    fclose($out);
    $result->free();
    $stmt->close();
    $mysqli->close();
    exit;
} catch (Throwable $throwable) {
    if (isset($stmt) && $stmt instanceof mysqli_stmt) {
        $stmt->close();
    }
    if (isset($mysqli) && $mysqli instanceof mysqli) {
        $mysqli->close();
    }
    http_response_code(500);
    echo '导出失败，请稍后重试。';
}
