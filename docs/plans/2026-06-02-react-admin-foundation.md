# React Admin Foundation Implementation Plan

> **For Claude:** REQUIRED SUB-SKILL: Use superpowers:executing-plans to implement this plan task-by-task.

**Goal:** Add the first safe React + Ant Design admin foundation without replacing existing business pages yet.

**Architecture:** PHP remains responsible for login, session, permissions, CSRF, database access, uploads, and mail. React is introduced as a built asset mounted from an admin-only PHP host page. API endpoints live under `api/admin/` and share one bootstrap for JSON responses and permission checks.

**Tech Stack:** PHP 8, existing session auth, React, TypeScript, Vite, Ant Design.

---

## Phase 1 Boundary

This first pass builds the platform only:

- A React admin host page.
- A React + AntD app shell.
- A shared PHP JSON API bootstrap.
- A basic context endpoint exposing current user, CSRF token, paths, and feature metadata.
- Tests proving these pieces exist and do not expose sensitive values.

No existing pages are replaced in this phase. Existing PHP pages remain the production fallback.

## Business Rules Preserved

- PHP auth remains the source of truth.
- Admin-only host page must call `qr_require_admin()`.
- API bootstrap must call `qr_require_admin()` by default.
- Write APIs must use CSRF validation.
- `/qr-redirect` base path is preserved.
- SMTP password must never be sent to React.
- Existing auto-refresh remains on current PHP pages.

## Task 1: Tests For React Admin Foundation

**Files:**

- Create: `tests/react-admin-foundation-test.php`

**Test assertions:**

- `bootstrap.php` exposes `qr_admin_react_path()`.
- `bootstrap.php` sidebar contains `React 后台`.
- `admin/react-admin.php` exists.
- `admin/react-admin.php` calls `qr_require_admin()`.
- `admin/react-admin.php` has `id="react-admin-root"`.
- `admin/react-admin.php` loads `/qr-redirect/admin/assets/react-admin/`.
- `api/admin/_bootstrap.php` exists.
- `api/admin/_bootstrap.php` calls `qr_require_admin()`.
- `api/admin/_bootstrap.php` contains `qr_api_json_response`.
- `api/admin/_bootstrap.php` contains `qr_api_require_csrf`.
- `api/admin/context.php` exists.
- `api/admin/context.php` does not contain `smtp_password`.
- `admin-react/package.json` exists.
- `admin-react/package.json` includes `antd`.
- `admin-react/vite.config.ts` outputs to `../admin/assets/react-admin`.

## Task 2: PHP Host And API Foundation

**Files:**

- Modify: `bootstrap.php`
- Create: `admin/react-admin.php`
- Create: `api/admin/_bootstrap.php`
- Create: `api/admin/context.php`

**Implementation notes:**

- Add `qr_admin_react_path()`.
- Add sidebar item named `React 后台` for now. Later it can become the default admin entry.
- Host page uses existing `qr_app_shell_start()` and `qr_app_shell_end()`.
- Context endpoint returns:
  - `role`
  - `displayName`
  - `csrfToken`
  - `basePath`
  - `adminPath`
  - `features`
  - `paths`
- Do not return any SMTP credentials.

## Task 3: React + AntD Base App

**Files:**

- Create: `admin-react/package.json`
- Create: `admin-react/tsconfig.json`
- Create: `admin-react/vite.config.ts`
- Create: `admin-react/index.html`
- Create: `admin-react/src/main.tsx`
- Create: `admin-react/src/App.tsx`
- Create: `admin-react/src/api.ts`
- Create: `admin-react/src/styles.css`

**Implementation notes:**

- Use Vite.
- Build output goes to `admin/assets/react-admin`.
- App shows:
  - Top header: `React 后台`
  - Cards for planned modules:
    - 报名记录
    - 报表统计
    - 顾问管理
    - 通道管理
    - 报名表设置
    - 提交后内容
    - 邮件群发
  - Each card shows migration stage and status.
- The app fetches `/qr-redirect/api/admin/context.php`.
- Show loading and error states.

## Task 4: Verification

Run:

```powershell
php tests/react-admin-foundation-test.php
```

Then run all PHP tests:

```powershell
Get-ChildItem tests -Filter *-test.php | Sort-Object Name | ForEach-Object { php $_.FullName; if ($LASTEXITCODE -ne 0) { exit $LASTEXITCODE } }
```

Build React:

```powershell
cd admin-react
npm install
npm run build
```

Run the foundation test again after build.

## Next Phase

After this foundation is stable, migrate `admin/submissions.php` as the first real React page because it has clear filters, table pagination, row detail, delete confirmation, and export behavior.

