import { Button, Card, DatePicker, Drawer, Form, Input, Modal, Popconfirm, Progress, Select, Space, Statistic, Switch, Table, Tabs, Tag, Typography, message } from 'antd';
import type { ColumnsType } from 'antd/es/table';
import { BoldOutlined, CopyOutlined, DeleteOutlined, EyeOutlined, FileTextOutlined, FontColorsOutlined, LinkOutlined, MailOutlined, PictureOutlined, PlusOutlined, SaveOutlined, SendOutlined } from '@ant-design/icons';
import dayjs from 'dayjs';
import { useEffect, useMemo, useState } from 'react';
import {
  AdminContext,
  MailCampaign,
  MailCampaignRecipient,
  MailRecipient,
  MailRecipientFilters,
  MailRecipientStats,
  MailSendLog,
  MailSendLogFilters,
  MailSendLogsResponse,
  MailTemplate,
  createMailCampaign,
  deleteMailTemplate,
  fetchMailCampaignDetail,
  fetchMailCampaigns,
  fetchMailRecipientOptions,
  fetchMailSendLogs,
  fetchMailTemplates,
  fetchPostSubmitSettings,
  previewMailRecipients,
  previewMailTemplate,
  processMailCampaign,
  PostSubmitResponse,
  PostSubmitSettings,
  saveMailTemplate,
  savePostSubmitSettings,
  sendMailTemplateTest
} from '../../api';

const { Paragraph, Text, Title } = Typography;
const { RangePicker } = DatePicker;

type Props = {
  context: AdminContext;
};

const emptyTemplate: MailTemplate = {
  name: '',
  subject: '',
  htmlBody: '<p>您好，{{student_name}} 的报名信息已收到。</p>',
  textBody: '',
  active: true
};

const emptyStats: MailRecipientStats = {
  matchingSubmissions: 0,
  validUniqueEmails: 0,
  duplicateEmails: 0,
  missingEmails: 0
};

const mailEditorTools = {
  fontSizes: ['14px', '16px', '18px', '22px', '28px'],
  colors: [
    { label: '深色', value: '#1f2933' },
    { label: '蓝色', value: '#2563eb' },
    { label: '绿色', value: '#16a34a' },
    { label: '红色', value: '#dc2626' }
  ]
};

function escapeHtml(value: string): string {
  return value
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;')
    .replace(/'/g, '&#039;');
}

function safeUrl(value: string): string {
  const trimmed = value.trim();
  if (/^(https?:\/\/|mailto:|tel:)/i.test(trimmed)) {
    return trimmed;
  }
  return '';
}

function onOff(value: boolean): 'On' | 'Off' {
  return value ? 'On' : 'Off';
}

const autoReplyToggles: Array<{ key: keyof PostSubmitSettings; label: string }> = [
  { key: 'email_include_plan_pdf', label: '邮件包含 PDF 下载' },
  { key: 'email_include_paper_links', label: '邮件包含论文案例' },
  { key: 'email_include_website_link', label: '邮件包含官网入口' },
  { key: 'email_include_service_qr', label: '邮件包含专属客服二维码' },
  { key: 'email_include_group_qr', label: '邮件包含微信群二维码' },
  { key: 'email_include_meeting_info', label: '邮件包含相关会议信息' }
];

const mailLogSourceLabels: Record<string, string> = {
  post_submit_auto: '报名自动回复',
  template_test: '测试邮件',
  campaign: '群发邮件',
  post_submit_queue: '队列自动回复'
};

const mailLogStatusLabels: Record<string, string> = {
  sent: '已发送',
  failed: '失败',
  skipped: '跳过'
};

function statusColor(status: string): string {
  if (status === 'sent') {
    return 'green';
  }
  if (status === 'failed') {
    return 'red';
  }
  if (status === 'skipped') {
    return 'default';
  }
  if (status === 'retry') {
    return 'orange';
  }
  return 'blue';
}

export function MailCampaignsPage({ context }: Props) {
  const [templates, setTemplates] = useState<MailTemplate[]>([]);
  const [variables, setVariables] = useState<string[]>([]);
  const [templateDrawerOpen, setTemplateDrawerOpen] = useState(false);
  const [editingTemplate, setEditingTemplate] = useState<MailTemplate>(emptyTemplate);
  const [previewOpen, setPreviewOpen] = useState(false);
  const [renderedPreview, setRenderedPreview] = useState<{ subject: string; html: string; text: string } | null>(null);
  const [testEmail, setTestEmail] = useState('');
  const [testSending, setTestSending] = useState(false);
  const [fontSize, setFontSize] = useState('16px');
  const [textColor, setTextColor] = useState('#1f2933');
  const [linkText, setLinkText] = useState('');
  const [linkUrl, setLinkUrl] = useState('');
  const [imageUrl, setImageUrl] = useState('');
  const [imageAlt, setImageAlt] = useState('');
  const [attachmentName, setAttachmentName] = useState('');
  const [attachmentUrl, setAttachmentUrl] = useState('');
  const [recipientOptions, setRecipientOptions] = useState<{ channels: Array<{ key: string; name: string }>; counselors: Array<{ code: string; name: string; active: boolean }>; months: string[] }>({ channels: [], counselors: [], months: [] });
  const [filters, setFilters] = useState<MailRecipientFilters>({});
  const [recipients, setRecipients] = useState<MailRecipient[]>([]);
  const [missingRecipients, setMissingRecipients] = useState<MailRecipient[]>([]);
  const [stats, setStats] = useState<MailRecipientStats>(emptyStats);
  const [selectedRecipientKeys, setSelectedRecipientKeys] = useState<React.Key[]>([]);
  const [campaigns, setCampaigns] = useState<MailCampaign[]>([]);
  const [campaignDetailOpen, setCampaignDetailOpen] = useState(false);
  const [campaignDetail, setCampaignDetail] = useState<{ campaign: MailCampaign; recipients: MailCampaignRecipient[] } | null>(null);
  const [campaignModalOpen, setCampaignModalOpen] = useState(false);
  const [campaignName, setCampaignName] = useState('');
  const [selectedTemplateId, setSelectedTemplateId] = useState<number | undefined>();
  const [mailSendLogs, setMailSendLogs] = useState<MailSendLogsResponse | null>(null);
  const [logFilters, setLogFilters] = useState<MailSendLogFilters>({ page: 1, pageSize: 20 });
  const [logsLoading, setLogsLoading] = useState(false);
  const [selectedMailLog, setSelectedMailLog] = useState<MailSendLog | null>(null);
  const [autoReplyData, setAutoReplyData] = useState<PostSubmitResponse | null>(null);
  const [autoReplyChannel, setAutoReplyChannel] = useState('');
  const [autoReplySettings, setAutoReplySettings] = useState<PostSubmitSettings | null>(null);
  const [autoReplyLoading, setAutoReplyLoading] = useState(false);
  const [autoReplySaving, setAutoReplySaving] = useState(false);
  const [loading, setLoading] = useState(false);
  const [messageApi, contextHolder] = message.useMessage();

  const loadTemplates = () => {
    fetchMailTemplates()
      .then((payload) => {
        setTemplates(payload.templates);
        setVariables(payload.variables);
        if (!selectedTemplateId && payload.templates[0]?.id) {
          setSelectedTemplateId(payload.templates[0].id);
        }
      })
      .catch((error: Error) => messageApi.error(error.message));
  };

  const loadOptions = () => {
    fetchMailRecipientOptions()
      .then(setRecipientOptions)
      .catch((error: Error) => messageApi.error(error.message));
  };

  const loadCampaigns = () => {
    fetchMailCampaigns()
      .then(setCampaigns)
      .catch((error: Error) => messageApi.error(error.message));
  };

  const loadMailSendLogs = (nextFilters = logFilters) => {
    setLogsLoading(true);
    fetchMailSendLogs(nextFilters)
      .then((payload) => {
        setMailSendLogs(payload);
        setLogFilters({
          source: payload.filters.source,
          status: payload.filters.status,
          dateFrom: payload.filters.dateFrom,
          dateTo: payload.filters.dateTo,
          search: payload.filters.search,
          page: payload.pagination.page,
          pageSize: payload.pagination.pageSize
        });
      })
      .catch((error: Error) => messageApi.error(error.message))
      .finally(() => setLogsLoading(false));
  };

  const loadAutoReplySettings = (nextChannel?: string) => {
    setAutoReplyLoading(true);
    fetchPostSubmitSettings(nextChannel)
      .then((payload) => {
        setAutoReplyData(payload);
        setAutoReplyChannel(payload.selectedChannel);
        setAutoReplySettings(payload.settings);
      })
      .catch((error: Error) => messageApi.error(error.message))
      .finally(() => setAutoReplyLoading(false));
  };

  useEffect(() => {
    loadTemplates();
    loadOptions();
    loadCampaigns();
    loadMailSendLogs();
    loadAutoReplySettings();
  }, []);

  const selectedRecipients = useMemo(
    () => recipients.filter((recipient) => selectedRecipientKeys.includes(recipient.submissionNo)),
    [recipients, selectedRecipientKeys]
  );

  const templateColumns = useMemo<ColumnsType<MailTemplate>>(
    () => [
      { title: '模板名称', dataIndex: 'name', width: 180 },
      { title: '邮件标题', dataIndex: 'subject', ellipsis: true },
      { title: '状态', dataIndex: 'active', width: 90, render: (value: boolean) => <Tag color={value ? 'green' : 'default'}>{value ? '启用' : '停用'}</Tag> },
      {
        title: '操作',
        width: 270,
        render: (_, row) => (
          <Space wrap>
            <Button size="small" onClick={() => { setEditingTemplate(row); setTemplateDrawerOpen(true); }}>
              编辑
            </Button>
            <Button size="small" icon={<CopyOutlined />} onClick={() => { setEditingTemplate({ ...row, id: undefined, name: `${row.name} 副本` }); setTemplateDrawerOpen(true); }}>
              复制
            </Button>
            <Button size="small" icon={<EyeOutlined />} onClick={() => openPreview(row)}>
              预览
            </Button>
            <Popconfirm title="删除模板" description="确认删除这个邮件模板？" okText="删除" cancelText="取消" onConfirm={() => removeTemplate(row.id || 0)}>
              <Button size="small" danger icon={<DeleteOutlined />} />
            </Popconfirm>
          </Space>
        )
      }
    ],
    []
  );

  const recipientColumns = useMemo<ColumnsType<MailRecipient>>(
    () => [
      { title: '邮箱', dataIndex: 'recipientEmail', width: 230 },
      { title: '学生', dataIndex: 'recipientName', width: 130 },
      { title: '报名编号', dataIndex: 'submissionNo', width: 130, render: (value: string) => <Tag>{value}</Tag> },
      { title: '顾问', dataIndex: 'counselorCode', width: 90, render: (value: string) => <Tag color="blue">{value}</Tag> },
      { title: '通道', dataIndex: 'channelName', width: 150 },
      { title: '提交时间', dataIndex: 'submittedAt', width: 170 },
      { title: '报名内容', dataIndex: 'answerSummary', ellipsis: true }
    ],
    []
  );

  const campaignColumns = useMemo<ColumnsType<MailCampaign>>(
    () => [
      { title: '任务名称', dataIndex: 'name', width: 180 },
      { title: '模板', dataIndex: 'templateName', width: 160 },
      { title: '状态', dataIndex: 'status', width: 90, render: (value: string) => <Tag color={statusColor(value)}>{value}</Tag> },
      { title: '进度', width: 180, render: (_, row) => <Progress percent={row.totalCount > 0 ? Math.round((row.sentCount / row.totalCount) * 100) : 0} size="small" /> },
      { title: '发送/失败/待发', width: 150, render: (_, row) => `${row.sentCount}/${row.failedCount}/${row.pendingCount}` },
      { title: '创建时间', dataIndex: 'createdAt', width: 170 },
      {
        title: '操作',
        width: 210,
        render: (_, row) => (
          <Space wrap>
            <Button size="small" onClick={() => openCampaignDetail(row.id)}>
              详情
            </Button>
            <Button size="small" icon={<SendOutlined />} onClick={() => processCampaign(row.id)}>
              处理下一批
            </Button>
          </Space>
        )
      }
    ],
    []
  );

  const detailColumns = useMemo<ColumnsType<MailCampaignRecipient>>(
    () => [
      { title: '邮箱', dataIndex: 'recipientEmail', width: 230 },
      { title: '报名编号', dataIndex: 'submissionNo', width: 130 },
      { title: '顾问', dataIndex: 'counselorCode', width: 90 },
      { title: '状态', dataIndex: 'status', width: 90, render: (value: string) => <Tag color={statusColor(value)}>{value}</Tag> },
      { title: '尝试', dataIndex: 'attempts', width: 70 },
      { title: '错误', dataIndex: 'lastError', ellipsis: true }
    ],
    []
  );

  const logColumns = useMemo<ColumnsType<MailSendLog>>(
    () => [
      { title: '发送时间', dataIndex: 'createdAt', width: 170 },
      {
        title: '来源',
        dataIndex: 'source',
        width: 130,
        render: (value: string) => <Tag color="blue">{mailLogSourceLabels[value] || value}</Tag>
      },
      {
        title: '状态',
        dataIndex: 'status',
        width: 100,
        render: (value: string) => <Tag color={statusColor(value)}>{mailLogStatusLabels[value] || value}</Tag>
      },
      { title: '收件邮箱', dataIndex: 'recipientEmail', width: 230 },
      { title: '收件人', dataIndex: 'recipientName', width: 120 },
      { title: '邮件标题', dataIndex: 'subjectLine', width: 260, ellipsis: true },
      { title: '报名编号', dataIndex: 'submissionNo', width: 130, render: (value: string) => (value ? <Tag>{value}</Tag> : '-') },
      { title: '顾问', dataIndex: 'counselorCode', width: 90, render: (value: string) => (value ? <Tag color="blue">{value}</Tag> : '-') },
      { title: '通道', dataIndex: 'channelKey', width: 120, render: (value: string) => value || '-' },
      {
        title: '任务',
        width: 130,
        render: (_, row) => (row.campaignId ? `#${row.campaignId}${row.campaignRecipientId ? ` / ${row.campaignRecipientId}` : ''}` : '-')
      },
      { title: '操作人', dataIndex: 'createdBy', width: 120, render: (value: string) => value || '-' },
      { title: '错误信息', dataIndex: 'errorMessage', width: 280, ellipsis: true, render: (value: string) => value || '-' },
      {
        title: '操作',
        fixed: 'right',
        width: 90,
        render: (_, row) => (
          <Button size="small" icon={<EyeOutlined />} onClick={(event) => { event.stopPropagation(); setSelectedMailLog(row); }}>
            查看
          </Button>
        )
      }
    ],
    []
  );

  const saveTemplate = async () => {
    setLoading(true);
    try {
      await saveMailTemplate(editingTemplate, context.csrfToken);
      messageApi.success('邮件模板已保存。');
      setTemplateDrawerOpen(false);
      loadTemplates();
    } catch (error) {
      messageApi.error((error as Error).message);
    } finally {
      setLoading(false);
    }
  };

  const removeTemplate = async (id: number) => {
    if (id <= 0) {
      return;
    }
    try {
      await deleteMailTemplate(id, context.csrfToken);
      messageApi.success('邮件模板已删除。');
      loadTemplates();
    } catch (error) {
      messageApi.error((error as Error).message);
    }
  };

  const openPreview = async (template = editingTemplate) => {
    try {
      const rendered = await previewMailTemplate(template, context.csrfToken);
      setRenderedPreview(rendered);
      setPreviewOpen(true);
    } catch (error) {
      messageApi.error((error as Error).message);
    }
  };

  const insertMailSnippet = (snippet: string) => {
    setEditingTemplate((current) => ({
      ...current,
      htmlBody: `${current.htmlBody}${current.htmlBody.trim() === '' ? '' : '\n'}${snippet}`
    }));
  };

  const insertTitle = () => {
    insertMailSnippet(`<h2 style="font-size:${fontSize};color:${textColor};margin:0 0 12px;">这里填写标题</h2>`);
  };

  const insertBoldText = () => {
    insertMailSnippet(`<p style="font-size:${fontSize};color:${textColor};line-height:1.7;margin:0 0 12px;"><strong>这里填写重点文字</strong></p>`);
  };

  const insertLink = () => {
    const url = safeUrl(linkUrl);
    if (url === '') {
      messageApi.error('请输入有效链接，例如 https://example.com。');
      return;
    }
    const label = linkText.trim() || url;
    insertMailSnippet(`<p style="font-size:${fontSize};line-height:1.7;margin:0 0 12px;"><a href="${escapeHtml(url)}" target="_blank" rel="noopener">${escapeHtml(label)}</a></p>`);
  };

  const insertButton = () => {
    const url = safeUrl(linkUrl);
    if (url === '') {
      messageApi.error('请输入有效链接，例如 https://example.com。');
      return;
    }
    const label = linkText.trim() || '点击查看';
    insertMailSnippet(`<p style="margin:18px 0;"><a href="${escapeHtml(url)}" target="_blank" rel="noopener" style="display:inline-block;padding:10px 16px;border-radius:8px;background:#2563eb;color:#ffffff;text-decoration:none;font-weight:700;">${escapeHtml(label)}</a></p>`);
  };

  const insertImage = () => {
    const url = safeUrl(imageUrl);
    if (url === '') {
      messageApi.error('请输入有效图片链接，例如 https://example.com/image.jpg。');
      return;
    }
    insertMailSnippet(`<p style="margin:16px 0;"><img src="${escapeHtml(url)}" alt="${escapeHtml(imageAlt.trim() || '邮件图片')}" style="max-width:100%;height:auto;border-radius:8px;border:1px solid #d5dbe3;"></p>`);
  };

  const insertAttachment = () => {
    const url = safeUrl(attachmentUrl);
    if (url === '') {
      messageApi.error('请输入有效附件链接，例如 https://example.com/file.pdf。');
      return;
    }
    const label = attachmentName.trim() || '下载附件';
    insertMailSnippet(`<div style="margin:16px 0;padding:12px;border:1px solid #d5dbe3;border-radius:8px;background:#f8fafc;"><strong>附件：</strong><a href="${escapeHtml(url)}" target="_blank" rel="noopener">${escapeHtml(label)}</a></div>`);
  };

  const sendTest = async () => {
    if (testSending) {
      return;
    }
    setTestSending(true);
    try {
      await sendMailTemplateTest(editingTemplate, testEmail, context.csrfToken);
      messageApi.success('测试邮件已发送。');
      loadMailSendLogs({ ...logFilters, page: 1 });
    } catch (error) {
      messageApi.error((error as Error).message);
      loadMailSendLogs({ ...logFilters, page: 1 });
    } finally {
      setTestSending(false);
    }
  };

  const previewRecipients = async () => {
    setLoading(true);
    try {
      const result = await previewMailRecipients(filters, context.csrfToken);
      setRecipients(result.recipients);
      setMissingRecipients(result.missing);
      setStats(result.stats);
      setSelectedRecipientKeys(result.recipients.map((recipient) => recipient.submissionNo));
    } catch (error) {
      messageApi.error((error as Error).message);
    } finally {
      setLoading(false);
    }
  };

  const createCampaign = async () => {
    if (!selectedTemplateId) {
      messageApi.error('请选择模板。');
      return;
    }
    try {
      await createMailCampaign({
        name: campaignName,
        templateId: selectedTemplateId,
        filters,
        selectedSubmissionNos: selectedRecipients.map((recipient) => recipient.submissionNo)
      }, context.csrfToken);
      messageApi.success('群发任务已创建。');
      setCampaignModalOpen(false);
      loadCampaigns();
    } catch (error) {
      messageApi.error((error as Error).message);
    }
  };

  const openCampaignDetail = async (id: number) => {
    try {
      const detail = await fetchMailCampaignDetail(id);
      setCampaignDetail(detail);
      setCampaignDetailOpen(true);
    } catch (error) {
      messageApi.error((error as Error).message);
    }
  };

  const processCampaign = async (id: number) => {
    try {
      const result = await processMailCampaign(id, context.csrfToken);
      messageApi.success(`已处理 ${result.processed} 封，发送 ${result.sent} 封，失败 ${result.failed} 封。`);
      loadCampaigns();
      loadMailSendLogs({ ...logFilters, page: 1 });
      if (campaignDetail?.campaign.id === id) {
        openCampaignDetail(id);
      }
    } catch (error) {
      messageApi.error((error as Error).message);
    }
  };

  const updateAutoReplySettings = (patch: Partial<PostSubmitSettings>) => {
    setAutoReplySettings((current) => (current ? { ...current, ...patch } : current));
  };

  const saveAutoReplySettings = async () => {
    if (!autoReplySettings) {
      return;
    }
    setAutoReplySaving(true);
    try {
      const result = await savePostSubmitSettings(autoReplyChannel, autoReplySettings, context.csrfToken);
      setAutoReplySettings(result.settings);
      messageApi.success('自动回复邮件设置已保存。');
      loadMailSendLogs({ ...logFilters, page: 1 });
    } catch (error) {
      messageApi.error((error as Error).message);
    } finally {
      setAutoReplySaving(false);
    }
  };

  const autoReplyTab = (
    <Card
      title="自动回复邮件"
      loading={autoReplyLoading && !autoReplySettings}
      extra={
        <Button type="primary" icon={<SaveOutlined />} onClick={saveAutoReplySettings} loading={autoReplySaving} disabled={!autoReplySettings}>
          保存自动回复
        </Button>
      }
    >
      {autoReplySettings ? (
        <Space direction="vertical" size={14} className="react-admin-form-stack">
          <Form layout="vertical">
            <Form.Item label="选择通道">
              <Select
                value={autoReplyChannel}
                loading={autoReplyLoading}
                options={(autoReplyData?.channels ?? []).map((item) => ({ value: item.key, label: item.name }))}
                onChange={(value) => loadAutoReplySettings(value)}
              />
            </Form.Item>
          </Form>
          <Space>
            <Switch checked={autoReplySettings.email_enabled === 'On'} onChange={(checked) => updateAutoReplySettings({ email_enabled: onOff(checked) })} />
            <Text strong>开启提交后自动发邮件</Text>
          </Space>
          <Form layout="vertical">
            <Form.Item label="邮件标题">
              <Input value={autoReplySettings.email_subject} onChange={(event) => updateAutoReplySettings({ email_subject: event.target.value })} />
            </Form.Item>
            <Form.Item label="邮件开头说明">
              <Input.TextArea rows={4} value={autoReplySettings.email_intro} onChange={(event) => updateAutoReplySettings({ email_intro: event.target.value })} />
            </Form.Item>
            <Form.Item label="邮件补充内容">
              <Input.TextArea rows={5} value={autoReplySettings.email_custom_body} onChange={(event) => updateAutoReplySettings({ email_custom_body: event.target.value })} />
            </Form.Item>
          </Form>
          <div className="react-admin-toggle-grid">
            {autoReplyToggles.map((toggle) => (
              <Space key={toggle.key}>
                <Switch checked={autoReplySettings[toggle.key] === 'On'} onChange={(checked) => updateAutoReplySettings({ [toggle.key]: onOff(checked) } as Partial<PostSubmitSettings>)} />
                <Text>{toggle.label}</Text>
              </Space>
            ))}
          </div>
          <Paragraph type="secondary">这些设置按报名表通道独立保存。学生提交报名表后，系统会按当前通道自动发送这封邮件，并进入发送日志。</Paragraph>
        </Space>
      ) : null}
    </Card>
  );

  const templateTab = (
    <Card title="模板" extra={<Button type="primary" icon={<PlusOutlined />} onClick={() => { setEditingTemplate(emptyTemplate); setTemplateDrawerOpen(true); }}>新建模板</Button>}>
      <Table rowKey={(row) => String(row.id)} columns={templateColumns} dataSource={templates} pagination={{ pageSize: 8 }} scroll={{ x: 840 }} />
    </Card>
  );

  const recipientTab = (
    <Space direction="vertical" size={16} className="react-admin-form-stack">
      <Card title="筛选收件人">
        <Space direction="vertical" size={12} className="react-admin-form-stack">
          <Paragraph type="secondary">
            从报名表提取邮箱：系统会从报名表答案中的家长电邮 / 邮箱 / email 字段自动提取，缺少邮箱的报名记录会排除，重复邮箱自动去重。
          </Paragraph>
          <div className="react-admin-mail-filterbar">
            <Select allowClear placeholder="通道" value={filters.channel} options={recipientOptions.channels.map((item) => ({ value: item.key, label: item.name }))} onChange={(value) => setFilters((current) => ({ ...current, channel: value }))} />
            <Select allowClear placeholder="月份" value={filters.month} options={recipientOptions.months.map((month) => ({ value: month, label: month }))} onChange={(value) => setFilters((current) => ({ ...current, month: value }))} />
            <Select allowClear placeholder="顾问" value={filters.counselor} options={recipientOptions.counselors.map((item) => ({ value: item.code, label: `${item.code}${item.name ? ` - ${item.name}` : ''}` }))} onChange={(value) => setFilters((current) => ({ ...current, counselor: value }))} />
            <RangePicker onChange={(_, value) => setFilters((current) => ({ ...current, dateFrom: value[0], dateTo: value[1] }))} />
            <Input.Search placeholder="报名编号、邮箱、顾问、内容" value={filters.search} onChange={(event) => setFilters((current) => ({ ...current, search: event.target.value }))} onSearch={previewRecipients} />
            <Button type="primary" onClick={previewRecipients} loading={loading}>
              筛选收件人
            </Button>
          </div>
        </Space>
      </Card>

      <div className="react-admin-stat-grid">
        <Card><Statistic title="匹配报名" value={stats.matchingSubmissions} /></Card>
        <Card><Statistic title="有效邮箱" value={stats.validUniqueEmails} /></Card>
        <Card><Statistic title="重复邮箱" value={stats.duplicateEmails} /></Card>
        <Card><Statistic title="缺少邮箱" value={stats.missingEmails} /></Card>
      </div>

      <Card title="收件人" extra={<Button type="primary" icon={<MailOutlined />} disabled={selectedRecipients.length === 0} onClick={() => setCampaignModalOpen(true)}>创建群发任务</Button>}>
        <Table
          rowKey="submissionNo"
          rowSelection={{ selectedRowKeys: selectedRecipientKeys, onChange: setSelectedRecipientKeys }}
          columns={recipientColumns}
          dataSource={recipients}
          pagination={{ pageSize: 10, showSizeChanger: true }}
          scroll={{ x: 1050 }}
        />
        {missingRecipients.length > 0 ? <Paragraph type="secondary">缺少邮箱的报名记录已排除，共 {missingRecipients.length} 条。</Paragraph> : null}
      </Card>
    </Space>
  );

  const campaignTab = (
    <Card title="群发任务" extra={<Button onClick={loadCampaigns}>刷新</Button>}>
      <Table rowKey="id" columns={campaignColumns} dataSource={campaigns} pagination={{ pageSize: 10 }} scroll={{ x: 960 }} />
    </Card>
  );

  const logTab = (
    <Card title="发送日志" extra={<Button onClick={() => loadMailSendLogs(logFilters)} loading={logsLoading}>刷新</Button>}>
      <Space direction="vertical" size={12} className="react-admin-form-stack">
        <div className="react-admin-mail-filterbar">
          <Select
            placeholder="全部来源"
            value={logFilters.source || ''}
            options={[
              { value: '', label: '全部来源' },
              { value: 'post_submit_auto', label: '报名自动回复' },
              { value: 'template_test', label: '测试邮件' },
              { value: 'campaign', label: '群发邮件' },
              { value: 'post_submit_queue', label: '队列自动回复' }
            ]}
            onChange={(value) => setLogFilters((current) => ({ ...current, source: value, page: 1 }))}
          />
          <Select
            placeholder="全部状态"
            value={logFilters.status || ''}
            options={[
              { value: '', label: '全部状态' },
              { value: 'sent', label: '已发送' },
              { value: 'failed', label: '失败' },
              { value: 'skipped', label: '跳过' }
            ]}
            onChange={(value) => setLogFilters((current) => ({ ...current, status: value, page: 1 }))}
          />
          <RangePicker
            value={logFilters.dateFrom && logFilters.dateTo ? [dayjs(logFilters.dateFrom), dayjs(logFilters.dateTo)] : null}
            onChange={(_, value) => setLogFilters((current) => ({ ...current, dateFrom: value[0], dateTo: value[1], page: 1 }))}
          />
          <Input.Search
            placeholder="邮箱、标题、报名编号、顾问、错误"
            value={logFilters.search}
            onChange={(event) => setLogFilters((current) => ({ ...current, search: event.target.value, page: 1 }))}
            onSearch={() => loadMailSendLogs({ ...logFilters, page: 1 })}
          />
          <Button type="primary" onClick={() => loadMailSendLogs({ ...logFilters, page: 1 })} loading={logsLoading}>
            筛选日志
          </Button>
        </div>
        <Table
          rowKey="id"
          columns={logColumns}
          dataSource={mailSendLogs?.rows ?? []}
          loading={logsLoading}
          onRow={(row) => ({
            onClick: () => setSelectedMailLog(row),
            style: { cursor: 'pointer' }
          })}
          pagination={{
            current: mailSendLogs?.pagination.page ?? 1,
            pageSize: mailSendLogs?.pagination.pageSize ?? 20,
            total: mailSendLogs?.pagination.total ?? 0,
            showSizeChanger: true,
            showTotal: (total) => `共 ${total} 条`,
            onChange: (page, pageSize) => loadMailSendLogs({ ...logFilters, page, pageSize })
          }}
          scroll={{ x: 1820 }}
        />
      </Space>
    </Card>
  );

  return (
    <section className="react-admin-section">
      {contextHolder}
      <div className="react-admin-section-head">
        <div>
          <Title level={2}>邮件</Title>
          <Text type="secondary">管理报名自动回复、编辑信模板，筛选报名收件人，去重后创建队列任务，再按批次发送。</Text>
        </div>
      </div>

      <Tabs
        items={[
          { key: 'autoReply', label: '自动回复', children: autoReplyTab },
          { key: 'templates', label: '模板', children: templateTab },
          { key: 'recipients', label: '收件人', children: recipientTab },
          { key: 'campaigns', label: '群发任务', children: campaignTab },
          { key: 'logs', label: '发送日志', children: logTab }
        ]}
      />

      <Drawer title={editingTemplate.id ? '编辑模板' : '新建模板'} open={templateDrawerOpen} onClose={() => setTemplateDrawerOpen(false)} width={860}>
        <Space direction="vertical" size={14} className="react-admin-form-stack">
          <Form layout="vertical">
            <Form.Item label="模板名称"><Input value={editingTemplate.name} onChange={(event) => setEditingTemplate((current) => ({ ...current, name: event.target.value }))} /></Form.Item>
            <Form.Item label="邮件标题"><Input value={editingTemplate.subject} onChange={(event) => setEditingTemplate((current) => ({ ...current, subject: event.target.value }))} /></Form.Item>
            <Form.Item label="邮件正文">
              <div className="react-admin-mail-template-editor">
                <Card size="small" title="内容工具">
                  <Space direction="vertical" size={12} className="react-admin-form-stack">
                    <div className="react-admin-mail-tool-grid">
                      <Form.Item label="字号">
                        <Select value={fontSize} options={mailEditorTools.fontSizes.map((size) => ({ value: size, label: size }))} onChange={setFontSize} />
                      </Form.Item>
                      <Form.Item label="文字颜色">
                        <Select
                          value={textColor}
                          options={mailEditorTools.colors.map((color) => ({ value: color.value, label: color.label }))}
                          onChange={setTextColor}
                        />
                      </Form.Item>
                    </div>
                    <Space wrap>
                      <Button icon={<FontColorsOutlined />} onClick={insertTitle}>插入标题</Button>
                      <Button icon={<BoldOutlined />} onClick={insertBoldText}>插入加粗文字</Button>
                    </Space>
                    <div className="react-admin-mail-tool-grid">
                      <Form.Item label="链接文字">
                        <Input value={linkText} onChange={(event) => setLinkText(event.target.value)} placeholder="例如：查看活动详情" />
                      </Form.Item>
                      <Form.Item label="链接地址">
                        <Input value={linkUrl} onChange={(event) => setLinkUrl(event.target.value)} placeholder="https://..." />
                      </Form.Item>
                    </div>
                    <Space wrap>
                      <Button icon={<LinkOutlined />} onClick={insertLink}>插入链接</Button>
                      <Button icon={<LinkOutlined />} onClick={insertButton}>插入按钮</Button>
                    </Space>
                    <div className="react-admin-mail-tool-grid">
                      <Form.Item label="图片链接">
                        <Input value={imageUrl} onChange={(event) => setImageUrl(event.target.value)} placeholder="https://...jpg/png" />
                      </Form.Item>
                      <Form.Item label="图片说明">
                        <Input value={imageAlt} onChange={(event) => setImageAlt(event.target.value)} placeholder="用于邮件图片 alt 文字" />
                      </Form.Item>
                    </div>
                    <Button icon={<PictureOutlined />} onClick={insertImage}>插入图片</Button>
                    <div className="react-admin-mail-tool-grid">
                      <Form.Item label="附件名称">
                        <Input value={attachmentName} onChange={(event) => setAttachmentName(event.target.value)} placeholder="例如：讲座资料 PDF" />
                      </Form.Item>
                      <Form.Item label="附件链接">
                        <Input value={attachmentUrl} onChange={(event) => setAttachmentUrl(event.target.value)} placeholder="https://...pdf/docx" />
                      </Form.Item>
                    </div>
                    <Button icon={<FileTextOutlined />} onClick={insertAttachment}>插入附件</Button>
                  </Space>
                </Card>
                <div className="react-admin-mail-preview-grid">
                  <Card size="small" title="HTML 源码">
                    <Input.TextArea rows={14} value={editingTemplate.htmlBody} onChange={(event) => setEditingTemplate((current) => ({ ...current, htmlBody: event.target.value }))} />
                  </Card>
                  <Card size="small" title="预览效果">
                    <div className="react-admin-preview-frame" dangerouslySetInnerHTML={{ __html: editingTemplate.htmlBody }} />
                  </Card>
                </div>
              </div>
            </Form.Item>
            <Form.Item label="纯文本备用正文"><Input.TextArea rows={4} value={editingTemplate.textBody} onChange={(event) => setEditingTemplate((current) => ({ ...current, textBody: event.target.value }))} /></Form.Item>
            <Form.Item label="启用"><Switch checked={editingTemplate.active} onChange={(checked) => setEditingTemplate((current) => ({ ...current, active: checked }))} /></Form.Item>
          </Form>
          <Card size="small" title="可插入变量">
            <Space wrap>
              {variables.map((variable) => (
                <Button size="small" key={variable} onClick={() => setEditingTemplate((current) => ({ ...current, htmlBody: `${current.htmlBody} {{${variable}}}` }))}>
                  {`{{${variable}}}`}
                </Button>
              ))}
            </Space>
          </Card>
          <Space wrap>
            <Button type="primary" icon={<SaveOutlined />} onClick={saveTemplate} loading={loading}>保存</Button>
            <Button icon={<EyeOutlined />} onClick={() => openPreview(editingTemplate)}>预览</Button>
            <Input placeholder="测试邮箱" value={testEmail} onChange={(event) => setTestEmail(event.target.value)} />
            <Button icon={<SendOutlined />} onClick={sendTest} loading={testSending} disabled={testSending || testEmail.trim() === ''}>发送测试邮件</Button>
          </Space>
        </Space>
      </Drawer>

      <Modal title="邮件预览" open={previewOpen} onCancel={() => setPreviewOpen(false)} footer={<Button onClick={() => setPreviewOpen(false)}>关闭</Button>} width={760}>
        <Space direction="vertical" size={12} className="react-admin-form-stack">
          <Text strong>{renderedPreview?.subject}</Text>
          <div className="react-admin-preview-frame" dangerouslySetInnerHTML={{ __html: renderedPreview?.html ?? '' }} />
        </Space>
      </Modal>

      <Modal title="创建群发任务" open={campaignModalOpen} onCancel={() => setCampaignModalOpen(false)} onOk={createCampaign} okText="确认创建" cancelText="取消">
        <Space direction="vertical" size={12} className="react-admin-form-stack">
          <Form layout="vertical">
            <Form.Item label="任务名称"><Input value={campaignName} onChange={(event) => setCampaignName(event.target.value)} placeholder={`群发任务 ${dayjs().format('YYYY-MM-DD')}`} /></Form.Item>
            <Form.Item label="选择模板">
              <Select value={selectedTemplateId} options={templates.filter((item) => item.active).map((item) => ({ value: item.id, label: item.name }))} onChange={setSelectedTemplateId} />
            </Form.Item>
          </Form>
          <Text>本次将创建 {selectedRecipients.length} 个收件人队列。前三个样例：</Text>
          {selectedRecipients.slice(0, 3).map((recipient) => <Tag key={recipient.submissionNo}>{recipient.recipientEmail}</Tag>)}
        </Space>
      </Modal>

      <Drawer title="群发任务详情" open={campaignDetailOpen} onClose={() => setCampaignDetailOpen(false)} width={820}>
        {campaignDetail ? (
          <Space direction="vertical" size={14} className="react-admin-form-stack">
            <Progress percent={campaignDetail.campaign.totalCount > 0 ? Math.round((campaignDetail.campaign.sentCount / campaignDetail.campaign.totalCount) * 100) : 0} />
            <Space wrap>
              <Tag color={statusColor(campaignDetail.campaign.status)}>{campaignDetail.campaign.status}</Tag>
              <Text>总数 {campaignDetail.campaign.totalCount}</Text>
              <Text>已发 {campaignDetail.campaign.sentCount}</Text>
              <Text>失败 {campaignDetail.campaign.failedCount}</Text>
              <Button icon={<SendOutlined />} onClick={() => processCampaign(campaignDetail.campaign.id)}>处理下一批</Button>
            </Space>
            <Table rowKey="id" columns={detailColumns} dataSource={campaignDetail.recipients} pagination={{ pageSize: 12 }} scroll={{ x: 820 }} />
          </Space>
        ) : null}
      </Drawer>

      <Drawer title="发送日志详情" open={selectedMailLog !== null} onClose={() => setSelectedMailLog(null)} width={820}>
        {selectedMailLog ? (
          <Space direction="vertical" size={14} className="react-admin-form-stack">
            <div className="react-admin-mail-log-meta">
              <div><Text type="secondary">来源</Text><strong>{mailLogSourceLabels[selectedMailLog.source] || selectedMailLog.source}</strong></div>
              <div><Text type="secondary">状态</Text><Tag color={statusColor(selectedMailLog.status)}>{mailLogStatusLabels[selectedMailLog.status] || selectedMailLog.status}</Tag></div>
              <div><Text type="secondary">发送时间</Text><strong>{selectedMailLog.createdAt || '-'}</strong></div>
              <div><Text type="secondary">收件邮箱</Text><strong>{selectedMailLog.recipientEmail || '-'}</strong></div>
              <div><Text type="secondary">收件人</Text><strong>{selectedMailLog.recipientName || '-'}</strong></div>
              <div><Text type="secondary">邮件标题</Text><strong>{selectedMailLog.subjectLine || '-'}</strong></div>
              <div><Text type="secondary">报名编号</Text><strong>{selectedMailLog.submissionNo || '-'}</strong></div>
              <div><Text type="secondary">顾问</Text><strong>{selectedMailLog.counselorCode || '-'}</strong></div>
              <div><Text type="secondary">通道</Text><strong>{selectedMailLog.channelKey || '-'}</strong></div>
              <div><Text type="secondary">任务</Text><strong>{selectedMailLog.campaignId ? `#${selectedMailLog.campaignId}${selectedMailLog.campaignRecipientId ? ` / ${selectedMailLog.campaignRecipientId}` : ''}` : '-'}</strong></div>
              <div><Text type="secondary">操作人</Text><strong>{selectedMailLog.createdBy || '-'}</strong></div>
            </div>
            {selectedMailLog.errorMessage ? (
              <Card size="small" title="错误信息">
                <Paragraph>{selectedMailLog.errorMessage}</Paragraph>
              </Card>
            ) : null}
            {selectedMailLog.htmlBody || selectedMailLog.textBody ? (
              <>
                <Card size="small" title="邮件正文">
                  {selectedMailLog.htmlBody ? (
                    <div className="react-admin-preview-frame react-admin-preview-frame-modal" dangerouslySetInnerHTML={{ __html: selectedMailLog.htmlBody }} />
                  ) : (
                    <Text type="secondary">这条日志没有保存 HTML 正文。</Text>
                  )}
                </Card>
                {selectedMailLog.textBody ? (
                  <Card size="small" title="纯文本正文">
                    <pre className="react-admin-answer-detail">{selectedMailLog.textBody}</pre>
                  </Card>
                ) : null}
              </>
            ) : (
              <Paragraph type="secondary">这条历史日志没有保存邮件正文。</Paragraph>
            )}
          </Space>
        ) : null}
      </Drawer>
    </section>
  );
}
