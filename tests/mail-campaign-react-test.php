<?php
declare(strict_types=1);

$root = getenv('QR_REDIRECT_ROOT') ?: dirname(__DIR__);

function fail_mail_campaign_react(string $message): void
{
    fwrite(STDERR, $message . "\n");
    exit(1);
}

function assert_mail_campaign_react_file_exists(string $path, string $message): void
{
    if (!is_file($path)) {
        fail_mail_campaign_react($message . "\nMissing file: " . $path);
    }
}

function assert_mail_campaign_react_contains(string $needle, string $haystack, string $message): void
{
    if (strpos($haystack, $needle) === false) {
        fail_mail_campaign_react($message . "\nMissing: " . $needle);
    }
}

$apiPath = $root . '/admin-react/src/api.ts';
$appPath = $root . '/admin-react/src/App.tsx';
$pagePath = $root . '/admin-react/src/features/mailCampaigns/MailCampaignsPage.tsx';
$bootstrapPath = $root . '/bootstrap.php';

assert_mail_campaign_react_file_exists($pagePath, 'React mail campaign page should exist.');
$page = (string)file_get_contents($pagePath);
foreach ([
    '邮件',
    '自动回复',
    '自动回复邮件',
    '开启提交后自动发邮件',
    '邮件开头说明',
    '邮件补充内容',
    '邮件包含相关会议信息',
    '模板',
    '收件人',
    '群发任务',
    '发送日志',
    '新建模板',
    '复制',
    '发送测试邮件',
    '选择模板',
    '筛选收件人',
    '从报名表提取邮箱',
    '系统会从报名表答案中的家长电邮 / 邮箱 / email 字段自动提取',
    '重复邮箱自动去重',
    '创建群发任务',
    '处理下一批',
    '全部来源',
    '报名自动回复',
    '群发邮件',
    '测试邮件',
    '查看',
    '发送日志详情',
    '邮件正文',
    '纯文本正文',
    '这条历史日志没有保存邮件正文。',
    '内容工具',
    'HTML 源码',
    '预览效果',
    '字号',
    '文字颜色',
    '插入标题',
    '插入加粗文字',
    '链接文字',
    '插入链接',
    '插入按钮',
    '图片链接',
    '插入图片',
    '附件名称',
    '附件链接',
    '插入附件',
] as $label) {
    assert_mail_campaign_react_contains($label, $page, 'Mail campaign page should include UI label: ' . $label);
}
foreach (['Tabs', 'Table', 'Drawer', 'Modal', 'Form', 'Select', 'DatePicker', 'Input', 'Button', 'Tag', 'Statistic', 'Progress', 'Popconfirm'] as $component) {
    assert_mail_campaign_react_contains($component, $page, 'Mail campaign page should use AntD component: ' . $component);
}

assert_mail_campaign_react_file_exists($apiPath, 'React API helper should exist.');
$api = (string)file_get_contents($apiPath);
foreach ([
    'fetchMailTemplates',
    'saveMailTemplate',
    'deleteMailTemplate',
    'previewMailTemplate',
    'sendMailTemplateTest',
    'fetchMailRecipientOptions',
    'previewMailRecipients',
    'fetchMailCampaigns',
    'createMailCampaign',
    'fetchMailCampaignDetail',
    'processMailCampaign',
    'fetchMailSendLogs',
    'fetchPostSubmitSettings',
    'savePostSubmitSettings',
    'MailSendLog',
    'htmlBody',
    'textBody',
] as $needle) {
    assert_mail_campaign_react_contains($needle, $api, 'React API helper should include: ' . $needle);
}

foreach ([
    'selectedMailLog',
    'setSelectedMailLog',
    'dangerouslySetInnerHTML',
    'react-admin-mail-log-meta',
    'testSending',
    'setTestSending',
    'loading={testSending}',
    'disabled={testSending',
    'insertMailSnippet',
    'mailEditorTools',
    'linkUrl',
    'imageUrl',
    'attachmentUrl',
    'react-admin-mail-template-editor',
    'react-admin-mail-preview-grid',
] as $needle) {
    assert_mail_campaign_react_contains($needle, $page, 'Mail campaign page should support send log detail view: ' . $needle);
}

$app = (string)file_get_contents($appPath);
assert_mail_campaign_react_contains('MailCampaignsPage', $app, 'React app should render mail campaign page.');

$bootstrap = (string)file_get_contents($bootstrapPath);
assert_mail_campaign_react_contains('function qr_admin_mail_campaigns_path()', $bootstrap, 'Bootstrap should expose mail campaign admin path.');
assert_mail_campaign_react_contains("'label' => '邮件'", $bootstrap, 'Sidebar should rename mail campaign entry to mail.');

echo "mail campaign React tests passed\n";
