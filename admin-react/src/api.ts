export type AdminContext = {
  role: string;
  displayName: string;
  csrfToken: string;
  basePath: string;
  adminPath: string;
  paths: Record<string, string>;
  features: Array<{
    key: string;
    name: string;
    stage: string;
    status: string;
    description: string;
    legacyPath?: string;
  }>;
};

export type ChangePasswordPayload = {
  currentPassword: string;
  newPassword: string;
  confirmPassword: string;
};

export type ChangePasswordResponse = {
  ok: boolean;
  message: string;
  redirectUrl: string;
  error?: string;
};

export type LoginContextResponse = {
  ok: boolean;
  csrfToken: string;
  notice: string;
  basePath: string;
  error?: string;
};

export type LoginResponse = {
  ok: boolean;
  role?: string;
  redirectUrl: string;
  error?: string;
};

export type CounselorDashboardFilters = {
  month?: string;
  channel?: string;
};

export type CounselorDashboardSubmission = {
  submissionNo: string;
  formMonth: string;
  channelKey: string;
  channelName: string;
  answerSummary: string;
  submittedAt: string;
};

export type CounselorDashboardResponse = {
  ok: boolean;
  profile: {
    code: string;
    name: string;
    remarks: string;
  };
  totals: {
    unique: number;
    raw: number;
    submissions: number;
    monthUnique: number;
    monthRaw: number;
    monthSubmissions: number;
  };
  history: Array<{
    month: string;
    uniqueCount: number;
    rawCount: number;
    submissionCount: number;
  }>;
  submissions: CounselorDashboardSubmission[];
  filters: {
    month: string;
    channel: string;
  };
  options: {
    months: string[];
    channels: Array<{ key: string; name: string }>;
  };
  publicLink: string;
  qrImageUrl: string;
  exportUrl: string;
  error?: string;
};

export type SubmissionFilters = {
  month?: string;
  counselor?: string;
  channel?: string;
  search?: string;
  page?: number;
  pageSize?: number;
};

export type SubmissionRow = {
  submissionNo: string;
  formMonth: string;
  channelKey: string;
  channelName: string;
  counselorCode: string;
  answerSummary: string;
  submittedAt: string;
};

export type SubmissionsResponse = {
  ok: boolean;
  rows: SubmissionRow[];
  pagination: {
    page: number;
    pageSize: number;
    total: number;
  };
  filters: {
    month: string;
    counselor: string;
    channel: string;
    search: string;
  };
  options: {
    months: string[];
    counselors: Array<{ code: string; name: string; active: boolean }>;
    channels: Array<{ key: string; name: string }>;
  };
  exportUrl: string;
  error?: string;
};

export type ReportFilters = {
  month?: string;
};

export type ReportMetricSummary = {
  currentUnique: number;
  currentRaw: number;
  currentSubmissions: number;
  previousUnique: number;
  previousRaw: number;
  previousSubmissions: number;
  conversionRate: number;
};

export type ReportCounselorRow = ReportMetricSummary & {
  code: string;
  name: string;
  remarks: string;
};

export type ReportSeries = {
  code: string;
  name: string;
  values: number[];
};

export type ReportResponse = {
  ok: boolean;
  month: {
    selected: string;
    previous: string;
  };
  summary: ReportMetricSummary;
  rows: ReportCounselorRow[];
  chartMonths: string[];
  chartSeries: ReportSeries[];
  exportUrl: string;
  error?: string;
};

export type PublicIntakeQuestion = {
  key: string;
  type: 'text' | 'textarea' | 'radio' | 'checkboxes' | 'select';
  label: string;
  placeholder: string;
  required: 'On' | 'Off';
  options: string[];
};

export type PublicIntakeChoice = {
  key: string;
  name: string;
  description: string;
};

export type PublicIntakeResponse = {
  ok: boolean;
  mode: 'chooser' | 'form';
  code: string;
  csrfToken: string;
  copy?: {
    eyebrow: string;
    title: string;
    description: string;
  };
  channelChoices?: PublicIntakeChoice[];
  channelKey?: string;
  channelName?: string;
  formMonth?: string;
  config?: {
    title: string;
    headline: string;
    description: string;
    show_advisor_code: 'On' | 'Off';
    advisor_label: string;
    showAdvisorCode: boolean;
    advisorLabel: string;
    introCards: IntroCard[];
    questions: PublicIntakeQuestion[];
  };
  error?: string;
};

export type PublicIntakeSubmitResponse = {
  ok: boolean;
  submissionNo?: string;
  successUrl?: string;
  error?: string;
};

export type PublicSuccessResponse = {
  ok: boolean;
  code: string;
  channelKey: string;
  channelName: string;
  submissionNo: string;
  copy: {
    eyebrow: string;
    title: string;
    body: string;
  };
  visibility: {
    showPlanPdf: boolean;
    showPaperLinks: boolean;
    showWebsiteLink: boolean;
    showServiceQr: boolean;
    showGroupQr: boolean;
    showMeetingInfo: boolean;
  };
  links: {
    planPdfUrl: string;
    websiteUrl: string;
    returnFormUrl: string;
  };
  paperCases: PaperCase[];
  meetingInfo: {
    label: string;
    message: string;
  };
  assets: {
    serviceQrUrl: string;
    groupQrUrl: string;
  };
  error?: string;
};

export type CounselorSummary = {
  counselorCount: number;
  activeCount: number;
  uniqueCount: number;
  rawCount: number;
  submissionCount: number;
};

export type CounselorRow = {
  code: string;
  name: string;
  remarks: string;
  active: boolean;
  lastLoginAt: string;
  mustChangePassword: boolean;
  uniqueCount: number;
  rawCount: number;
  submissionCount: number;
  publicLink: string;
  qrImageUrl: string;
  channelKeys: string[];
};

export type CounselorChannel = {
  key: string;
  name: string;
  description: string;
};

export type CounselorsResponse = {
  ok: boolean;
  summary: CounselorSummary;
  counselors: CounselorRow[];
  channels: CounselorChannel[];
  error?: string;
};

export type CounselorActionPayload = {
  action: 'saveCounselor' | 'toggleCounselor' | 'resetPassword' | 'saveCounselorChannels';
  code?: string;
  codes?: string[];
  channelKeys?: string[];
  counselor?: {
    originalCode?: string;
    code: string;
    name: string;
    remarks: string;
    active: boolean;
  };
};

export type ChannelRow = {
  key: string;
  name: string;
  description: string;
  active: boolean;
  isDefault: boolean;
  previewUrl: string;
};

export type ChannelsResponse = {
  ok: boolean;
  activeChannel: string;
  channels: ChannelRow[];
  error?: string;
};

export type ChannelActionPayload =
  | { action: 'saveActiveChannel'; activeChannel: string }
  | {
      action: 'saveChannel';
      channel: {
        originalKey?: string;
        key: string;
        name: string;
        description: string;
        active: boolean;
      };
    };

export type FormQuestion = {
  key: string;
  type: 'text' | 'textarea' | 'radio' | 'checkboxes' | 'select';
  label: string;
  placeholder: string;
  visible: 'On' | 'Off';
  required: 'On' | 'Off';
  options: string[];
};

export type IntroCard = {
  text: string;
  visible: 'On' | 'Off';
};

export type FormConfig = {
  title: string;
  headline: string;
  description: string;
  show_advisor_code: 'On' | 'Off';
  advisor_label: string;
  intro_cards: IntroCard[];
  questions: FormQuestion[];
};

export type FormSettingsResponse = {
  ok: boolean;
  selectedChannel: string;
  channels: Array<{ key: string; name: string }>;
  config: FormConfig;
  questionTypes: Record<string, string>;
  previewUrl: string;
  error?: string;
};

export type PaperCase = {
  label: string;
  url: string;
};

export type PostSubmitSettings = {
  success_title: string;
  success_body: string;
  show_plan_pdf: 'On' | 'Off';
  show_paper_links: 'On' | 'Off';
  paper_cases: PaperCase[];
  show_website_link: 'On' | 'Off';
  show_service_qr: 'On' | 'Off';
  show_group_qr: 'On' | 'Off';
  show_meeting_info: 'On' | 'Off';
  meeting_info_label: string;
  meeting_info_message: string;
  email_enabled: 'On' | 'Off';
  email_subject: string;
  email_intro: string;
  email_custom_body: string;
  email_include_plan_pdf: 'On' | 'Off';
  email_include_paper_links: 'On' | 'Off';
  email_include_website_link: 'On' | 'Off';
  email_include_service_qr: 'On' | 'Off';
  email_include_group_qr: 'On' | 'Off';
  email_include_meeting_info: 'On' | 'Off';
};

export type PostSubmitResponse = {
  ok: boolean;
  selectedChannel: string;
  channels: Array<{ key: string; name: string }>;
  settings: PostSubmitSettings;
  assets: {
    serviceQrUrl: string;
    groupQrUrl: string;
    planPdfUrl: string;
  };
  error?: string;
};

export type PostSubmitAssetType = 'service_qr' | 'group_qr' | 'plan_pdf';

export type PostSubmitUploadResponse = {
  ok: boolean;
  message: string;
  assets: PostSubmitResponse['assets'];
  error?: string;
};

export type MailTemplate = {
  id?: number;
  name: string;
  subject: string;
  htmlBody: string;
  textBody: string;
  active: boolean;
  createdAt?: string;
  updatedAt?: string;
};

export type MailRecipientFilters = {
  channel?: string;
  month?: string;
  counselor?: string;
  dateFrom?: string;
  dateTo?: string;
  search?: string;
};

export type MailRecipient = {
  submissionNo: string;
  formMonth: string;
  channelKey: string;
  channelName: string;
  counselorCode: string;
  recipientEmail: string;
  recipientName: string;
  submittedAt: string;
  answerSummary: string;
  variables: Record<string, string>;
};

export type MailRecipientStats = {
  matchingSubmissions: number;
  validUniqueEmails: number;
  duplicateEmails: number;
  missingEmails: number;
};

export type MailCampaign = {
  id: number;
  name: string;
  templateId: number;
  templateName: string;
  status: string;
  totalCount: number;
  pendingCount: number;
  sentCount: number;
  failedCount: number;
  createdBy: string;
  createdAt: string;
  updatedAt: string;
};

export type MailCampaignRecipient = {
  id: number;
  submissionNo: string;
  channelKey: string;
  counselorCode: string;
  recipientEmail: string;
  recipientName: string;
  status: string;
  attempts: number;
  lastError: string;
  sentAt: string;
  createdAt: string;
};

export type MailSendLogFilters = {
  source?: string;
  status?: string;
  dateFrom?: string;
  dateTo?: string;
  search?: string;
  page?: number;
  pageSize?: number;
};

export type MailSendLog = {
  id: number;
  source: string;
  status: string;
  recipientEmail: string;
  recipientName: string;
  subjectLine: string;
  submissionNo: string;
  counselorCode: string;
  channelKey: string;
  campaignId: number | null;
  campaignRecipientId: number | null;
  htmlBody: string;
  textBody: string;
  errorMessage: string;
  createdBy: string;
  createdAt: string;
};

export type MailSendLogsResponse = {
  ok: boolean;
  rows: MailSendLog[];
  pagination: {
    page: number;
    pageSize: number;
    total: number;
  };
  filters: {
    source: string;
    status: string;
    dateFrom: string;
    dateTo: string;
    search: string;
  };
  options: {
    sources: string[];
    statuses: string[];
  };
  error?: string;
};

async function readJsonPayload<T>(response: Response): Promise<T> {
  const text = await response.text();
  try {
    return JSON.parse(text) as T;
  } catch {
    throw new Error('服务器返回了非 JSON 内容，请刷新后重试。');
  }
}

export async function fetchAdminContext(): Promise<AdminContext> {
  const response = await fetch('/qr-redirect/api/admin/context.php', {
    credentials: 'same-origin',
    headers: {
      Accept: 'application/json'
    }
  });

  if (!response.ok) {
    throw new Error(`后台信息读取失败：${response.status}`);
  }

  return (await response.json()) as AdminContext;
}

export async function fetchAccountContext(): Promise<AdminContext> {
  const response = await fetch('/qr-redirect/api/account/context.php', {
    credentials: 'same-origin',
    headers: { Accept: 'application/json' }
  });

  if (!response.ok) {
    throw new Error(`账号信息读取失败：${response.status}`);
  }

  return (await response.json()) as AdminContext;
}

export async function fetchLoginContext(): Promise<LoginContextResponse> {
  const response = await fetch('/qr-redirect/api/auth/login-context.php', {
    credentials: 'same-origin',
    headers: { Accept: 'application/json' }
  });
  const payload = (await response.json()) as LoginContextResponse;
  if (!response.ok || payload.ok === false) {
    throw new Error(payload.error || `登录信息读取失败：${response.status}`);
  }
  return payload;
}

export async function loginAccount(payload: { username: string; password: string; csrfToken: string }): Promise<LoginResponse> {
  const response = await fetch('/qr-redirect/api/auth/login.php', {
    method: 'POST',
    credentials: 'same-origin',
    headers: { Accept: 'application/json', 'Content-Type': 'application/json' },
    body: JSON.stringify(payload)
  });
  const body = (await response.json()) as LoginResponse;
  if (!response.ok || body.ok === false) {
    throw new Error(body.error || `登录失败：${response.status}`);
  }
  return body;
}

export async function changePassword(payload: ChangePasswordPayload, csrfToken: string): Promise<ChangePasswordResponse> {
  const response = await fetch('/qr-redirect/api/admin/change-password.php', {
    method: 'POST',
    credentials: 'same-origin',
    headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-Token': csrfToken },
    body: JSON.stringify(payload)
  });
  const body = (await response.json()) as ChangePasswordResponse;
  if (!response.ok || body.ok === false) {
    throw new Error(body.error || `密码修改失败：${response.status}`);
  }
  return body;
}

export async function fetchCounselorDashboard(filters: CounselorDashboardFilters = {}): Promise<CounselorDashboardResponse> {
  const params = new URLSearchParams();
  Object.entries(filters).forEach(([key, value]) => {
    if (value !== undefined && value !== null && String(value) !== '') {
      params.set(key, String(value));
    }
  });

  const response = await fetch(`/qr-redirect/api/counselor/dashboard.php?${params.toString()}`, {
    credentials: 'same-origin',
    headers: { Accept: 'application/json' }
  });
  const payload = (await response.json()) as CounselorDashboardResponse;
  if (!response.ok || payload.ok === false) {
    throw new Error(payload.error || `顾问工作台读取失败：${response.status}`);
  }
  return payload;
}

export async function fetchSubmissions(filters: SubmissionFilters = {}): Promise<SubmissionsResponse> {
  const params = new URLSearchParams();
  Object.entries(filters).forEach(([key, value]) => {
    if (value !== undefined && value !== null && String(value) !== '') {
      params.set(key, String(value));
    }
  });

  const response = await fetch(`/qr-redirect/api/admin/submissions.php?${params.toString()}`, {
    credentials: 'same-origin',
    headers: {
      Accept: 'application/json'
    }
  });
  const payload = (await response.json()) as SubmissionsResponse;
  if (!response.ok || payload.ok === false) {
    throw new Error(payload.error || `报名记录读取失败：${response.status}`);
  }

  return payload;
}

export async function fetchReport(filters: ReportFilters = {}): Promise<ReportResponse> {
  const params = new URLSearchParams();
  Object.entries(filters).forEach(([key, value]) => {
    if (value !== undefined && value !== null && String(value) !== '') {
      params.set(key, String(value));
    }
  });

  const response = await fetch(`/qr-redirect/api/admin/report.php?${params.toString()}`, {
    credentials: 'same-origin',
    headers: {
      Accept: 'application/json'
    }
  });
  const payload = (await response.json()) as ReportResponse;
  if (!response.ok || payload.ok === false) {
    throw new Error(payload.error || `报表统计读取失败：${response.status}`);
  }

  return payload;
}

export async function fetchAccountReport(filters: ReportFilters = {}): Promise<ReportResponse> {
  const params = new URLSearchParams();
  Object.entries(filters).forEach(([key, value]) => {
    if (value !== undefined && value !== null && String(value) !== '') {
      params.set(key, String(value));
    }
  });

  const response = await fetch(`/qr-redirect/api/account/report.php?${params.toString()}`, {
    credentials: 'same-origin',
    headers: {
      Accept: 'application/json'
    }
  });
  const payload = (await response.json()) as ReportResponse;
  if (!response.ok || payload.ok === false) {
    throw new Error(payload.error || `报表统计读取失败：${response.status}`);
  }

  return payload;
}

export async function fetchPublicIntake(code: string, channel?: string): Promise<PublicIntakeResponse> {
  const params = new URLSearchParams({ c: code });
  if (channel) {
    params.set('channel', channel);
  }

  const response = await fetch(`/qr-redirect/api/public/intake.php?${params.toString()}`, {
    credentials: 'same-origin',
    headers: { Accept: 'application/json' }
  });
  const payload = await readJsonPayload<PublicIntakeResponse>(response);
  if (!response.ok || payload.ok === false) {
    throw new Error(payload.error || `报名页读取失败：${response.status}`);
  }

  return payload;
}

export async function submitPublicIntake(payload: {
  code: string;
  channelKey: string;
  csrfToken: string;
  answers: Record<string, string | string[]>;
}): Promise<PublicIntakeSubmitResponse> {
  const response = await fetch('/qr-redirect/api/public/intake-submit.php', {
    method: 'POST',
    credentials: 'same-origin',
    headers: { Accept: 'application/json', 'Content-Type': 'application/json' },
    body: JSON.stringify(payload)
  });
  const body = await readJsonPayload<PublicIntakeSubmitResponse>(response);
  if (!response.ok || body.ok === false) {
    throw new Error(body.error || `报名提交失败：${response.status}`);
  }

  return body;
}

export async function fetchPublicSuccess(): Promise<PublicSuccessResponse> {
  const response = await fetch(`/qr-redirect/api/public/success.php${window.location.search}`, {
    credentials: 'same-origin',
    headers: { Accept: 'application/json' }
  });
  const payload = await readJsonPayload<PublicSuccessResponse>(response);
  if (!response.ok || payload.ok === false) {
    throw new Error(payload.error || `提交成功页读取失败：${response.status}`);
  }
  return payload;
}

export async function fetchCounselors(): Promise<CounselorsResponse> {
  const response = await fetch('/qr-redirect/api/admin/counselors.php', {
    credentials: 'same-origin',
    headers: {
      Accept: 'application/json'
    }
  });
  const payload = (await response.json()) as CounselorsResponse;
  if (!response.ok || payload.ok === false) {
    throw new Error(payload.error || `顾问数据读取失败：${response.status}`);
  }

  return payload;
}

export async function runCounselorAction(payload: CounselorActionPayload, csrfToken: string): Promise<string> {
  const response = await fetch('/qr-redirect/api/admin/counselor-action.php', {
    method: 'POST',
    credentials: 'same-origin',
    headers: {
      Accept: 'application/json',
      'Content-Type': 'application/json',
      'X-CSRF-Token': csrfToken
    },
    body: JSON.stringify(payload)
  });
  const body = (await response.json()) as { ok: boolean; error?: string; message?: string };
  if (!response.ok || body.ok === false) {
    throw new Error(body.error || body.message || `顾问操作失败：${response.status}`);
  }

  return body.message || '操作已完成。';
}

export async function fetchFormSettings(channel?: string): Promise<FormSettingsResponse> {
  const params = new URLSearchParams();
  if (channel) {
    params.set('channel', channel);
  }

  const response = await fetch(`/qr-redirect/api/admin/form-settings.php?${params.toString()}`, {
    credentials: 'same-origin',
    headers: {
      Accept: 'application/json'
    }
  });
  const payload = (await response.json()) as FormSettingsResponse;
  if (!response.ok || payload.ok === false) {
    throw new Error(payload.error || `报名表设置读取失败：${response.status}`);
  }

  return payload;
}

export async function saveFormSettings(channel: string, config: FormConfig, csrfToken: string): Promise<FormConfig> {
  const response = await fetch('/qr-redirect/api/admin/form-settings-save.php', {
    method: 'POST',
    credentials: 'same-origin',
    headers: {
      Accept: 'application/json',
      'Content-Type': 'application/json',
      'X-CSRF-Token': csrfToken
    },
    body: JSON.stringify({ channel, config })
  });
  const payload = (await response.json()) as { ok: boolean; error?: string; message?: string; config?: FormConfig };
  if (!response.ok || payload.ok === false) {
    throw new Error(payload.error || payload.message || `报名表设置保存失败：${response.status}`);
  }

  return payload.config || config;
}

export async function fetchPostSubmitSettings(channel?: string): Promise<PostSubmitResponse> {
  const params = new URLSearchParams();
  if (channel) {
    params.set('channel', channel);
  }

  const response = await fetch(`/qr-redirect/api/admin/post-submit.php?${params.toString()}`, {
    credentials: 'same-origin',
    headers: {
      Accept: 'application/json'
    }
  });
  const payload = (await response.json()) as PostSubmitResponse;
  if (!response.ok || payload.ok === false) {
    throw new Error(payload.error || `提交后内容设置读取失败：${response.status}`);
  }

  return payload;
}

export async function savePostSubmitSettings(channel: string, settings: PostSubmitSettings, csrfToken: string): Promise<{ settings: PostSubmitSettings }> {
  const response = await fetch('/qr-redirect/api/admin/post-submit-save.php', {
    method: 'POST',
    credentials: 'same-origin',
    headers: {
      Accept: 'application/json',
      'Content-Type': 'application/json',
      'X-CSRF-Token': csrfToken
    },
    body: JSON.stringify({ channel, settings })
  });
  const payload = (await response.json()) as { ok: boolean; error?: string; message?: string; settings?: PostSubmitSettings };
  if (!response.ok || payload.ok === false) {
    throw new Error(payload.error || payload.message || `提交后内容设置保存失败：${response.status}`);
  }

  return { settings: payload.settings || settings };
}

export async function uploadPostSubmitAsset(assetType: PostSubmitAssetType, file: File, csrfToken: string): Promise<PostSubmitUploadResponse> {
  const body = new FormData();
  body.set('assetType', assetType);
  body.set('csrfToken', csrfToken);
  body.set('file', file);

  const response = await fetch('/qr-redirect/api/admin/post-submit-upload.php', {
    method: 'POST',
    credentials: 'same-origin',
    headers: { Accept: 'application/json' },
    body
  });
  const payload = (await response.json()) as PostSubmitUploadResponse;
  if (!response.ok || payload.ok === false) {
    throw new Error(payload.error || `素材上传失败：${response.status}`);
  }
  return payload;
}

export async function fetchChannels(): Promise<ChannelsResponse> {
  const response = await fetch('/qr-redirect/api/admin/channels.php', {
    credentials: 'same-origin',
    headers: {
      Accept: 'application/json'
    }
  });
  const payload = (await response.json()) as ChannelsResponse;
  if (!response.ok || payload.ok === false) {
    throw new Error(payload.error || `通道数据读取失败：${response.status}`);
  }

  return payload;
}

export async function runChannelAction(payload: ChannelActionPayload, csrfToken: string): Promise<string> {
  const response = await fetch('/qr-redirect/api/admin/channel-action.php', {
    method: 'POST',
    credentials: 'same-origin',
    headers: {
      Accept: 'application/json',
      'Content-Type': 'application/json',
      'X-CSRF-Token': csrfToken
    },
    body: JSON.stringify(payload)
  });
  const body = (await response.json()) as { ok: boolean; error?: string; message?: string };
  if (!response.ok || body.ok === false) {
    throw new Error(body.error || body.message || `通道操作失败：${response.status}`);
  }

  return body.message || '操作已完成。';
}

export async function fetchMailTemplates(): Promise<{ templates: MailTemplate[]; variables: string[] }> {
  const response = await fetch('/qr-redirect/api/admin/mail-templates.php', {
    credentials: 'same-origin',
    headers: { Accept: 'application/json' }
  });
  const payload = (await response.json()) as { ok: boolean; templates: MailTemplate[]; variables: string[]; error?: string };
  if (!response.ok || payload.ok === false) {
    throw new Error(payload.error || `邮件模板读取失败：${response.status}`);
  }
  return { templates: payload.templates, variables: payload.variables };
}

export async function saveMailTemplate(template: MailTemplate, csrfToken: string): Promise<number> {
  const response = await fetch('/qr-redirect/api/admin/mail-template-save.php', {
    method: 'POST',
    credentials: 'same-origin',
    headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-Token': csrfToken },
    body: JSON.stringify({ template })
  });
  const payload = (await response.json()) as { ok: boolean; id?: number; error?: string; message?: string };
  if (!response.ok || payload.ok === false) {
    throw new Error(payload.error || payload.message || `邮件模板保存失败：${response.status}`);
  }
  return payload.id || 0;
}

export async function deleteMailTemplate(id: number, csrfToken: string): Promise<void> {
  const response = await fetch('/qr-redirect/api/admin/mail-template-delete.php', {
    method: 'POST',
    credentials: 'same-origin',
    headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-Token': csrfToken },
    body: JSON.stringify({ id })
  });
  const payload = (await response.json()) as { ok: boolean; error?: string; message?: string };
  if (!response.ok || payload.ok === false) {
    throw new Error(payload.error || payload.message || `邮件模板删除失败：${response.status}`);
  }
}

export async function previewMailTemplate(template: MailTemplate, csrfToken: string): Promise<{ subject: string; html: string; text: string }> {
  const response = await fetch('/qr-redirect/api/admin/mail-template-preview.php', {
    method: 'POST',
    credentials: 'same-origin',
    headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-Token': csrfToken },
    body: JSON.stringify({ template })
  });
  const payload = (await response.json()) as { ok: boolean; rendered: { subject: string; html: string; text: string }; error?: string };
  if (!response.ok || payload.ok === false) {
    throw new Error(payload.error || `邮件预览失败：${response.status}`);
  }
  return payload.rendered;
}

export async function sendMailTemplateTest(template: MailTemplate, toEmail: string, csrfToken: string): Promise<void> {
  const response = await fetch('/qr-redirect/api/admin/mail-template-test.php', {
    method: 'POST',
    credentials: 'same-origin',
    headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-Token': csrfToken },
    body: JSON.stringify({ template, toEmail })
  });
  const payload = (await response.json()) as { ok: boolean; error?: string; message?: string };
  if (!response.ok || payload.ok === false) {
    throw new Error(payload.error || payload.message || `测试邮件发送失败：${response.status}`);
  }
}

export async function fetchMailRecipientOptions(): Promise<{
  channels: Array<{ key: string; name: string }>;
  counselors: Array<{ code: string; name: string; active: boolean }>;
  months: string[];
}> {
  const response = await fetch('/qr-redirect/api/admin/mail-recipient-options.php', {
    credentials: 'same-origin',
    headers: { Accept: 'application/json' }
  });
  const payload = (await response.json()) as {
    ok: boolean;
    channels: Array<{ key: string; name: string }>;
    counselors: Array<{ code: string; name: string; active: boolean }>;
    months: string[];
    error?: string;
  };
  if (!response.ok || payload.ok === false) {
    throw new Error(payload.error || `收件人选项读取失败：${response.status}`);
  }
  return payload;
}

export async function previewMailRecipients(filters: MailRecipientFilters, csrfToken: string): Promise<{ recipients: MailRecipient[]; missing: MailRecipient[]; stats: MailRecipientStats }> {
  const response = await fetch('/qr-redirect/api/admin/mail-recipient-preview.php', {
    method: 'POST',
    credentials: 'same-origin',
    headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-Token': csrfToken },
    body: JSON.stringify({ filters })
  });
  const payload = (await response.json()) as { ok: boolean; recipients: MailRecipient[]; missing: MailRecipient[]; stats: MailRecipientStats; error?: string };
  if (!response.ok || payload.ok === false) {
    throw new Error(payload.error || `收件人预览失败：${response.status}`);
  }
  return { recipients: payload.recipients, missing: payload.missing, stats: payload.stats };
}

export async function fetchMailCampaigns(): Promise<MailCampaign[]> {
  const response = await fetch('/qr-redirect/api/admin/mail-campaigns.php', {
    credentials: 'same-origin',
    headers: { Accept: 'application/json' }
  });
  const payload = (await response.json()) as { ok: boolean; campaigns: MailCampaign[]; error?: string };
  if (!response.ok || payload.ok === false) {
    throw new Error(payload.error || `群发任务读取失败：${response.status}`);
  }
  return payload.campaigns;
}

export async function createMailCampaign(payload: { name: string; templateId: number; filters: MailRecipientFilters; selectedSubmissionNos: string[] }, csrfToken: string): Promise<MailCampaign> {
  const response = await fetch('/qr-redirect/api/admin/mail-campaign-create.php', {
    method: 'POST',
    credentials: 'same-origin',
    headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-Token': csrfToken },
    body: JSON.stringify(payload)
  });
  const body = (await response.json()) as { ok: boolean; campaign: MailCampaign; error?: string; message?: string };
  if (!response.ok || body.ok === false) {
    throw new Error(body.error || body.message || `群发任务创建失败：${response.status}`);
  }
  return body.campaign;
}

export async function fetchMailCampaignDetail(id: number): Promise<{ campaign: MailCampaign; recipients: MailCampaignRecipient[] }> {
  const response = await fetch(`/qr-redirect/api/admin/mail-campaign-detail.php?id=${encodeURIComponent(String(id))}`, {
    credentials: 'same-origin',
    headers: { Accept: 'application/json' }
  });
  const payload = (await response.json()) as { ok: boolean; campaign: MailCampaign; recipients: MailCampaignRecipient[]; error?: string };
  if (!response.ok || payload.ok === false) {
    throw new Error(payload.error || `群发任务详情读取失败：${response.status}`);
  }
  return { campaign: payload.campaign, recipients: payload.recipients };
}

export async function processMailCampaign(campaignId: number, csrfToken: string): Promise<{ processed: number; sent: number; failed: number }> {
  const response = await fetch('/qr-redirect/api/admin/mail-campaign-process.php', {
    method: 'POST',
    credentials: 'same-origin',
    headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-Token': csrfToken },
    body: JSON.stringify({ campaignId, limit: 20 })
  });
  const payload = (await response.json()) as { ok: boolean; result: { processed: number; sent: number; failed: number }; error?: string; message?: string };
  if (!response.ok || payload.ok === false) {
    throw new Error(payload.error || payload.message || `群发队列处理失败：${response.status}`);
  }
  return payload.result;
}

export async function fetchMailSendLogs(filters: MailSendLogFilters = {}): Promise<MailSendLogsResponse> {
  const params = new URLSearchParams();
  Object.entries(filters).forEach(([key, value]) => {
    if (value !== undefined && value !== null && String(value) !== '') {
      params.set(key, String(value));
    }
  });

  const response = await fetch(`/qr-redirect/api/admin/mail-send-logs.php?${params.toString()}`, {
    credentials: 'same-origin',
    headers: { Accept: 'application/json' }
  });
  const payload = (await response.json()) as MailSendLogsResponse;
  if (!response.ok || payload.ok === false) {
    throw new Error(payload.error || `邮件发送日志读取失败：${response.status}`);
  }
  return payload;
}

export async function deleteSubmission(submissionNo: string, csrfToken: string): Promise<void> {
  const response = await fetch('/qr-redirect/api/admin/submission-delete.php', {
    method: 'POST',
    credentials: 'same-origin',
    headers: {
      Accept: 'application/json',
      'Content-Type': 'application/json',
      'X-CSRF-Token': csrfToken
    },
    body: JSON.stringify({ submissionNo })
  });
  const payload = (await response.json()) as { ok: boolean; error?: string; message?: string };
  if (!response.ok || payload.ok === false) {
    throw new Error(payload.error || payload.message || `报名记录删除失败：${response.status}`);
  }
}
