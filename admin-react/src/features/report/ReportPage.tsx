import { Button, Card, DatePicker, Empty, Progress, Space, Statistic, Table, Tag, Typography, message } from 'antd';
import type { ColumnsType } from 'antd/es/table';
import dayjs from 'dayjs';
import { useEffect, useMemo, useState } from 'react';
import { AdminContext, ReportCounselorRow, ReportFilters, ReportResponse, ReportSeries, fetchReport } from '../../api';

const { Text, Title } = Typography;

type Props = {
  context: AdminContext;
  dataLoader?: (filters?: ReportFilters) => Promise<ReportResponse>;
  title?: string;
  description?: string;
  tableTitle?: string;
};

function formatPercent(value: number): string {
  return `${Math.round(value * 1000) / 10}%`;
}

function TrendBars({ months, series }: { months: string[]; series: ReportSeries[] }) {
  const monthlyTotals = months.map((month, index) => ({
    month,
    value: series.reduce((sum, item) => sum + (item.values[index] ?? 0), 0)
  }));
  const maxValue = Math.max(1, ...monthlyTotals.map((item) => item.value));

  if (series.length === 0) {
    return <Empty description="最近 6 个月暂无可展示的报名趋势。" />;
  }

  return (
    <div className="react-admin-trend">
      <div className="react-admin-trend-bars">
        {monthlyTotals.map((item) => (
          <div className="react-admin-trend-item" key={item.month}>
            <strong>{item.value}</strong>
            <div className="react-admin-trend-track">
              <span style={{ height: `${Math.max(8, (item.value / maxValue) * 100)}%` }} />
            </div>
            <Text type="secondary">{item.month}</Text>
          </div>
        ))}
      </div>
      <div className="react-admin-trend-legend">
        {series.map((item) => (
          <Tag key={item.code}>{item.code}</Tag>
        ))}
      </div>
    </div>
  );
}

export function ReportPage({
  context,
  dataLoader = fetchReport,
  title = '报表统计',
  description = '月报同时统计唯一扫码、总扫码、报名数和顾问转化率。',
  tableTitle = '顾问月度对比'
}: Props) {
  const [data, setData] = useState<ReportResponse | null>(null);
  const [filters, setFilters] = useState<ReportFilters>({});
  const [loading, setLoading] = useState(false);
  const [messageApi, contextHolder] = message.useMessage();

  const loadReport = (nextFilters: ReportFilters = filters) => {
    setLoading(true);
    dataLoader(nextFilters)
      .then((payload) => {
        setData(payload);
        setFilters({ month: payload.month.selected });
      })
      .catch((error: Error) => messageApi.error(error.message))
      .finally(() => setLoading(false));
  };

  useEffect(() => {
    loadReport(filters);
  }, []);

  const applyMonthFilter = (month: string) => {
    if (month === '') {
      return;
    }

    const nextFilters = { month };
    setFilters(nextFilters);
    loadReport(nextFilters);
  };

  const columns = useMemo<ColumnsType<ReportCounselorRow>>(
    () => [
      {
        title: '顾问',
        dataIndex: 'code',
        fixed: 'left',
        width: 120,
        sorter: (a, b) => a.code.localeCompare(b.code),
        defaultSortOrder: 'ascend',
        render: (value: string, row) => (
          <Space direction="vertical" size={2}>
            <Tag color="blue">{value}</Tag>
            {row.name ? <Text type="secondary">{row.name}</Text> : null}
          </Space>
        )
      },
      {
        title: `${data?.month.selected ?? '本月'} 唯一扫码`,
        dataIndex: 'currentUnique',
        width: 150,
        sorter: (a, b) => a.currentUnique - b.currentUnique
      },
      {
        title: `${data?.month.selected ?? '本月'} 总扫码`,
        dataIndex: 'currentRaw',
        width: 145,
        sorter: (a, b) => a.currentRaw - b.currentRaw
      },
      {
        title: `${data?.month.selected ?? '本月'} 报名数`,
        dataIndex: 'currentSubmissions',
        width: 145,
        sorter: (a, b) => a.currentSubmissions - b.currentSubmissions
      },
      {
        title: '转化率',
        dataIndex: 'conversionRate',
        width: 130,
        sorter: (a, b) => a.conversionRate - b.conversionRate,
        render: (value: number) => formatPercent(value)
      },
      {
        title: `${data?.month.previous ?? '上月'} 唯一扫码`,
        dataIndex: 'previousUnique',
        width: 150,
        sorter: (a, b) => a.previousUnique - b.previousUnique
      },
      {
        title: `${data?.month.previous ?? '上月'} 总扫码`,
        dataIndex: 'previousRaw',
        width: 145,
        sorter: (a, b) => a.previousRaw - b.previousRaw
      },
      {
        title: `${data?.month.previous ?? '上月'} 报名数`,
        dataIndex: 'previousSubmissions',
        width: 145,
        sorter: (a, b) => a.previousSubmissions - b.previousSubmissions
      }
    ],
    [data?.month.previous, data?.month.selected]
  );

  const summary = data?.summary;
  const exportUrl = data?.exportUrl ?? context.paths.report;

  return (
    <section className="react-admin-section">
      {contextHolder}
      <div className="react-admin-section-head">
        <div>
          <Title level={2}>{title}</Title>
          <Text type="secondary">{description}</Text>
        </div>
        <Space wrap>
          <Button href={exportUrl}>导出报名表</Button>
        </Space>
      </div>

      <div className="react-admin-report-toolbar">
        <div className="react-admin-filter-item">
          <span>月份</span>
          <DatePicker
            picker="month"
            value={filters.month ? dayjs(filters.month, 'YYYY-MM') : null}
            onChange={(_, value) => applyMonthFilter(value)}
            allowClear={false}
          />
        </div>
        <Text type="secondary">
          对比月份：{data?.month.selected ?? '-'} vs {data?.month.previous ?? '-'}
        </Text>
      </div>

      <div className="react-admin-stat-grid">
        <Card>
          <Statistic title="本月唯一扫码" value={summary?.currentUnique ?? 0} loading={loading} />
          <Text type="secondary">上月：{summary?.previousUnique ?? 0}</Text>
        </Card>
        <Card>
          <Statistic title="本月总扫码" value={summary?.currentRaw ?? 0} loading={loading} />
          <Text type="secondary">上月：{summary?.previousRaw ?? 0}</Text>
        </Card>
        <Card>
          <Statistic title="本月报名数" value={summary?.currentSubmissions ?? 0} loading={loading} />
          <Text type="secondary">上月：{summary?.previousSubmissions ?? 0}</Text>
        </Card>
        <Card>
          <Statistic title="转化率" value={formatPercent(summary?.conversionRate ?? 0)} loading={loading} />
          <Progress percent={Math.min(100, Math.round((summary?.conversionRate ?? 0) * 1000) / 10)} showInfo={false} />
        </Card>
      </div>

      <Card title="报名数趋势">
        <TrendBars months={data?.chartMonths ?? []} series={data?.chartSeries ?? []} />
      </Card>

      <Card title={tableTitle} bodyStyle={{ padding: 0 }}>
        <Table
          rowKey="code"
          columns={columns}
          dataSource={data?.rows ?? []}
          loading={loading}
          pagination={{ pageSize: 20, showSizeChanger: true }}
          scroll={{ x: 1080 }}
          locale={{ emptyText: '当前月份暂无顾问报表数据。' }}
        />
      </Card>
    </section>
  );
}
