import { Alert, Button, Checkbox, Input, Radio, Select, Spin, Typography, message } from 'antd';
import { ArrowRightOutlined, SendOutlined } from '@ant-design/icons';
import { useEffect, useMemo, useState } from 'react';
import { PublicIntakeQuestion, PublicIntakeResponse, fetchPublicIntake, submitPublicIntake } from '../../api';

const { Text, Title } = Typography;

function queryParam(name: string): string {
  return new URLSearchParams(window.location.search).get(name) || '';
}

function answerIsEmpty(value: string | string[] | undefined): boolean {
  return Array.isArray(value) ? value.length === 0 : !value || value.trim() === '';
}

function PublicQuestion({
  question,
  value,
  onChange
}: {
  question: PublicIntakeQuestion;
  value: string | string[] | undefined;
  onChange: (value: string | string[]) => void;
}) {
  const required = question.required === 'On';
  const label = `${question.label}${required ? ' *' : ''}`;

  if (question.type === 'textarea') {
    return (
      <label className="field intake-react-field">
        <span>{label}</span>
        <Input.TextArea
          rows={4}
          value={typeof value === 'string' ? value : ''}
          placeholder={question.placeholder}
          onChange={(event) => onChange(event.target.value)}
        />
      </label>
    );
  }

  if (question.type === 'radio') {
    return (
      <div className="field intake-react-field">
        <span>{label}</span>
        <Radio.Group value={typeof value === 'string' ? value : ''} onChange={(event) => onChange(event.target.value)}>
          <div className="choice-row">
            {question.options.map((option) => (
              <Radio key={option} value={option}>
                {option}
              </Radio>
            ))}
          </div>
        </Radio.Group>
      </div>
    );
  }

  if (question.type === 'checkboxes') {
    return (
      <div className="field intake-react-field">
        <span>{label}</span>
        <Checkbox.Group value={Array.isArray(value) ? value : []} onChange={(next) => onChange(next.map(String))}>
          <div className="choice-row">
            {question.options.map((option) => (
              <Checkbox key={option} value={option}>
                {option}
              </Checkbox>
            ))}
          </div>
        </Checkbox.Group>
      </div>
    );
  }

  if (question.type === 'select') {
    return (
      <label className="field intake-react-field">
        <span>{label}</span>
        <Select
          value={typeof value === 'string' && value !== '' ? value : undefined}
          placeholder={question.placeholder || '请选择'}
          options={question.options.map((option) => ({ value: option, label: option }))}
          onChange={(next) => onChange(next)}
        />
      </label>
    );
  }

  return (
    <label className="field intake-react-field">
      <span>{label}</span>
      <Input
        value={typeof value === 'string' ? value : ''}
        placeholder={question.placeholder}
        onChange={(event) => onChange(event.target.value)}
      />
    </label>
  );
}

export function PublicIntakePage() {
  const [data, setData] = useState<PublicIntakeResponse | null>(null);
  const [answers, setAnswers] = useState<Record<string, string | string[]>>({});
  const [loading, setLoading] = useState(true);
  const [submitting, setSubmitting] = useState(false);
  const [error, setError] = useState('');
  const [messageApi, contextHolder] = message.useMessage();

  const code = useMemo(() => queryParam('c'), []);
  const channel = useMemo(() => queryParam('channel'), []);

  useEffect(() => {
    setLoading(true);
    fetchPublicIntake(code, channel)
      .then((payload) => {
        setData(payload);
        setError('');
        const initialAnswers: Record<string, string | string[]> = {};
        payload.config?.questions.forEach((question) => {
          initialAnswers[question.key] = question.type === 'checkboxes' ? [] : '';
        });
        setAnswers(initialAnswers);
      })
      .catch((caught: Error) => setError(caught.message))
      .finally(() => setLoading(false));
  }, [code, channel]);

  const chooseChannel = (channelKey: string) => {
    const next = new URL(window.location.href);
    next.searchParams.set('channel', channelKey);
    window.location.href = next.toString();
  };

  const submit = async () => {
    if (!data?.channelKey || !data.csrfToken || !data.config) {
      return;
    }
    const missing = data.config.questions.find((question) => question.required === 'On' && answerIsEmpty(answers[question.key]));
    if (missing) {
      messageApi.error(`请填写${missing.label}。`);
      return;
    }

    setSubmitting(true);
    try {
      const result = await submitPublicIntake({
        code: data.code,
        channelKey: data.channelKey,
        csrfToken: data.csrfToken,
        answers
      });
      if (result.successUrl) {
        window.location.href = result.successUrl;
      }
    } catch (caught) {
      messageApi.error((caught as Error).message);
    } finally {
      setSubmitting(false);
    }
  };

  if (loading) {
    return (
      <main className="public-shell intake-shell intake-modern-shell react-public-shell">
        <section className="glass-card intake-card intake-form-panel react-public-loading">
          <Spin />
        </section>
      </main>
    );
  }

  if (error !== '' || data === null) {
    return (
      <main className="public-shell intake-shell intake-modern-shell react-public-shell">
        <section className="glass-card intake-card intake-form-panel">
          <Alert type="error" showIcon message={error || '页面暂时不可用，请稍后再试。'} />
        </section>
      </main>
    );
  }

  if (data.mode === 'chooser') {
    return (
      <main className="public-shell intake-shell intake-modern-shell react-public-shell">
        {contextHolder}
        <section className="glass-card channel-choice-shell channel-choice-modern-shell">
          <span className="eyebrow">{data.copy?.eyebrow || '报名入口'}</span>
          <h1>{data.copy?.title || '请选择要填写的报名表'}</h1>
          <p className="auth-copy">请选择本次活动或项目对应的报名表。</p>
          <div className="channel-choice-grid channel-choice-modern-grid">
            {(data.channelChoices ?? []).map((choice) => (
              <button className="channel-choice-card channel-choice-modern-card" type="button" key={choice.key} onClick={() => chooseChannel(choice.key)}>
                <strong>{choice.name}</strong>
                <span>{choice.description}</span>
                <ArrowRightOutlined />
              </button>
            ))}
          </div>
        </section>
      </main>
    );
  }

  return (
    <main className="public-shell intake-shell intake-modern-shell react-public-shell">
      {contextHolder}
      <section className="public-grid intake-grid intake-modern-grid">
        <article className="public-hero intake-hero">
          <span className="eyebrow">{data.config?.title}</span>
          <h1>{data.config?.headline}</h1>
          <p className="intake-meta">{data.config?.description}</p>
          {data.config?.showAdvisorCode ? (
            <p className="intake-meta">
              {data.config.advisorLabel}：{data.code}
            </p>
          ) : null}
          {data.config?.introCards?.length ? (
            <ul className="gift-list">
              {data.config.introCards.map((card, index) => (
                <li key={`${card.text}-${index}`}>{card.text}</li>
              ))}
            </ul>
          ) : null}
        </article>

        <article className="glass-card intake-card intake-form-panel">
          <Title level={2}>立即报名</Title>
          <Text type="secondary">提交后可查看后续资料、二维码或活动信息。</Text>
          <div className="intake-question-list">
            {data.config?.questions.map((question) => (
              <PublicQuestion
                key={question.key}
                question={question}
                value={answers[question.key]}
                onChange={(next) => setAnswers((current) => ({ ...current, [question.key]: next }))}
              />
            ))}
          </div>
          <div className="intake-submit-bar">
            <Button className="submit-button" type="primary" icon={<SendOutlined />} loading={submitting} onClick={submit}>
              提交报名表
            </Button>
          </div>
        </article>
      </section>
    </main>
  );
}
