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

function qr_account_report_month(?string $value): DateTimeImmutable
{
    $value = trim((string)$value);
    if (preg_match('/^\d{4}-\d{2}$/', $value) === 1) {
        $month = DateTimeImmutable::createFromFormat('!Y-m', $value);
        $errors = DateTimeImmutable::getLastErrors();
        $hasErrors = is_array($errors) && (($errors['warning_count'] ?? 0) > 0 || ($errors['error_count'] ?? 0) > 0);
        if ($month instanceof DateTimeImmutable && !$hasErrors && $month->format('Y-m') === $value) {
            return $month;
        }
    }

    return new DateTimeImmutable('first day of this month 00:00:00');
}

function qr_account_report_window(DateTimeImmutable $month): array
{
    $start = $month->setTime(0, 0, 0);
    return [$start, $start->modify('+1 month')];
}

function qr_account_report_chart_months(DateTimeImmutable $selectedMonth, int $count = 6): array
{
    $months = [];
    $start = $selectedMonth->modify('-' . ($count - 1) . ' month');
    for ($i = 0; $i < $count; $i++) {
        $months[] = $start->modify('+' . $i . ' month')->format('Y-m');
    }

    return $months;
}

function qr_account_report_conversion(int $submissions, int $uniqueScans): float
{
    if ($uniqueScans <= 0) {
        return 0.0;
    }

    return round($submissions / $uniqueScans, 4);
}

$selectedMonth = qr_account_report_month(isset($_GET['month']) ? (string)$_GET['month'] : null);
$previousMonth = $selectedMonth->modify('-1 month');
[$currentStart, $currentEnd] = qr_account_report_window($selectedMonth);
[$previousStart, $previousEnd] = qr_account_report_window($previousMonth);
$selectedLabel = $selectedMonth->format('Y-m');
$previousLabel = $previousMonth->format('Y-m');
$chartMonths = qr_account_report_chart_months($selectedMonth, 6);
$role = qr_current_role();
$codeFilter = qr_current_counselor_code();
$isAdmin = $role === 'admin';

$rows = [];
$summary = [
    'currentUnique' => 0,
    'currentRaw' => 0,
    'currentSubmissions' => 0,
    'previousUnique' => 0,
    'previousRaw' => 0,
    'previousSubmissions' => 0,
    'conversionRate' => 0.0,
];
$chartSeries = [];

try {
    $mysqli = qr_db();
    qr_ensure_submission_form_month_column($mysqli);

    $summarySql = "
    SELECT c.code, c.name, c.remarks,
      COALESCE(cu.unique_count, 0) AS currentUnique,
      COALESCE(cr.raw_count, 0) AS currentRaw,
      COALESCE(cs.submission_count, 0) AS currentSubmissions,
      COALESCE(pu.unique_count, 0) AS previousUnique,
      COALESCE(pr.raw_count, 0) AS previousRaw,
      COALESCE(ps.submission_count, 0) AS previousSubmissions
    FROM counselors c
    LEFT JOIN (SELECT counselor_code, COUNT(*) AS unique_count FROM unique_counts WHERE first_seen >= ? AND first_seen < ? GROUP BY counselor_code) cu ON cu.counselor_code = c.code
    LEFT JOIN (SELECT counselor_code, COUNT(*) AS raw_count FROM scans_raw WHERE ts >= ? AND ts < ? GROUP BY counselor_code) cr ON cr.counselor_code = c.code
    LEFT JOIN (SELECT counselor_code, COUNT(*) AS submission_count FROM lead_submissions WHERE submitted_at >= ? AND submitted_at < ? GROUP BY counselor_code) cs ON cs.counselor_code = c.code
    LEFT JOIN (SELECT counselor_code, COUNT(*) AS unique_count FROM unique_counts WHERE first_seen >= ? AND first_seen < ? GROUP BY counselor_code) pu ON pu.counselor_code = c.code
    LEFT JOIN (SELECT counselor_code, COUNT(*) AS raw_count FROM scans_raw WHERE ts >= ? AND ts < ? GROUP BY counselor_code) pr ON pr.counselor_code = c.code
    LEFT JOIN (SELECT counselor_code, COUNT(*) AS submission_count FROM lead_submissions WHERE submitted_at >= ? AND submitted_at < ? GROUP BY counselor_code) ps ON ps.counselor_code = c.code
    WHERE c.active = 1 AND (? = 'admin' OR c.code = ?)
    ORDER BY c.code ASC
    ";
    $stmt = $mysqli->prepare($summarySql);
    $summaryParams = [
        $currentStart->format('Y-m-d H:i:s'),
        $currentEnd->format('Y-m-d H:i:s'),
        $currentStart->format('Y-m-d H:i:s'),
        $currentEnd->format('Y-m-d H:i:s'),
        $currentStart->format('Y-m-d H:i:s'),
        $currentEnd->format('Y-m-d H:i:s'),
        $previousStart->format('Y-m-d H:i:s'),
        $previousEnd->format('Y-m-d H:i:s'),
        $previousStart->format('Y-m-d H:i:s'),
        $previousEnd->format('Y-m-d H:i:s'),
        $previousStart->format('Y-m-d H:i:s'),
        $previousEnd->format('Y-m-d H:i:s'),
        $role,
        $codeFilter,
    ];
    $stmt->bind_param(str_repeat('s', count($summaryParams)), ...$summaryParams);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $currentUnique = (int)($row['currentUnique'] ?? 0);
        $currentRaw = (int)($row['currentRaw'] ?? 0);
        $currentSubmissions = (int)($row['currentSubmissions'] ?? 0);
        $previousUnique = (int)($row['previousUnique'] ?? 0);
        $previousRaw = (int)($row['previousRaw'] ?? 0);
        $previousSubmissions = (int)($row['previousSubmissions'] ?? 0);

        $summary['currentUnique'] += $currentUnique;
        $summary['currentRaw'] += $currentRaw;
        $summary['currentSubmissions'] += $currentSubmissions;
        $summary['previousUnique'] += $previousUnique;
        $summary['previousRaw'] += $previousRaw;
        $summary['previousSubmissions'] += $previousSubmissions;

        $rows[] = [
            'code' => (string)($row['code'] ?? ''),
            'name' => (string)($row['name'] ?? ''),
            'remarks' => (string)($row['remarks'] ?? ''),
            'currentUnique' => $currentUnique,
            'currentRaw' => $currentRaw,
            'currentSubmissions' => $currentSubmissions,
            'previousUnique' => $previousUnique,
            'previousRaw' => $previousRaw,
            'previousSubmissions' => $previousSubmissions,
            'conversionRate' => qr_account_report_conversion($currentSubmissions, $currentUnique),
        ];
    }
    $result->free();
    $stmt->close();

    $summary['conversionRate'] = qr_account_report_conversion($summary['currentSubmissions'], $summary['currentUnique']);

    $chartStart = DateTimeImmutable::createFromFormat('!Y-m', $chartMonths[0]);
    if (!$chartStart instanceof DateTimeImmutable) {
        $chartStart = $selectedMonth;
    }
    $chartEnd = $selectedMonth->modify('+1 month');
    $monthIndex = array_flip($chartMonths);
    $chartMap = [];
    $chartSql = "
    SELECT ls.counselor_code, c.name, DATE_FORMAT(ls.submitted_at, '%Y-%m') AS month_key, COUNT(*) AS submission_count
    FROM lead_submissions ls
    INNER JOIN counselors c ON c.code = ls.counselor_code AND c.active = 1
    WHERE ls.submitted_at >= ? AND ls.submitted_at < ? AND (? = 'admin' OR ls.counselor_code = ?)
    GROUP BY ls.counselor_code, c.name, month_key
    ORDER BY ls.counselor_code ASC, month_key ASC
    ";
    $stmt = $mysqli->prepare($chartSql);
    $chartStartText = $chartStart->format('Y-m-d H:i:s');
    $chartEndText = $chartEnd->format('Y-m-d H:i:s');
    $stmt->bind_param('ssss', $chartStartText, $chartEndText, $role, $codeFilter);
    $stmt->execute();
    $chartResult = $stmt->get_result();
    while ($row = $chartResult->fetch_assoc()) {
        $code = (string)($row['counselor_code'] ?? '');
        $monthKey = (string)($row['month_key'] ?? '');
        if ($code === '' || !isset($monthIndex[$monthKey])) {
            continue;
        }
        if (!isset($chartMap[$code])) {
            $chartMap[$code] = [
                'code' => $code,
                'name' => (string)($row['name'] ?? ''),
                'values' => array_fill(0, count($chartMonths), 0),
                'total' => 0,
            ];
        }
        $count = (int)($row['submission_count'] ?? 0);
        $chartMap[$code]['values'][(int)$monthIndex[$monthKey]] = $count;
        $chartMap[$code]['total'] += $count;
    }
    $chartResult->free();
    $stmt->close();
    foreach ($chartMap as $series) {
        if ((int)$series['total'] <= 0) {
            continue;
        }
        unset($series['total']);
        $chartSeries[] = $series;
    }

    $mysqli->close();

    qr_account_api_json_response([
        'ok' => true,
        'month' => [
            'selected' => $selectedLabel,
            'previous' => $previousLabel,
        ],
        'summary' => $summary,
        'rows' => $rows,
        'chartMonths' => $chartMonths,
        'chartSeries' => $chartSeries,
        'exportUrl' => qr_export_path() . '?' . http_build_query(['scope' => $isAdmin ? 'all' : 'mine', 'month' => $selectedLabel]),
    ]);
} catch (Throwable $throwable) {
    if (isset($stmt) && $stmt instanceof mysqli_stmt) {
        $stmt->close();
    }
    if (isset($mysqli) && $mysqli instanceof mysqli) {
        $mysqli->close();
    }

    qr_account_api_json_response(['ok' => false, 'error' => '报表统计暂时不可用，请稍后刷新。'], 500);
}
