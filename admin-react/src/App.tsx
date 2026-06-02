import { Alert, ConfigProvider, Layout, Menu, Select, Spin } from 'antd';
import type { MenuProps } from 'antd';
import { DashboardOutlined, DatabaseOutlined, FormOutlined, LockOutlined, LogoutOutlined, MailOutlined, TeamOutlined } from '@ant-design/icons';
import zhCN from 'antd/locale/zh_CN';
import { useEffect, useMemo, useState } from 'react';
import { AdminContext, fetchAccountContext, fetchAccountReport, fetchAdminContext } from './api';
import { LoginPage } from './features/auth/LoginPage';
import { ChangePasswordPage } from './features/account/ChangePasswordPage';
import { ChannelsPage } from './features/channels/ChannelsPage';
import { CounselorsPage } from './features/counselors/CounselorsPage';
import { CounselorDashboardPage } from './features/counselorDashboard/CounselorDashboardPage';
import { FormSettingsPage } from './features/forms/FormSettingsPage';
import { MailCampaignsPage } from './features/mailCampaigns/MailCampaignsPage';
import { PostSubmitPage } from './features/postSubmit/PostSubmitPage';
import { PublicIntakePage } from './features/publicIntake/PublicIntakePage';
import { PublicSuccessPage } from './features/publicSuccess/PublicSuccessPage';
import { ReportPage } from './features/report/ReportPage';
import { SubmissionsPage } from './features/submissions/SubmissionsPage';
import './styles.css';

const { Content, Sider } = Layout;

const liveFeatures: AdminContext['features'] = [
  {
    key: 'submissions',
    name: '报名记录',
    stage: '已上线',
    status: '可用',
    description: '服务端分页、筛选、详情、逐条删除和导出。'
  },
  {
    key: 'report',
    name: '报表统计',
    stage: '已上线',
    status: '可用',
    description: '月度统计、趋势、顾问排名和转化率。'
  },
  {
    key: 'counselors',
    name: '顾问管理',
    stage: '已上线',
    status: '可用',
    description: '顾问账号、二维码链接、密码重置和通道分配。'
  },
  {
    key: 'channels',
    name: '通道管理',
    stage: '已上线',
    status: '可用',
    description: '通道列表、新建编辑、启用停用和默认通道。'
  },
  {
    key: 'forms',
    name: '报名表设置',
    stage: '已上线',
    status: '可用',
    description: '简化 Google Form 风格的动态表单编辑器。'
  },
  {
    key: 'postSubmit',
    name: '提交后内容',
    stage: '已上线',
    status: '可用',
    description: '成功页、素材、相关会议信息和预览。'
  },
  {
    key: 'mailCampaigns',
    name: '邮件',
    stage: '已上线',
    status: '可用',
    description: '自动回复、模板、收件人筛选、测试邮件、队列发送和发送日志。'
  },
  {
    key: 'changePassword',
    name: '修改密码',
    stage: '已上线',
    status: '可用',
    description: '修改当前登录账号密码。'
  }
];

const iconByKey: Record<string, JSX.Element> = {
  submissions: <DatabaseOutlined />,
  report: <DatabaseOutlined />,
  counselors: <TeamOutlined />,
  channels: <TeamOutlined />,
  forms: <FormOutlined />,
  postSubmit: <FormOutlined />,
  mailCampaigns: <MailOutlined />,
  changePassword: <LockOutlined />
};

const moduleHashByKey: Record<string, string> = {
  report: 'report',
  counselors: 'counselors',
  channels: 'channels',
  forms: 'forms',
  postSubmit: 'post-submit',
  mailCampaigns: 'mail-campaigns',
  submissions: 'submissions',
  changePassword: 'change-password'
};

const hashToModuleKey: Record<string, string> = Object.fromEntries(
  Object.entries(moduleHashByKey).map(([key, hash]) => [hash, key])
);

const moduleOrder = ['report', 'counselors', 'channels', 'forms', 'postSubmit', 'mailCampaigns', 'submissions', 'changePassword'];

function AdminBrand() {
  return (
    <div className="react-admin-brand" aria-label="HD学术 招生后台">
      <span className="react-admin-brand-mark">HD</span>
      <span className="react-admin-brand-text">
        <strong>HD学术</strong>
        <small>招生后台</small>
      </span>
    </div>
  );
}

function adminMenuItems(features: AdminContext['features']): MenuProps['items'] {
  return features.map((feature) => ({
    key: feature.key,
    icon: iconByKey[feature.key],
    label: feature.name
  }));
}

function StandaloneMenu({ links, active }: { links: Array<{ key: string; label: string; href: string; icon: JSX.Element }>; active: string }) {
  const menuItems: MenuProps['items'] = links.map((link) => ({
    key: link.key,
    icon: link.icon,
    label: link.label
  }));

  return (
    <Menu
      className="react-admin-menu"
      mode="inline"
      selectedKeys={[active]}
      items={menuItems}
      onClick={({ key }) => {
        const target = links.find((link) => link.key === key);
        if (target) {
          window.location.href = target.href;
        }
      }}
    />
  );
}

type StandalonePageShellProps = {
  context: AdminContext;
  active: 'dashboard' | 'report' | 'change-password';
  children: JSX.Element;
};

function StandalonePageShell({ context, active, children }: StandalonePageShellProps) {
  const basePath = context.basePath || '/qr-redirect';
  const isAdmin = context.role === 'admin';
  const links = isAdmin
    ? [
        { key: 'dashboard', label: 'React 后台', href: `${basePath}/admin/react-admin.php#report`, icon: <DashboardOutlined /> },
        { key: 'report', label: '月度报表', href: `${basePath}/report.php`, icon: <DatabaseOutlined /> },
        { key: 'change-password', label: '修改密码', href: `${basePath}/admin/react-admin.php#change-password`, icon: <LockOutlined /> },
        { key: 'logout', label: '退出登录', href: `${basePath}/logout.php`, icon: <LogoutOutlined /> }
      ]
    : [
        { key: 'dashboard', label: '我的看板', href: context.paths.dashboard || `${basePath}/dashboard.php`, icon: <DashboardOutlined /> },
        { key: 'report', label: '月度报表', href: context.paths.report || `${basePath}/report.php`, icon: <DatabaseOutlined /> },
        { key: 'change-password', label: '修改密码', href: context.paths.changePassword || `${basePath}/change-password.php`, icon: <LockOutlined /> },
        { key: 'logout', label: '退出登录', href: `${basePath}/logout.php`, icon: <LogoutOutlined /> }
      ];

  return (
    <Layout className="react-admin-layout react-standalone-layout">
      <Content className="react-admin-content">
        <Layout className="react-admin-workbench">
          <Sider className="react-admin-module-menu" width={224}>
            <AdminBrand />
            <StandaloneMenu links={links} active={active} />
          </Sider>
          <div className="react-admin-mobile-module">
            <AdminBrand />
            <Select
              value={active}
              options={links.filter((link) => link.key !== 'logout').map((link) => ({ value: link.key, label: link.label }))}
              onChange={(key) => {
                const target = links.find((link) => link.key === key);
                if (target) {
                  window.location.href = target.href;
                }
              }}
            />
          </div>
          <main className="react-admin-module-main">{children}</main>
        </Layout>
      </Content>
    </Layout>
  );
}

function App() {
  const [context, setContext] = useState<AdminContext | null>(null);
  const [error, setError] = useState('');
  const [activeModule, setActiveModule] = useState('report');
  const mountMode = document.getElementById('react-admin-root')?.dataset.reactMode || 'admin';

  useEffect(() => {
    if (mountMode === 'intake' || mountMode === 'login' || mountMode === 'success') {
      return;
    }
    const contextLoader = mountMode === 'admin' ? fetchAdminContext : fetchAccountContext;
    contextLoader()
      .then(setContext)
      .catch((caught: Error) => setError(caught.message));
  }, [mountMode]);

  useEffect(() => {
    const syncFromHash = () => {
      const hash = window.location.hash.replace(/^#/, '');
      setActiveModule(hashToModuleKey[hash] || 'report');
    };
    syncFromHash();
    window.addEventListener('hashchange', syncFromHash);
    return () => window.removeEventListener('hashchange', syncFromHash);
  }, []);

  const features = context?.features ?? liveFeatures;
  const orderedFeatures = useMemo(
    () => moduleOrder.map((key) => features.find((feature) => feature.key === key)).filter((feature): feature is AdminContext['features'][number] => Boolean(feature)),
    [features]
  );

  const selectModule = (key: string) => {
    setActiveModule(key);
    window.location.hash = moduleHashByKey[key] || key;
  };

  const currentFeature = orderedFeatures.find((feature) => feature.key === activeModule) ?? orderedFeatures[0];

  if (mountMode === 'intake') {
    return (
      <ConfigProvider locale={zhCN} theme={{ token: { borderRadius: 8, colorPrimary: '#2563eb' } }}>
        <PublicIntakePage />
      </ConfigProvider>
    );
  }

  if (mountMode === 'login') {
    return (
      <ConfigProvider locale={zhCN} theme={{ token: { borderRadius: 8, colorPrimary: '#2563eb' } }}>
        <LoginPage />
      </ConfigProvider>
    );
  }

  if (mountMode === 'success') {
    return (
      <ConfigProvider locale={zhCN} theme={{ token: { borderRadius: 8, colorPrimary: '#2563eb' } }}>
        <PublicSuccessPage />
      </ConfigProvider>
    );
  }

  if (context !== null && mountMode === 'change-password') {
    return (
      <ConfigProvider locale={zhCN} theme={{ token: { borderRadius: 8, colorPrimary: '#2563eb' } }}>
        <StandalonePageShell context={context} active="change-password">
          <ChangePasswordPage context={context} />
        </StandalonePageShell>
      </ConfigProvider>
    );
  }

  if (context !== null && mountMode === 'counselor-dashboard') {
    return (
      <ConfigProvider locale={zhCN} theme={{ token: { borderRadius: 8, colorPrimary: '#2563eb' } }}>
        <StandalonePageShell context={context} active="dashboard">
          <CounselorDashboardPage context={context} />
        </StandalonePageShell>
      </ConfigProvider>
    );
  }

  if (context !== null && mountMode === 'report') {
    return (
      <ConfigProvider locale={zhCN} theme={{ token: { borderRadius: 8, colorPrimary: '#2563eb' } }}>
        <StandalonePageShell context={context} active="report">
          <ReportPage
            context={context}
            dataLoader={fetchAccountReport}
            title={context.role === 'admin' ? '全部顾问月报' : '我的月报'}
            description="月报同时统计唯一扫码、总扫码、报名数和转化率。"
            tableTitle={context.role === 'admin' ? '顾问月度对比' : '个人月度对比'}
          />
        </StandalonePageShell>
      </ConfigProvider>
    );
  }

  const moduleContent = currentFeature ? {
    report: <ReportPage context={context as AdminContext} />,
    counselors: <CounselorsPage context={context as AdminContext} />,
    channels: <ChannelsPage context={context as AdminContext} />,
    forms: <FormSettingsPage context={context as AdminContext} />,
    postSubmit: <PostSubmitPage context={context as AdminContext} />,
    mailCampaigns: <MailCampaignsPage context={context as AdminContext} />,
    submissions: <SubmissionsPage context={context as AdminContext} />,
    changePassword: <ChangePasswordPage context={context as AdminContext} />
  }[currentFeature.key] : null;

  return (
    <ConfigProvider locale={zhCN} theme={{ token: { borderRadius: 8, colorPrimary: '#2563eb' } }}>
      <Layout className="react-admin-layout">
        <Content className="react-admin-content">
          {error !== '' ? <Alert type="error" showIcon message={error} /> : null}
          {context === null && error === '' ? (
            <div className="react-admin-loading">
              <Spin />
            </div>
          ) : null}

          {context !== null ? (
            <Layout className="react-admin-workbench">
              <Sider className="react-admin-module-menu" width={224}>
                <AdminBrand />
                <Menu
                  className="react-admin-menu"
                  mode="inline"
                  selectedKeys={currentFeature ? [currentFeature.key] : []}
                  items={adminMenuItems(orderedFeatures)}
                  onClick={({ key }) => selectModule(String(key))}
                />
              </Sider>
              <div className="react-admin-mobile-module">
                <AdminBrand />
                <Select
                  value={currentFeature?.key}
                  options={orderedFeatures.map((feature) => ({ value: feature.key, label: feature.name }))}
                  onChange={selectModule}
                />
              </div>
              <main className="react-admin-module-main">
                {moduleContent}
              </main>
            </Layout>
          ) : null}
        </Content>
      </Layout>
    </ConfigProvider>
  );
}

export default App;
