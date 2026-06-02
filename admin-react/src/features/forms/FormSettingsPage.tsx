import { Button, Card, Form, Input, Modal, Popconfirm, Select, Space, Switch, Tag, Typography, message } from 'antd';
import { DeleteOutlined, EyeOutlined, PlusOutlined, SaveOutlined } from '@ant-design/icons';
import { useEffect, useMemo, useState } from 'react';
import { AdminContext, FormConfig, FormQuestion, FormSettingsResponse, IntroCard, fetchFormSettings, saveFormSettings } from '../../api';

const { Paragraph, Text, Title } = Typography;

type Props = {
  context: AdminContext;
};

const questionTypeLabels: Record<FormQuestion['type'], string> = {
  text: '文本框',
  textarea: '段落',
  radio: '单选',
  checkboxes: '多选',
  select: '下拉菜单'
};

function onOff(value: boolean): 'On' | 'Off' {
  return value ? 'On' : 'Off';
}

function questionUsesOptions(type: string): boolean {
  return ['radio', 'checkboxes', 'select'].includes(type);
}

function newQuestion(index: number): FormQuestion {
  return {
    key: '',
    type: 'text',
    label: `问题 ${index + 1}`,
    placeholder: '',
    visible: 'On',
    required: 'Off',
    options: []
  };
}

function newIntroCard(): IntroCard {
  return { text: '', visible: 'On' };
}

function Preview({ config }: { config: FormConfig }) {
  const visibleCards = config.intro_cards.filter((card) => card.visible === 'On' && card.text.trim() !== '');
  const visibleQuestions = config.questions.filter((question) => question.visible === 'On' && question.label.trim() !== '');

  return (
    <div className="react-admin-form-preview">
      <Text className="react-admin-eyebrow">{config.title}</Text>
      <Title level={3}>{config.headline}</Title>
      <Paragraph>{config.description}</Paragraph>
      {config.show_advisor_code === 'On' ? <Text type="secondary">{config.advisor_label || '招生顾问'}：CLG</Text> : null}
      {visibleCards.length > 0 ? (
        <ul>
          {visibleCards.map((card, index) => (
            <li key={`${card.text}-${index}`}>{card.text}</li>
          ))}
        </ul>
      ) : null}
      <Space direction="vertical" size={10} className="react-admin-form-preview-fields">
        {visibleQuestions.map((question, index) => (
          <div className="react-admin-preview-field" key={`${question.key}-${index}`}>
            <Text strong>{question.label}{question.required === 'On' ? ' *' : ''}</Text>
            <Text type="secondary">{question.placeholder || questionTypeLabels[question.type]}</Text>
            {questionUsesOptions(question.type) ? (
              <Space wrap>{question.options.map((option) => <Tag key={option}>{option}</Tag>)}</Space>
            ) : null}
          </div>
        ))}
      </Space>
    </div>
  );
}

export function FormSettingsPage({ context }: Props) {
  const [data, setData] = useState<FormSettingsResponse | null>(null);
  const [channel, setChannel] = useState('');
  const [config, setConfig] = useState<FormConfig | null>(null);
  const [loading, setLoading] = useState(false);
  const [saving, setSaving] = useState(false);
  const [previewOpen, setPreviewOpen] = useState(false);
  const [messageApi, contextHolder] = message.useMessage();

  const loadSettings = (nextChannel?: string) => {
    setLoading(true);
    fetchFormSettings(nextChannel)
      .then((payload) => {
        setData(payload);
        setChannel(payload.selectedChannel);
        setConfig(payload.config);
      })
      .catch((error: Error) => messageApi.error(error.message))
      .finally(() => setLoading(false));
  };

  useEffect(() => {
    loadSettings();
  }, []);

  const updateConfig = (patch: Partial<FormConfig>) => {
    setConfig((current) => (current ? { ...current, ...patch } : current));
  };

  const updateQuestion = (index: number, patch: Partial<FormQuestion>) => {
    setConfig((current) => {
      if (!current) {
        return current;
      }
      const questions = current.questions.map((question, itemIndex) => (itemIndex === index ? { ...question, ...patch } : question));
      return { ...current, questions };
    });
  };

  const updateIntroCard = (index: number, patch: Partial<IntroCard>) => {
    setConfig((current) => {
      if (!current) {
        return current;
      }
      const intro_cards = current.intro_cards.map((card, itemIndex) => (itemIndex === index ? { ...card, ...patch } : card));
      return { ...current, intro_cards };
    });
  };

  const saveCurrent = async () => {
    if (!config) {
      return;
    }
    setSaving(true);
    try {
      const normalized = await saveFormSettings(channel, config, context.csrfToken);
      setConfig(normalized);
      messageApi.success('报名表设置已保存。');
      loadSettings(channel);
    } catch (error) {
      messageApi.error((error as Error).message);
    } finally {
      setSaving(false);
    }
  };

  const typeOptions = useMemo(
    () => Object.entries(data?.questionTypes ?? questionTypeLabels).map(([value, label]) => ({ value, label })),
    [data?.questionTypes]
  );

  if (!config) {
    return (
      <section className="react-admin-section">
        {contextHolder}
        <Title level={2}>报名表设置</Title>
        <Card loading={loading} />
      </section>
    );
  }

  return (
    <section className="react-admin-section">
      {contextHolder}
      <div className="react-admin-section-head">
        <div>
          <Title level={2}>报名表设置</Title>
          <Text type="secondary">像简化版 Google Form 一样编辑问题。支持文本框、段落、单选、多选、下拉菜单。</Text>
        </div>
        <Space wrap>
          <Button icon={<EyeOutlined />} onClick={() => setPreviewOpen(true)}>
            预览
          </Button>
          <Button type="primary" icon={<SaveOutlined />} onClick={saveCurrent} loading={saving}>
            保存报名表设置
          </Button>
        </Space>
      </div>

      <div className="react-admin-form-layout">
        <div className="react-admin-form-editor">
          <Card title="当前报名表">
            <Space direction="vertical" size={14} className="react-admin-form-stack">
              <Form layout="vertical">
                <Form.Item label="选择通道">
                  <Select
                    value={channel}
                    options={(data?.channels ?? []).map((item) => ({ value: item.key, label: item.name }))}
                    onChange={(value) => loadSettings(value)}
                  />
                </Form.Item>
                <Form.Item label="报名表标题">
                  <Input value={config.title} onChange={(event) => updateConfig({ title: event.target.value })} />
                </Form.Item>
                <Form.Item label="顶部主标题">
                  <Input.TextArea rows={3} value={config.headline} onChange={(event) => updateConfig({ headline: event.target.value })} />
                </Form.Item>
                <Form.Item label="顶部说明">
                  <Input.TextArea rows={3} value={config.description} onChange={(event) => updateConfig({ description: event.target.value })} />
                </Form.Item>
              </Form>
            </Space>
          </Card>

          <Card
            title="扫码页展示内容"
            extra={<Button size="small" icon={<PlusOutlined />} onClick={() => updateConfig({ intro_cards: [...config.intro_cards, newIntroCard()] })}>添加展示内容</Button>}
          >
            <Space direction="vertical" size={12} className="react-admin-form-stack">
              <div className="react-admin-inline-grid">
                <Space>
                  <Switch checked={config.show_advisor_code === 'On'} onChange={(checked) => updateConfig({ show_advisor_code: onOff(checked) })} />
                  <Text>显示招生顾问 Code</Text>
                </Space>
                <Input value={config.advisor_label} placeholder="顾问标签文字" onChange={(event) => updateConfig({ advisor_label: event.target.value })} />
              </div>
              {config.intro_cards.map((card, index) => (
                <Card size="small" key={index} className="react-admin-builder-card">
                  <div className="react-admin-builder-head">
                    <Text strong>展示内容 {index + 1}</Text>
                    <Space>
                      <Switch checked={card.visible === 'On'} onChange={(checked) => updateIntroCard(index, { visible: onOff(checked) })} checkedChildren="显示" unCheckedChildren="隐藏" />
                      <Popconfirm title="删除展示内容" description="确认删除这一条展示内容？" okText="删除" cancelText="取消" onConfirm={() => updateConfig({ intro_cards: config.intro_cards.filter((_, itemIndex) => itemIndex !== index) })}>
                        <Button danger size="small" icon={<DeleteOutlined />} />
                      </Popconfirm>
                    </Space>
                  </div>
                  <Input.TextArea rows={2} value={card.text} placeholder="例如：获取 Zoom 链接和讲座日程" onChange={(event) => updateIntroCard(index, { text: event.target.value })} />
                </Card>
              ))}
            </Space>
          </Card>

          <Card
            title="问题列表"
            extra={<Button size="small" icon={<PlusOutlined />} onClick={() => updateConfig({ questions: [...config.questions, newQuestion(config.questions.length)] })}>添加问题</Button>}
          >
            <Space direction="vertical" size={12} className="react-admin-form-stack">
              {config.questions.map((question, index) => (
                <Card size="small" key={`${question.key}-${index}`} className="react-admin-builder-card">
                  <div className="react-admin-builder-head">
                    <Text strong>问题 {index + 1}</Text>
                    <Space wrap>
                      <Switch checked={question.visible === 'On'} onChange={(checked) => updateQuestion(index, { visible: onOff(checked) })} checkedChildren="显示" unCheckedChildren="隐藏" />
                      <Switch checked={question.required === 'On'} onChange={(checked) => updateQuestion(index, { required: onOff(checked) })} checkedChildren="必填" unCheckedChildren="选填" />
                      <Popconfirm title="删除问题" description="确认删除这个问题？" okText="删除" cancelText="取消" onConfirm={() => updateConfig({ questions: config.questions.filter((_, itemIndex) => itemIndex !== index) })}>
                        <Button danger size="small" icon={<DeleteOutlined />} />
                      </Popconfirm>
                    </Space>
                  </div>
                  <div className="react-admin-question-grid">
                    <Form layout="vertical">
                      <Form.Item label="问题标题">
                        <Input value={question.label} onChange={(event) => updateQuestion(index, { label: event.target.value })} />
                      </Form.Item>
                    </Form>
                    <Form layout="vertical">
                      <Form.Item label="题型">
                        <Select
                          value={question.type}
                          options={typeOptions}
                          onChange={(value) => updateQuestion(index, { type: value as FormQuestion['type'], options: questionUsesOptions(value) ? question.options : [] })}
                        />
                      </Form.Item>
                    </Form>
                  </div>
                  <div className="react-admin-question-grid">
                    <Form layout="vertical">
                      <Form.Item label="提示文字">
                        <Input value={question.placeholder} onChange={(event) => updateQuestion(index, { placeholder: event.target.value })} />
                      </Form.Item>
                    </Form>
                    {questionUsesOptions(question.type) ? (
                      <Form layout="vertical">
                        <Form.Item label="选项">
                          <Input.TextArea
                            rows={4}
                            value={question.options.join('\n')}
                            placeholder="每行一个选项"
                            onChange={(event) => updateQuestion(index, { options: event.target.value.split(/\r?\n/).map((line) => line.trim()).filter(Boolean) })}
                          />
                        </Form.Item>
                      </Form>
                    ) : null}
                  </div>
                </Card>
              ))}
            </Space>
          </Card>
        </div>

        <Card title="预览" className="react-admin-form-preview-card">
          <Preview config={config} />
        </Card>
      </div>

      <Modal title="报名表预览" open={previewOpen} onCancel={() => setPreviewOpen(false)} footer={<Button onClick={() => setPreviewOpen(false)}>关闭</Button>} width={720}>
        <Preview config={config} />
      </Modal>
    </section>
  );
}
