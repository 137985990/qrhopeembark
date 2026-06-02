<?php
declare(strict_types=1);

require __DIR__ . '/_bootstrap.php';

try {
    $mysqli = qr_db();
    qr_ensure_submission_form_month_column($mysqli);
    $channelSettings = qr_load_channel_settings();
    $channelOptions = qr_channel_options($channelSettings);

    $sql = "SELECT c.code, c.name, c.remarks, c.active, c.last_login_at, c.must_change_password,
      COALESCE(u.unique_count, 0) AS unique_count,
      COALESCE(r.raw_count, 0) AS raw_count,
      COALESCE(s.submission_count, 0) AS submission_count
      FROM counselors c
      LEFT JOIN (SELECT counselor_code, COUNT(*) AS unique_count FROM unique_counts GROUP BY counselor_code) u ON u.counselor_code = c.code
      LEFT JOIN (SELECT counselor_code, COUNT(*) AS raw_count FROM scans_raw GROUP BY counselor_code) r ON r.counselor_code = c.code
      LEFT JOIN (SELECT counselor_code, COUNT(*) AS submission_count FROM lead_submissions GROUP BY counselor_code) s ON s.counselor_code = c.code
      ORDER BY c.code ASC";
    $result = $mysqli->query($sql);
    $counselors = [];
    $summary = [
        'counselorCount' => 0,
        'activeCount' => 0,
        'uniqueCount' => 0,
        'rawCount' => 0,
        'submissionCount' => 0,
    ];

    while ($row = $result->fetch_assoc()) {
        $code = (string)($row['code'] ?? '');
        if ($code === '') {
            continue;
        }
        $link = qr_public_link($code);
        $channelKeys = qr_channel_keys_for_counselor($channelSettings, $code);
        $uniqueCount = (int)($row['unique_count'] ?? 0);
        $rawCount = (int)($row['raw_count'] ?? 0);
        $submissionCount = (int)($row['submission_count'] ?? 0);
        $isActive = (int)($row['active'] ?? 1) === 1;

        $summary['counselorCount']++;
        if ($isActive) {
            $summary['activeCount']++;
        }
        $summary['uniqueCount'] += $uniqueCount;
        $summary['rawCount'] += $rawCount;
        $summary['submissionCount'] += $submissionCount;

        $counselors[] = [
            'code' => $code,
            'name' => (string)($row['name'] ?? ''),
            'remarks' => (string)($row['remarks'] ?? ''),
            'active' => $isActive,
            'lastLoginAt' => (string)($row['last_login_at'] ?? ''),
            'mustChangePassword' => (int)($row['must_change_password'] ?? 1) === 1,
            'uniqueCount' => $uniqueCount,
            'rawCount' => $rawCount,
            'submissionCount' => $submissionCount,
            'publicLink' => $link,
            'qrImageUrl' => qr_qr_image_url($link),
            'channelKeys' => $channelKeys,
        ];
    }
    $result->free();
    $mysqli->close();

    qr_api_json_response([
        'ok' => true,
        'summary' => $summary,
        'counselors' => $counselors,
        'channels' => array_map(
            static function (string $key, string $name) use ($channelSettings): array {
                return [
                    'key' => $key,
                    'name' => $name,
                    'description' => (string)($channelSettings['channels'][$key]['description'] ?? ''),
                ];
            },
            array_keys($channelOptions),
            array_values($channelOptions)
        ),
    ]);
} catch (Throwable $throwable) {
    if (isset($result) && $result instanceof mysqli_result) {
        $result->free();
    }
    if (isset($mysqli) && $mysqli instanceof mysqli) {
        $mysqli->close();
    }

    qr_api_json_response(['ok' => false, 'error' => '顾问数据暂时不可用，请稍后刷新。'], 500);
}
