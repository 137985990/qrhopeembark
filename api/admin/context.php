<?php
declare(strict_types=1);

require __DIR__ . '/_bootstrap.php';

$features = [
    [
        'key' => 'submissions',
        'name' => '报名记录',
        'stage' => '已上线',
        'status' => '可用',
        'description' => '服务端分页、筛选、详情、逐条删除和导出。',
        'legacyPath' => qr_admin_react_path() . '#submissions',
    ],
    [
        'key' => 'report',
        'name' => '报表统计',
        'stage' => '已上线',
        'status' => '可用',
        'description' => '月度统计、趋势、顾问排名和转化率。',
        'legacyPath' => qr_admin_react_path() . '#report',
    ],
    [
        'key' => 'counselors',
        'name' => '顾问管理',
        'stage' => '已上线',
        'status' => '可用',
        'description' => '顾问账号、二维码链接、密码重置和通道分配。',
        'legacyPath' => qr_admin_react_path() . '#counselors',
    ],
    [
        'key' => 'channels',
        'name' => '通道管理',
        'stage' => '已上线',
        'status' => '可用',
        'description' => '通道列表、新建编辑、启用停用和默认通道。',
        'legacyPath' => qr_admin_react_path() . '#channels',
    ],
    [
        'key' => 'forms',
        'name' => '报名表设置',
        'stage' => '已上线',
        'status' => '可用',
        'description' => '简化 Google Form 风格的动态表单编辑器。',
        'legacyPath' => qr_admin_react_path() . '#forms',
    ],
    [
        'key' => 'postSubmit',
        'name' => '提交后内容',
        'stage' => '已上线',
        'status' => '可用',
        'description' => '成功页、素材、相关会议信息和预览。',
        'legacyPath' => qr_admin_react_path() . '#post-submit',
    ],
    [
        'key' => 'mailCampaigns',
        'name' => '邮件',
        'stage' => '已上线',
        'status' => '可用',
        'description' => '自动回复、模板、收件人筛选、测试邮件、队列发送和发送日志。',
        'legacyPath' => qr_admin_react_path() . '#mail-campaigns',
    ],
    [
        'key' => 'changePassword',
        'name' => '修改密码',
        'stage' => '已上线',
        'status' => '可用',
        'description' => '修改当前登录账号密码。',
        'legacyPath' => qr_admin_react_path() . '#change-password',
    ],
];

qr_api_json_response([
    'role' => qr_current_role(),
    'displayName' => qr_current_display_name(),
    'csrfToken' => qr_csrf_token(),
    'basePath' => qr_base_path(),
    'adminPath' => qr_admin_path(),
    'paths' => [
        'dashboard' => qr_admin_react_path() . '#report',
        'submissions' => qr_admin_react_path() . '#submissions',
        'report' => qr_admin_react_path() . '#report',
        'channels' => qr_admin_react_path() . '#channels',
        'formSettings' => qr_admin_react_path() . '#forms',
        'postSubmit' => qr_admin_react_path() . '#post-submit',
        'mailCampaigns' => qr_admin_react_path() . '#mail-campaigns',
        'changePassword' => qr_admin_react_path() . '#change-password',
    ],
    'features' => $features,
]);
