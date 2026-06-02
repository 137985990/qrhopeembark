import { Alert, Button, Card, Form, Input, Space, Typography, message } from 'antd';
import { LockOutlined, SaveOutlined } from '@ant-design/icons';
import { useState } from 'react';
import { AdminContext, changePassword } from '../../api';

const { Text, Title } = Typography;

type Props = {
  context: AdminContext;
};

type PasswordForm = {
  currentPassword: string;
  newPassword: string;
  confirmPassword: string;
};

export function ChangePasswordPage({ context }: Props) {
  const [loading, setLoading] = useState(false);
  const [messageApi, contextHolder] = message.useMessage();

  const submit = async (values: PasswordForm) => {
    setLoading(true);
    try {
      const result = await changePassword(values, context.csrfToken);
      messageApi.success(result.message || '密码已更新。');
      window.location.href = result.redirectUrl || (context.role === 'admin' ? context.adminPath : context.paths.dashboard);
    } catch (error) {
      messageApi.error((error as Error).message);
    } finally {
      setLoading(false);
    }
  };

  return (
    <section className="react-admin-section react-admin-account-section">
      {contextHolder}
      <div className="react-admin-section-head">
        <div>
          <Title level={2}>修改密码</Title>
          <Text type="secondary">更新当前登录账号的密码。新密码至少 6 位，不能与当前密码相同。</Text>
        </div>
      </div>

      <Card className="react-admin-account-card">
        <Space direction="vertical" size={16} className="react-admin-form-stack">
          <Alert
            showIcon
            type="info"
            message={context.role === 'admin' ? '当前账号：管理员' : `当前账号：${context.displayName || '顾问'}`}
          />
          <Form layout="vertical" onFinish={submit} autoComplete="off">
            <Form.Item name="currentPassword" label="当前密码" rules={[{ required: true, message: '请输入当前密码。' }]}>
              <Input.Password prefix={<LockOutlined />} autoComplete="current-password" />
            </Form.Item>
            <Form.Item name="newPassword" label="新密码" rules={[{ required: true, message: '请输入新密码。' }, { min: 6, message: '新密码至少需要 6 位。' }]}>
              <Input.Password prefix={<LockOutlined />} autoComplete="new-password" />
            </Form.Item>
            <Form.Item
              name="confirmPassword"
              label="确认新密码"
              dependencies={['newPassword']}
              rules={[
                { required: true, message: '请再次输入新密码。' },
                ({ getFieldValue }) => ({
                  validator(_, value) {
                    if (!value || getFieldValue('newPassword') === value) {
                      return Promise.resolve();
                    }
                    return Promise.reject(new Error('两次输入的新密码不一致。'));
                  }
                })
              ]}
            >
              <Input.Password prefix={<LockOutlined />} autoComplete="new-password" />
            </Form.Item>
            <Button type="primary" htmlType="submit" icon={<SaveOutlined />} loading={loading}>
              保存密码
            </Button>
          </Form>
        </Space>
      </Card>
    </section>
  );
}
