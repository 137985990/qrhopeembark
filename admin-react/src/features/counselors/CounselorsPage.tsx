import {
  Button,
  Card,
  Form,
  Input,
  Modal,
  Popconfirm,
  QRCode,
  Select,
  Space,
  Statistic,
  Switch,
  Table,
  Tag,
  Tooltip,
  Typography,
  message
} from 'antd';
import type { ColumnsType } from 'antd/es/table';
import { CopyOutlined, EditOutlined, LinkOutlined, PlusOutlined, ReloadOutlined, TeamOutlined } from '@ant-design/icons';
import { useEffect, useMemo, useState, type Key } from 'react';
import {
  AdminContext,
  CounselorChannel,
  CounselorRow,
  CounselorsResponse,
  fetchCounselors,
  runCounselorAction
} from '../../api';

const { Paragraph, Text, Title } = Typography;

type Props = {
  context: AdminContext;
};

type CounselorFormValues = {
  originalCode?: string;
  code: string;
  name: string;
  remarks: string;
  active: boolean;
};

function channelLabel(channels: CounselorChannel[], key: string): string {
  return channels.find((item) => item.key === key)?.name ?? key;
}

export function CounselorsPage({ context }: Props) {
  const [data, setData] = useState<CounselorsResponse | null>(null);
  const [loading, setLoading] = useState(false);
  const [saving, setSaving] = useState(false);
  const [filterCode, setFilterCode] = useState('');
  const [editorOpen, setEditorOpen] = useState(false);
  const [editingRow, setEditingRow] = useState<CounselorRow | null>(null);
  const [channelRow, setChannelRow] = useState<CounselorRow | null>(null);
  const [selectedChannelKeys, setSelectedChannelKeys] = useState<string[]>([]);
  const [selectedCounselorCodes, setSelectedCounselorCodes] = useState<Key[]>([]);
  const [batchChannelOpen, setBatchChannelOpen] = useState(false);
  const [batchChannelKeys, setBatchChannelKeys] = useState<string[]>([]);
  const [form] = Form.useForm<CounselorFormValues>();
  const [messageApi, contextHolder] = message.useMessage();

  const loadCounselors = () => {
    setLoading(true);
    fetchCounselors()
      .then(setData)
      .catch((error: Error) => messageApi.error(error.message))
      .finally(() => setLoading(false));
  };

  useEffect(() => {
    loadCounselors();
  }, []);

  const openAddModal = () => {
    setEditingRow(null);
    form.setFieldsValue({ originalCode: '', code: '', name: '', remarks: '', active: true });
    setEditorOpen(true);
  };

  const openEditModal = (row: CounselorRow) => {
    setEditingRow(row);
    form.setFieldsValue({
      originalCode: row.code,
      code: row.code,
      name: row.name,
      remarks: row.remarks,
      active: row.active
    });
    setEditorOpen(true);
  };

  const submitCounselor = async (values: CounselorFormValues) => {
    setSaving(true);
    try {
      const notice = await runCounselorAction(
        {
          action: 'saveCounselor',
          counselor: {
            originalCode: editingRow ? editingRow.code : '',
            code: values.code,
            name: values.name,
            remarks: values.remarks ?? '',
            active: values.active
          }
        },
        context.csrfToken
      );
      messageApi.success(notice);
      setEditorOpen(false);
      loadCounselors();
    } catch (error) {
      messageApi.error((error as Error).message);
    } finally {
      setSaving(false);
    }
  };

  const runActionAndReload = async (action: 'toggleCounselor' | 'resetPassword', code?: string) => {
    setSaving(true);
    try {
      const notice = await runCounselorAction({ action, code }, context.csrfToken);
      messageApi.success(notice);
      loadCounselors();
    } catch (error) {
      messageApi.error((error as Error).message);
    } finally {
      setSaving(false);
    }
  };

  const openChannelModal = (row: CounselorRow) => {
    setChannelRow(row);
    setSelectedChannelKeys(row.channelKeys);
  };

  const submitChannels = async () => {
    if (!channelRow) {
      return;
    }
    setSaving(true);
    try {
      const notice = await runCounselorAction(
        { action: 'saveCounselorChannels', code: channelRow.code, channelKeys: selectedChannelKeys },
        context.csrfToken
      );
      messageApi.success(notice);
      setChannelRow(null);
      loadCounselors();
    } catch (error) {
      messageApi.error((error as Error).message);
    } finally {
      setSaving(false);
    }
  };

  const openBatchChannelModal = () => {
    setBatchChannelKeys([]);
    setBatchChannelOpen(true);
  };

  const submitBatchChannels = async () => {
    if (selectedCounselorCodes.length === 0) {
      messageApi.warning('请先选择顾问。');
      return;
    }
    setSaving(true);
    try {
      const notice = await runCounselorAction(
        {
          action: 'saveCounselorChannels',
          codes: selectedCounselorCodes.map((code) => String(code)),
          channelKeys: batchChannelKeys
        },
        context.csrfToken
      );
      messageApi.success(notice);
      setBatchChannelOpen(false);
      setSelectedCounselorCodes([]);
      loadCounselors();
    } catch (error) {
      messageApi.error((error as Error).message);
    } finally {
      setSaving(false);
    }
  };

  const filteredRows = useMemo(() => {
    const rows = data?.counselors ?? [];
    return filterCode === '' ? rows : rows.filter((row) => row.code === filterCode);
  }, [data?.counselors, filterCode]);

  const columns = useMemo<ColumnsType<CounselorRow>>(
    () => [
      {
        title: 'Code',
        dataIndex: 'code',
        fixed: 'left',
        width: 86,
        sorter: (a, b) => a.code.localeCompare(b.code),
        defaultSortOrder: 'ascend',
        render: (value: string) => <Tag color="blue">{value}</Tag>
      },
      {
        title: '姓名',
        dataIndex: 'name',
        width: 170,
        render: (value: string, row) => (
          <Space direction="vertical" size={2}>
            <Text strong>{value || row.code}</Text>
            {row.remarks ? <Text type="secondary">{row.remarks}</Text> : null}
          </Space>
        )
      },
      {
        title: '二维码',
        dataIndex: 'publicLink',
        width: 118,
        render: (value: string) => <QRCode value={value} size={74} />
      },
      {
        title: '报名链接',
        dataIndex: 'publicLink',
        width: 220,
        render: (value: string) => (
          <Space direction="vertical" size={4} className="react-admin-link-cell">
            <Paragraph ellipsis={{ rows: 1 }} copyable={{ text: value, icon: <CopyOutlined /> }}>
              {value}
            </Paragraph>
            <Button href={value} target="_blank" rel="noopener" size="small" icon={<LinkOutlined />}>
              打开报名页
            </Button>
          </Space>
        )
      },
      {
        title: '报名表通道',
        dataIndex: 'channelKeys',
        width: 210,
        render: (value: string[], row) => (
          <Space direction="vertical" size={6}>
            <Space wrap>
              {value.slice(0, 2).map((key) => (
                <Tag key={key}>{channelLabel(data?.channels ?? [], key)}</Tag>
              ))}
              {value.length > 2 ? <Tag>+{value.length - 2}</Tag> : null}
            </Space>
            <Button size="small" onClick={() => openChannelModal(row)}>
              管理报名表
            </Button>
          </Space>
        )
      },
      {
        title: '唯一扫码',
        dataIndex: 'uniqueCount',
        width: 94,
        sorter: (a, b) => a.uniqueCount - b.uniqueCount
      },
      {
        title: '总扫码',
        dataIndex: 'rawCount',
        width: 86,
        sorter: (a, b) => a.rawCount - b.rawCount
      },
      {
        title: '报名数',
        dataIndex: 'submissionCount',
        width: 86,
        sorter: (a, b) => a.submissionCount - b.submissionCount
      },
      {
        title: '账号状态',
        dataIndex: 'active',
        width: 146,
        render: (active: boolean, row) => (
          <Space direction="vertical" size={4}>
            <Tag color={active ? 'green' : 'default'}>{active ? '启用' : '停用'}</Tag>
            <Text type="secondary">{row.mustChangePassword ? '待改默认密码' : '密码已更新'}</Text>
            <Text type="secondary">{row.lastLoginAt ? `最近登录：${row.lastLoginAt}` : '尚未登录'}</Text>
          </Space>
        )
      },
      {
        title: '操作',
        fixed: 'right',
        width: 170,
        render: (_, row) => (
          <Space size={6} wrap className="react-admin-counselor-row-actions">
            <Tooltip title="编辑顾问">
              <Button size="small" icon={<EditOutlined />} onClick={() => openEditModal(row)} />
            </Tooltip>
            <Popconfirm
              title={row.active ? '停用顾问' : '启用顾问'}
              description={row.active ? '停用后该顾问不能登录，扫码也不应继续使用。确认停用？' : '确认启用这个顾问？'}
              okText="确认"
              cancelText="取消"
              onConfirm={() => runActionAndReload('toggleCounselor', row.code)}
            >
              <Button size="small">{row.active ? '停用' : '启用'}</Button>
            </Popconfirm>
            <Popconfirm
              title="重置密码"
              description="密码会重置为 123456，并要求下次登录修改。确认重置？"
              okText="确认"
              cancelText="取消"
              onConfirm={() => runActionAndReload('resetPassword', row.code)}
            >
              <Button size="small">重置</Button>
            </Popconfirm>
          </Space>
        )
      }
    ],
    [data?.channels]
  );

  const summary = data?.summary;

  return (
    <section className="react-admin-section">
      {contextHolder}
      <div className="react-admin-section-head">
        <div>
          <Title level={2}>顾问管理与报名数据总览</Title>
          <Text type="secondary">管理顾问账号、二维码链接、扫码累计和每个顾问可进入的报名表通道。</Text>
        </div>
        <Space wrap>
          <Button icon={<ReloadOutlined />} onClick={loadCounselors} loading={loading}>
            刷新
          </Button>
          <Button type="primary" icon={<PlusOutlined />} onClick={openAddModal}>
            新增顾问
          </Button>
        </Space>
      </div>

      <div className="react-admin-stat-grid">
        <Card><Statistic title="顾问总数" value={summary?.counselorCount ?? 0} prefix={<TeamOutlined />} loading={loading} /></Card>
        <Card><Statistic title="启用顾问" value={summary?.activeCount ?? 0} loading={loading} /></Card>
        <Card><Statistic title="累计唯一扫码" value={summary?.uniqueCount ?? 0} loading={loading} /></Card>
        <Card><Statistic title="累计总扫码" value={summary?.rawCount ?? 0} loading={loading} /></Card>
        <Card><Statistic title="累计报名数" value={summary?.submissionCount ?? 0} loading={loading} /></Card>
      </div>

      <Card className="react-admin-counselor-card" title="顾问账号与二维码">
        <div className="react-admin-filterbar react-admin-counselor-filterbar">
          <div className="react-admin-filter-item">
            <span>筛选顾问</span>
            <Select
              showSearch
              value={filterCode}
              options={[
                { value: '', label: '全部顾问' },
                ...(data?.counselors ?? []).map((row) => ({ value: row.code, label: `${row.code}${row.name ? ` - ${row.name}` : ''}` }))
              ]}
              optionFilterProp="label"
              onChange={setFilterCode}
            />
          </div>
          <Space wrap className="react-admin-counselor-actions">
            <Text type="secondary">已选 {selectedCounselorCodes.length} 个顾问</Text>
            <Button disabled={selectedCounselorCodes.length === 0} onClick={openBatchChannelModal}>
              批量设置报名表
            </Button>
          </Space>
        </div>

        <div className="react-admin-table-scroll">
          <Table
            rowKey="code"
            columns={columns}
            dataSource={filteredRows}
            loading={loading}
            pagination={{ pageSize: 20, showSizeChanger: true }}
            rowSelection={{ selectedRowKeys: selectedCounselorCodes, onChange: setSelectedCounselorCodes, preserveSelectedRowKeys: true }}
            scroll={{ x: 1320 }}
            locale={{ emptyText: '当前筛选条件下没有顾问。' }}
          />
        </div>
      </Card>

      <Modal
        title={editingRow ? '编辑顾问' : '新增顾问'}
        open={editorOpen}
        onCancel={() => setEditorOpen(false)}
        onOk={() => form.submit()}
        confirmLoading={saving}
        okText="保存"
        cancelText="取消"
      >
        <Form form={form} layout="vertical" onFinish={submitCounselor} initialValues={{ active: true }}>
          <Form.Item name="originalCode" hidden><Input /></Form.Item>
          <Form.Item name="code" label="顾问 Code" rules={[{ required: true, message: '请填写顾问 Code。' }, { pattern: /^[A-Za-z0-9]{1,16}$/, message: '顾问 Code 需为 1-16 位字母或数字。' }]}>
            <Input maxLength={16} />
          </Form.Item>
          <Form.Item name="name" label="顾问姓名" rules={[{ required: true, message: '请填写顾问姓名。' }]}>
            <Input maxLength={128} />
          </Form.Item>
          <Form.Item name="remarks" label="备注">
            <Input.TextArea rows={3} />
          </Form.Item>
          <Form.Item name="active" label="启用状态" valuePropName="checked">
            <Switch checkedChildren="启用" unCheckedChildren="停用" />
          </Form.Item>
        </Form>
      </Modal>

      <Modal
        title="报名表通道"
        open={channelRow !== null}
        onCancel={() => setChannelRow(null)}
        onOk={submitChannels}
        confirmLoading={saving}
        okText="保存报名表"
        cancelText="取消"
      >
        <Space direction="vertical" size={12} className="react-admin-modal-stack">
          <Text type="secondary">{channelRow ? `${channelRow.code} - ${channelRow.name || channelRow.code}` : ''}</Text>
          <Select
            mode="multiple"
            value={selectedChannelKeys}
            options={(data?.channels ?? []).map((channel) => ({
              value: channel.key,
              label: `${channel.name}${channel.description ? ` - ${channel.description}` : ''}`
            }))}
            onChange={setSelectedChannelKeys}
            placeholder="选择该顾问可以进入的报名表"
          />
          <Text type="secondary">如果选择多个报名表，学生扫码后会先选择要填写的报名表。</Text>
        </Space>
      </Modal>

      <Modal
        title="批量设置报名表"
        open={batchChannelOpen}
        onCancel={() => setBatchChannelOpen(false)}
        onOk={submitBatchChannels}
        confirmLoading={saving}
        okText="保存到已选顾问"
        cancelText="取消"
      >
        <Space direction="vertical" size={12} className="react-admin-modal-stack">
          <Text type="secondary">已选 {selectedCounselorCodes.length} 个顾问。保存后会覆盖这些顾问当前的报名表通道。</Text>
          <Select
            mode="multiple"
            value={batchChannelKeys}
            options={(data?.channels ?? []).map((channel) => ({
              value: channel.key,
              label: `${channel.name}${channel.description ? ` - ${channel.description}` : ''}`
            }))}
            onChange={setBatchChannelKeys}
            placeholder="选择这些顾问可以进入的报名表"
          />
          <Text type="secondary">如果选择多个报名表，学生扫码后会先选择要填写的报名表。</Text>
        </Space>
      </Modal>
    </section>
  );
}
