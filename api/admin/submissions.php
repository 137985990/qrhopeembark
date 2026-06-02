<?php
declare(strict_types=1);

require __DIR__ . '/_bootstrap.php';

$selectedMonth = qr_normalize_form_month(isset($_GET['month']) ? (string)$_GET['month'] : null);
$selectedCounselor = isset($_GET['counselor']) ? qr_counselor_code((string)$_GET['counselor']) : '';
if ($selectedCounselor !== '' && !preg_match('/^[A-Z0-9]{1,16}$/', $selectedCounselor)) {
    $selectedCounselor = '';
}
$search = trim((string)($_GET['search'] ?? ''));
$channelSettings = qr_load_channel_settings();
$selectedChannel = isset($_GET['channel']) ? qr_normalize_channel_key((string)$_GET['channel']) : '';
if ($selectedChannel !== '' && (!isset($channelSettings['channels'][$selectedChannel]) || ($channelSettings['channels'][$selectedChannel]['active'] ?? 'On') === 'Off')) {
    $selectedChannel = '';
}
$page = qr_normalize_api_page($_GET['page'] ?? 1);
$pageSize = qr_normalize_api_page_size($_GET['pageSize'] ?? 20, 20, 100);
$offset = ($page - 1) * $pageSize;

try {
    $mysqli = qr_db();
    qr_ensure_submission_form_month_column($mysqli);
    $monthExpr = qr_submission_form_month_expr();
    $channelExpr = qr_submission_channel_expr();

    $counselors = [];
    $counselorCodes = [];
    $counselorResult = $mysqli->query('SELECT code, name, active FROM counselors ORDER BY active DESC, code ASC');
    while ($counselorRow = $counselorResult->fetch_assoc()) {
        $code = (string)($counselorRow['code'] ?? '');
        if ($code === '') {
            continue;
        }
        $counselorCodes[] = $code;
        $counselors[] = [
            'code' => $code,
            'name' => (string)($counselorRow['name'] ?? ''),
            'active' => (int)($counselorRow['active'] ?? 1) === 1,
        ];
    }
    $counselorResult->free();
    if ($selectedCounselor !== '' && !in_array($selectedCounselor, $counselorCodes, true)) {
        $selectedCounselor = '';
    }

    $availableMonths = [];
    $monthResult = $mysqli->query('SELECT DISTINCT ' . $monthExpr . ' AS month_key FROM lead_submissions ORDER BY month_key DESC LIMIT 48');
    while ($monthRow = $monthResult->fetch_assoc()) {
        $monthKey = (string)($monthRow['month_key'] ?? '');
        if ($monthKey !== '') {
            $availableMonths[] = $monthKey;
        }
    }
    $monthResult->free();
    if (!in_array($selectedMonth, $availableMonths, true)) {
        $availableMonths[] = $selectedMonth;
        rsort($availableMonths);
    }

    $where = ['(' . $monthExpr . ') = ?'];
    $types = 's';
    $params = [$selectedMonth];

    if ($selectedCounselor !== '') {
        $where[] = 'counselor_code = ?';
        $types .= 's';
        $params[] = $selectedCounselor;
    }
    if ($selectedChannel !== '') {
        $where[] = '(' . $channelExpr . ') = ?';
        $types .= 's';
        $params[] = $selectedChannel;
    }
    if ($search !== '') {
        $where[] = '(submission_no LIKE ? OR counselor_code LIKE ? OR answer_summary LIKE ? OR answers_json LIKE ?)';
        $like = '%' . $search . '%';
        $types .= 'ssss';
        array_push($params, $like, $like, $like, $like);
    }

    $whereSql = implode(' AND ', $where);
    $countSql = 'SELECT COUNT(*) AS total_count FROM lead_submissions WHERE ' . $whereSql;
    $countStmt = $mysqli->prepare($countSql);
    $countStmt->bind_param($types, ...$params);
    $countStmt->execute();
    $countResult = $countStmt->get_result();
    $total = (int)(($countResult->fetch_assoc()['total_count'] ?? 0));
    $countResult->free();
    $countStmt->close();

    $sql = 'SELECT submission_no, ' . $monthExpr . ' AS form_month, ' . $channelExpr . ' AS channel_key, counselor_code, answers_json, answer_summary, submitted_at FROM lead_submissions WHERE ' . $whereSql . ' ORDER BY submitted_at DESC LIMIT ? OFFSET ?';
    $stmt = $mysqli->prepare($sql);
    $listTypes = $types . 'ii';
    $listParams = array_merge($params, [$pageSize, $offset]);
    $stmt->bind_param($listTypes, ...$listParams);
    $stmt->execute();
    $result = $stmt->get_result();
    $rows = [];
    while ($row = $result->fetch_assoc()) {
        $answerText = trim((string)($row['answer_summary'] ?? ''));
        if ($answerText === '') {
            $answerText = qr_submission_answers_to_text((string)($row['answers_json'] ?? ''));
        }
        $channelKey = (string)($row['channel_key'] ?? 'project');
        $rows[] = [
            'submissionNo' => (string)($row['submission_no'] ?? ''),
            'formMonth' => (string)($row['form_month'] ?? ''),
            'channelKey' => $channelKey,
            'channelName' => qr_channel_name($channelSettings, $channelKey),
            'counselorCode' => (string)($row['counselor_code'] ?? ''),
            'answerSummary' => $answerText,
            'submittedAt' => (string)($row['submitted_at'] ?? ''),
        ];
    }
    $result->free();
    $stmt->close();
    $mysqli->close();

    $exportParams = ['scope' => 'all', 'month' => $selectedMonth];
    if ($selectedCounselor !== '') {
        $exportParams['counselor'] = $selectedCounselor;
    }
    if ($selectedChannel !== '') {
        $exportParams['channel'] = $selectedChannel;
    }

    qr_api_json_response([
        'ok' => true,
        'rows' => $rows,
        'pagination' => [
            'page' => $page,
            'pageSize' => $pageSize,
            'total' => $total,
        ],
        'filters' => [
            'month' => $selectedMonth,
            'counselor' => $selectedCounselor,
            'channel' => $selectedChannel,
            'search' => $search,
        ],
        'options' => [
            'months' => $availableMonths,
            'counselors' => $counselors,
            'channels' => array_map(
                static fn($key, $name): array => ['key' => (string)$key, 'name' => (string)$name],
                array_keys(qr_channel_options($channelSettings)),
                array_values(qr_channel_options($channelSettings))
            ),
        ],
        'exportUrl' => qr_export_path() . '?' . http_build_query($exportParams),
    ]);
} catch (Throwable $throwable) {
    if (isset($countStmt) && $countStmt instanceof mysqli_stmt) {
        $countStmt->close();
    }
    if (isset($stmt) && $stmt instanceof mysqli_stmt) {
        $stmt->close();
    }
    if (isset($mysqli) && $mysqli instanceof mysqli) {
        $mysqli->close();
    }
    qr_api_json_response(['ok' => false, 'error' => '报名记录暂时不可用，请稍后刷新。'], 500);
}
