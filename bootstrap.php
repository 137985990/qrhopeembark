<?php
declare(strict_types=1);

require_once __DIR__ . '/config.php';

$phpMailerBase = __DIR__ . '/vendor/PHPMailer/src';
if (is_file($phpMailerBase . '/Exception.php') && is_file($phpMailerBase . '/PHPMailer.php') && is_file($phpMailerBase . '/SMTP.php')) {
    require_once $phpMailerBase . '/Exception.php';
    require_once $phpMailerBase . '/PHPMailer.php';
    require_once $phpMailerBase . '/SMTP.php';
}

if (function_exists('mysqli_report')) {
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
}

use PHPMailer\PHPMailer\Exception;
use PHPMailer\PHPMailer\PHPMailer;

function qr_db(): mysqli
{
    $db = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    $db->set_charset('utf8mb4');
    return $db;
}

function qr_h(?string $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function qr_is_https(): bool
{
    return !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
}

function qr_start_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    session_name('qr_redirect_app');
    session_set_cookie_params([
        'httponly' => true,
        'secure' => qr_is_https(),
        'samesite' => 'Lax',
        'path' => '/',
    ]);

    session_start();
}

function qr_base_path(string $path = ''): string
{
    $base = '/qr-redirect';
    if ($path === '') {
        return $base;
    }

    return $base . '/' . ltrim($path, '/');
}

function qr_login_path(): string
{
    return qr_base_path();
}

function qr_dashboard_path(): string
{
    return qr_base_path('dashboard.php');
}

function qr_change_password_path(): string
{
    return qr_base_path('change-password.php');
}

function qr_report_path(): string
{
    return qr_base_path('report.php');
}

function qr_export_path(): string
{
    return qr_base_path('export-submissions.php');
}

function qr_logout_path(): string
{
    return qr_base_path('logout.php');
}

function qr_success_path(): string
{
    return qr_base_path('success.php');
}

function qr_admin_path(string $path = ''): string
{
    $base = '/qr-redirect/admin';
    if ($path === '') {
        return $base;
    }

    return $base . '/' . ltrim($path, '/');
}

function qr_admin_submissions_path(): string
{
    return qr_admin_path('submissions.php');
}

function qr_admin_post_submit_path(): string
{
    return qr_admin_path('post-submit.php');
}

function qr_admin_channels_path(): string
{
    return qr_admin_path('channels.php');
}

function qr_admin_form_settings_path(): string
{
    return qr_admin_path('form-settings.php');
}

function qr_admin_react_path(): string
{
    return qr_admin_path('react-admin.php');
}

function qr_admin_mail_campaigns_path(): string
{
    return qr_admin_react_path() . '#mail-campaigns';
}

function qr_admin_form_preview_path(): string
{
    return qr_admin_path('form-preview.php');
}

function qr_refresh_version_path(): string
{
    return qr_base_path('refresh-version.php');
}

function qr_public_link(string $code): string
{
    return 'https://hopeembark.org/qr-redirect/r.php?c=' . rawurlencode($code);
}

function qr_qr_image_url(string $link): string
{
    return 'https://api.qrserver.com/v1/create-qr-code/?size=112x112&margin=0&data=' . rawurlencode($link);
}

function qr_group_qr_public_url(): string
{
    foreach (['jpg', 'jpeg', 'png', 'webp'] as $ext) {
        $absolute = __DIR__ . '/assets/group-qr-mpa-ai.' . $ext;
        if (is_file($absolute)) {
            return '/qr-redirect/assets/group-qr-mpa-ai.' . $ext . '?v=' . filemtime($absolute);
        }
    }

    return '/qr-redirect/assets/group-qr-mpa-ai.jpg';
}

function qr_group_qr_absolute_path(string $ext): string
{
    return __DIR__ . '/assets/group-qr-mpa-ai.' . strtolower($ext);
}

function qr_service_qr_public_url(): string
{
    foreach (['jpg', 'jpeg', 'png', 'webp'] as $ext) {
        $absolute = __DIR__ . '/assets/service-qr-mpa-ai.' . $ext;
        if (is_file($absolute)) {
            return '/qr-redirect/assets/service-qr-mpa-ai.' . $ext . '?v=' . filemtime($absolute);
        }
    }

    return '/qr-redirect/assets/service-qr-mpa-ai.jpg';
}

function qr_service_qr_absolute_path(string $ext): string
{
    return __DIR__ . '/assets/service-qr-mpa-ai.' . strtolower($ext);
}

function qr_plan_pdf_absolute_path(): string
{
    return __DIR__ . '/assets/one-on-one-plan.pdf';
}

function qr_plan_pdf_public_url(): string
{
    $absolute = qr_plan_pdf_absolute_path();
    if (is_file($absolute)) {
        return '/qr-redirect/assets/one-on-one-plan.pdf?v=' . filemtime($absolute);
    }

    return '/qr-redirect/assets/one-on-one-plan.pdf';
}

function qr_post_submit_settings_path(): string
{
    return __DIR__ . '/post-submit-settings.php';
}

function qr_channel_settings_path(): string
{
    return __DIR__ . '/channel-settings.php';
}

function qr_default_post_submit_settings(): array
{
    return [
        'smtp_server' => 'smtpdm-ap-southeast-1.aliyun.com',
        'smtp_port' => '465',
        'smtp_auth' => 'ssl',
        'smtp_username' => 'no-reply@smail.hopeembark.org',
        'smtp_password' => defined('SMTP_PASSWORD') ? (string)SMTP_PASSWORD : '',
        'smtp_suppress_cert_check' => 'Off',
        'allow_envelope_sender' => 'On',
        'default_envelope_sender' => 'no-reply@smail.hopeembark.org',
        'force_default_envelope_sender' => 'On',
        'from_name' => '恒点学术',
        'email_enabled' => 'On',
        'success_title' => '信息已提交',
        'success_body' => '',
        'show_plan_pdf' => 'On',
        'show_paper_links' => 'On',
        'paper_cases' => [
            ['label' => '论文 1', 'url' => 'https://ieeexplore.ieee.org/document/11372867'],
            ['label' => '论文 2', 'url' => 'https://ieeexplore.ieee.org/document/11372897/authors#authors'],
        ],
        'show_website_link' => 'On',
        'show_service_qr' => 'On',
        'show_group_qr' => 'On',
        'show_meeting_info' => 'On',
        'email_subject' => '恒点学术科研项目报名成功 - {{submission_no}}',
        'email_intro' => '感谢提交恒点学术科研项目报名表。',
        'email_custom_body' => '',
        'email_include_plan_pdf' => 'On',
        'email_include_paper_links' => 'On',
        'email_include_website_link' => 'On',
        'email_include_service_qr' => 'On',
        'email_include_group_qr' => 'On',
        'email_include_meeting_info' => 'On',
        'meeting_info_label' => '',
        'meeting_info_message' => '',
    ];
}

function qr_normalize_paper_cases(array $settings): array
{
    $rows = [];
    if (array_key_exists('paper_cases', $settings) && is_array($settings['paper_cases'])) {
        $rows = $settings['paper_cases'];
    } else {
        for ($index = 1; $index <= 20; $index++) {
            $labelKey = 'paper_case_' . $index . '_label';
            $urlKey = 'paper_case_' . $index . '_url';
            if (!array_key_exists($labelKey, $settings) && !array_key_exists($urlKey, $settings)) {
                continue;
            }
            $rows[] = [
                'label' => (string)($settings[$labelKey] ?? ''),
                'url' => (string)($settings[$urlKey] ?? ''),
            ];
        }
    }

    $normalized = [];
    foreach ($rows as $row) {
        if (!is_array($row)) {
            continue;
        }
        $label = trim((string)($row['label'] ?? ''));
        $url = trim((string)($row['url'] ?? ''));
        if ($label === '' || $url === '') {
            continue;
        }
        $normalized[] = ['label' => $label, 'url' => $url];
    }

    return $normalized;
}

function qr_post_submit_settings(array $settings): array
{
    $defaults = qr_default_post_submit_settings();
    $hasPaperCases = array_key_exists('paper_cases', $settings);
    $hasLegacyPaperCases = false;
    for ($index = 1; $index <= 20; $index++) {
        if (array_key_exists('paper_case_' . $index . '_label', $settings) || array_key_exists('paper_case_' . $index . '_url', $settings)) {
            $hasLegacyPaperCases = true;
            break;
        }
    }

    $normalized = array_merge($defaults, $settings);
    if ($hasPaperCases || $hasLegacyPaperCases) {
        $normalized['paper_cases'] = qr_normalize_paper_cases($settings);
    } else {
        $normalized['paper_cases'] = qr_normalize_paper_cases($defaults);
    }

    for ($index = 1; $index <= 20; $index++) {
        unset($normalized['paper_case_' . $index . '_label'], $normalized['paper_case_' . $index . '_url']);
    }

    return $normalized;
}

function qr_new_channel_post_submit_settings(array $channelSettings): array
{
    $defaults = qr_default_post_submit_settings();
    $source = qr_post_submit_settings_for_channel($channelSettings, qr_active_channel_key($channelSettings));
    foreach ([
        'smtp_server',
        'smtp_port',
        'smtp_auth',
        'smtp_username',
        'smtp_password',
        'smtp_suppress_cert_check',
        'allow_envelope_sender',
        'default_envelope_sender',
        'force_default_envelope_sender',
        'from_name',
    ] as $key) {
        if (array_key_exists($key, $source)) {
            $defaults[$key] = $source[$key];
        }
    }

    return qr_post_submit_settings($defaults);
}

function qr_load_legacy_post_submit_settings(): array
{
    $path = qr_post_submit_settings_path();
    if (is_file($path)) {
        $loaded = include $path;
        if (is_array($loaded)) {
            return qr_post_submit_settings($loaded);
        }
    }
    return qr_default_post_submit_settings();
}

function qr_load_post_submit_settings(?string $channelKey = null): array
{
    $channelSettings = qr_load_channel_settings();
    return qr_post_submit_settings_for_channel($channelSettings, $channelKey ?? qr_active_channel_key($channelSettings));
}

function qr_save_post_submit_settings(array $settings, ?string $channelKey = null): bool
{
    $channelSettings = qr_load_channel_settings();
    $key = qr_channel_key_or_active($channelSettings, $channelKey);
    $channelSettings['channels'][$key]['post_submit'] = qr_post_submit_settings($settings);
    $saved = qr_save_channel_settings($channelSettings);
    if ($saved && $key === 'project') {
        qr_save_legacy_post_submit_settings($channelSettings['channels'][$key]['post_submit']);
    }

    return $saved;
}

function qr_save_legacy_post_submit_settings(array $settings): bool
{
    $path = qr_post_submit_settings_path();
    $export = "<?php\nreturn " . var_export($settings, true) . ";\n";
    $saved = file_put_contents($path, $export, LOCK_EX) !== false;
    if ($saved) {
        qr_touch_refresh_version();
    }

    return $saved;
}

function qr_form_settings_path(): string
{
    return __DIR__ . '/form-settings.php';
}

function qr_normalize_form_month(?string $value): string
{
    $value = trim((string)$value);
    if (preg_match('/^\d{4}-\d{2}$/', $value) === 1) {
        return $value;
    }

    return (new DateTimeImmutable('now'))->format('Y-m');
}

function qr_parse_option_lines($value): array
{
    $lines = is_array($value) ? $value : preg_split('/\R/u', (string)$value);
    $options = [];
    foreach ($lines === false ? [] : $lines as $line) {
        $option = trim((string)$line);
        if ($option !== '' && !in_array($option, $options, true)) {
            $options[] = $option;
        }
    }

    return $options;
}

function qr_form_question_types(): array
{
    return [
        'text' => '文本框',
        'textarea' => '段落',
        'radio' => '单选',
        'checkboxes' => '多选',
        'select' => '下拉菜单',
    ];
}

function qr_question_uses_options(string $type): bool
{
    return in_array($type, ['radio', 'checkboxes', 'select'], true);
}

function qr_default_form_questions(): array
{
    return qr_normalize_form_questions([
        [
            'key' => 'q_student_name',
            'type' => 'text',
            'label' => '学生姓名',
            'placeholder' => '',
            'visible' => 'On',
            'required' => 'On',
        ],
        [
            'key' => 'q_parent_email',
            'type' => 'text',
            'label' => '家长电邮',
            'placeholder' => 'name@example.com',
            'visible' => 'On',
            'required' => 'On',
        ],
        [
            'key' => 'q_parent_phone',
            'type' => 'text',
            'label' => '家长电话',
            'placeholder' => '',
            'visible' => 'On',
            'required' => 'On',
        ],
        [
            'key' => 'q_grade',
            'type' => 'select',
            'label' => '年级',
            'placeholder' => '请选择年级',
            'visible' => 'On',
            'required' => 'On',
            'options' => ['G9', 'G10', 'G11', 'G12', '其他'],
        ],
        [
            'key' => 'q_interest',
            'type' => 'checkboxes',
            'label' => '感兴趣领域',
            'placeholder' => '',
            'visible' => 'On',
            'required' => 'On',
            'options' => ['AI/计算机', '商科/金融', '生物/医学', '社科/其他', 'STEM'],
        ],
        [
            'key' => 'q_background',
            'type' => 'radio',
            'label' => '是否有科研 / 编程基础',
            'placeholder' => '',
            'visible' => 'On',
            'required' => 'On',
            'options' => ['无基础', '有基础', '有项目/竞赛经验'],
        ],
    ]);
}

function qr_normalize_form_question_key(string $value, int $fallbackIndex): string
{
    $key = strtolower(trim($value));
    $key = preg_replace('/[^a-z0-9_]+/', '_', $key) ?? '';
    $key = trim($key, '_');
    if ($key === '') {
        $key = 'q_' . $fallbackIndex;
    }

    return substr($key, 0, 64);
}

function qr_normalize_form_questions($questions): array
{
    if (!is_array($questions)) {
        return [];
    }

    $normalized = [];
    $usedKeys = [];
    $index = 1;
    foreach ($questions as $question) {
        if (!is_array($question)) {
            continue;
        }

        $label = trim((string)($question['label'] ?? ''));
        if ($label === '') {
            continue;
        }

        $type = (string)($question['type'] ?? 'text');
        if (!array_key_exists($type, qr_form_question_types())) {
            $type = 'text';
        }

        $key = qr_normalize_form_question_key((string)($question['key'] ?? ''), $index);
        while (in_array($key, $usedKeys, true)) {
            $index++;
            $key = 'q_' . $index;
        }

        $visible = (($question['visible'] ?? 'On') === 'Off') ? 'Off' : 'On';
        $options = qr_question_uses_options($type) ? qr_parse_option_lines($question['options'] ?? []) : [];
        if (qr_question_uses_options($type) && $options === []) {
            $options = ['选项 1'];
        }

        $normalized[] = [
            'key' => $key,
            'type' => $type,
            'label' => $label,
            'placeholder' => trim((string)($question['placeholder'] ?? '')),
            'visible' => $visible,
            'required' => ($visible === 'On' && (($question['required'] ?? 'Off') === 'On')) ? 'On' : 'Off',
            'options' => $options,
        ];
        $usedKeys[] = $key;
        $index++;
        if (count($normalized) >= 80) {
            break;
        }
    }

    return $normalized;
}

function qr_legacy_form_questions_from_settings(array $settings): array
{
    $questions = [];
    $fields = isset($settings['fields']) && is_array($settings['fields']) ? $settings['fields'] : [];
    foreach ($fields as $key => $field) {
        if (!is_array($field) || (($field['visible'] ?? 'On') === 'Off')) {
            continue;
        }
        $type = (string)($field['type'] ?? 'text');
        if ($type === 'email') {
            $type = 'text';
        } elseif (!array_key_exists($type, qr_form_question_types())) {
            $type = 'text';
        }
        $questions[] = [
            'key' => 'q_' . (string)$key,
            'type' => $type,
            'label' => trim((string)preg_replace('/^\d+\.\s*/u', '', (string)($field['label'] ?? $key))),
            'placeholder' => trim((string)($field['placeholder'] ?? '')),
            'visible' => 'On',
            'required' => (($field['required'] ?? 'Off') === 'On') ? 'On' : 'Off',
            'options' => $field['options'] ?? [],
        ];
    }

    foreach (['custom_fields', 'custom_questions'] as $customKey) {
        $customFields = isset($settings[$customKey]) && is_array($settings[$customKey]) ? $settings[$customKey] : [];
        foreach ($customFields as $field) {
            if (is_array($field)) {
                $questions[] = $field;
            }
        }
    }

    return $questions;
}

function qr_visible_form_questions(array $config): array
{
    $questions = isset($config['questions']) && is_array($config['questions']) ? $config['questions'] : [];
    return array_values(array_filter($questions, static function ($field): bool {
        return is_array($field) && ($field['visible'] ?? 'On') === 'On';
    }));
}

function qr_form_question_by_key(array $config, string $fieldKey): ?array
{
    foreach (qr_visible_form_questions($config) as $field) {
        if (($field['key'] ?? '') === $fieldKey) {
            return $field;
        }
    }

    return null;
}

function qr_default_intro_cards(): array
{
    return qr_normalize_intro_cards([
        ['text' => '学生论文案例', 'visible' => 'On'],
        ['text' => '科研项目体系及1对1提升建议', 'visible' => 'On'],
        ['text' => '扫描微信二维码添加客服人员，进群了解更多信息及后续日程安排', 'visible' => 'On'],
    ]);
}

function qr_normalize_intro_cards($cards): array
{
    if (!is_array($cards)) {
        return [];
    }

    $normalized = [];
    foreach ($cards as $card) {
        if (!is_array($card)) {
            continue;
        }

        $text = trim((string)($card['text'] ?? ''));
        if ($text === '') {
            continue;
        }

        $normalized[] = [
            'text' => $text,
            'visible' => (($card['visible'] ?? 'On') === 'Off') ? 'Off' : 'On',
        ];

        if (count($normalized) >= 20) {
            break;
        }
    }

    return $normalized;
}

function qr_visible_intro_cards(array $config): array
{
    $cards = isset($config['intro_cards']) && is_array($config['intro_cards']) ? $config['intro_cards'] : [];
    return array_values(array_filter($cards, static function ($card): bool {
        return is_array($card) && ($card['visible'] ?? 'On') === 'On' && trim((string)($card['text'] ?? '')) !== '';
    }));
}

function qr_default_form_settings(?string $month = null): array
{
    return [
        'title' => '恒点学术科研项目兴趣和意向报名表',
        'headline' => '填写表单，即可获取高中生科研项目推介会信息，并领取科研选题及1对1提升建议。',
        'description' => '提交成功后，你会看到资料领取提示，并可继续进入官网了解更多信息。',
        'show_advisor_code' => 'On',
        'advisor_label' => '招生顾问',
        'intro_cards' => qr_default_intro_cards(),
        'questions' => qr_default_form_questions(),
    ];
}

function qr_form_config(array $settings): array
{
    $normalized = qr_default_form_settings();

    foreach (['title', 'headline', 'description'] as $key) {
        if (isset($settings[$key]) && trim((string)$settings[$key]) !== '') {
            $normalized[$key] = trim((string)$settings[$key]);
        }
    }

    if (array_key_exists('show_advisor_code', $settings)) {
        $normalized['show_advisor_code'] = ($settings['show_advisor_code'] === 'Off') ? 'Off' : 'On';
    }

    if (isset($settings['advisor_label']) && trim((string)$settings['advisor_label']) !== '') {
        $normalized['advisor_label'] = trim((string)$settings['advisor_label']);
    }

    if (array_key_exists('intro_cards', $settings)) {
        $normalized['intro_cards'] = qr_normalize_intro_cards($settings['intro_cards']);
    }

    if (isset($settings['questions']) && is_array($settings['questions'])) {
        $questions = qr_normalize_form_questions($settings['questions']);
    } else {
        $questions = qr_normalize_form_questions(qr_legacy_form_questions_from_settings($settings));
    }
    if ($questions !== []) {
        $normalized['questions'] = $questions;
    }

    return $normalized;
}

function qr_load_legacy_form_settings(): array
{
    $settings = qr_default_form_settings();
    $path = qr_form_settings_path();
    if (is_file($path)) {
        $loaded = include $path;
        if (is_array($loaded)) {
            // Backward compatibility: older builds stored one form per month.
            if (isset($loaded['forms']) && is_array($loaded['forms'])) {
                $activeMonth = qr_normalize_form_month((string)($loaded['active_month'] ?? ''));
                if (isset($loaded['forms'][$activeMonth]) && is_array($loaded['forms'][$activeMonth])) {
                    $settings = qr_form_config($loaded['forms'][$activeMonth]);
                } else {
                    $firstForm = reset($loaded['forms']);
                    $settings = is_array($firstForm) ? qr_form_config($firstForm) : $settings;
                }
            } else {
                $settings = qr_form_config($loaded);
            }
        }
    }

    return qr_form_config($settings);
}

function qr_load_form_settings(?string $channelKey = null): array
{
    $channelSettings = qr_load_channel_settings();
    return qr_form_config_for_channel($channelSettings, $channelKey ?? qr_active_channel_key($channelSettings));
}

function qr_save_form_settings(array $settings, ?string $channelKey = null): bool
{
    $channelSettings = qr_load_channel_settings();
    $key = qr_channel_key_or_active($channelSettings, $channelKey);
    $channelSettings['channels'][$key]['form'] = qr_form_config($settings);
    $saved = qr_save_channel_settings($channelSettings);
    if ($saved && $key === 'project') {
        qr_save_legacy_form_settings($channelSettings['channels'][$key]['form']);
    }

    return $saved;
}

function qr_save_legacy_form_settings(array $settings): bool
{
    $normalized = qr_form_config($settings);
    $export = "<?php\nreturn " . var_export($normalized, true) . ";\n";
    $saved = file_put_contents(qr_form_settings_path(), $export, LOCK_EX) !== false;
    if ($saved) {
        qr_touch_refresh_version();
    }

    return $saved;
}

function qr_form_config_for_month(array $settings, ?string $month = null): array
{
    return qr_form_config($settings);
}

function qr_normalize_channel_key(string $value): string
{
    $key = strtolower(trim($value));
    $key = preg_replace('/[^a-z0-9]+/', '_', $key) ?? '';
    $key = trim($key, '_');
    return substr($key === '' ? 'channel' : $key, 0, 64);
}

function qr_default_channel_settings(): array
{
    return [
        'active_channel' => 'project',
        'counselor_channels' => [],
        'channels' => [
            'project' => [
                'name' => '科研项目报名',
                'description' => '现有科研项目兴趣和意向报名。',
                'active' => 'On',
                'form' => qr_default_form_settings(),
                'post_submit' => qr_default_post_submit_settings(),
            ],
        ],
    ];
}

function qr_channel_settings(array $settings): array
{
    $normalized = qr_default_channel_settings();
    $incomingCounselorChannels = isset($settings['counselor_channels']) && is_array($settings['counselor_channels']) ? $settings['counselor_channels'] : [];
    $incomingChannels = isset($settings['channels']) && is_array($settings['channels']) ? $settings['channels'] : [];

    foreach ($incomingChannels as $rawKey => $channel) {
        if (!is_array($channel)) {
            continue;
        }
        $key = qr_normalize_channel_key((string)$rawKey);
        $base = $normalized['channels'][$key] ?? [
            'name' => $key,
            'description' => '',
            'active' => 'On',
            'form' => qr_default_form_settings(),
            'post_submit' => qr_default_post_submit_settings(),
        ];
        $base['name'] = trim((string)($channel['name'] ?? $base['name'])) ?: $base['name'];
        $base['description'] = trim((string)($channel['description'] ?? $base['description']));
        $base['active'] = (($channel['active'] ?? $base['active']) === 'Off') ? 'Off' : 'On';
        $base['form'] = qr_form_config(isset($channel['form']) && is_array($channel['form']) ? $channel['form'] : $base['form']);
        $base['post_submit'] = qr_post_submit_settings(isset($channel['post_submit']) && is_array($channel['post_submit']) ? $channel['post_submit'] : $base['post_submit']);
        $normalized['channels'][$key] = $base;
    }

    $active = qr_normalize_channel_key((string)($settings['active_channel'] ?? $normalized['active_channel']));
    if (!isset($normalized['channels'][$active]) || ($normalized['channels'][$active]['active'] ?? 'On') === 'Off') {
        $active = 'project';
    }
    $normalized['active_channel'] = $active;

    foreach ($incomingCounselorChannels as $rawCode => $rawChannelKey) {
        $code = qr_counselor_code((string)$rawCode);
        $rawKeys = is_array($rawChannelKey) ? $rawChannelKey : [$rawChannelKey];
        $keys = [];
        foreach ($rawKeys as $rawAssignedKey) {
            $channelKey = qr_normalize_channel_key((string)$rawAssignedKey);
            if (!isset($normalized['channels'][$channelKey]) || ($normalized['channels'][$channelKey]['active'] ?? 'On') === 'Off') {
                continue;
            }
            $keys[] = $channelKey;
        }
        $keys = array_values(array_unique($keys));
        if ($code === '' || $keys === []) {
            continue;
        }
        $normalized['counselor_channels'][$code] = $keys;
    }

    return $normalized;
}

function qr_load_channel_settings(): array
{
    $settings = qr_default_channel_settings();
    $path = qr_channel_settings_path();
    if (is_file($path)) {
        $loaded = include $path;
        if (is_array($loaded)) {
            $settings = qr_channel_settings($loaded);
        }
    } else {
        $settings['channels']['project']['form'] = qr_load_legacy_form_settings();
        $settings['channels']['project']['post_submit'] = qr_load_legacy_post_submit_settings();
        $settings = qr_channel_settings($settings);
    }

    return $settings;
}

function qr_save_channel_settings(array $settings): bool
{
    $normalized = qr_channel_settings($settings);
    $export = "<?php\nreturn " . var_export($normalized, true) . ";\n";
    $saved = file_put_contents(qr_channel_settings_path(), $export, LOCK_EX) !== false;
    if ($saved) {
        qr_touch_refresh_version();
    }

    return $saved;
}

function qr_active_channel_key(?array $settings = null): string
{
    $settings = $settings ?? qr_load_channel_settings();
    return qr_normalize_channel_key((string)($settings['active_channel'] ?? 'project'));
}

function qr_channel_key_or_active(array $settings, ?string $channelKey = null): string
{
    $key = qr_normalize_channel_key((string)($channelKey ?? ''));
    if ($channelKey === null || !isset($settings['channels'][$key])) {
        return qr_active_channel_key($settings);
    }

    return $key;
}

function qr_channel_keys_for_counselor(array $settings, string $code): array
{
    $counselorCode = qr_counselor_code($code);
    $assigned = $settings['counselor_channels'][$counselorCode] ?? [];
    if (!is_array($assigned)) {
        $assigned = [$assigned];
    }

    $keys = [];
    foreach ($assigned as $assignedKey) {
        $key = qr_normalize_channel_key((string)$assignedKey);
        if (isset($settings['channels'][$key]) && ($settings['channels'][$key]['active'] ?? 'On') === 'On') {
            $keys[] = $key;
        }
    }
    $keys = array_values(array_unique($keys));

    return $keys === [] ? [qr_active_channel_key($settings)] : $keys;
}

function qr_primary_channel_key_for_counselor(array $settings, string $code, ?string $requestedChannel = null): string
{
    $requested = qr_normalize_channel_key((string)($requestedChannel ?? ''));
    $allowed = qr_channel_keys_for_counselor($settings, $code);
    if ($requestedChannel !== null && $requested !== '' && in_array($requested, $allowed, true)) {
        return $requested;
    }

    return $allowed[0] ?? qr_active_channel_key($settings);
}

function qr_channel_key_for_counselor(array $settings, string $code, ?string $requestedChannel = null): string
{
    return qr_primary_channel_key_for_counselor($settings, $code, $requestedChannel);
}

function qr_channel_name(array $settings, string $channelKey): string
{
    $key = qr_channel_key_or_active($settings, $channelKey);
    return (string)($settings['channels'][$key]['name'] ?? $key);
}

function qr_form_config_for_channel(array $settings, string $channelKey): array
{
    $key = qr_channel_key_or_active($settings, $channelKey);
    $channel = $settings['channels'][$key] ?? [];
    return qr_form_config(isset($channel['form']) && is_array($channel['form']) ? $channel['form'] : []);
}

function qr_post_submit_settings_for_channel(array $settings, string $channelKey): array
{
    $key = qr_channel_key_or_active($settings, $channelKey);
    $channel = $settings['channels'][$key] ?? [];
    return qr_post_submit_settings(isset($channel['post_submit']) && is_array($channel['post_submit']) ? $channel['post_submit'] : []);
}

function qr_channel_options(?array $settings = null, bool $includeInactive = false): array
{
    $settings = $settings ?? qr_load_channel_settings();
    $options = [];
    foreach ($settings['channels'] as $key => $channel) {
        if (!$includeInactive && ($channel['active'] ?? 'On') === 'Off') {
            continue;
        }
        $options[$key] = (string)($channel['name'] ?? $key);
    }
    return $options;
}

function qr_submission_channel_expr(): string
{
    return "COALESCE(NULLIF(channel_key, ''), 'project')";
}

function qr_normalize_api_page($value): int
{
    $page = (int)$value;
    return max(1, $page);
}

function qr_normalize_api_page_size($value, int $default = 20, int $max = 100): int
{
    $pageSize = (int)$value;
    if ($pageSize <= 0) {
        $pageSize = $default;
    }

    return min(max(1, $pageSize), $max);
}

function qr_submission_answers_to_text($answers): string
{
    if (is_string($answers)) {
        $decoded = json_decode($answers, true);
        $answers = is_array($decoded) ? $decoded : [];
    }
    if (!is_array($answers)) {
        return '';
    }

    $lines = [];
    foreach ($answers as $answer) {
        if (!is_array($answer)) {
            continue;
        }
        $label = trim((string)($answer['label'] ?? ''));
        $rawValue = $answer['answer'] ?? '';
        $value = is_array($rawValue) ? implode('、', array_values(array_filter(array_map('strval', $rawValue), static fn($item): bool => trim($item) !== ''))) : trim((string)$rawValue);
        if ($label !== '' && $value !== '') {
            $lines[] = $label . '：' . $value;
        }
    }

    return implode("\n", $lines);
}

function qr_submission_answer_value(array $answers, array $labelNeedles): string
{
    foreach ($answers as $answer) {
        if (!is_array($answer)) {
            continue;
        }
        $label = strtolower(trim((string)($answer['label'] ?? '')));
        foreach ($labelNeedles as $needle) {
            if ($needle !== '' && strpos($label, strtolower($needle)) !== false) {
                $value = $answer['answer'] ?? '';
                if (is_array($value)) {
                    return implode('、', array_values(array_filter(array_map('strval', $value), static fn($item): bool => trim($item) !== '')));
                }
                return trim((string)$value);
            }
        }
    }

    return '';
}

function qr_submission_email_from_answers(array $answers): string
{
    $candidates = [
        qr_submission_answer_value($answers, ['电邮', '邮箱', 'email', 'e-mail']),
    ];
    foreach ($answers as $answer) {
        if (!is_array($answer)) {
            continue;
        }
        $value = $answer['answer'] ?? '';
        if (is_array($value)) {
            continue;
        }
        $candidates[] = trim((string)$value);
    }

    foreach ($candidates as $candidate) {
        if ($candidate !== '' && filter_var($candidate, FILTER_VALIDATE_EMAIL)) {
            return $candidate;
        }
    }

    return '';
}

function qr_public_answer_to_text($value): string
{
    if (is_array($value)) {
        return implode('、', array_values(array_filter(array_map(static function ($item): string {
            return trim((string)$item);
        }, $value), static function (string $item): bool {
            return $item !== '';
        })));
    }

    return trim((string)$value);
}

function qr_validate_dynamic_submission(array $formConfig, array $rawAnswers, array &$cleanAnswers): string
{
    $cleanAnswers = [];
    foreach (qr_visible_form_questions($formConfig) as $question) {
        $key = (string)($question['key'] ?? '');
        $label = trim((string)($question['label'] ?? ''));
        $type = (string)($question['type'] ?? 'text');
        $required = ($question['required'] ?? 'Off') === 'On';
        if ($key === '' || $label === '') {
            continue;
        }

        $rawValue = $rawAnswers[$key] ?? ($type === 'checkboxes' ? [] : '');
        if ($type === 'checkboxes') {
            $values = is_array($rawValue) ? array_values(array_filter(array_map('trim', $rawValue), static fn($item): bool => $item !== '')) : [];
            $validOptions = isset($question['options']) && is_array($question['options']) ? $question['options'] : [];
            foreach ($values as $value) {
                if (!in_array($value, $validOptions, true)) {
                    return $label . '包含无效选项。';
                }
            }
            if ($required && $values === []) {
                return '请至少选择一个' . $label . '。';
            }
            $cleanAnswers[$key] = $values;
            continue;
        }

        $value = trim((string)$rawValue);
        if (qr_question_uses_options($type)) {
            $validOptions = isset($question['options']) && is_array($question['options']) ? $question['options'] : [];
            if ($value !== '' && !in_array($value, $validOptions, true)) {
                return $label . '包含无效选项。';
            }
        }
        if ($required && $value === '') {
            return '请填写' . $label . '。';
        }
        $cleanAnswers[$key] = $value;
    }

    return '';
}

function qr_submission_answers_from_form(array $formConfig, array $cleanAnswers): array
{
    $answers = [];
    foreach (qr_visible_form_questions($formConfig) as $question) {
        $key = (string)($question['key'] ?? '');
        $answer = $cleanAnswers[$key] ?? '';
        if (qr_public_answer_to_text($answer) === '') {
            continue;
        }
        $answers[] = [
            'key' => $key,
            'type' => (string)($question['type'] ?? 'text'),
            'label' => (string)($question['label'] ?? ''),
            'answer' => is_array($answer) ? array_values($answer) : qr_public_answer_to_text($answer),
        ];
    }

    return $answers;
}

function qr_submission_form_month_expr(): string
{
    return "COALESCE(NULLIF(form_month, ''), DATE_FORMAT(submitted_at, '%Y-%m'))";
}

function qr_ensure_submission_form_month_column(mysqli $db): void
{
    $result = $db->query("SELECT COUNT(*) AS count_value FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'lead_submissions' AND COLUMN_NAME = 'form_month'");
    $row = $result->fetch_assoc();
    $result->free();
    if ((int)($row['count_value'] ?? 0) === 0) {
        $db->query("ALTER TABLE lead_submissions ADD COLUMN form_month VARCHAR(7) NULL AFTER submission_no");
    }

    $answersResult = $db->query("SELECT COUNT(*) AS count_value FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'lead_submissions' AND COLUMN_NAME = 'answers_json'");
    $answersRow = $answersResult->fetch_assoc();
    $answersResult->free();
    if ((int)($answersRow['count_value'] ?? 0) === 0) {
        $db->query("ALTER TABLE lead_submissions ADD COLUMN answers_json JSON NULL AFTER counselor_code");
    }

    $summaryResult = $db->query("SELECT COUNT(*) AS count_value FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'lead_submissions' AND COLUMN_NAME = 'answer_summary'");
    $summaryRow = $summaryResult->fetch_assoc();
    $summaryResult->free();
    if ((int)($summaryRow['count_value'] ?? 0) === 0) {
        $db->query("ALTER TABLE lead_submissions ADD COLUMN answer_summary TEXT NULL AFTER answers_json");
    }

    foreach (['student_name', 'parent_contact', 'parent_email', 'parent_phone', 'grade', 'interest_fields', 'background_level', 'custom_answers'] as $legacyColumn) {
        $legacyResult = $db->query("SELECT COUNT(*) AS count_value FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'lead_submissions' AND COLUMN_NAME = '" . $db->real_escape_string($legacyColumn) . "'");
        $legacyRow = $legacyResult->fetch_assoc();
        $legacyResult->free();
        if ((int)($legacyRow['count_value'] ?? 0) > 0) {
            $db->query("ALTER TABLE lead_submissions DROP COLUMN `" . $legacyColumn . "`");
        }
    }

    $channelResult = $db->query("SELECT COUNT(*) AS count_value FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'lead_submissions' AND COLUMN_NAME = 'channel_key'");
    $channelRow = $channelResult->fetch_assoc();
    $channelResult->free();
    if ((int)($channelRow['count_value'] ?? 0) === 0) {
        $db->query("ALTER TABLE lead_submissions ADD COLUMN channel_key VARCHAR(64) NULL AFTER form_month");
    }

    $indexResult = $db->query("SELECT COUNT(*) AS count_value FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'lead_submissions' AND INDEX_NAME = 'idx_lead_form_month'");
    $indexRow = $indexResult->fetch_assoc();
    $indexResult->free();
    if ((int)($indexRow['count_value'] ?? 0) === 0) {
        $db->query("ALTER TABLE lead_submissions ADD INDEX idx_lead_form_month (form_month)");
    }

    $channelIndexResult = $db->query("SELECT COUNT(*) AS count_value FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'lead_submissions' AND INDEX_NAME = 'idx_lead_channel'");
    $channelIndexRow = $channelIndexResult->fetch_assoc();
    $channelIndexResult->free();
    if ((int)($channelIndexRow['count_value'] ?? 0) === 0) {
        $db->query("ALTER TABLE lead_submissions ADD INDEX idx_lead_channel (channel_key)");
    }
}

function qr_nav_items_for_role(string $role): array
{
    if ($role === 'admin') {
        return [
            ['id' => 'admin-dashboard', 'label' => '仪表盘', 'href' => qr_admin_path('index.php'), 'icon' => '⌘'],
            ['id' => 'channels', 'label' => '通道管理', 'href' => qr_admin_channels_path(), 'icon' => '⇄'],
            ['id' => 'admin-submissions', 'label' => '报名记录', 'href' => qr_admin_submissions_path(), 'icon' => '▦'],
            ['id' => 'report', 'label' => '月度报表', 'href' => qr_report_path(), 'icon' => '▤'],
            ['id' => 'form-settings', 'label' => '报名表设置', 'href' => qr_admin_form_settings_path(), 'icon' => '☷'],
            ['id' => 'post-submit', 'label' => '填表后内容', 'href' => qr_admin_post_submit_path(), 'icon' => '◇'],
            ['id' => 'mail-campaigns', 'label' => '邮件', 'href' => qr_admin_mail_campaigns_path(), 'icon' => '✉'],
            ['id' => 'react-admin', 'label' => 'React 后台', 'href' => qr_admin_react_path(), 'icon' => '◎'],
            ['id' => 'password', 'label' => '修改密码', 'href' => qr_change_password_path(), 'icon' => '⚿'],
            ['id' => 'logout', 'label' => '退出登录', 'href' => qr_logout_path(), 'icon' => '↩'],
        ];
    }

    return [
        ['id' => 'counselor-dashboard', 'label' => '我的看板', 'href' => qr_dashboard_path(), 'icon' => '⌘'],
        ['id' => 'report', 'label' => '月度报表', 'href' => qr_report_path(), 'icon' => '▤'],
        ['id' => 'password', 'label' => '修改密码', 'href' => qr_change_password_path(), 'icon' => '⚿'],
        ['id' => 'logout', 'label' => '退出登录', 'href' => qr_logout_path(), 'icon' => '↩'],
    ];
}

function qr_refresh_version_file(): string
{
    return __DIR__ . '/refresh-version.txt';
}

function qr_touch_refresh_version(): void
{
    @file_put_contents(qr_refresh_version_file(), (string)time(), LOCK_EX);
}

function qr_refresh_version(): string
{
    $parts = [];
    foreach ([
        qr_refresh_version_file(),
        qr_channel_settings_path(),
        qr_form_settings_path(),
        qr_post_submit_settings_path(),
        qr_group_qr_absolute_path('jpg'),
        qr_group_qr_absolute_path('jpeg'),
        qr_group_qr_absolute_path('png'),
        qr_group_qr_absolute_path('webp'),
        qr_service_qr_absolute_path('jpg'),
        qr_service_qr_absolute_path('jpeg'),
        qr_service_qr_absolute_path('png'),
        qr_service_qr_absolute_path('webp'),
        qr_plan_pdf_absolute_path(),
        __DIR__ . '/admin/assets/admin.css',
        __DIR__ . '/admin/assets/admin.js',
        __DIR__ . '/admin/assets/react-admin/.vite/manifest.json',
    ] as $path) {
        if (is_file($path)) {
            $parts[] = $path . ':' . filemtime($path) . ':' . filesize($path);
        }
    }

    return hash('sha256', implode('|', $parts));
}

function qr_auto_refresh_body_attrs(): string
{
    return ' data-refresh-version="' . qr_h(qr_refresh_version()) . '" data-refresh-url="' . qr_h(qr_refresh_version_path()) . '"';
}

function qr_admin_script_tag(): string
{
    $scriptPath = __DIR__ . '/admin/assets/admin.js';
    $version = is_file($scriptPath) ? (string)filemtime($scriptPath) : qr_refresh_version();
    return '<script src="/qr-redirect/admin/assets/admin.js?v=' . qr_h($version) . '"></script>';
}

function qr_react_asset_tags(): string
{
    $manifestPath = __DIR__ . '/admin/assets/react-admin/.vite/manifest.json';
    $reactScript = '/qr-redirect/admin/assets/react-admin/assets/main.js';
    $reactStyle = '/qr-redirect/admin/assets/react-admin/assets/main.css';
    $reactScriptPath = __DIR__ . '/admin/assets/react-admin/assets/main.js';
    $reactStylePath = __DIR__ . '/admin/assets/react-admin/assets/main.css';
    if (is_file($manifestPath)) {
        $manifest = json_decode((string)file_get_contents($manifestPath), true);
        if (is_array($manifest) && isset($manifest['src/main.tsx']) && is_array($manifest['src/main.tsx'])) {
            $entry = $manifest['src/main.tsx'];
            if (isset($entry['file']) && is_string($entry['file'])) {
                $entryFile = ltrim($entry['file'], '/');
                $reactScript = '/qr-redirect/admin/assets/react-admin/' . $entryFile;
                $reactScriptPath = __DIR__ . '/admin/assets/react-admin/' . $entryFile;
            }
            if (isset($entry['css'][0]) && is_string($entry['css'][0])) {
                $entryCss = ltrim($entry['css'][0], '/');
                $reactStyle = '/qr-redirect/admin/assets/react-admin/' . $entryCss;
                $reactStylePath = __DIR__ . '/admin/assets/react-admin/' . $entryCss;
            }
        }
    }

    $reactScriptVersion = is_file($reactScriptPath) ? (string)filemtime($reactScriptPath) : qr_refresh_version();
    $reactStyleVersion = is_file($reactStylePath) ? (string)filemtime($reactStylePath) : qr_refresh_version();

    return '<script type="module" crossorigin src="' . qr_h($reactScript . '?v=' . $reactScriptVersion) . '"></script>' . "\n"
        . '  <link rel="stylesheet" crossorigin href="' . qr_h($reactStyle . '?v=' . $reactStyleVersion) . '">';
}

function qr_react_mount_html(string $mode): string
{
    return '<div id="react-admin-root" data-react-mode="' . qr_h($mode) . '"></div>';
}

function qr_meeting_info_message(array $settings): string
{
    $message = trim((string)($settings['meeting_info_message'] ?? ''));
    if ($message === '' && isset($settings['meeting_info_url'])) {
        $message = trim((string)$settings['meeting_info_url']);
    }

    return $message;
}

function qr_meeting_info_label(array $settings): string
{
    $label = trim((string)($settings['meeting_info_label'] ?? ''));
    return $label === '' ? '查看相关会议信息' : $label;
}

function qr_meeting_info_email_html(array $settings): string
{
    $message = qr_meeting_info_message($settings);
    if ($message === '') {
        return '';
    }

    return '<li><strong>相关会议信息：</strong><br><strong>' . qr_h(qr_meeting_info_label($settings)) . '</strong><br>' . nl2br(qr_h($message)) . '</li>';
}

function qr_paper_case_links(array $settings): array
{
    return qr_normalize_paper_cases($settings);
}

function qr_paper_case_links_inline_html(array $settings, bool $openInNewTab = false): string
{
    $parts = [];
    $attrs = $openInNewTab ? ' target="_blank" rel="noopener"' : '';
    foreach (qr_paper_case_links($settings) as $link) {
        $parts[] = '<a href="' . qr_h((string)$link['url']) . '"' . $attrs . '>' . qr_h((string)$link['label']) . '</a>';
    }

    return implode(' / ', $parts);
}

function qr_format_post_submit_template(string $template, string $displayName, string $submissionNo, string $counselorCode): string
{
    return strtr($template, [
        '{{display_name}}' => $displayName,
        '{{submission_no}}' => $submissionNo,
        '{{counselor_code}}' => $counselorCode,
    ]);
}

function qr_success_email_html(string $displayName, string $submissionNo, string $counselorCode, ?string $channelKey = null): string
{
    $pdfUrl = 'https://hopeembark.org' . qr_plan_pdf_public_url();
    $groupQrUrl = 'https://hopeembark.org' . qr_group_qr_public_url();
    $serviceQrUrl = 'https://hopeembark.org' . qr_service_qr_public_url();
    $mainUrl = qr_main_site_url();
    $settings = qr_load_post_submit_settings($channelKey);
    $emailIntro = trim(qr_format_post_submit_template((string)($settings['email_intro'] ?? ''), $displayName, $submissionNo, $counselorCode));
    $emailCustomBody = trim(qr_format_post_submit_template((string)($settings['email_custom_body'] ?? ''), $displayName, $submissionNo, $counselorCode));
    $showPlanPdf = ($settings['email_include_plan_pdf'] ?? 'On') === 'On';
    $paperLinksHtml = qr_paper_case_links_inline_html($settings);
    $showPaperLinks = ($settings['email_include_paper_links'] ?? 'On') === 'On' && $paperLinksHtml !== '';
    $showWebsiteLink = ($settings['email_include_website_link'] ?? 'On') === 'On';
    $showService = ($settings['email_include_service_qr'] ?? ($settings['show_service_qr'] ?? 'On')) === 'On';
    $showGroup = ($settings['email_include_group_qr'] ?? ($settings['show_group_qr'] ?? 'On')) === 'On';
    $showMeetingInfo = ($settings['email_include_meeting_info'] ?? ($settings['show_meeting_info'] ?? 'On')) === 'On';

    $listItems = '';
    if ($showPlanPdf) {
        $listItems .= '<li><strong>科研项目体系及1对1提升建议：</strong><a href="' . qr_h($pdfUrl) . '">下载 PDF</a></li>';
    }
    if ($showPaperLinks) {
        $listItems .= '<li><strong>学生论文案例：</strong>' . $paperLinksHtml . '</li>';
    }
    if ($showWebsiteLink) {
        $listItems .= '<li><strong>项目官网：</strong><a href="' . qr_h($mainUrl) . '">' . qr_h($mainUrl) . '</a></li>';
    }
    if ($showMeetingInfo) {
        $listItems .= qr_meeting_info_email_html($settings);
    }

    $qrBlocks = '';
    if ($showService) {
        $qrBlocks .= '<td style="padding:8px;vertical-align:top;text-align:center;"><div style="font-weight:700;margin-bottom:8px;">专属客服微信二维码</div><img src="' . qr_h($serviceQrUrl) . '" alt="专属客服微信二维码" style="max-width:220px;width:100%;height:auto;border:1px solid #d5dbe3;border-radius:12px;background:#fff;"></td>';
    }
    if ($showGroup) {
        $qrBlocks .= '<td style="padding:8px;vertical-align:top;text-align:center;"><div style="font-weight:700;margin-bottom:8px;">微信群二维码</div><img src="' . qr_h($groupQrUrl) . '" alt="微信群二维码" style="max-width:220px;width:100%;height:auto;border:1px solid #d5dbe3;border-radius:12px;background:#fff;"></td>';
    }

    return '<html><body style="font-family:Arial,Helvetica,sans-serif;color:#1f2933;line-height:1.7;">'
        . '<h1 style="font-size:24px;">信息已提交</h1>'
        . ($emailIntro !== '' ? '<p>' . nl2br(qr_h($emailIntro)) . '</p>' : '')
        . ($emailCustomBody !== '' ? '<p>' . nl2br(qr_h($emailCustomBody)) . '</p>' : '')
        . ($listItems !== '' ? '<ul>' . $listItems . '</ul>' : '')
        . ($qrBlocks !== ''
            ? '<h2 style="font-size:20px;">二维码</h2><p>根据后台设置显示专属客服微信二维码与微信群二维码。</p><table role="presentation" cellpadding="0" cellspacing="0" style="border-collapse:collapse;width:100%;max-width:680px;"><tr>' . $qrBlocks . '</tr></table>'
            : '')
        . '</body></html>';
}

function qr_send_post_submit_email(string $toEmail, string $displayName, string $submissionNo, string $counselorCode, ?string $channelKey = null): array
{
    $settings = qr_load_post_submit_settings($channelKey);
    $subjectTemplate = trim((string)($settings['email_subject'] ?? ''));
    $subject = qr_format_post_submit_template($subjectTemplate !== '' ? $subjectTemplate : '恒点学术科研项目报名成功 - {{submission_no}}', $displayName, $submissionNo, $counselorCode);
    if (($settings['email_enabled'] ?? 'Off') !== 'On') {
        qr_record_mail_send_log([
            'source' => 'post_submit_auto',
            'status' => 'skipped',
            'recipient_email' => $toEmail,
            'recipient_name' => $displayName,
            'subject_line' => $subject,
            'submission_no' => $submissionNo,
            'counselor_code' => $counselorCode,
            'channel_key' => $channelKey,
            'error_message' => 'Email disabled',
        ]);
        return ['sent' => false, 'error' => 'Email disabled'];
    }

    $mail = new PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host = (string)$settings['smtp_server'];
        $mail->SMTPAuth = true;
        $mail->Username = (string)$settings['smtp_username'];
        $mail->Password = (string)$settings['smtp_password'];
        $mail->SMTPSecure = ((string)$settings['smtp_auth'] === 'ssl') ? PHPMailer::ENCRYPTION_SMTPS : PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port = (int)$settings['smtp_port'];
        if (($settings['smtp_suppress_cert_check'] ?? 'Off') === 'On') {
            $mail->SMTPOptions = [
                'ssl' => [
                    'verify_peer' => false,
                    'verify_peer_name' => false,
                    'allow_self_signed' => true,
                ],
            ];
        }
        $from = (string)$settings['default_envelope_sender'];
        $mail->setFrom($from, (string)$settings['from_name']);
        if (($settings['allow_envelope_sender'] ?? 'Off') === 'On') {
            $mail->Sender = $from;
        }
        $mail->addAddress($toEmail);
        $mail->isHTML(true);
        $mail->CharSet = 'UTF-8';
        $mail->Subject = $subject;
        $mail->Body = qr_success_email_html($displayName, $submissionNo, $counselorCode, $channelKey);
        $mail->AltBody = trim(qr_format_post_submit_template((string)($settings['email_intro'] ?? '信息已提交。'), $displayName, $submissionNo, $counselorCode));
        $mail->send();
        qr_record_mail_send_log([
            'source' => 'post_submit_auto',
            'status' => 'sent',
            'recipient_email' => $toEmail,
            'recipient_name' => $displayName,
            'subject_line' => $subject,
            'submission_no' => $submissionNo,
            'counselor_code' => $counselorCode,
            'channel_key' => $channelKey,
            'html_body' => $mail->Body,
            'text_body' => $mail->AltBody,
        ]);
        return ['sent' => true, 'error' => ''];
    } catch (Exception $exception) {
        error_log('Post-submit mail send failed: ' . $mail->ErrorInfo);
        qr_record_mail_send_log([
            'source' => 'post_submit_auto',
            'status' => 'failed',
            'recipient_email' => $toEmail,
            'recipient_name' => $displayName,
            'subject_line' => $subject,
            'submission_no' => $submissionNo,
            'counselor_code' => $counselorCode,
            'channel_key' => $channelKey,
            'html_body' => $mail->Body,
            'text_body' => $mail->AltBody,
            'error_message' => $mail->ErrorInfo,
        ]);
        return ['sent' => false, 'error' => $mail->ErrorInfo];
    }
}

function qr_enqueue_post_submit_email(mysqli $db, string $toEmail, string $displayName, string $submissionNo, string $counselorCode): void
{
    $subject = '恒点学术科研项目报名成功 - ' . $submissionNo;
    $html = qr_success_email_html($displayName, $submissionNo, $counselorCode);
    $alt = '信息已提交。报名编号：' . $submissionNo . '。请查看项目官网、专属客服二维码与群二维码。';

    $stmt = $db->prepare('INSERT INTO mail_queue (mail_type, recipient_email, subject_line, html_body, text_body, submission_no, counselor_code, status, attempts) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 0)');
    $mailType = 'post_submit';
    $status = 'pending';
    $stmt->bind_param('ssssssss', $mailType, $toEmail, $subject, $html, $alt, $submissionNo, $counselorCode, $status);
    $stmt->execute();
    $stmt->close();
}

function qr_send_mail_queue_item(array $mailRow): array
{
    $settings = qr_load_post_submit_settings();
    if (($settings['email_enabled'] ?? 'Off') !== 'On') {
        qr_record_mail_send_log([
            'source' => 'post_submit_queue',
            'status' => 'skipped',
            'recipient_email' => (string)($mailRow['recipient_email'] ?? ''),
            'recipient_name' => (string)($mailRow['recipient_name'] ?? ''),
            'subject_line' => (string)($mailRow['subject_line'] ?? ''),
            'submission_no' => (string)($mailRow['submission_no'] ?? ''),
            'counselor_code' => (string)($mailRow['counselor_code'] ?? ''),
            'channel_key' => (string)($mailRow['channel_key'] ?? ''),
            'html_body' => (string)($mailRow['html_body'] ?? ''),
            'text_body' => (string)($mailRow['text_body'] ?? ''),
            'error_message' => 'Email disabled',
        ]);
        return ['sent' => false, 'error' => 'Email disabled'];
    }

    $mail = new PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host = (string)$settings['smtp_server'];
        $mail->SMTPAuth = true;
        $mail->Username = (string)$settings['smtp_username'];
        $mail->Password = (string)$settings['smtp_password'];
        $mail->SMTPSecure = ((string)$settings['smtp_auth'] === 'ssl') ? PHPMailer::ENCRYPTION_SMTPS : PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port = (int)$settings['smtp_port'];
        if (($settings['smtp_suppress_cert_check'] ?? 'Off') === 'On') {
            $mail->SMTPOptions = [
                'ssl' => [
                    'verify_peer' => false,
                    'verify_peer_name' => false,
                    'allow_self_signed' => true,
                ],
            ];
        }
        $from = (string)$settings['default_envelope_sender'];
        $mail->setFrom($from, (string)$settings['from_name']);
        if (($settings['allow_envelope_sender'] ?? 'Off') === 'On') {
            $mail->Sender = $from;
        }
        $mail->addAddress((string)$mailRow['recipient_email']);
        $mail->isHTML(true);
        $mail->CharSet = 'UTF-8';
        $mail->Subject = (string)$mailRow['subject_line'];
        $mail->Body = (string)$mailRow['html_body'];
        $mail->AltBody = (string)$mailRow['text_body'];
        $mail->send();
        qr_record_mail_send_log([
            'source' => 'post_submit_queue',
            'status' => 'sent',
            'recipient_email' => (string)($mailRow['recipient_email'] ?? ''),
            'recipient_name' => (string)($mailRow['recipient_name'] ?? ''),
            'subject_line' => (string)($mailRow['subject_line'] ?? ''),
            'submission_no' => (string)($mailRow['submission_no'] ?? ''),
            'counselor_code' => (string)($mailRow['counselor_code'] ?? ''),
            'channel_key' => (string)($mailRow['channel_key'] ?? ''),
            'html_body' => (string)($mailRow['html_body'] ?? ''),
            'text_body' => (string)($mailRow['text_body'] ?? ''),
        ]);
        return ['sent' => true, 'error' => ''];
    } catch (Exception $exception) {
        error_log('Queued mail send failed: ' . $mail->ErrorInfo);
        qr_record_mail_send_log([
            'source' => 'post_submit_queue',
            'status' => 'failed',
            'recipient_email' => (string)($mailRow['recipient_email'] ?? ''),
            'recipient_name' => (string)($mailRow['recipient_name'] ?? ''),
            'subject_line' => (string)($mailRow['subject_line'] ?? ''),
            'submission_no' => (string)($mailRow['submission_no'] ?? ''),
            'counselor_code' => (string)($mailRow['counselor_code'] ?? ''),
            'channel_key' => (string)($mailRow['channel_key'] ?? ''),
            'html_body' => (string)($mailRow['html_body'] ?? ''),
            'text_body' => (string)($mailRow['text_body'] ?? ''),
            'error_message' => $mail->ErrorInfo,
        ]);
        return ['sent' => false, 'error' => $mail->ErrorInfo];
    }
}

function qr_process_mail_queue(int $limit = 10): array
{
    $processed = 0;
    $sent = 0;
    $failed = 0;

    $db = qr_db();
    $sql = 'SELECT id, recipient_email, subject_line, html_body, text_body, submission_no, counselor_code, attempts FROM mail_queue WHERE status IN (\'pending\', \'retry\') ORDER BY id ASC LIMIT ' . max(1, $limit);
    $result = $db->query($sql);
    $rows = [];
    while ($row = $result->fetch_assoc()) {
        $rows[] = $row;
    }
    $result->free();

    foreach ($rows as $row) {
        $processed++;
        $id = (int)$row['id'];
        $attempts = ((int)($row['attempts'] ?? 0)) + 1;

        $lockStmt = $db->prepare('UPDATE mail_queue SET status = ? WHERE id = ? AND status IN (\'pending\', \'retry\')');
        $processing = 'processing';
        $lockStmt->bind_param('si', $processing, $id);
        $lockStmt->execute();
        $affected = $lockStmt->affected_rows;
        $lockStmt->close();
        if ($affected !== 1) {
            continue;
        }

        $sendResult = qr_send_mail_queue_item($row);
        if ($sendResult['sent']) {
            $sent++;
            $done = 'sent';
            $error = '';
            $stmt = $db->prepare('UPDATE mail_queue SET status = ?, attempts = ?, last_error = ?, sent_at = NOW() WHERE id = ?');
            $stmt->bind_param('sisi', $done, $attempts, $error, $id);
            $stmt->execute();
            $stmt->close();
        } else {
            $failed++;
            $status = $attempts >= 5 ? 'failed' : 'retry';
            $error = substr((string)$sendResult['error'], 0, 1000);
            $stmt = $db->prepare('UPDATE mail_queue SET status = ?, attempts = ?, last_error = ? WHERE id = ?');
            $stmt->bind_param('sisi', $status, $attempts, $error, $id);
            $stmt->execute();
            $stmt->close();
        }
    }

    $db->close();

    return ['processed' => $processed, 'sent' => $sent, 'failed' => $failed];
}

function qr_ensure_mail_campaign_tables(mysqli $db): void
{
    $db->query("CREATE TABLE IF NOT EXISTS mail_templates (
      id BIGINT AUTO_INCREMENT,
      name VARCHAR(160) NOT NULL,
      subject VARCHAR(255) NOT NULL,
      html_body MEDIUMTEXT NOT NULL,
      text_body MEDIUMTEXT NULL,
      active TINYINT(1) NOT NULL DEFAULT 1,
      created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
      updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
      PRIMARY KEY (id),
      INDEX idx_mail_templates_active (active)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $db->query("CREATE TABLE IF NOT EXISTS mail_campaigns (
      id BIGINT AUTO_INCREMENT,
      name VARCHAR(180) NOT NULL,
      template_id BIGINT NOT NULL,
      filters_json JSON NULL,
      created_by VARCHAR(64) NULL,
      status VARCHAR(24) NOT NULL DEFAULT 'pending',
      total_count INT NOT NULL DEFAULT 0,
      pending_count INT NOT NULL DEFAULT 0,
      sent_count INT NOT NULL DEFAULT 0,
      failed_count INT NOT NULL DEFAULT 0,
      created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
      updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
      PRIMARY KEY (id),
      INDEX idx_mail_campaigns_status (status),
      INDEX idx_mail_campaigns_created_at (created_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $db->query("CREATE TABLE IF NOT EXISTS mail_campaign_recipients (
      id BIGINT AUTO_INCREMENT,
      campaign_id BIGINT NOT NULL,
      submission_no VARCHAR(32) NULL,
      channel_key VARCHAR(64) NULL,
      counselor_code VARCHAR(16) NULL,
      recipient_email VARCHAR(255) NOT NULL,
      recipient_name VARCHAR(160) NULL,
      subject_line VARCHAR(255) NOT NULL,
      html_body MEDIUMTEXT NOT NULL,
      text_body MEDIUMTEXT NULL,
      status VARCHAR(24) NOT NULL DEFAULT 'pending',
      attempts INT NOT NULL DEFAULT 0,
      last_error TEXT NULL,
      sent_at DATETIME NULL,
      created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
      PRIMARY KEY (id),
      INDEX idx_campaign_recipients_campaign (campaign_id),
      INDEX idx_campaign_recipients_status (status),
      INDEX idx_campaign_recipients_email (recipient_email)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    qr_ensure_mail_send_log_table($db);
}

function qr_ensure_mail_send_log_table(mysqli $db): void
{
    $db->query("CREATE TABLE IF NOT EXISTS mail_send_logs (
      id BIGINT AUTO_INCREMENT,
      source VARCHAR(32) NOT NULL,
      status VARCHAR(24) NOT NULL,
      recipient_email VARCHAR(255) NOT NULL,
      recipient_name VARCHAR(160) NULL,
      subject_line VARCHAR(255) NULL,
      submission_no VARCHAR(32) NULL,
      counselor_code VARCHAR(16) NULL,
      channel_key VARCHAR(64) NULL,
      campaign_id BIGINT NULL,
      campaign_recipient_id BIGINT NULL,
      html_body MEDIUMTEXT NULL,
      text_body MEDIUMTEXT NULL,
      error_message TEXT NULL,
      created_by VARCHAR(64) NULL,
      created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
      PRIMARY KEY (id),
      INDEX idx_mail_send_logs_created_at (created_at),
      INDEX idx_mail_send_logs_source (source),
      INDEX idx_mail_send_logs_status (status),
      INDEX idx_mail_send_logs_email (recipient_email),
      INDEX idx_mail_send_logs_submission (submission_no),
      INDEX idx_mail_send_logs_campaign (campaign_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    foreach ([
        'html_body' => 'ALTER TABLE mail_send_logs ADD COLUMN html_body MEDIUMTEXT NULL AFTER campaign_recipient_id',
        'text_body' => 'ALTER TABLE mail_send_logs ADD COLUMN text_body MEDIUMTEXT NULL AFTER html_body',
    ] as $column => $alterSql) {
        $columnResult = $db->query("SELECT COUNT(*) AS count_value FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'mail_send_logs' AND COLUMN_NAME = '" . $db->real_escape_string($column) . "'");
        $columnRow = $columnResult->fetch_assoc();
        $columnResult->free();
        if ((int)($columnRow['count_value'] ?? 0) === 0) {
            $db->query($alterSql);
        }
    }
}

function qr_mail_log_string(array $log, string $key, int $maxLength = 255): string
{
    $value = trim((string)($log[$key] ?? ''));
    if ($value === '') {
        return '';
    }

    if (function_exists('mb_substr')) {
        return mb_substr($value, 0, $maxLength, 'UTF-8');
    }

    return substr($value, 0, $maxLength);
}

function qr_record_mail_send_log(array $log): void
{
    $db = null;
    try {
        $db = qr_db();
        qr_ensure_mail_send_log_table($db);

        $source = qr_mail_log_string($log, 'source', 32);
        $status = qr_mail_log_string($log, 'status', 24);
        $recipientEmail = qr_mail_log_string($log, 'recipient_email', 255);
        if ($source === '' || $status === '' || $recipientEmail === '') {
            return;
        }

        $recipientName = qr_mail_log_string($log, 'recipient_name', 160);
        $subjectLine = qr_mail_log_string($log, 'subject_line', 255);
        $submissionNo = qr_mail_log_string($log, 'submission_no', 32);
        $counselorCode = qr_mail_log_string($log, 'counselor_code', 16);
        $channelKey = qr_mail_log_string($log, 'channel_key', 64);
        $campaignId = isset($log['campaign_id']) && (int)$log['campaign_id'] > 0 ? (int)$log['campaign_id'] : null;
        $campaignRecipientId = isset($log['campaign_recipient_id']) && (int)$log['campaign_recipient_id'] > 0 ? (int)$log['campaign_recipient_id'] : null;
        $htmlBody = (string)($log['html_body'] ?? '');
        $textBody = (string)($log['text_body'] ?? '');
        $errorMessage = qr_mail_log_string($log, 'error_message', 2000);
        $createdBy = qr_mail_log_string($log, 'created_by', 64);
        if ($createdBy === '' && session_status() === PHP_SESSION_ACTIVE) {
            $createdBy = isset($_SESSION['qr_display_name']) && is_string($_SESSION['qr_display_name']) ? trim($_SESSION['qr_display_name']) : '';
        }

        $stmt = $db->prepare('INSERT INTO mail_send_logs (source, status, recipient_email, recipient_name, subject_line, submission_no, counselor_code, channel_key, campaign_id, campaign_recipient_id, html_body, text_body, error_message, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
        $stmt->bind_param('ssssssssiissss', $source, $status, $recipientEmail, $recipientName, $subjectLine, $submissionNo, $counselorCode, $channelKey, $campaignId, $campaignRecipientId, $htmlBody, $textBody, $errorMessage, $createdBy);
        $stmt->execute();
        $stmt->close();
    } catch (Throwable $throwable) {
        error_log('Mail send log write failed: ' . $throwable->getMessage());
    } finally {
        if ($db instanceof mysqli) {
            $db->close();
        }
    }
}

function qr_fetch_mail_send_logs(mysqli $db, array $filters): array
{
    qr_ensure_mail_send_log_table($db);
    $page = qr_normalize_api_page($filters['page'] ?? 1);
    $pageSize = qr_normalize_api_page_size($filters['pageSize'] ?? 20, 20, 100);
    $offset = ($page - 1) * $pageSize;

    $where = ['1=1'];
    $types = '';
    $params = [];

    $allowedSources = ['post_submit_auto', 'template_test', 'campaign', 'post_submit_queue'];
    $source = trim((string)($filters['source'] ?? ''));
    if ($source !== '' && in_array($source, $allowedSources, true)) {
        $where[] = 'source = ?';
        $types .= 's';
        $params[] = $source;
    } else {
        $source = '';
    }

    $allowedStatuses = ['sent', 'failed', 'skipped'];
    $status = trim((string)($filters['status'] ?? ''));
    if ($status !== '' && in_array($status, $allowedStatuses, true)) {
        $where[] = 'status = ?';
        $types .= 's';
        $params[] = $status;
    } else {
        $status = '';
    }

    $dateFrom = trim((string)($filters['dateFrom'] ?? ''));
    if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateFrom) === 1) {
        $where[] = 'created_at >= ?';
        $types .= 's';
        $params[] = $dateFrom . ' 00:00:00';
    } else {
        $dateFrom = '';
    }

    $dateTo = trim((string)($filters['dateTo'] ?? ''));
    if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateTo) === 1) {
        $where[] = 'created_at < ?';
        $types .= 's';
        $params[] = (new DateTimeImmutable($dateTo . ' 00:00:00'))->modify('+1 day')->format('Y-m-d H:i:s');
    } else {
        $dateTo = '';
    }

    $search = trim((string)($filters['search'] ?? ''));
    if ($search !== '') {
        $where[] = '(recipient_email LIKE ? OR recipient_name LIKE ? OR subject_line LIKE ? OR submission_no LIKE ? OR counselor_code LIKE ? OR error_message LIKE ?)';
        $like = '%' . $search . '%';
        $types .= 'ssssss';
        array_push($params, $like, $like, $like, $like, $like, $like);
    }

    $whereSql = implode(' AND ', $where);
    $countStmt = $db->prepare('SELECT COUNT(*) AS total_count FROM mail_send_logs WHERE ' . $whereSql);
    if ($types !== '') {
        $countStmt->bind_param($types, ...$params);
    }
    $countStmt->execute();
    $countResult = $countStmt->get_result();
    $total = (int)($countResult->fetch_assoc()['total_count'] ?? 0);
    $countResult->free();
    $countStmt->close();

    $sql = 'SELECT id, source, status, recipient_email, recipient_name, subject_line, submission_no, counselor_code, channel_key, campaign_id, campaign_recipient_id, html_body, text_body, error_message, created_by, created_at FROM mail_send_logs WHERE ' . $whereSql . ' ORDER BY created_at DESC, id DESC LIMIT ? OFFSET ?';
    $stmt = $db->prepare($sql);
    $listTypes = $types . 'ii';
    $listParams = array_merge($params, [$pageSize, $offset]);
    $stmt->bind_param($listTypes, ...$listParams);
    $stmt->execute();
    $result = $stmt->get_result();

    $rows = [];
    while ($row = $result->fetch_assoc()) {
        $rows[] = [
            'id' => (int)$row['id'],
            'source' => (string)$row['source'],
            'status' => (string)$row['status'],
            'recipientEmail' => (string)$row['recipient_email'],
            'recipientName' => (string)($row['recipient_name'] ?? ''),
            'subjectLine' => (string)($row['subject_line'] ?? ''),
            'submissionNo' => (string)($row['submission_no'] ?? ''),
            'counselorCode' => (string)($row['counselor_code'] ?? ''),
            'channelKey' => (string)($row['channel_key'] ?? ''),
            'campaignId' => isset($row['campaign_id']) ? (int)$row['campaign_id'] : null,
            'campaignRecipientId' => isset($row['campaign_recipient_id']) ? (int)$row['campaign_recipient_id'] : null,
            'htmlBody' => (string)($row['html_body'] ?? ''),
            'textBody' => (string)($row['text_body'] ?? ''),
            'errorMessage' => (string)($row['error_message'] ?? ''),
            'createdBy' => (string)($row['created_by'] ?? ''),
            'createdAt' => (string)$row['created_at'],
        ];
    }
    $result->free();
    $stmt->close();

    return [
        'rows' => $rows,
        'pagination' => [
            'page' => $page,
            'pageSize' => $pageSize,
            'total' => $total,
        ],
        'filters' => [
            'source' => $source,
            'status' => $status,
            'dateFrom' => $dateFrom,
            'dateTo' => $dateTo,
            'search' => $search,
        ],
        'options' => [
            'sources' => $allowedSources,
            'statuses' => $allowedStatuses,
        ],
    ];
}

function qr_mail_campaign_template_variables(): array
{
    return [
        'submission_no',
        'counselor_code',
        'channel_key',
        'channel_name',
        'submitted_at',
        'form_month',
        'parent_email',
        'student_name',
    ];
}

function qr_decode_submission_answers($answers): array
{
    if (is_string($answers)) {
        $decoded = json_decode($answers, true);
        return is_array($decoded) ? $decoded : [];
    }

    return is_array($answers) ? $answers : [];
}

function qr_submission_answer_map($answers): array
{
    $map = [];
    foreach (qr_decode_submission_answers($answers) as $answer) {
        if (!is_array($answer)) {
            continue;
        }
        $key = qr_normalize_form_question_key((string)($answer['key'] ?? ''), count($map) + 1);
        $rawValue = $answer['answer'] ?? '';
        $value = is_array($rawValue)
            ? implode('、', array_values(array_filter(array_map('strval', $rawValue), static fn($item): bool => trim($item) !== '')))
            : trim((string)$rawValue);
        if ($key !== '' && $value !== '') {
            $map[$key] = $value;
        }
    }

    return $map;
}

function qr_submission_parent_email($answers): string
{
    return qr_submission_email_from_answers(qr_decode_submission_answers($answers));
}

function qr_submission_student_name($answers): string
{
    $decoded = qr_decode_submission_answers($answers);
    $name = qr_submission_answer_value($decoded, ['学生姓名', '姓名', 'student name', 'student']);
    return trim($name);
}

function qr_mail_campaign_context_from_submission(array $row, array $channelSettings): array
{
    $answers = qr_decode_submission_answers($row['answers_json'] ?? []);
    $channelKey = (string)($row['channel_key'] ?? 'project');
    $variables = [
        'submission_no' => (string)($row['submission_no'] ?? ''),
        'counselor_code' => (string)($row['counselor_code'] ?? ''),
        'channel_key' => $channelKey,
        'channel_name' => qr_channel_name($channelSettings, $channelKey),
        'submitted_at' => (string)($row['submitted_at'] ?? ''),
        'form_month' => (string)($row['form_month'] ?? ''),
        'parent_email' => qr_submission_parent_email($answers),
        'student_name' => qr_submission_student_name($answers),
    ];

    foreach (qr_submission_answer_map($answers) as $key => $value) {
        $variables[$key] = $value;
    }

    return $variables;
}

function qr_sanitize_mail_campaign_html(string $html): string
{
    $html = preg_replace('/<\s*script\b[^>]*>.*?<\s*\/\s*script\s*>/is', '', $html) ?? '';
    $html = preg_replace('/\s+on[a-z]+\s*=\s*("[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $html) ?? $html;
    $html = preg_replace('/javascript\s*:/i', '', $html) ?? $html;
    return $html;
}

function qr_render_mail_campaign_text(string $template, array $variables, bool $html): string
{
    return preg_replace_callback('/\{\{\s*([a-zA-Z0-9_]+)\s*\}\}/', static function (array $matches) use ($variables, $html): string {
        $key = (string)$matches[1];
        $value = isset($variables[$key]) ? (string)$variables[$key] : '';
        return $html ? qr_h($value) : $value;
    }, $template) ?? '';
}

function qr_render_mail_template(array $template, array $variables): array
{
    $subjectTemplate = (string)($template['subject'] ?? '');
    $htmlTemplate = (string)($template['html_body'] ?? '');
    $textTemplate = (string)($template['text_body'] ?? '');
    $html = qr_sanitize_mail_campaign_html(qr_render_mail_campaign_text($htmlTemplate, $variables, true));
    $text = trim(qr_render_mail_campaign_text($textTemplate, $variables, false));
    if ($text === '') {
        $text = trim(strip_tags(str_replace(['<br>', '<br/>', '<br />'], "\n", $html)));
    }

    return [
        'subject' => trim(qr_render_mail_campaign_text($subjectTemplate, $variables, false)),
        'html' => $html,
        'text' => $text,
    ];
}

function qr_fetch_mail_recipients(mysqli $db, array $filters): array
{
    qr_ensure_submission_form_month_column($db);
    $channelSettings = qr_load_channel_settings();
    $monthExpr = qr_submission_form_month_expr();
    $channelExpr = qr_submission_channel_expr();
    $where = ['1=1'];
    $types = '';
    $params = [];

    $rawChannel = trim((string)($filters['channel'] ?? ''));
    if ($rawChannel !== '') {
        $channel = qr_normalize_channel_key($rawChannel);
        $where[] = '(' . $channelExpr . ') = ?';
        $types .= 's';
        $params[] = $channel;
    }
    $month = trim((string)($filters['month'] ?? ''));
    if (preg_match('/^\d{4}-\d{2}$/', $month) === 1) {
        $where[] = '(' . $monthExpr . ') = ?';
        $types .= 's';
        $params[] = $month;
    }
    $counselor = qr_counselor_code((string)($filters['counselor'] ?? ''));
    if ($counselor !== '' && preg_match('/^[A-Z0-9]{1,16}$/', $counselor) === 1) {
        $where[] = 'counselor_code = ?';
        $types .= 's';
        $params[] = $counselor;
    }
    $dateFrom = trim((string)($filters['dateFrom'] ?? ''));
    if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateFrom) === 1) {
        $where[] = 'submitted_at >= ?';
        $types .= 's';
        $params[] = $dateFrom . ' 00:00:00';
    }
    $dateTo = trim((string)($filters['dateTo'] ?? ''));
    if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateTo) === 1) {
        $where[] = 'submitted_at < ?';
        $types .= 's';
        $params[] = (new DateTimeImmutable($dateTo . ' 00:00:00'))->modify('+1 day')->format('Y-m-d H:i:s');
    }
    $search = trim((string)($filters['search'] ?? ''));
    if ($search !== '') {
        $where[] = '(submission_no LIKE ? OR counselor_code LIKE ? OR answer_summary LIKE ? OR answers_json LIKE ?)';
        $like = '%' . $search . '%';
        $types .= 'ssss';
        array_push($params, $like, $like, $like, $like);
    }

    $sql = 'SELECT submission_no, ' . $monthExpr . ' AS form_month, ' . $channelExpr . ' AS channel_key, counselor_code, answers_json, answer_summary, submitted_at FROM lead_submissions WHERE ' . implode(' AND ', $where) . ' ORDER BY submitted_at DESC LIMIT 1000';
    $stmt = $db->prepare($sql);
    if ($types !== '') {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $result = $stmt->get_result();

    $recipients = [];
    $missing = [];
    $seen = [];
    $duplicates = 0;
    $matching = 0;
    while ($row = $result->fetch_assoc()) {
        $matching++;
        $answers = qr_decode_submission_answers($row['answers_json'] ?? []);
        $email = qr_submission_parent_email($answers);
        $context = qr_mail_campaign_context_from_submission($row, $channelSettings);
        $summary = trim((string)($row['answer_summary'] ?? ''));
        if ($summary === '') {
            $summary = qr_submission_answers_to_text($answers);
        }
        $base = [
            'submissionNo' => (string)($row['submission_no'] ?? ''),
            'formMonth' => (string)($row['form_month'] ?? ''),
            'channelKey' => (string)($row['channel_key'] ?? 'project'),
            'channelName' => qr_channel_name($channelSettings, (string)($row['channel_key'] ?? 'project')),
            'counselorCode' => (string)($row['counselor_code'] ?? ''),
            'recipientEmail' => $email,
            'recipientName' => qr_submission_student_name($answers),
            'submittedAt' => (string)($row['submitted_at'] ?? ''),
            'answerSummary' => $summary,
            'variables' => $context,
        ];
        if ($email === '') {
            $missing[] = $base;
            continue;
        }
        $emailKey = strtolower($email);
        if (isset($seen[$emailKey])) {
            $duplicates++;
            continue;
        }
        $seen[$emailKey] = true;
        $recipients[] = $base;
    }
    $result->free();
    $stmt->close();

    return [
        'recipients' => $recipients,
        'missing' => $missing,
        'stats' => [
            'matchingSubmissions' => $matching,
            'validUniqueEmails' => count($recipients),
            'duplicateEmails' => $duplicates,
            'missingEmails' => count($missing),
        ],
    ];
}

function qr_mail_campaign_fetch_template(mysqli $db, int $templateId): ?array
{
    $stmt = $db->prepare('SELECT id, name, subject, html_body, text_body, active, created_at, updated_at FROM mail_templates WHERE id = ? LIMIT 1');
    $stmt->bind_param('i', $templateId);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    $result->free();
    $stmt->close();

    return $row ?: null;
}

function qr_create_mail_campaign(mysqli $db, int $templateId, string $name, array $filters, array $selectedSubmissionNos): array
{
    qr_ensure_mail_campaign_tables($db);
    $template = qr_mail_campaign_fetch_template($db, $templateId);
    if (!$template || (int)($template['active'] ?? 0) !== 1) {
        throw new RuntimeException('请选择一个启用的邮件模板。');
    }

    $selectedSubmissionNos = array_values(array_unique(array_filter(array_map(static function ($value): string {
        return trim((string)$value);
    }, $selectedSubmissionNos), static function (string $value): bool {
        return $value !== '';
    })));
    if ($selectedSubmissionNos === []) {
        throw new RuntimeException('请选择至少一个收件人。');
    }

    $recipientPreview = qr_fetch_mail_recipients($db, $filters);
    $selectedLookup = array_fill_keys($selectedSubmissionNos, true);
    $validRecipients = [];
    $seen = [];
    foreach ($recipientPreview['recipients'] as $recipient) {
        if (!is_array($recipient)) {
            continue;
        }
        $submissionNo = (string)($recipient['submissionNo'] ?? '');
        if ($submissionNo === '' || !isset($selectedLookup[$submissionNo])) {
            continue;
        }
        $email = trim((string)($recipient['recipientEmail'] ?? $recipient['recipient_email'] ?? ''));
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            continue;
        }
        $emailKey = strtolower($email);
        if (isset($seen[$emailKey])) {
            continue;
        }
        $seen[$emailKey] = true;
        $validRecipients[] = $recipient + ['recipientEmail' => $email];
    }
    if ($validRecipients === []) {
        throw new RuntimeException('没有可发送的有效收件人。');
    }

    $campaignName = trim($name) !== '' ? trim($name) : '邮件任务 ' . (new DateTimeImmutable('now'))->format('Y-m-d H:i');
    $storedFilters = $filters;
    $storedFilters['selectedSubmissionNos'] = $selectedSubmissionNos;
    $filtersJson = json_encode($storedFilters, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    $createdBy = qr_current_display_name();
    $status = 'pending';
    $total = count($validRecipients);

    $db->begin_transaction();
    try {
        $stmt = $db->prepare('INSERT INTO mail_campaigns (name, template_id, filters_json, created_by, status, total_count, pending_count, sent_count, failed_count) VALUES (?, ?, ?, ?, ?, ?, ?, 0, 0)');
        $stmt->bind_param('sisssii', $campaignName, $templateId, $filtersJson, $createdBy, $status, $total, $total);
        $stmt->execute();
        $campaignId = (int)$db->insert_id;
        $stmt->close();

        $insert = $db->prepare('INSERT INTO mail_campaign_recipients (campaign_id, submission_no, channel_key, counselor_code, recipient_email, recipient_name, subject_line, html_body, text_body, status, attempts) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 0)');
        foreach ($validRecipients as $recipient) {
            $variables = isset($recipient['variables']) && is_array($recipient['variables']) ? $recipient['variables'] : [];
            foreach ([
                'submission_no' => $recipient['submissionNo'] ?? '',
                'counselor_code' => $recipient['counselorCode'] ?? '',
                'channel_key' => $recipient['channelKey'] ?? '',
                'channel_name' => $recipient['channelName'] ?? '',
                'form_month' => $recipient['formMonth'] ?? '',
                'parent_email' => $recipient['recipientEmail'] ?? '',
                'student_name' => $recipient['recipientName'] ?? '',
            ] as $key => $value) {
                if (!isset($variables[$key]) || (string)$variables[$key] === '') {
                    $variables[$key] = (string)$value;
                }
            }
            $rendered = qr_render_mail_template($template, $variables);
            $submissionNo = (string)($recipient['submissionNo'] ?? '');
            $channelKey = (string)($recipient['channelKey'] ?? '');
            $counselorCode = (string)($recipient['counselorCode'] ?? '');
            $email = (string)$recipient['recipientEmail'];
            $recipientName = (string)($recipient['recipientName'] ?? '');
            $subject = $rendered['subject'] !== '' ? $rendered['subject'] : (string)$template['subject'];
            $html = $rendered['html'];
            $text = $rendered['text'];
            $rowStatus = 'pending';
            $insert->bind_param('isssssssss', $campaignId, $submissionNo, $channelKey, $counselorCode, $email, $recipientName, $subject, $html, $text, $rowStatus);
            $insert->execute();
        }
        $insert->close();
        $db->commit();
    } catch (Throwable $throwable) {
        $db->rollback();
        throw $throwable;
    }

    return ['id' => $campaignId, 'name' => $campaignName, 'totalCount' => $total, 'status' => $status];
}

function qr_send_campaign_mail_row(array $mailRow, string $source = 'campaign', ?int $campaignId = null, ?int $campaignRecipientId = null): array
{
    $settings = qr_load_post_submit_settings();
    $mail = new PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host = (string)$settings['smtp_server'];
        $mail->SMTPAuth = true;
        $mail->Username = (string)$settings['smtp_username'];
        $mail->Password = (string)$settings['smtp_password'];
        $mail->SMTPSecure = ((string)$settings['smtp_auth'] === 'ssl') ? PHPMailer::ENCRYPTION_SMTPS : PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port = (int)$settings['smtp_port'];
        if (($settings['smtp_suppress_cert_check'] ?? 'Off') === 'On') {
            $mail->SMTPOptions = [
                'ssl' => [
                    'verify_peer' => false,
                    'verify_peer_name' => false,
                    'allow_self_signed' => true,
                ],
            ];
        }
        $from = (string)$settings['default_envelope_sender'];
        $mail->setFrom($from, (string)$settings['from_name']);
        if (($settings['allow_envelope_sender'] ?? 'Off') === 'On') {
            $mail->Sender = $from;
        }
        $mail->addAddress((string)$mailRow['recipient_email'], (string)($mailRow['recipient_name'] ?? ''));
        $mail->isHTML(true);
        $mail->CharSet = 'UTF-8';
        $mail->Subject = (string)$mailRow['subject_line'];
        $mail->Body = (string)$mailRow['html_body'];
        $mail->AltBody = (string)($mailRow['text_body'] ?? '');
        $mail->send();
        qr_record_mail_send_log([
            'source' => $source,
            'status' => 'sent',
            'recipient_email' => (string)($mailRow['recipient_email'] ?? ''),
            'recipient_name' => (string)($mailRow['recipient_name'] ?? ''),
            'subject_line' => (string)($mailRow['subject_line'] ?? ''),
            'submission_no' => (string)($mailRow['submission_no'] ?? ''),
            'counselor_code' => (string)($mailRow['counselor_code'] ?? ''),
            'channel_key' => (string)($mailRow['channel_key'] ?? ''),
            'campaign_id' => $campaignId ?? (isset($mailRow['campaign_id']) ? (int)$mailRow['campaign_id'] : null),
            'campaign_recipient_id' => $campaignRecipientId ?? (isset($mailRow['id']) ? (int)$mailRow['id'] : null),
            'html_body' => (string)($mailRow['html_body'] ?? ''),
            'text_body' => (string)($mailRow['text_body'] ?? ''),
        ]);
        return ['sent' => true, 'error' => ''];
    } catch (Exception $exception) {
        error_log('Campaign mail send failed: ' . $mail->ErrorInfo);
        qr_record_mail_send_log([
            'source' => $source,
            'status' => 'failed',
            'recipient_email' => (string)($mailRow['recipient_email'] ?? ''),
            'recipient_name' => (string)($mailRow['recipient_name'] ?? ''),
            'subject_line' => (string)($mailRow['subject_line'] ?? ''),
            'submission_no' => (string)($mailRow['submission_no'] ?? ''),
            'counselor_code' => (string)($mailRow['counselor_code'] ?? ''),
            'channel_key' => (string)($mailRow['channel_key'] ?? ''),
            'campaign_id' => $campaignId ?? (isset($mailRow['campaign_id']) ? (int)$mailRow['campaign_id'] : null),
            'campaign_recipient_id' => $campaignRecipientId ?? (isset($mailRow['id']) ? (int)$mailRow['id'] : null),
            'html_body' => (string)($mailRow['html_body'] ?? ''),
            'text_body' => (string)($mailRow['text_body'] ?? ''),
            'error_message' => $mail->ErrorInfo,
        ]);
        return ['sent' => false, 'error' => $mail->ErrorInfo];
    }
}

function qr_send_mail_campaign_test(string $toEmail, array $template, array $variables): array
{
    if (!filter_var($toEmail, FILTER_VALIDATE_EMAIL)) {
        qr_record_mail_send_log([
            'source' => 'template_test',
            'status' => 'failed',
            'recipient_email' => $toEmail,
            'recipient_name' => '',
            'subject_line' => (string)($template['subject'] ?? ''),
            'error_message' => '测试邮箱格式不正确。',
        ]);
        return ['sent' => false, 'error' => '测试邮箱格式不正确。'];
    }
    $rendered = qr_render_mail_template($template, $variables);
    return qr_send_campaign_mail_row([
        'recipient_email' => $toEmail,
        'recipient_name' => '',
        'subject_line' => $rendered['subject'],
        'html_body' => $rendered['html'],
        'text_body' => $rendered['text'],
    ], 'template_test');
}

function qr_update_mail_campaign_counts(mysqli $db, int $campaignId): void
{
    $stmt = $db->prepare("SELECT
        COUNT(*) AS total_count,
        SUM(CASE WHEN status IN ('pending', 'retry', 'processing') THEN 1 ELSE 0 END) AS pending_count,
        SUM(CASE WHEN status = 'sent' THEN 1 ELSE 0 END) AS sent_count,
        SUM(CASE WHEN status = 'failed' THEN 1 ELSE 0 END) AS failed_count
      FROM mail_campaign_recipients WHERE campaign_id = ?");
    $stmt->bind_param('i', $campaignId);
    $stmt->execute();
    $result = $stmt->get_result();
    $counts = $result->fetch_assoc() ?: [];
    $result->free();
    $stmt->close();

    $total = (int)($counts['total_count'] ?? 0);
    $pending = (int)($counts['pending_count'] ?? 0);
    $sent = (int)($counts['sent_count'] ?? 0);
    $failed = (int)($counts['failed_count'] ?? 0);
    $status = $pending > 0 ? 'pending' : ($failed > 0 ? 'failed' : 'sent');
    $stmt = $db->prepare('UPDATE mail_campaigns SET total_count = ?, pending_count = ?, sent_count = ?, failed_count = ?, status = ? WHERE id = ?');
    $stmt->bind_param('iiiisi', $total, $pending, $sent, $failed, $status, $campaignId);
    $stmt->execute();
    $stmt->close();
}

function qr_process_mail_campaign(mysqli $db, int $campaignId, int $limit = 20): array
{
    qr_ensure_mail_campaign_tables($db);
    $limit = min(50, max(1, $limit));
    $processed = 0;
    $sent = 0;
    $failed = 0;

    $sql = 'SELECT id, campaign_id, submission_no, channel_key, counselor_code, recipient_email, recipient_name, subject_line, html_body, text_body, attempts FROM mail_campaign_recipients WHERE campaign_id = ? AND status IN (\'pending\', \'retry\') ORDER BY id ASC LIMIT ' . $limit;
    $stmt = $db->prepare($sql);
    $stmt->bind_param('i', $campaignId);
    $stmt->execute();
    $result = $stmt->get_result();
    $rows = [];
    while ($row = $result->fetch_assoc()) {
        $rows[] = $row;
    }
    $result->free();
    $stmt->close();

    foreach ($rows as $row) {
        $id = (int)$row['id'];
        $processing = 'processing';
        $lockStmt = $db->prepare('UPDATE mail_campaign_recipients SET status = ? WHERE id = ? AND status IN (\'pending\', \'retry\')');
        $lockStmt->bind_param('si', $processing, $id);
        $lockStmt->execute();
        $affected = $lockStmt->affected_rows;
        $lockStmt->close();
        if ($affected !== 1) {
            continue;
        }

        $processed++;
        $attempts = ((int)($row['attempts'] ?? 0)) + 1;
        $sendResult = qr_send_campaign_mail_row($row, 'campaign', $campaignId, $id);
        if ($sendResult['sent']) {
            $sent++;
            $done = 'sent';
            $error = '';
            $update = $db->prepare('UPDATE mail_campaign_recipients SET status = ?, attempts = ?, last_error = ?, sent_at = NOW() WHERE id = ?');
            $update->bind_param('sisi', $done, $attempts, $error, $id);
            $update->execute();
            $update->close();
        } else {
            $failed++;
            $status = $attempts >= 5 ? 'failed' : 'retry';
            $error = substr((string)$sendResult['error'], 0, 1000);
            $update = $db->prepare('UPDATE mail_campaign_recipients SET status = ?, attempts = ?, last_error = ? WHERE id = ?');
            $update->bind_param('sisi', $status, $attempts, $error, $id);
            $update->execute();
            $update->close();
        }
    }

    qr_update_mail_campaign_counts($db, $campaignId);
    return ['processed' => $processed, 'sent' => $sent, 'failed' => $failed];
}

function qr_main_site_url(): string
{
    return 'https://mpa.hopeembark.org/';
}

function qr_current_role(): string
{
    qr_start_session();
    return isset($_SESSION['qr_role']) && is_string($_SESSION['qr_role']) ? $_SESSION['qr_role'] : '';
}

function qr_is_admin(): bool
{
    return qr_current_role() === 'admin';
}

function qr_is_counselor(): bool
{
    return qr_current_role() === 'counselor';
}

function qr_current_display_name(): string
{
    qr_start_session();
    return isset($_SESSION['qr_display_name']) && is_string($_SESSION['qr_display_name']) ? $_SESSION['qr_display_name'] : '';
}

function qr_current_counselor_code(): string
{
    qr_start_session();
    return isset($_SESSION['qr_counselor_code']) && is_string($_SESSION['qr_counselor_code']) ? $_SESSION['qr_counselor_code'] : '';
}

function qr_user_must_change_password(): bool
{
    qr_start_session();
    return !empty($_SESSION['qr_must_change_password']);
}

function qr_clear_auth(): void
{
    qr_start_session();
    unset($_SESSION['qr_role'], $_SESSION['qr_display_name'], $_SESSION['qr_counselor_code'], $_SESSION['qr_must_change_password']);
}

function qr_login_admin(): void
{
    qr_start_session();
    session_regenerate_id(true);
    qr_clear_auth();
    $_SESSION['qr_role'] = 'admin';
    $_SESSION['qr_display_name'] = ADMIN_USER;
    $_SESSION['qr_must_change_password'] = false;
}

function qr_login_counselor(array $row): void
{
    qr_start_session();
    session_regenerate_id(true);
    qr_clear_auth();
    $_SESSION['qr_role'] = 'counselor';
    $_SESSION['qr_display_name'] = (string)($row['name'] ?? $row['code'] ?? '');
    $_SESSION['qr_counselor_code'] = (string)($row['code'] ?? '');
    $_SESSION['qr_must_change_password'] = (int)($row['must_change_password'] ?? 0) === 1;
}

function qr_redirect_after_login(): void
{
    if (qr_user_must_change_password()) {
        qr_redirect(qr_change_password_path());
    }

    if (qr_is_admin()) {
        qr_redirect(qr_admin_react_path() . '#report');
    }

    qr_redirect(qr_dashboard_path());
}

function qr_require_login(): void
{
    if (!qr_is_admin() && !qr_is_counselor()) {
        qr_redirect(qr_login_path());
    }

    $path = parse_url((string)($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_PATH);
    $allowedWhileChangingPassword = [
        qr_change_password_path(),
        qr_base_path('api/account/context.php'),
        qr_base_path('api/admin/change-password.php'),
    ];
    if (qr_user_must_change_password() && !in_array($path, $allowedWhileChangingPassword, true)) {
        qr_redirect(qr_change_password_path());
    }
}

function qr_require_admin(): void
{
    qr_require_login();
    if (!qr_is_admin()) {
        qr_redirect(qr_dashboard_path());
    }
}

function qr_require_counselor(): void
{
    qr_require_login();
    if (!qr_is_counselor()) {
        qr_redirect(qr_admin_react_path() . '#report');
    }
}

function qr_csrf_token(): string
{
    qr_start_session();
    if (empty($_SESSION['qr_csrf']) || !is_string($_SESSION['qr_csrf'])) {
        $_SESSION['qr_csrf'] = bin2hex(random_bytes(16));
    }

    return $_SESSION['qr_csrf'];
}

function qr_verify_csrf(?string $token): bool
{
    qr_start_session();
    return is_string($token)
        && isset($_SESSION['qr_csrf'])
        && is_string($_SESSION['qr_csrf'])
        && hash_equals($_SESSION['qr_csrf'], $token);
}

function qr_set_flash(string $type, string $message): void
{
    qr_start_session();
    $_SESSION['qr_flash'][$type] = $message;
}

function qr_get_flash(string $type): string
{
    qr_start_session();
    if (!isset($_SESSION['qr_flash'][$type]) || !is_string($_SESSION['qr_flash'][$type])) {
        return '';
    }

    $message = $_SESSION['qr_flash'][$type];
    unset($_SESSION['qr_flash'][$type]);
    return $message;
}

function qr_redirect(string $location): void
{
    header('Location: ' . $location, true, 302);
    exit;
}

function qr_counselor_code(string $value): string
{
    return strtoupper(trim($value));
}

function qr_default_password_hash(): string
{
    return password_hash('123456', PASSWORD_DEFAULT);
}

function qr_update_admin_password(string $newPassword): bool
{
    $configPath = __DIR__ . '/config.php';
    $contents = @file_get_contents($configPath);
    if (!is_string($contents)) {
        return false;
    }

    $pattern = "/define\\('ADMIN_PASS',\\s*'((?:\\\\'|[^'])*)'\\);/";
    if (!preg_match($pattern, $contents, $matches, PREG_OFFSET_CAPTURE)) {
        return false;
    }

    $replacement = "define('ADMIN_PASS', " . var_export($newPassword, true) . ");";
    $matchValue = $matches[0][0];
    $offset = (int)$matches[0][1];
    $updated = substr($contents, 0, $offset) . $replacement . substr($contents, $offset + strlen($matchValue));

    return @file_put_contents($configPath, $updated, LOCK_EX) !== false;
}

function qr_device_fingerprint(): string
{
    $ip = (string)($_SERVER['REMOTE_ADDR'] ?? '');
    $ua = (string)($_SERVER['HTTP_USER_AGENT'] ?? '');
    $cookieName = 'qr_fid';

    if (isset($_COOKIE[$cookieName]) && is_string($_COOKIE[$cookieName]) && preg_match('/^[a-f0-9]{32}$/', $_COOKIE[$cookieName])) {
        return $_COOKIE[$cookieName];
    }

    try {
        $token = bin2hex(random_bytes(16));
    } catch (Throwable $e) {
        $token = '';
    }

    if ($token !== '') {
        $ok = setcookie($cookieName, $token, [
            'expires' => time() + (10 * 365 * 24 * 60 * 60),
            'path' => '/',
            'secure' => qr_is_https(),
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        if ($ok) {
            $_COOKIE[$cookieName] = $token;
            return $token;
        }
    }

    return hash('sha256', $ip . '|' . $ua);
}

function qr_capture_scan(string $code): void
{
    $ip = (string)($_SERVER['REMOTE_ADDR'] ?? '');
    $ua = (string)($_SERVER['HTTP_USER_AGENT'] ?? '');
    $fid = qr_device_fingerprint();
    $mysqli = qr_db();

    $stmt = $mysqli->prepare('INSERT INTO scans_raw (counselor_code, device_fingerprint, ip, user_agent) VALUES (?, ?, ?, ?)');
    $stmt->bind_param('ssss', $code, $fid, $ip, $ua);
    $stmt->execute();
    $stmt->close();

    $stmt = $mysqli->prepare('INSERT IGNORE INTO unique_counts (counselor_code, device_fingerprint) VALUES (?, ?)');
    $stmt->bind_param('ss', $code, $fid);
    $stmt->execute();
    $stmt->close();
    $mysqli->close();
}

function qr_fetch_counselor(mysqli $db, string $code): ?array
{
    $stmt = $db->prepare('SELECT code, name, remarks, active FROM counselors WHERE code = ? LIMIT 1');
    $stmt->bind_param('s', $code);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    $result->free();
    $stmt->close();

    return $row ?: null;
}

function qr_next_submission_no(mysqli $db, string $code): string
{
    $like = $code . '-%';
    $stmt = $db->prepare('SELECT submission_no FROM lead_submissions WHERE counselor_code = ? AND submission_no LIKE ? ORDER BY id DESC LIMIT 1');
    $stmt->bind_param('ss', $code, $like);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    $result->free();
    $stmt->close();

    $next = 1;
    if ($row && isset($row['submission_no']) && is_string($row['submission_no']) && preg_match('/^[A-Z0-9]+-(\d+)$/', $row['submission_no'], $matches) === 1) {
        $next = ((int)$matches[1]) + 1;
    }

    return sprintf('%s-%04d', $code, $next);
}
