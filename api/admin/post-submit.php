<?php
declare(strict_types=1);

require __DIR__ . '/_bootstrap.php';

function qr_api_post_submit_editable_settings(array $settings): array
{
    $editable = [];
    foreach ([
        'success_title',
        'success_body',
        'show_plan_pdf',
        'show_paper_links',
        'show_website_link',
        'show_service_qr',
        'show_group_qr',
        'show_meeting_info',
        'meeting_info_label',
        'meeting_info_message',
        'email_enabled',
        'email_subject',
        'email_intro',
        'email_custom_body',
        'email_include_plan_pdf',
        'email_include_paper_links',
        'email_include_website_link',
        'email_include_service_qr',
        'email_include_group_qr',
        'email_include_meeting_info',
    ] as $key) {
        $editable[$key] = (string)($settings[$key] ?? '');
    }
    $editable['paper_cases'] = qr_paper_case_links($settings);

    return $editable;
}

try {
    $channelSettings = qr_load_channel_settings();
    $selectedChannel = isset($_GET['channel']) ? qr_normalize_channel_key((string)$_GET['channel']) : qr_active_channel_key($channelSettings);
    if (!isset($channelSettings['channels'][$selectedChannel]) || ($channelSettings['channels'][$selectedChannel]['active'] ?? 'On') === 'Off') {
        $selectedChannel = qr_active_channel_key($channelSettings);
    }

    $settings = qr_post_submit_settings_for_channel($channelSettings, $selectedChannel);
    $channels = [];
    foreach (qr_channel_options($channelSettings) as $key => $name) {
        $channels[] = [
            'key' => (string)$key,
            'name' => (string)$name,
        ];
    }

    qr_api_json_response([
        'ok' => true,
        'selectedChannel' => $selectedChannel,
        'channels' => $channels,
        'settings' => qr_api_post_submit_editable_settings($settings),
        'assets' => [
            'serviceQrUrl' => qr_service_qr_public_url(),
            'groupQrUrl' => qr_group_qr_public_url(),
            'planPdfUrl' => qr_plan_pdf_public_url(),
        ],
    ]);
} catch (Throwable $throwable) {
    qr_api_json_response(['ok' => false, 'error' => '提交后内容设置暂时不可用，请稍后刷新。'], 500);
}
