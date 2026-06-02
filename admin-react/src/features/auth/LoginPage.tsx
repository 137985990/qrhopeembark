import { Alert, Button, Form, Input, Spin, Typography, message } from 'antd';
import { LoginOutlined } from '@ant-design/icons';
import { useEffect, useState } from 'react';
import { fetchLoginContext, loginAccount } from '../../api';

const { Text, Title } = Typography;

export function LoginPage() {
  const [csrfToken, setCsrfToken] = useState('');
  const [notice, setNotice] = useState('');
  const [loading, setLoading] = useState(true);
  const [submitting, setSubmitting] = useState(false);
  const [messageApi, contextHolder] = message.useMessage();

  useEffect(() => {
    fetchLoginContext()
      .then((payload) => {
        setCsrfToken(payload.csrfToken);
        setNotice(payload.notice || '');
      })
      .catch((error: Error) => messageApi.error(error.message))
      .finally(() => setLoading(false));
  }, []);

  const submit = async (values: { username: string; password: string }) => {
    setSubmitting(true);
    try {
      const response = await loginAccount({ ...values, csrfToken });
      window.location.href = response.redirectUrl;
    } catch (error) {
      messageApi.error((error as Error).message);
    } finally {
      setSubmitting(false);
    }
  };

  if (loading) {
    return (
      <main className="public-shell login-shell react-public-shell">
        {contextHolder}
        <section className="glass-card login-card react-public-loading">
          <Spin />
        </section>
      </main>
    );
  }

  return (
    <main className="public-shell login-shell react-public-shell">
      {contextHolder}
      <section className="public-grid login-grid">
        <article className="public-hero login-panel">
          <span className="eyebrow">恒点学术科研项目</span>
          <h1>统一登录入口</h1>
          <p className="login-copy">
            顾问直接使用自己的 <strong>code</strong> 登录，例如 <strong>LVS</strong>、<strong>HBC</strong>、<strong>BLG</strong>。顾问默认密码为 <strong>123456</strong>，首次登录后必须修改密码。
          </p>
          <ul className="login-list">
            <li>管理员可查看全部顾问、扫码统计和报名数据。</li>
            <li>顾问登录后仅查看自己的二维码、扫码数据和报名数据。</li>
            <li>学生扫码后根据顾问配置进入对应报名表。</li>
          </ul>
        </article>

        <article className="glass-card login-card">
          <div>
            <span className="eyebrow">账号登录</span>
            <Title level={2}>欢迎回来</Title>
            <Text type="secondary">管理员和顾问账号都从这里进入系统。</Text>
          </div>

          {notice !== '' ? <Alert type="success" showIcon message={notice} /> : null}

          <Form layout="vertical" onFinish={submit} requiredMark={false}>
            <Form.Item label="账号 / 顾问 Code" name="username" rules={[{ required: true, message: '请输入账号或顾问 Code。' }]}>
              <Input autoComplete="username" />
            </Form.Item>
            <Form.Item label="密码" name="password" rules={[{ required: true, message: '请输入密码。' }]}>
              <Input.Password autoComplete="current-password" />
            </Form.Item>
            <Button block type="primary" htmlType="submit" icon={<LoginOutlined />} loading={submitting}>
              立即登录
            </Button>
          </Form>
        </article>
      </section>
    </main>
  );
}
