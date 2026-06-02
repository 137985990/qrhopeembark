<?php
declare(strict_types=1);

require __DIR__ . '/../../bootstrap.php';

function qr_public_success_json_response(array $payload, int $statusCode = 200): void
{
    http_response_code($statusCode);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

$code = isset($_GET['c']) ? qr_counselor_code((string)$_GET['c']) : '';
$requestedChannel = isset($_GET['channel']) ? qr_normalize_channel_key((string)$_GET['channel']) : '';

try {
    $channelSettings = qr_load_channel_settings();
    $channelKey = $code !== ''
        ? qr_channel_key_for_counselor($channelSettings, $code, $requestedChannel !== '' ? $requestedChannel : null)
        : qr_channel_key_or_active($channelSettings, $requestedChannel !== '' ? $requestedChannel : null);
    $formConfig = qr_form_config_for_channel($channelSettings, $channelKey);
    $settings = qr_post_submit_settings_for_channel($channelSettings, $channelKey);
    $successTitle = trim((string)($settings['success_title'] ?? '')) ?: '信息已提交';
    $successBody = trim((string)($settings['success_body'] ?? ''));
    $fallbackBody = '感谢提交' . (string)($formConfig['title'] ?? '报名表') . '。';
    $meetingMessage = qr_meeting_info_message($settings);

    qr_public_success_json_response([
        'ok' => true,
        'code' => $code,
        'channelKey' => $channelKey,
        'channelName' => qr_channel_name($channelSettings, $channelKey),
        'submissionNo' => trim((string)($_GET['no'] ?? '')),
        'copy' => [
            'eyebrow' => '报名成功',
            'title' => $successTitle,
            'body' => $successBody !== '' ? $successBody : $fallbackBody,
        ],
        'visibility' => [
            'showPlanPdf' => ($settings['show_plan_pdf'] ?? 'On') === 'On',
            'showPaperLinks' => ($settings['show_paper_links'] ?? 'On') === 'On',
            'showWebsiteLink' => ($settings['show_website_link'] ?? 'On') === 'On',
            'showServiceQr' => ($settings['show_service_qr'] ?? 'On') === 'On',
            'showGroupQr' => ($settings['show_group_qr'] ?? 'On') === 'On',
            'showMeetingInfo' => ($settings['show_meeting_info'] ?? 'On') === 'On' && $meetingMessage !== '',
        ],
        'links' => [
            'planPdfUrl' => qr_plan_pdf_public_url(),
            'websiteUrl' => qr_main_site_url(),
            'returnFormUrl' => $code !== '' ? qr_public_link($code) . '&channel=' . rawurlencode($channelKey) : '',
        ],
        'paperCases' => qr_paper_case_links($settings),
        'meetingInfo' => [
            'label' => qr_meeting_info_label($settings),
            'message' => $meetingMessage,
        ],
        'assets' => [
            'serviceQrUrl' => qr_service_qr_public_url(),
            'groupQrUrl' => qr_group_qr_public_url(),
        ],
    ]);
} catch (Throwable $throwable) {
    qr_public_success_json_response(['ok' => false, 'error' => '提交成功页暂时不可用，请稍后刷新。'], 500);
}
