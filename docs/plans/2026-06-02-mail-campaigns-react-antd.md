# Mail Campaigns React AntD Implementation Plan

> **For Claude:** REQUIRED SUB-SKILL: Use superpowers:executing-plans to implement this plan task-by-task.

**Goal:** Build an admin-only email campaign feature that lets staff create reusable email templates, select parent recipients from submitted forms, preview personalized emails, send test emails, queue bulk sends, and review delivery history.

**Architecture:** Keep PHP as the backend for authentication, database access, SMTP, and queue processing. Add a React + Ant Design admin module for the campaign UI, served inside the existing PHP admin shell. Store templates, campaigns, recipients, and queue rows in MySQL, and reuse the existing SMTP settings and mail queue sending path where practical.

**Tech Stack:** PHP 8, MySQL/MariaDB, PHPMailer, React, Ant Design, Vite, plain PHP JSON API endpoints, existing admin session auth.

---

## Functional Scope

### 1. Admin Menu And Entry

Add a left-sidebar item named `邮件群发`.

The page should open a React + AntD module at `/qr-redirect/admin/mail-campaigns.php`.

The page should only be accessible to admin accounts.

The UI should use the existing glass/admin shell so it feels part of the current backend.

### 2. Template Management

Admins can:

- Create email templates.
- Edit templates.
- Duplicate templates.
- Delete templates after confirmation.
- Mark templates active/inactive.
- Preview the final rendered email.
- Send a test email to one manually typed address.

Each template stores:

- Template name.
- Email subject.
- Email body.
- Optional plain-text fallback.
- Active status.
- Created time.
- Updated time.

Template variables:

- `{{submission_no}}`
- `{{counselor_code}}`
- `{{channel_key}}`
- `{{channel_name}}`
- `{{submitted_at}}`
- `{{form_month}}`
- `{{parent_email}}`
- `{{student_name}}`
- Any dynamic form answer by question key, for example `{{q_student_name}}`.

The editor should show an insert-variable menu so admins do not need to type variables from memory.

### 3. Recipient Selection

Admins can select recipients from `lead_submissions`.

Filters:

- Channel.
- Month.
- Counselor.
- Submitted date range.
- Search text in submission number, email, answer summary, or counselor code.

Recipient behavior:

- Extract parent email from dynamic answers, not from fixed legacy columns.
- De-duplicate by lowercase email.
- Show the source submission number for each recipient.
- Show missing-email records separately, not selectable.
- Let admin manually uncheck individual recipients before sending.

The UI should show:

- Total matching submissions.
- Valid unique email count.
- Duplicate email count.
- Missing email count.
- Selected recipient count.

### 4. Campaign Creation And Confirmation

Admins can create a campaign by selecting:

- Template.
- Recipient filters.
- Selected recipients.
- Campaign name.

Before final queueing, show a confirmation modal:

- Campaign name.
- Template name.
- Recipient count.
- First 3 sample recipients.
- Warning that the operation will enqueue bulk email.

After confirmation:

- Create one campaign record.
- Create recipient records.
- Create or enqueue mail queue rows.
- Return campaign status.

### 5. Sending Queue

Bulk sending must not happen in one web request.

Use a queue:

- `pending`
- `processing`
- `sent`
- `retry`
- `failed`

Send in batches, for example 20-50 messages per run.

Support retry with a max attempt count.

The campaign page should allow:

- Process next batch now.
- Refresh status.
- View failures.

Later, the server can add a cron job to run queue processing automatically.

### 6. Campaign History

Admins can view all campaigns.

Each campaign shows:

- Campaign name.
- Template name.
- Created time.
- Created by admin.
- Total recipients.
- Pending count.
- Sent count.
- Failed count.
- Status.

Campaign detail page shows:

- Recipient email.
- Submission number.
- Counselor code.
- Channel.
- Status.
- Attempts.
- Last error.
- Sent time.

### 7. Safety And Compliance

Required safeguards:

- Admin-only APIs.
- CSRF protection for write APIs.
- Validate email addresses.
- Limit one campaign enqueue operation per request.
- Confirm before deleting templates.
- Confirm before queueing campaign.
- Never expose SMTP password through APIs.
- Escape rendered HTML.
- Prevent template JavaScript injection.

Recommended first-version limits:

- No attachments.
- No scheduled send.
- No open tracking.
- No unsubscribe automation unless customer explicitly requests it later.

---

## Data Model

### New Table: `mail_templates`

Fields:

- `id BIGINT AUTO_INCREMENT PRIMARY KEY`
- `name VARCHAR(160) NOT NULL`
- `subject VARCHAR(255) NOT NULL`
- `html_body MEDIUMTEXT NOT NULL`
- `text_body MEDIUMTEXT NULL`
- `active TINYINT(1) NOT NULL DEFAULT 1`
- `created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP`
- `updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP`

Indexes:

- `idx_mail_templates_active (active)`

### New Table: `mail_campaigns`

Fields:

- `id BIGINT AUTO_INCREMENT PRIMARY KEY`
- `name VARCHAR(180) NOT NULL`
- `template_id BIGINT NOT NULL`
- `filters_json JSON NULL`
- `created_by VARCHAR(64) NULL`
- `status VARCHAR(24) NOT NULL DEFAULT 'pending'`
- `total_count INT NOT NULL DEFAULT 0`
- `pending_count INT NOT NULL DEFAULT 0`
- `sent_count INT NOT NULL DEFAULT 0`
- `failed_count INT NOT NULL DEFAULT 0`
- `created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP`
- `updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP`

Indexes:

- `idx_mail_campaigns_status (status)`
- `idx_mail_campaigns_created_at (created_at)`

### New Table: `mail_campaign_recipients`

Fields:

- `id BIGINT AUTO_INCREMENT PRIMARY KEY`
- `campaign_id BIGINT NOT NULL`
- `submission_no VARCHAR(32) NULL`
- `channel_key VARCHAR(64) NULL`
- `counselor_code VARCHAR(16) NULL`
- `recipient_email VARCHAR(255) NOT NULL`
- `recipient_name VARCHAR(160) NULL`
- `subject_line VARCHAR(255) NOT NULL`
- `html_body MEDIUMTEXT NOT NULL`
- `text_body MEDIUMTEXT NULL`
- `status VARCHAR(24) NOT NULL DEFAULT 'pending'`
- `attempts INT NOT NULL DEFAULT 0`
- `last_error TEXT NULL`
- `sent_at DATETIME NULL`
- `created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP`

Indexes:

- `idx_campaign_recipients_campaign (campaign_id)`
- `idx_campaign_recipients_status (status)`
- `idx_campaign_recipients_email (recipient_email)`

### Existing Table: `mail_queue`

Keep existing table for current post-submit email behavior. For first version, use `mail_campaign_recipients` as the campaign queue because it carries campaign-specific metadata cleanly.

Optionally, later unify both into `mail_queue` with extra `campaign_id` columns.

---

## API Design

All APIs live under `/qr-redirect/api/admin/` and require admin session.

### Template APIs

- `GET /api/admin/mail-templates.php`
  - List templates.
- `POST /api/admin/mail-template-save.php`
  - Create or update a template.
- `POST /api/admin/mail-template-delete.php`
  - Delete or deactivate a template.
- `POST /api/admin/mail-template-preview.php`
  - Render a template with sample data.
- `POST /api/admin/mail-template-test.php`
  - Send one test email.

### Recipient APIs

- `GET /api/admin/mail-recipient-options.php`
  - Return available channels, months, and counselors.
- `POST /api/admin/mail-recipient-preview.php`
  - Return filtered and de-duplicated recipients.

### Campaign APIs

- `GET /api/admin/mail-campaigns.php`
  - List campaigns.
- `POST /api/admin/mail-campaign-create.php`
  - Create campaign and queue recipients.
- `GET /api/admin/mail-campaign-detail.php?id=...`
  - Return campaign detail and recipient statuses.
- `POST /api/admin/mail-campaign-process.php`
  - Process next batch.

---

## React UI Design

### Page Layout

Use Ant Design `Layout`, `Tabs`, `Table`, `Drawer`, `Modal`, `Form`, `Select`, `DatePicker`, `Input`, `Button`, `Tag`, `Statistic`, and `Progress`.

Main tabs:

- `模板`
- `收件人`
- `群发任务`

### Template Tab

Left side:

- Template table.
- New template button.

Right side or drawer:

- Template form.
- Subject input.
- Body editor textarea or simple rich editor.
- Variable insert buttons.
- Preview panel.
- Send test email button.
- Save button.

### Recipient Tab

Filter toolbar:

- Channel select.
- Month select.
- Counselor select.
- Date range.
- Search input.

Recipient table:

- Checkbox selection.
- Email.
- Name.
- Submission number.
- Counselor code.
- Channel.
- Submitted time.

Summary row:

- Matching submissions.
- Unique valid emails.
- Duplicates.
- Missing email.
- Selected recipients.

### Campaign Tab

Campaign table:

- Name.
- Template.
- Created time.
- Status.
- Sent / failed / pending.
- Actions.

Detail drawer:

- Progress bar.
- Recipient statuses.
- Failure list.
- Process next batch button.

---

## Implementation Tasks

### Task 1: Add Mail Campaign Schema Tests

**Files:**

- Modify: `tests/channel-email-modules-test.php`
- Modify: `sql/schema.sql`

**Step 1: Write failing test**

Add assertions that `sql/schema.sql` contains:

- `CREATE TABLE IF NOT EXISTS mail_templates`
- `CREATE TABLE IF NOT EXISTS mail_campaigns`
- `CREATE TABLE IF NOT EXISTS mail_campaign_recipients`
- `idx_campaign_recipients_status`

**Step 2: Run test**

Run:

```powershell
php tests/channel-email-modules-test.php
```

Expected: FAIL because the schema tables do not exist yet.

**Step 3: Add schema**

Add the three tables and idempotent migration blocks to `sql/schema.sql`.

**Step 4: Run test**

Run:

```powershell
php tests/channel-email-modules-test.php
```

Expected: PASS.

### Task 2: Add Backend Migration Helper

**Files:**

- Modify: `bootstrap.php`
- Create: `tests/mail-campaign-schema-test.php`

**Step 1: Write failing test**

Assert `bootstrap.php` contains:

- `function qr_ensure_mail_campaign_tables`
- `mail_templates`
- `mail_campaigns`
- `mail_campaign_recipients`

**Step 2: Run test**

Run:

```powershell
php tests/mail-campaign-schema-test.php
```

Expected: FAIL.

**Step 3: Implement helper**

Add `qr_ensure_mail_campaign_tables(mysqli $db): void` in `bootstrap.php`.

Call it from admin campaign APIs before reading/writing campaign tables.

**Step 4: Run test**

Run:

```powershell
php tests/mail-campaign-schema-test.php
```

Expected: PASS.

### Task 3: Add Admin Sidebar Entry And PHP Host Page

**Files:**

- Modify: `bootstrap.php`
- Create: `admin/mail-campaigns.php`
- Create: `tests/mail-campaign-admin-page-test.php`

**Step 1: Write failing test**

Assert:

- Sidebar includes `邮件群发`.
- `qr_admin_mail_campaigns_path()` exists.
- `admin/mail-campaigns.php` calls `qr_require_admin()`.
- Page has a mount div such as `id="mail-campaign-app"`.
- Page loads React bundle assets.

**Step 2: Run test**

Run:

```powershell
php tests/mail-campaign-admin-page-test.php
```

Expected: FAIL.

**Step 3: Implement PHP host page**

Add menu item and page shell.

**Step 4: Run test**

Run:

```powershell
php tests/mail-campaign-admin-page-test.php
```

Expected: PASS.

### Task 4: Add Admin JSON API Foundation

**Files:**

- Create: `api/admin/_bootstrap.php`
- Create: `api/admin/mail-recipient-options.php`
- Create: `tests/mail-campaign-api-test.php`

**Step 1: Write failing test**

Assert `_bootstrap.php` contains:

- `qr_require_admin()`
- `qr_json_response`
- `qr_read_json_body`
- CSRF validation helper for writes.

Assert options endpoint loads:

- Channels.
- Counselors.
- Months.

**Step 2: Run test**

Run:

```powershell
php tests/mail-campaign-api-test.php
```

Expected: FAIL.

**Step 3: Implement API foundation**

Create shared JSON response and request helpers.

**Step 4: Run test**

Run:

```powershell
php tests/mail-campaign-api-test.php
```

Expected: PASS.

### Task 5: Implement Template CRUD APIs

**Files:**

- Create: `api/admin/mail-templates.php`
- Create: `api/admin/mail-template-save.php`
- Create: `api/admin/mail-template-delete.php`
- Modify: `bootstrap.php`
- Create: `tests/mail-template-api-test.php`

**Step 1: Write failing test**

Assert APIs:

- Require admin bootstrap.
- Validate name, subject, and body.
- Never return SMTP password.
- Save templates to `mail_templates`.
- Delete/deactivate with confirmation.

**Step 2: Run test**

Run:

```powershell
php tests/mail-template-api-test.php
```

Expected: FAIL.

**Step 3: Implement APIs**

Use prepared statements.

Normalize active flag.

Return JSON objects.

**Step 4: Run test**

Run:

```powershell
php tests/mail-template-api-test.php
```

Expected: PASS.

### Task 6: Implement Template Rendering

**Files:**

- Modify: `bootstrap.php`
- Create: `api/admin/mail-template-preview.php`
- Create: `api/admin/mail-template-test.php`
- Create: `tests/mail-template-render-test.php`

**Step 1: Write failing test**

Assert:

- `qr_render_mail_template` exists.
- Known variables are replaced.
- Unknown variables remain visible or are safely blanked according to chosen behavior.
- HTML is sanitized enough to block `<script>`.
- Test endpoint sends one email only.

**Step 2: Run test**

Run:

```powershell
php tests/mail-template-render-test.php
```

Expected: FAIL.

**Step 3: Implement renderer**

Add variable extraction from submission answers.

Add simple HTML sanitization.

Reuse PHPMailer SMTP settings from existing post-submit settings.

**Step 4: Run test**

Run:

```powershell
php tests/mail-template-render-test.php
```

Expected: PASS.

### Task 7: Implement Recipient Preview API

**Files:**

- Create: `api/admin/mail-recipient-preview.php`
- Modify: `bootstrap.php`
- Create: `tests/mail-recipient-preview-test.php`

**Step 1: Write failing test**

Assert:

- Filters by channel, month, counselor, date range, and search.
- Extracts email from `answers_json`.
- De-duplicates emails case-insensitively.
- Returns missing-email count.
- Returns duplicate count.

**Step 2: Run test**

Run:

```powershell
php tests/mail-recipient-preview-test.php
```

Expected: FAIL.

**Step 3: Implement recipient extraction**

Add helper:

- `qr_submission_answer_map`
- `qr_submission_parent_email`
- `qr_submission_student_name`
- `qr_fetch_mail_recipients`

**Step 4: Run test**

Run:

```powershell
php tests/mail-recipient-preview-test.php
```

Expected: PASS.

### Task 8: Implement Campaign Creation API

**Files:**

- Create: `api/admin/mail-campaign-create.php`
- Modify: `bootstrap.php`
- Create: `tests/mail-campaign-create-test.php`

**Step 1: Write failing test**

Assert:

- Requires template id.
- Requires at least one valid recipient.
- Creates `mail_campaigns`.
- Creates `mail_campaign_recipients`.
- Stores rendered subject/body per recipient.
- Sets initial counts correctly.

**Step 2: Run test**

Run:

```powershell
php tests/mail-campaign-create-test.php
```

Expected: FAIL.

**Step 3: Implement campaign creation**

Use a DB transaction.

Render each email before inserting recipient rows.

**Step 4: Run test**

Run:

```powershell
php tests/mail-campaign-create-test.php
```

Expected: PASS.

### Task 9: Implement Campaign Processing API

**Files:**

- Create: `api/admin/mail-campaign-process.php`
- Create: `api/admin/mail-campaigns.php`
- Create: `api/admin/mail-campaign-detail.php`
- Modify: `bootstrap.php`
- Create: `tests/mail-campaign-process-test.php`

**Step 1: Write failing test**

Assert:

- Batch size is limited.
- Pending recipients can be locked as processing.
- Sent recipients are marked sent.
- Failed recipients store error and attempts.
- Campaign counts update after processing.

**Step 2: Run test**

Run:

```powershell
php tests/mail-campaign-process-test.php
```

Expected: FAIL.

**Step 3: Implement processor**

Add `qr_process_mail_campaign(int $campaignId, int $limit = 20): array`.

Use PHPMailer.

Update campaign counters after batch.

**Step 4: Run test**

Run:

```powershell
php tests/mail-campaign-process-test.php
```

Expected: PASS.

### Task 10: Add React + AntD Build Setup

**Files:**

- Create: `admin-react/package.json`
- Create: `admin-react/vite.config.ts`
- Create: `admin-react/src/main.tsx`
- Create: `admin-react/src/App.tsx`
- Create: `admin-react/src/api.ts`
- Modify: `.gitignore` if needed.
- Create: `tests/mail-campaign-react-build-test.php`

**Step 1: Write failing test**

Assert:

- `admin-react/package.json` exists.
- AntD dependency exists.
- Vite config outputs to `admin/assets/mail-campaigns/`.
- Host page references built bundle.

**Step 2: Run test**

Run:

```powershell
php tests/mail-campaign-react-build-test.php
```

Expected: FAIL.

**Step 3: Implement setup**

Install React, Vite, Ant Design.

Configure build output.

**Step 4: Run test**

Run:

```powershell
php tests/mail-campaign-react-build-test.php
```

Expected: PASS.

### Task 11: Build React Template UI

**Files:**

- Create: `admin-react/src/features/templates/*`
- Modify: `admin-react/src/App.tsx`
- Create: `tests/mail-campaign-ui-static-test.php`

**Step 1: Write failing test**

Assert source contains:

- Template table.
- Template drawer.
- Save button.
- Duplicate action.
- Delete confirmation.
- Preview action.
- Send test email action.

**Step 2: Run test**

Run:

```powershell
php tests/mail-campaign-ui-static-test.php
```

Expected: FAIL.

**Step 3: Implement UI**

Use AntD `Table`, `Drawer`, `Form`, `Input`, `Switch`, `Modal`, and `Button`.

**Step 4: Build**

Run:

```powershell
cd admin-react
npm run build
```

Expected: build succeeds.

### Task 12: Build React Recipient UI

**Files:**

- Create: `admin-react/src/features/recipients/*`
- Modify: `admin-react/src/App.tsx`
- Modify: `tests/mail-campaign-ui-static-test.php`

**Step 1: Write failing test**

Assert source contains:

- Channel filter.
- Month filter.
- Counselor filter.
- Date range filter.
- Search.
- Recipient table.
- Summary statistics.
- Deduplication labels.

**Step 2: Run test**

Run:

```powershell
php tests/mail-campaign-ui-static-test.php
```

Expected: FAIL.

**Step 3: Implement UI**

Use AntD `Select`, `DatePicker.RangePicker`, `Input.Search`, `Statistic`, and `Table`.

**Step 4: Build**

Run:

```powershell
cd admin-react
npm run build
```

Expected: build succeeds.

### Task 13: Build React Campaign UI

**Files:**

- Create: `admin-react/src/features/campaigns/*`
- Modify: `admin-react/src/App.tsx`
- Modify: `tests/mail-campaign-ui-static-test.php`

**Step 1: Write failing test**

Assert source contains:

- Campaign creation modal.
- Confirmation modal.
- Campaign table.
- Campaign detail drawer.
- Process batch button.
- Status tags.
- Progress bar.

**Step 2: Run test**

Run:

```powershell
php tests/mail-campaign-ui-static-test.php
```

Expected: FAIL.

**Step 3: Implement UI**

Use AntD `Modal`, `Table`, `Drawer`, `Tag`, `Progress`, and `Button`.

**Step 4: Build**

Run:

```powershell
cd admin-react
npm run build
```

Expected: build succeeds.

### Task 14: Add End-To-End Admin Smoke Test

**Files:**

- Create: `tests/mail-campaign-e2e-smoke-test.php`

**Step 1: Write test**

Static smoke test should verify:

- Host page exists.
- APIs exist.
- React build assets exist after build.
- API files require admin.
- No endpoint exposes SMTP password.

**Step 2: Run test**

Run:

```powershell
php tests/mail-campaign-e2e-smoke-test.php
```

Expected: PASS after prior tasks.

### Task 15: Full Verification And Server Deploy

**Files:**

- All changed files.

**Step 1: Run local tests**

Run:

```powershell
Get-ChildItem tests -Filter *-test.php | Sort-Object Name | ForEach-Object { php $_.FullName; if ($LASTEXITCODE -ne 0) { exit $LASTEXITCODE } }
```

Expected: all tests pass.

**Step 2: Build React**

Run:

```powershell
cd admin-react
npm run build
```

Expected: build succeeds and outputs assets into `admin/assets/mail-campaigns/`.

**Step 3: Deploy to server**

Package changed PHP files, API files, built React assets, schema, and tests.

Upload to `tang:/tmp`.

Preflight on a copied live directory:

```bash
php -l admin/mail-campaigns.php
php tests/mail-campaign-admin-page-test.php
php tests/mail-campaign-api-test.php
php tests/mail-campaign-e2e-smoke-test.php
```

Back up live files under:

```bash
/www/wwwroot/OJS/qr-redirect/.codex-backups/<timestamp>-mail-campaigns
```

Extract package into:

```bash
/www/wwwroot/OJS/qr-redirect
```

Run schema migration.

Update:

```bash
date +%s > refresh-version.txt
```

Run server tests.

---

## Acceptance Criteria

The feature is done when:

- Admin can open `邮件群发`.
- Admin can create, edit, duplicate, delete, and preview templates.
- Admin can send one test email from a template.
- Admin can filter submission recipients by channel, month, counselor, date range, and search.
- Emails are de-duplicated.
- Missing emails are visible as a count and not selected.
- Admin can create a campaign after confirmation.
- Campaign recipients are queued, not sent in one web request.
- Admin can process a batch and view progress.
- Failures are visible with error messages.
- Existing post-submit auto email still works.
- Existing admin pages still pass tests.

## First Version Explicit Non-Goals

- No attachment sending.
- No scheduled send.
- No email open tracking.
- No unsubscribe center.
- No full migration of current PHP admin pages to React.
- No replacement of existing automatic post-submit email settings.

