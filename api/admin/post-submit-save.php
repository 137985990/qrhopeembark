<?php
declare(strict_types=1);

require __DIR__ . '/_bootstrap.php';

function qr_api_post_submit_text($value, int $maxLength): string
{
    $text = trim((string)$value);
    if (function_exists('mb_substr')) {
        return mb_substr($text, 0, $maxLength, 'UTF-8');
    }

    return substr($text, 0, $maxLength);
}

function qr_api_post_submit_on_off($value): string
{
    return ($value === true || $value === 1 || $value === '1' || $value === 'On' || $value === 'true') ? 'On' : 'Off';
}

function qr_api_post_submit_paper_cases($rows): array
{
    $paperCases = [];
    foreach (is_array($rows) ? $rows : [] as $row) {
        if (!is_array($row)) {
            continue;
        }
        $label = qr_api_post_submit_text($row['label'] ?? '', 180);
        $url = qr_api_post_submit_text($row['url'] ?? '', 600);
        if ($label === '' || $url === '') {
            continue;
        }
        $paperCases[] = ['label' => $label, 'url' => $url];
        if (count($paperCases) >= 50) {
            break;
        }
    }

    return $paperCases;
}

$body = qr_api_read_json_body();
qr_api_require_csrf($body);

$channelSettings = qr_load_channel_settings();
$selectedChannel = qr_normalize_channel_key((string)($body['channel'] ?? $body['selectedChannel'] ?? ''));
if (!isset($channelSettings['channels'][$selectedChannel]) || ($channelSettings['channels'][$selectedChannel]['active'] ?? 'On') === 'Off') {
    $selectedChannel = qr_active_channel_key($channelSettings);
}

$incoming = isset($body['settings']) && is_array($body['settings']) ? $body['settings'] : [];
$existing = qr_post_submit_settings_for_channel($channelSettings, $selectedChannel);
$editable = [
    'success_title' => qr_api_post_submit_text($incoming['success_title'] ?? '', 240),
    'success_body' => qr_api_post_submit_text($incoming['success_body'] ?? '', 3000),
    'show_plan_pdf' => qr_api_post_submit_on_off($incoming['show_plan_pdf'] ?? 'On'),
    'show_paper_links' => qr_api_post_submit_on_off($incoming['show_paper_links'] ?? 'On'),
    'paper_cases' => qr_api_post_submit_paper_cases($incoming['paper_cases'] ?? []),
    'show_website_link' => qr_api_post_submit_on_off($incoming['show_website_link'] ?? 'On'),
    'show_service_qr' => qr_api_post_submit_on_off($incoming['show_service_qr'] ?? 'On'),
    'show_group_qr' => qr_api_post_submit_on_off($incoming['show_group_qr'] ?? 'On'),
    'show_meeting_info' => qr_api_post_submit_on_off($incoming['show_meeting_info'] ?? 'On'),
    'meeting_info_label' => qr_api_post_submit_text($incoming['meeting_info_label'] ?? '', 120),
    'meeting_info_message' => qr_api_post_submit_text($incoming['meeting_info_message'] ?? '', 3000),
    'email_enabled' => qr_api_post_submit_on_off($incoming['email_enabled'] ?? 'Off'),
    'email_subject' => qr_api_post_submit_text($incoming['email_subject'] ?? '', 240),
    'email_intro' => qr_api_post_submit_text($incoming['email_intro'] ?? '', 3000),
    'email_custom_body' => qr_api_post_submit_text($incoming['email_custom_body'] ?? '', 5000),
    'email_include_plan_pdf' => qr_api_post_submit_on_off($incoming['email_include_plan_pdf'] ?? 'On'),
    'email_include_paper_links' => qr_api_post_submit_on_off($incoming['email_include_paper_links'] ?? 'On'),
    'email_include_website_link' => qr_api_post_submit_on_off($incoming['email_include_website_link'] ?? 'On'),
    'email_include_service_qr' => qr_api_post_submit_on_off($incoming['email_include_service_qr'] ?? 'On'),
    'email_include_group_qr' => qr_api_post_submit_on_off($incoming['email_include_group_qr'] ?? 'On'),
    'email_include_meeting_info' => qr_api_post_submit_on_off($incoming['email_include_meeting_info'] ?? 'On'),
];

$settings = qr_post_submit_settings([
] + array_merge($existing, $editable));

try {
    $saved = qr_save_post_submit_settings($settings, $selectedChannel);
    qr_api_json_response([
        'ok' => $saved,
        'message' => $saved ? '提交后内容设置已保存。' : '提交后内容设置保存失败，请检查文件权限。',
        'error' => $saved ? null : '提交后内容设置保存失败，请检查文件权限。',
        'settings' => array_merge($editable, ['paper_cases' => qr_paper_case_links($settings)]),
    ], $saved ? 200 : 500);
} catch (Throwable $throwable) {
    qr_api_json_response(['ok' => false, 'error' => '提交后内容设置保存失败，请稍后刷新。'], 500);
}
