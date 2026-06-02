import { Button, Card, DatePicker, Input, Select, Space, Statistic, Table, Tag, Typography, message } from 'antd';
import type { ColumnsType } from 'antd/es/table';
import { CopyOutlined, ExportOutlined, LinkOutlined } from '@ant-design/icons';
import dayjs from 'dayjs';
import { useEffect, useMemo, useState } from 'react';
import { AdminContext, CounselorDashboardFilters, CounselorDashboardResponse, CounselorDashboardSubmission, fetchCounselorDashboard } from '../../api';

const { Paragraph, Text, Title } = Typography;

type Props = {
  context: AdminContext;
};

function CounselorTrend({ data }: { data: CounselorDashboardResponse['history'] }) {
  const maxValue = Math.max(1, ...data.map((item) => item.submissionCount));
  return (
    <div className="react-admin-trend">
      <div className="react-admin-trend-bars">
        {data.map((item) => (
          <div className="react-admin-trend-item" key={item.month}>
            <strong>{item.submissionCount}</strong>
            <div className="react-admin-trend-track">
              <span style={{ height: `${Math.max(8, (item.submissionCount / maxValue) * 100)}%` }} />
            </div>
            <Text type="secondary">{item.month}</Text>
          </div>
        ))}
      </div>
      <div className="react-admin-trend-legend">
        <Tag>报名数趋势</Tag>
      </div>
    </div>
  );
}

export function CounselorDashboardPage({ context }: Props) {
  const [data, setData] = useState<CounselorDashboardResponse | null>(null);
  const [filters, setFilters] = useState<CounselorDashboardFilters>({});
  const [loading, setLoading] = useState(false);
  const [messageApi, contextHolder] = message.useMessage();

  const loadDashboard = (nextFilters: CounselorDashboardFilters = filters) => {
    setLoading(true);
    fetchCounselorDashboard(nextFilters)
      .then((payload) => {
        setData(payload);
        setFilters({ month: payload.filters.month, channel: payload.filters.channel });
      })
      .catch((error: Error) => messageApi.error(error.message))
      .finally(() => setLoading(false));
  };

  useEffect(() => {
    loadDashboard(filters);
  }, []);

  const copyLink = async () => {
    if (!data?.publicLink) {
      return;
    }
    try {
      await navigator.clipboard.writeText(data.publicLink);
      messageApi.success('链接已复制。');
    } catch {
      messageApi.error('复制失败，请手动复制。');
    }
  };

  const columns = useMemo<ColumnsType<CounselorDashboardSubmission>>(
    () => [
      { title: '报名编号', dataIndex: 'submissionNo', fixed: 'left', width: 130, render: (value: string) => <Tag>{value}</Tag> },
      { title: '表单月份', dataIndex: 'formMonth', width: 110 },
      { title: '通道', dataIndex: 'channelName', width: 150 },
      { title: '提交时间', dataIndex: 'submittedAt', width: 170 },
      { title: '报名内容', dataIndex: 'answerSummary', ellipsis: true, render: (value: string) => <Paragraph className="react-admin-answer-summary">{value || '无内容'}</Paragraph> }
    ],
    []
  );

  const totals = data?.totals;

  return (
    <section className="react-admin-section" id="counselor-dashboard">
      {contextHolder}
      <div className="react-admin-section-head">
        <div>
          <Title level={2}>顾问工作台</Title>
          <Text type="secondary">查看你的二维码、扫码统计、月度趋势和报名记录。</Text>
        </div>
        <Space wrap>
          <Button href={data?.exportUrl} icon={<ExportOutlined />}>
            导出报名表
          </Button>
        </Space>
      </div>

      <div className="react-admin-counselor-dashboard-grid">
        <Card title="我的二维码">
          <Space direction="vertical" size={12} className="react-admin-form-stack">
            <div className="react-admin-counselor-qr">
              {data?.qrImageUrl ? <img src={data.qrImageUrl} alt={`${data.profile.code} 二维码`} /> : null}
              <div>
                <Tag color="blue">{data?.profile.code ?? context.displayName}</Tag>
                <Paragraph type="secondary">{data?.profile.name || context.displayName}</Paragraph>
              </div>
            </div>
            <Input value={data?.publicLink ?? ''} readOnly />
            <Space wrap>
              <Button icon={<CopyOutlined />} onClick={copyLink}>复制链接</Button>
              <Button type="primary" icon={<LinkOutlined />} href={data?.publicLink} target="_blank" rel="noopener">打开报名页</Button>
            </Space>
          </Space>
        </Card>

        <div className="react-admin-stat-grid react-admin-counselor-stat-grid">
          <Card><Statistic title="累计唯一扫码" value={totals?.unique ?? 0} loading={loading} /></Card>
          <Card><Statistic title="累计总扫码" value={totals?.raw ?? 0} loading={loading} /></Card>
          <Card><Statistic title="累计报名数" value={totals?.submissions ?? 0} loading={loading} /></Card>
          <Card><Statistic title="本月唯一扫码" value={totals?.monthUnique ?? 0} loading={loading} /></Card>
          <Card><Statistic title="本月总扫码" value={totals?.monthRaw ?? 0} loading={loading} /></Card>
          <Card><Statistic title="本月报名数" value={totals?.monthSubmissions ?? 0} loading={loading} /></Card>
        </div>
      </div>

      <Card title="我的报名数据">
        <Space direction="vertical" size={14} className="react-admin-form-stack">
          <div className="react-admin-report-toolbar">
            <div className="react-admin-filter-item">
              <span>月份</span>
              <DatePicker
                picker="month"
                value={filters.month ? dayjs(filters.month, 'YYYY-MM') : null}
                onChange={(_, value) => loadDashboard({ ...filters, month: value })}
                allowClear={false}
              />
            </div>
            <div className="react-admin-filter-item">
              <span>通道</span>
              <Select
                value={filters.channel ?? ''}
                options={[
                  { value: '', label: '全部通道' },
                  ...(data?.options.channels ?? []).map((item) => ({ value: item.key, label: item.name }))
                ]}
                onChange={(value) => loadDashboard({ ...filters, channel: value })}
              />
            </div>
          </div>
          <Table
            rowKey="submissionNo"
            columns={columns}
            dataSource={data?.submissions ?? []}
            loading={loading}
            pagination={{ pageSize: 10, showSizeChanger: true }}
            scroll={{ x: 860 }}
            locale={{ emptyText: '当前筛选条件暂时还没有报名记录。' }}
          />
        </Space>
      </Card>

      <Card title="近 6 个月趋势">
        <CounselorTrend data={data?.history ?? []} />
      </Card>
    </section>
  );
}
