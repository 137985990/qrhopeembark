import { Alert, Button, Modal, Spin, Typography } from 'antd';
import { DownloadOutlined, HomeOutlined, RollbackOutlined } from '@ant-design/icons';
import { useEffect, useState } from 'react';
import { PublicSuccessResponse, fetchPublicSuccess } from '../../api';

const { Paragraph, Text, Title } = Typography;

export function PublicSuccessPage() {
  const [data, setData] = useState<PublicSuccessResponse | null>(null);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState('');
  const [meetingOpen, setMeetingOpen] = useState(false);

  useEffect(() => {
    fetchPublicSuccess()
      .then((payload) => {
        setData(payload);
        setError('');
      })
      .catch((caught: Error) => setError(caught.message))
      .finally(() => setLoading(false));
  }, []);

  if (loading) {
    return (
      <main className="public-shell react-public-shell">
        <section className="glass-card auth-card react-public-loading">
          <Spin />
        </section>
      </main>
    );
  }

  if (error !== '' || data === null) {
    return (
      <main className="public-shell react-public-shell">
        <section className="glass-card auth-card">
          <Alert type="error" showIcon message={error || '页面暂时不可用，请稍后再试。'} />
        </section>
      </main>
    );
  }

  const hasLinks =
    data.visibility.showPlanPdf ||
    (data.visibility.showPaperLinks && data.paperCases.length > 0) ||
    data.visibility.showWebsiteLink ||
    data.visibility.showMeetingInfo;
  const hasQr = data.visibility.showServiceQr || data.visibility.showGroupQr;

  return (
    <main className="public-shell react-public-shell">
      <section className="glass-card auth-card">
        <span className="eyebrow">{data.copy.eyebrow}</span>
        <Title level={1}>{data.copy.title}</Title>
        <Paragraph className="auth-copy">{data.copy.body}</Paragraph>

        <div className="success-grid">
          {hasLinks ? (
            <div className="surface success-react-section">
              <Title level={2}>后续资料与入口</Title>
              <div className="success-links">
                {data.visibility.showPlanPdf ? (
                  <div>
                    <strong>科研项目体系及1对1提升建议：</strong>
                    <a href={data.links.planPdfUrl} target="_blank" rel="noopener" download>
                      下载 PDF
                    </a>
                  </div>
                ) : null}
                {data.visibility.showPaperLinks && data.paperCases.length > 0 ? (
                  <div>
                    <strong>学生论文案例：</strong>
                    {data.paperCases.map((paperCase, index) => (
                      <span key={`${paperCase.url}-${index}`}>
                        {index > 0 ? ' / ' : ''}
                        <a href={paperCase.url} target="_blank" rel="noopener">
                          {paperCase.label}
                        </a>
                      </span>
                    ))}
                  </div>
                ) : null}
                {data.visibility.showWebsiteLink ? (
                  <div>
                    <strong>项目官网：</strong>
                    <a href={data.links.websiteUrl} target="_blank" rel="noopener">
                      前往
                    </a>
                  </div>
                ) : null}
                {data.visibility.showMeetingInfo ? (
                  <div className="meeting-info-block">
                    <strong>相关会议信息：</strong>
                    <Button size="small" onClick={() => setMeetingOpen(true)}>
                      {data.meetingInfo.label}
                    </Button>
                  </div>
                ) : null}
              </div>
            </div>
          ) : null}

          {hasQr ? (
            <div className="dual-qr-grid">
              {data.visibility.showServiceQr ? (
                <div className="surface group-qr-card">
                  <Title level={2}>专属客服微信二维码</Title>
                  <Text type="secondary">扫描后可直接联系对应客服人员，获取进一步咨询与安排。</Text>
                  <img src={data.assets.serviceQrUrl} alt="专属客服微信二维码" />
                </div>
              ) : null}

              {data.visibility.showGroupQr ? (
                <div className="surface group-qr-card">
                  <Title level={2}>微信群二维码</Title>
                  <Text type="secondary">扫描微信群二维码进群了解更多信息及后续日程安排。</Text>
                  <img src={data.assets.groupQrUrl} alt="微信群二维码" />
                </div>
              ) : null}
            </div>
          ) : null}
        </div>

        <div className="button-row">
          {data.visibility.showWebsiteLink ? (
            <Button type="primary" href={data.links.websiteUrl} target="_blank" rel="noopener" icon={<HomeOutlined />}>
              进入官网
            </Button>
          ) : null}
          {data.links.planPdfUrl && data.visibility.showPlanPdf ? (
            <Button href={data.links.planPdfUrl} target="_blank" rel="noopener" icon={<DownloadOutlined />}>
              下载 PDF
            </Button>
          ) : null}
          {data.links.returnFormUrl ? (
            <Button href={data.links.returnFormUrl} icon={<RollbackOutlined />}>
              返回报名页
            </Button>
          ) : null}
        </div>
      </section>

      <Modal title="相关会议信息" open={meetingOpen} onCancel={() => setMeetingOpen(false)} footer={<Button type="primary" onClick={() => setMeetingOpen(false)}>关闭</Button>}>
        <Paragraph className="react-success-meeting-message">{data.meetingInfo.message}</Paragraph>
      </Modal>
    </main>
  );
}
