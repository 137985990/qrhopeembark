import { Button, Card, Form, Image, Input, Modal, Popconfirm, Select, Space, Switch, Typography, Upload, message } from 'antd';
import { DeleteOutlined, DownloadOutlined, EyeOutlined, PlusOutlined, SaveOutlined, UploadOutlined } from '@ant-design/icons';
import { useEffect, useState } from 'react';
import { AdminContext, PaperCase, PostSubmitAssetType, PostSubmitResponse, PostSubmitSettings, fetchPostSubmitSettings, savePostSubmitSettings, uploadPostSubmitAsset } from '../../api';

const { Paragraph, Text, Title } = Typography;

type Props = {
  context: AdminContext;
};

function onOff(value: boolean): 'On' | 'Off' {
  return value ? 'On' : 'Off';
}

function newPaperCase(): PaperCase {
  return { label: '', url: '' };
}

const successToggles: Array<{ key: keyof PostSubmitSettings; label: string }> = [
  { key: 'show_plan_pdf', label: '显示 PDF 下载' },
  { key: 'show_paper_links', label: '显示论文案例' },
  { key: 'show_website_link', label: '显示官网入口' },
  { key: 'show_service_qr', label: '显示专属客服微信二维码' },
  { key: 'show_group_qr', label: '显示微信群二维码' },
  { key: 'show_meeting_info', label: '显示相关会议信息' }
];

export function PostSubmitPage({ context }: Props) {
  const [data, setData] = useState<PostSubmitResponse | null>(null);
  const [channel, setChannel] = useState('');
  const [settings, setSettings] = useState<PostSubmitSettings | null>(null);
  const [loading, setLoading] = useState(false);
  const [saving, setSaving] = useState(false);
  const [uploadingAsset, setUploadingAsset] = useState<PostSubmitAssetType | ''>('');
  const [previewOpen, setPreviewOpen] = useState(false);
  const [messageApi, contextHolder] = message.useMessage();

  const loadSettings = (nextChannel?: string) => {
    setLoading(true);
    fetchPostSubmitSettings(nextChannel)
      .then((payload) => {
        setData(payload);
        setChannel(payload.selectedChannel);
        setSettings(payload.settings);
      })
      .catch((error: Error) => messageApi.error(error.message))
      .finally(() => setLoading(false));
  };

  useEffect(() => {
    loadSettings();
  }, []);

  const updateSettings = (patch: Partial<PostSubmitSettings>) => {
    setSettings((current) => (current ? { ...current, ...patch } : current));
  };

  const updatePaperCase = (index: number, patch: Partial<PaperCase>) => {
    setSettings((current) => {
      if (!current) {
        return current;
      }
      const paper_cases = current.paper_cases.map((paperCase, itemIndex) => (itemIndex === index ? { ...paperCase, ...patch } : paperCase));
      return { ...current, paper_cases };
    });
  };

  const saveCurrent = async () => {
    if (!settings) {
      return;
    }
    setSaving(true);
    try {
      const result = await savePostSubmitSettings(channel, settings, context.csrfToken);
      setSettings(result.settings);
      messageApi.success('提交后内容设置已保存。');
    } catch (error) {
      messageApi.error((error as Error).message);
    } finally {
      setSaving(false);
    }
  };

  const uploadAsset = async (assetType: PostSubmitAssetType, file: File) => {
    setUploadingAsset(assetType);
    try {
      const result = await uploadPostSubmitAsset(assetType, file, context.csrfToken);
      setData((current) => (current ? { ...current, assets: result.assets } : current));
      const refreshed = await fetchPostSubmitSettings(channel);
      setData(refreshed);
      setSettings(refreshed.settings);
      messageApi.success(result.message || '素材已更新。');
    } catch (error) {
      messageApi.error((error as Error).message);
    } finally {
      setUploadingAsset('');
    }
  };

  const uploadProps = (assetType: PostSubmitAssetType, accept: string) => ({
    accept,
    showUploadList: false,
    beforeUpload: (file: File) => {
      uploadAsset(assetType, file);
      return false;
    }
  });

  if (!settings) {
    return (
      <section className="react-admin-section">
        {contextHolder}
        <Title level={2}>提交表单后的内容管理</Title>
        <Card loading={loading} />
      </section>
    );
  }

  return (
    <section className="react-admin-section">
      {contextHolder}
      <div className="react-admin-section-head">
        <div>
          <Title level={2}>提交表单后的内容管理</Title>
          <Text type="secondary">每个通道独立配置提交后页面、相关会议信息和素材。</Text>
        </div>
        <Space wrap>
          <Button icon={<EyeOutlined />} onClick={() => setPreviewOpen(true)}>
            预览提交后页面
          </Button>
          <Button type="primary" icon={<SaveOutlined />} onClick={saveCurrent} loading={saving}>
            保存文字与开关设置
          </Button>
        </Space>
      </div>

      <div className="react-admin-post-submit-layout">
        <div className="react-admin-post-submit-editor">
          <Card title="当前通道">
            <Form layout="vertical">
              <Form.Item label="选择通道">
                <Select
                  value={channel}
                  loading={loading}
                  options={(data?.channels ?? []).map((item) => ({ value: item.key, label: item.name }))}
                  onChange={(value) => loadSettings(value)}
                />
              </Form.Item>
            </Form>
          </Card>

          <Card title="成功页内容">
            <Space direction="vertical" size={14} className="react-admin-form-stack">
              <Form layout="vertical">
                <Form.Item label="成功页标题">
                  <Input value={settings.success_title} onChange={(event) => updateSettings({ success_title: event.target.value })} />
                </Form.Item>
                <Form.Item label="成功页说明">
                  <Input.TextArea rows={4} value={settings.success_body} onChange={(event) => updateSettings({ success_body: event.target.value })} />
                </Form.Item>
              </Form>
              <div className="react-admin-toggle-grid">
                {successToggles.map((toggle) => (
                  <Space key={toggle.key}>
                    <Switch checked={settings[toggle.key] === 'On'} onChange={(checked) => updateSettings({ [toggle.key]: onOff(checked) } as Partial<PostSubmitSettings>)} />
                    <Text>{toggle.label}</Text>
                  </Space>
                ))}
              </div>
            </Space>
          </Card>

          <Card
            title="论文案例"
            extra={<Button size="small" icon={<PlusOutlined />} onClick={() => updateSettings({ paper_cases: [...settings.paper_cases, newPaperCase()] })}>添加论文案例</Button>}
          >
            <Space direction="vertical" size={12} className="react-admin-form-stack">
              {settings.paper_cases.map((paperCase, index) => (
                <Card size="small" key={index} className="react-admin-paper-case-card">
                  <div className="react-admin-builder-head">
                    <Text strong>论文案例 {index + 1}</Text>
                    <Popconfirm title="删除论文案例" description="确认删除这个论文案例？" okText="删除" cancelText="取消" onConfirm={() => updateSettings({ paper_cases: settings.paper_cases.filter((_, itemIndex) => itemIndex !== index) })}>
                      <Button danger size="small" icon={<DeleteOutlined />} />
                    </Popconfirm>
                  </div>
                  <div className="react-admin-inline-grid">
                    <Form layout="vertical">
                      <Form.Item label="显示名称">
                        <Input value={paperCase.label} onChange={(event) => updatePaperCase(index, { label: event.target.value })} />
                      </Form.Item>
                    </Form>
                    <Form layout="vertical">
                      <Form.Item label="链接">
                        <Input value={paperCase.url} onChange={(event) => updatePaperCase(index, { url: event.target.value })} />
                      </Form.Item>
                    </Form>
                  </div>
                </Card>
              ))}
            </Space>
          </Card>

          <Card title="相关会议信息">
            <div className="react-admin-inline-grid">
              <Form layout="vertical">
                <Form.Item label="按钮显示名称">
                  <Input value={settings.meeting_info_label} placeholder="查看相关会议信息" onChange={(event) => updateSettings({ meeting_info_label: event.target.value })} />
                </Form.Item>
              </Form>
              <Form layout="vertical">
                <Form.Item label="弹框消息内容">
                  <Input.TextArea rows={4} value={settings.meeting_info_message} onChange={(event) => updateSettings({ meeting_info_message: event.target.value })} />
                </Form.Item>
              </Form>
            </div>
          </Card>

          <div className="react-admin-save-footer">
            <Button type="primary" icon={<SaveOutlined />} onClick={saveCurrent} loading={saving}>
              保存文字与开关设置
            </Button>
          </div>
        </div>

        <aside className="react-admin-post-submit-preview">
          <Card title="预览">
            <Space direction="vertical" size={12} className="react-admin-form-stack">
              <Button type="primary" icon={<EyeOutlined />} onClick={() => setPreviewOpen(true)}>
                预览提交后页面
              </Button>
              <div className="react-admin-preview-frame">
                <PostSubmitPreview settings={settings} data={data} />
              </div>
            </Space>
          </Card>

          <Card title="素材">
            <Space direction="vertical" size={14} className="react-admin-form-stack">
              <div className="react-admin-asset-card">
                <div>
                  <Text strong>专属客服二维码</Text>
                  <Text type="secondary">jpg、png 或 webp</Text>
                </div>
                {data?.assets.serviceQrUrl ? <Image width={112} src={data.assets.serviceQrUrl} alt="当前专属客服二维码" /> : null}
                <Upload {...uploadProps('service_qr', '.jpg,.jpeg,.png,.webp')}>
                  <Button icon={<UploadOutlined />} loading={uploadingAsset === 'service_qr'}>
                    更新二维码
                  </Button>
                </Upload>
              </div>

              <div className="react-admin-asset-card">
                <div>
                  <Text strong>微信群二维码</Text>
                  <Text type="secondary">jpg、png 或 webp</Text>
                </div>
                {data?.assets.groupQrUrl ? <Image width={112} src={data.assets.groupQrUrl} alt="当前微信群二维码" /> : null}
                <Upload {...uploadProps('group_qr', '.jpg,.jpeg,.png,.webp')}>
                  <Button icon={<UploadOutlined />} loading={uploadingAsset === 'group_qr'}>
                    更新二维码
                  </Button>
                </Upload>
              </div>

              <div className="react-admin-asset-card">
                <div>
                  <Text strong>PDF 文件</Text>
                  <Text type="secondary">成功页资料下载文件</Text>
                </div>
                <Space wrap>
                  {data?.assets.planPdfUrl ? (
                    <Button href={data.assets.planPdfUrl} target="_blank" rel="noopener" icon={<DownloadOutlined />}>
                      查看 PDF
                    </Button>
                  ) : null}
                  <Upload {...uploadProps('plan_pdf', '.pdf,application/pdf')}>
                    <Button icon={<UploadOutlined />} loading={uploadingAsset === 'plan_pdf'}>
                      替换 PDF
                    </Button>
                  </Upload>
                </Space>
              </div>
            </Space>
          </Card>
        </aside>
      </div>

      <Modal title="预览提交后页面" open={previewOpen} onCancel={() => setPreviewOpen(false)} footer={<Button onClick={() => setPreviewOpen(false)}>关闭</Button>} width={820}>
        <div className="react-admin-preview-frame react-admin-preview-frame-modal">
          <PostSubmitPreview settings={settings} data={data} />
        </div>
      </Modal>
    </section>
  );
}

function PostSubmitPreview({ settings, data }: { settings: PostSubmitSettings; data: PostSubmitResponse | null }) {
  const showPlanPdf = settings.show_plan_pdf === 'On';
  const paperCases = settings.show_paper_links === 'On' ? settings.paper_cases.filter((paperCase) => paperCase.label.trim() !== '' && paperCase.url.trim() !== '') : [];
  const showWebsite = settings.show_website_link === 'On';
  const showMeeting = settings.show_meeting_info === 'On' && settings.meeting_info_message.trim() !== '';
  const showServiceQr = settings.show_service_qr === 'On';
  const showGroupQr = settings.show_group_qr === 'On';
  const hasLinks = showPlanPdf || paperCases.length > 0 || showWebsite || showMeeting;
  const hasQr = showServiceQr || showGroupQr;

  return (
    <div className="react-admin-success-preview-card">
      <Text className="react-admin-eyebrow">报名成功</Text>
      <Title level={3}>{settings.success_title || '信息已提交'}</Title>
      <Paragraph>{settings.success_body || '感谢提交报名表。'}</Paragraph>

      {hasLinks ? (
        <section className="react-admin-success-preview-block">
          <Text strong>后续资料与入口</Text>
          <Space direction="vertical" size={6}>
            {showPlanPdf ? (
              <span>
                <strong>科研项目体系及1对1提升建议：</strong>
                <a href={data?.assets.planPdfUrl || '#'} target="_blank" rel="noopener">
                  下载 PDF
                </a>
              </span>
            ) : null}
            {paperCases.length > 0 ? (
              <span>
                <strong>学生论文案例：</strong>
                {paperCases.map((paperCase, index) => (
                  <span key={`${paperCase.url}-${index}`}>
                    {index > 0 ? ' / ' : ''}
                    <a href={paperCase.url} target="_blank" rel="noopener">
                      {paperCase.label}
                    </a>
                  </span>
                ))}
              </span>
            ) : null}
            {showWebsite ? (
              <span>
                <strong>项目官网：</strong>
                <a href="https://www.hopeembark.org/" target="_blank" rel="noopener">
                  前往
                </a>
              </span>
            ) : null}
            {showMeeting ? (
              <span>
                <strong>相关会议信息：</strong>
                <Button size="small">{settings.meeting_info_label || '查看相关会议信息'}</Button>
              </span>
            ) : null}
          </Space>
        </section>
      ) : null}

      {hasQr ? (
        <div className="react-admin-success-preview-qr-grid">
          {showServiceQr ? (
            <div>
              <Text strong>专属客服微信二维码</Text>
              {data?.assets.serviceQrUrl ? <img src={data.assets.serviceQrUrl} alt="专属客服微信二维码" /> : null}
            </div>
          ) : null}
          {showGroupQr ? (
            <div>
              <Text strong>微信群二维码</Text>
              {data?.assets.groupQrUrl ? <img src={data.assets.groupQrUrl} alt="微信群二维码" /> : null}
            </div>
          ) : null}
        </div>
      ) : null}
    </div>
  );
}
