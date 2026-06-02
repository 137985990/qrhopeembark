import { Button, Card, Form, Input, Modal, Select, Space, Switch, Table, Tag, Typography, message } from 'antd';
import type { ColumnsType } from 'antd/es/table';
import { EditOutlined, EyeOutlined, PlusOutlined, ReloadOutlined } from '@ant-design/icons';
import { useEffect, useMemo, useState } from 'react';
import { AdminContext, ChannelRow, ChannelsResponse, fetchChannels, runChannelAction } from '../../api';

const { Text, Title } = Typography;

type Props = {
  context: AdminContext;
};

type ChannelFormValues = {
  originalKey?: string;
  key: string;
  name: string;
  description: string;
  active: boolean;
};

export function ChannelsPage({ context }: Props) {
  const [data, setData] = useState<ChannelsResponse | null>(null);
  const [loading, setLoading] = useState(false);
  const [saving, setSaving] = useState(false);
  const [editorOpen, setEditorOpen] = useState(false);
  const [editingRow, setEditingRow] = useState<ChannelRow | null>(null);
  const [selectedDefault, setSelectedDefault] = useState('');
  const [form] = Form.useForm<ChannelFormValues>();
  const [messageApi, contextHolder] = message.useMessage();

  const loadChannels = () => {
    setLoading(true);
    fetchChannels()
      .then((payload) => {
        setData(payload);
        setSelectedDefault(payload.activeChannel);
      })
      .catch((error: Error) => messageApi.error(error.message))
      .finally(() => setLoading(false));
  };

  useEffect(() => {
    loadChannels();
  }, []);

  const openCreateModal = () => {
    setEditingRow(null);
    form.setFieldsValue({ originalKey: '', key: '', name: '', description: '', active: true });
    setEditorOpen(true);
  };

  const openEditModal = (row: ChannelRow) => {
    setEditingRow(row);
    form.setFieldsValue({
      originalKey: row.key,
      key: row.key,
      name: row.name,
      description: row.description,
      active: row.active
    });
    setEditorOpen(true);
  };

  const saveDefaultChannel = async () => {
    setSaving(true);
    try {
      const notice = await runChannelAction({ action: 'saveActiveChannel', activeChannel: selectedDefault }, context.csrfToken);
      messageApi.success(notice);
      loadChannels();
    } catch (error) {
      messageApi.error((error as Error).message);
    } finally {
      setSaving(false);
    }
  };

  const submitChannel = async (values: ChannelFormValues) => {
    setSaving(true);
    try {
      const notice = await runChannelAction(
        {
          action: 'saveChannel',
          channel: {
            originalKey: editingRow?.key ?? '',
            key: values.key,
            name: values.name,
            description: values.description ?? '',
            active: values.active
          }
        },
        context.csrfToken
      );
      messageApi.success(notice);
      setEditorOpen(false);
      loadChannels();
    } catch (error) {
      messageApi.error((error as Error).message);
    } finally {
      setSaving(false);
    }
  };

  const columns = useMemo<ColumnsType<ChannelRow>>(
    () => [
      {
        title: '通道',
        dataIndex: 'name',
        width: 210,
        render: (value: string, row) => (
          <Space direction="vertical" size={2}>
            <Space wrap>
              <Text strong>{value}</Text>
              {row.isDefault ? <Tag color="green">当前</Tag> : null}
            </Space>
            <Text type="secondary">{row.description || '无说明'}</Text>
          </Space>
        )
      },
      {
        title: '编号',
        dataIndex: 'key',
        width: 150,
        render: (value: string) => <Tag>{value}</Tag>
      },
      {
        title: '状态',
        dataIndex: 'active',
        width: 100,
        render: (value: boolean) => <Tag color={value ? 'blue' : 'default'}>{value ? '启用' : '停用'}</Tag>
      },
      {
        title: '操作',
        width: 190,
        render: (_, row) => (
          <Space wrap>
            <Button size="small" icon={<EditOutlined />} onClick={() => openEditModal(row)}>
              编辑
            </Button>
            <Button size="small" href={row.previewUrl} target="_blank" rel="noopener" icon={<EyeOutlined />}>
              预览当前通道
            </Button>
          </Space>
        )
      }
    ],
    []
  );

  return (
    <section className="react-admin-section">
      {contextHolder}
      <div className="react-admin-section-head">
        <div>
          <Title level={2}>通道管理</Title>
          <Text type="secondary">每位顾问二维码保持不变。这里维护可选通道，顾问可用报名表在顾问管理里单独设置。</Text>
        </div>
        <Space wrap>
          <Button icon={<ReloadOutlined />} onClick={loadChannels} loading={loading}>
            刷新
          </Button>
          <Button type="primary" icon={<PlusOutlined />} onClick={openCreateModal}>
            新建通道
          </Button>
        </Space>
      </div>

      <Card title="默认通道">
        <div className="react-admin-channel-default">
          <div>
            <Text type="secondary">默认通道只作为兜底使用：没有单独设置通道的顾问，会进入这里选择的通道。</Text>
          </div>
          <Select
            value={selectedDefault}
            options={(data?.channels ?? []).filter((channel) => channel.active).map((channel) => ({ value: channel.key, label: `${channel.name} (${channel.key})` }))}
            onChange={setSelectedDefault}
          />
          <Button type="primary" onClick={saveDefaultChannel} loading={saving}>
            保存默认通道
          </Button>
        </div>
      </Card>

      <Card title="通道列表">
        <Table
          rowKey="key"
          columns={columns}
          dataSource={data?.channels ?? []}
          loading={loading}
          pagination={false}
          scroll={{ x: 720 }}
          locale={{ emptyText: '还没有通道。' }}
        />
      </Card>

      <Modal
        title={editingRow ? '编辑通道' : '新建通道'}
        open={editorOpen}
        onCancel={() => setEditorOpen(false)}
        onOk={() => form.submit()}
        confirmLoading={saving}
        okText="保存通道"
        cancelText="取消"
      >
        <Form form={form} layout="vertical" onFinish={submitChannel} initialValues={{ active: true }}>
          <Form.Item name="originalKey" hidden><Input /></Form.Item>
          <Form.Item name="key" label="通道编号" rules={[{ required: true, message: '请填写通道编号。' }]}>
            <Input placeholder="ai_lecture" />
          </Form.Item>
          <Form.Item name="name" label="通道名称" rules={[{ required: true, message: '请填写通道名称。' }]}>
            <Input placeholder="AI 公益讲座" />
          </Form.Item>
          <Form.Item name="description" label="说明">
            <Input.TextArea rows={3} placeholder="面向高中生家长的公益讲座报名" />
          </Form.Item>
          <Form.Item name="active" label="启用这个通道" valuePropName="checked">
            <Switch checkedChildren="启用" unCheckedChildren="停用" />
          </Form.Item>
        </Form>
      </Modal>
    </section>
  );
}
