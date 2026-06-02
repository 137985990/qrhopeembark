<?php
declare(strict_types=1);

require __DIR__ . '/../../bootstrap.php';

qr_require_counselor();

function qr_counselor_api_json_response(array $payload, int $statusCode = 200): void
{
    http_response_code($statusCode);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

$code = qr_current_counselor_code();
$selectedMonth = isset($_GET['month']) && preg_match('/^\d{4}-\d{2}$/', (string)$_GET['month']) ? (string)$_GET['month'] : qr_normalize_form_month(null);
$channelSettings = qr_load_channel_settings();
$selectedChannel = isset($_GET['channel']) ? qr_normalize_channel_key((string)$_GET['channel']) : '';
if ($selectedChannel !== '' && !isset($channelSettings['channels'][$selectedChannel])) {
    $selectedChannel = '';
}

$month = DateTimeImmutable::createFromFormat('!Y-m', $selectedMonth);
if (!$month instanceof DateTimeImmutable) {
    $month = new DateTimeImmutable('first day of this month 00:00:00');
}
$monthStart = $month->format('Y-m-d H:i:s');
$monthEnd = $month->modify('+1 month')->format('Y-m-d H:i:s');

try {
    $db = qr_db();
    qr_ensure_submission_form_month_column($db);
    $monthExpr = qr_submission_form_month_expr();
    $channelExpr = qr_submission_channel_expr();

    $stmt = $db->prepare('SELECT code, name, remarks FROM counselors WHERE code = ? LIMIT 1');
    $stmt->bind_param('s', $code);
    $stmt->execute();
    $result = $stmt->get_result();
    $profile = $result->fetch_assoc() ?: ['code' => $code, 'name' => qr_current_display_name(), 'remarks' => ''];
    $result->free();
    $stmt->close();

    $totals = ['unique' => 0, 'raw' => 0, 'submissions' => 0, 'monthUnique' => 0, 'monthRaw' => 0, 'monthSubmissions' => 0];
    foreach ([['SELECT COUNT(*) FROM unique_counts WHERE counselor_code = ?', 'unique'], ['SELECT COUNT(*) FROM scans_raw WHERE counselor_code = ?', 'raw'], ['SELECT COUNT(*) FROM lead_submissions WHERE counselor_code = ?', 'submissions']] as [$sql, $key]) {
        $stmt = $db->prepare($sql);
        $stmt->bind_param('s', $code);
        $stmt->execute();
        $stmt->bind_result($countValue);
        $stmt->fetch();
        $stmt->close();
        $totals[$key] = (int)$countValue;
    }
    foreach ([['SELECT COUNT(*) FROM unique_counts WHERE counselor_code = ? AND first_seen >= ? AND first_seen < ?', 'monthUnique'], ['SELECT COUNT(*) FROM scans_raw WHERE counselor_code = ? AND ts >= ? AND ts < ?', 'monthRaw'], ['SELECT COUNT(*) FROM lead_submissions WHERE counselor_code = ? AND submitted_at >= ? AND submitted_at < ?', 'monthSubmissions']] as [$sql, $key]) {
        $stmt = $db->prepare($sql);
        $stmt->bind_param('sss', $code, $monthStart, $monthEnd);
        $stmt->execute();
        $stmt->bind_result($countValue);
        $stmt->fetch();
        $stmt->close();
        $totals[$key] = (int)$countValue;
    }

    $history = [];
    $historySql = "
    SELECT months.month_key,
           COALESCE(unique_rows.unique_count, 0) AS unique_count,
           COALESCE(raw_rows.raw_count, 0) AS raw_count,
           COALESCE(submission_rows.submission_count, 0) AS submission_count
    FROM (
      SELECT DATE_FORMAT(DATE_SUB(CURDATE(), INTERVAL seq.num MONTH), '%Y-%m') AS month_key
      FROM (SELECT 0 AS num UNION ALL SELECT 1 UNION ALL SELECT 2 UNION ALL SELECT 3 UNION ALL SELECT 4 UNION ALL SELECT 5) AS seq
    ) AS months
    LEFT JOIN (SELECT DATE_FORMAT(first_seen, '%Y-%m') AS month_key, COUNT(*) AS unique_count FROM unique_counts WHERE counselor_code = ? GROUP BY DATE_FORMAT(first_seen, '%Y-%m')) AS unique_rows ON unique_rows.month_key = months.month_key
    LEFT JOIN (SELECT DATE_FORMAT(ts, '%Y-%m') AS month_key, COUNT(*) AS raw_count FROM scans_raw WHERE counselor_code = ? GROUP BY DATE_FORMAT(ts, '%Y-%m')) AS raw_rows ON raw_rows.month_key = months.month_key
    LEFT JOIN (SELECT DATE_FORMAT(submitted_at, '%Y-%m') AS month_key, COUNT(*) AS submission_count FROM lead_submissions WHERE counselor_code = ? GROUP BY DATE_FORMAT(submitted_at, '%Y-%m')) AS submission_rows ON submission_rows.month_key = months.month_key
    ORDER BY months.month_key DESC";
    $stmt = $db->prepare($historySql);
    $stmt->bind_param('sss', $code, $code, $code);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $history[] = [
            'month' => (string)$row['month_key'],
            'uniqueCount' => (int)$row['unique_count'],
            'rawCount' => (int)$row['raw_count'],
            'submissionCount' => (int)$row['submission_count'],
        ];
    }
    $result->free();
    $stmt->close();

    $availableMonths = [];
    $monthListSql = 'SELECT DISTINCT ' . $monthExpr . ' AS month_key FROM lead_submissions WHERE counselor_code = ? ORDER BY month_key DESC LIMIT 48';
    $stmt = $db->prepare($monthListSql);
    $stmt->bind_param('s', $code);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $monthKey = (string)($row['month_key'] ?? '');
        if ($monthKey !== '') {
            $availableMonths[] = $monthKey;
        }
    }
    $result->free();
    $stmt->close();
    if (!in_array($selectedMonth, $availableMonths, true)) {
        $availableMonths[] = $selectedMonth;
        rsort($availableMonths);
    }

    $submissions = [];
    $submissionSql = 'SELECT submission_no, ' . $monthExpr . ' AS form_month, ' . $channelExpr . ' AS channel_key, answers_json, answer_summary, submitted_at FROM lead_submissions WHERE counselor_code = ? AND ' . $monthExpr . ' = ?';
    $submissionTypes = 'ss';
    $submissionParams = [$code, $selectedMonth];
    if ($selectedChannel !== '') {
        $submissionSql .= ' AND ' . $channelExpr . ' = ?';
        $submissionTypes .= 's';
        $submissionParams[] = $selectedChannel;
    }
    $submissionSql .= ' ORDER BY submitted_at DESC LIMIT 100';
    $stmt = $db->prepare($submissionSql);
    $stmt->bind_param($submissionTypes, ...$submissionParams);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $answerText = trim((string)($row['answer_summary'] ?? ''));
        if ($answerText === '') {
            $answerText = qr_submission_answers_to_text((string)($row['answers_json'] ?? ''));
        }
        $channelKey = (string)($row['channel_key'] ?? 'project');
        $submissions[] = [
            'submissionNo' => (string)($row['submission_no'] ?? ''),
            'formMonth' => (string)($row['form_month'] ?? ''),
            'channelKey' => $channelKey,
            'channelName' => qr_channel_name($channelSettings, $channelKey),
            'answerSummary' => $answerText,
            'submittedAt' => (string)($row['submitted_at'] ?? ''),
        ];
    }
    $result->free();
    $stmt->close();
    $db->close();

    $publicLink = qr_public_link($code);
    $exportParams = ['scope' => 'mine', 'month' => $selectedMonth];
    if ($selectedChannel !== '') {
        $exportParams['channel'] = $selectedChannel;
    }

    qr_counselor_api_json_response([
        'ok' => true,
        'profile' => [
            'code' => (string)($profile['code'] ?? $code),
            'name' => (string)($profile['name'] ?? ''),
            'remarks' => (string)($profile['remarks'] ?? ''),
        ],
        'totals' => $totals,
        'history' => $history,
        'submissions' => $submissions,
        'filters' => ['month' => $selectedMonth, 'channel' => $selectedChannel],
        'options' => [
            'months' => $availableMonths,
            'channels' => array_map(
                static fn($key, $name): array => ['key' => (string)$key, 'name' => (string)$name],
                array_keys(qr_channel_options($channelSettings, true)),
                array_values(qr_channel_options($channelSettings, true))
            ),
        ],
        'publicLink' => $publicLink,
        'qrImageUrl' => qr_qr_image_url($publicLink),
        'exportUrl' => qr_export_path() . '?' . http_build_query($exportParams),
    ]);
} catch (Throwable $throwable) {
    if (isset($db) && $db instanceof mysqli) {
        $db->close();
    }
    qr_counselor_api_json_response(['ok' => false, 'error' => '个人工作台暂时不可用，请稍后刷新。'], 500);
}
