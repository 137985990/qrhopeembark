import { Button, DatePicker, Drawer, Input, Pagination, Popconfirm, Select, Space, Table, Tag, Typography, message } from 'antd';
import type { ColumnsType } from 'antd/es/table';
import dayjs from 'dayjs';
import { useEffect, useMemo, useState } from 'react';
import { AdminContext, SubmissionFilters, SubmissionRow, SubmissionsResponse, deleteSubmission, fetchSubmissions } from '../../api';

const { Paragraph, Text, Title } = Typography;

type Props = {
  context: AdminContext;
};

export function SubmissionsPage({ context }: Props) {
  const [data, setData] = useState<SubmissionsResponse | null>(null);
  const [filters, setFilters] = useState<SubmissionFilters>({ page: 1, pageSize: 20 });
  const [loading, setLoading] = useState(false);
  const [selectedRow, setSelectedRow] = useState<SubmissionRow | null>(null);
  const [messageApi, contextHolder] = message.useMessage();

  const loadRows = (nextFilters: SubmissionFilters = filters) => {
    setLoading(true);
    fetchSubmissions(nextFilters)
      .then((payload) => {
        setData(payload);
        setFilters({
          month: payload.filters.month,
          counselor: payload.filters.counselor,
          channel: payload.filters.channel,
          search: payload.filters.search,
          page: payload.pagination.page,
          pageSize: payload.pagination.pageSize
        });
      })
      .catch((error: Error) => messageApi.error(error.message))
      .finally(() => setLoading(false));
  };

  useEffect(() => {
    loadRows(filters);
  }, []);

  const columns = useMemo<ColumnsType<SubmissionRow>>(
    () => [
      {
        title: '报名编号',
        dataIndex: 'submissionNo',
        fixed: 'left',
        width: 130,
        render: (value: string) => <Tag>{value}</Tag>
      },
      {
        title: '表单月份',
        dataIndex: 'formMonth',
        width: 110
      },
      {
        title: '通道',
        dataIndex: 'channelName',
        width: 150
      },
      {
        title: '提交时间',
        dataIndex: 'submittedAt',
        width: 170
      },
      {
        title: '顾问',
        dataIndex: 'counselorCode',
        width: 100,
        render: (value: string) => <Tag color="blue">{value}</Tag>
      },
      {
        title: '报名内容',
        dataIndex: 'answerSummary',
        ellipsis: true,
        render: (value: string) => <Paragraph className="react-admin-answer-summary">{value || '无内容'}</Paragraph>
      },
      {
        title: '操作',
        width: 150,
        fixed: 'right',
        render: (_, row) => (
          <Space>
            <Button size="small" onClick={() => setSelectedRow(row)}>
              详情
            </Button>
            <Popconfirm
              title="删除报名记录"
              description="删除后无法恢复。确认删除这一条报名记录？"
              okText="确认删除"
              cancelText="取消"
              onConfirm={async () => {
                await deleteSubmission(row.submissionNo, context.csrfToken);
                messageApi.success('报名记录已删除');
                loadRows(filters);
              }}
            >
              <Button danger size="small">
                删除
              </Button>
            </Popconfirm>
          </Space>
        )
      }
    ],
    [context.csrfToken, filters, messageApi]
  );

  const applyFilters = () => {
    loadRows({ ...filters, page: 1 });
  };

  const exportUrl = data?.exportUrl ?? context.paths.submissions;

  return (
    <section className="react-admin-section">
      {contextHolder}
      <div className="react-admin-section-head">
        <div>
          <Title level={2}>报名记录</Title>
          <Text type="secondary">按月份、顾问、通道和关键词筛选报名数据。删除仍然逐条确认。</Text>
        </div>
        <Button href={exportUrl} type="primary">
          导出报名表
        </Button>
      </div>

      <div className="react-admin-filterbar">
        <div className="react-admin-filter-item">
          <span>月份</span>
          <DatePicker
            picker="month"
            value={filters.month ? dayjs(filters.month, 'YYYY-MM') : null}
            onChange={(_, value) => setFilters((current) => ({ ...current, month: value }))}
            allowClear={false}
          />
        </div>
        <div className="react-admin-filter-item">
          <span>顾问</span>
          <Select
            value={filters.counselor ?? ''}
            options={[
              { value: '', label: '全部顾问' },
              ...(data?.options.counselors ?? []).map((item) => ({
                value: item.code,
                label: `${item.code}${item.name ? ` - ${item.name}` : ''}${item.active ? '' : '（停用）'}`
              }))
            ]}
            onChange={(value) => setFilters((current) => ({ ...current, counselor: value }))}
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
            onChange={(value) => setFilters((current) => ({ ...current, channel: value }))}
          />
        </div>
        <div className="react-admin-filter-item react-admin-filter-search">
          <span>关键词</span>
          <Input
            value={filters.search ?? ''}
            placeholder="报名编号、顾问、报名内容"
            onChange={(event) => setFilters((current) => ({ ...current, search: event.target.value }))}
            onPressEnter={applyFilters}
          />
        </div>
        <Button type="primary" onClick={applyFilters}>
          查看
        </Button>
      </div>

      <Table
        rowKey="submissionNo"
        columns={columns}
        dataSource={data?.rows ?? []}
        loading={loading}
        pagination={false}
        scroll={{ x: 980 }}
        locale={{ emptyText: '当前筛选条件暂时还没有报名记录。' }}
      />

      <Pagination
        className="react-admin-pagination"
        current={data?.pagination.page ?? 1}
        pageSize={data?.pagination.pageSize ?? 20}
        total={data?.pagination.total ?? 0}
        showSizeChanger
        showTotal={(total) => `共 ${total} 条`}
        onChange={(page, pageSize) => loadRows({ ...filters, page, pageSize })}
      />

      <Drawer title="报名详情" open={selectedRow !== null} onClose={() => setSelectedRow(null)} width={560}>
        {selectedRow ? (
          <Space direction="vertical" size={16} className="react-admin-detail">
            <div><Text type="secondary">报名编号</Text><strong>{selectedRow.submissionNo}</strong></div>
            <div><Text type="secondary">表单月份</Text><strong>{selectedRow.formMonth}</strong></div>
            <div><Text type="secondary">通道</Text><strong>{selectedRow.channelName}</strong></div>
            <div><Text type="secondary">顾问</Text><strong>{selectedRow.counselorCode}</strong></div>
            <div><Text type="secondary">提交时间</Text><strong>{selectedRow.submittedAt}</strong></div>
            <div>
              <Text type="secondary">报名内容</Text>
              <pre className="react-admin-answer-detail">{selectedRow.answerSummary || '无内容'}</pre>
            </div>
          </Space>
        ) : null}
      </Drawer>
    </section>
  );
}
