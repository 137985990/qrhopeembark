# Glass Dashboard Redesign Implementation Plan

> **For Claude:** REQUIRED SUB-SKILL: Use superpowers:executing-plans to implement this plan task-by-task.

**Goal:** Redesign every QR redirect app page into a glass dashboard theme with sidebar navigation for logged-in pages and matching public-page styling.

**Architecture:** Add shared layout helpers to `bootstrap.php` for logged-in shells, nav links, page headers, and logout forms. Keep page-specific queries and forms in their current files while replacing repeated page chrome with helper calls and shared CSS classes. Public pages keep standalone layouts but use the same glass theme tokens and component classes.

**Tech Stack:** PHP 8, mysqli, plain CSS, small vanilla JavaScript, existing browser verification.

---

### Task 1: Layout Helper Tests

**Files:**
- Create/modify: `tests/glass-layout-test.php`
- Modify later: `bootstrap.php`

**Step 1: Write the failing test**

Create a PHP script that loads `bootstrap.php` and asserts:
- `qr_app_shell_start()` exists.
- `qr_app_sidebar_html()` exists.
- `qr_app_page_header()` exists.
- Admin sidebar output includes `仪表盘`, `报名记录`, `填表后内容`, `退出登录`.
- Counselor sidebar output includes `我的看板`, `月度报表`, `导出报名表`.
- The active nav item receives `is-active`.

**Step 2: Run test to verify it fails**

Run: `php tests/glass-layout-test.php`

Expected: fail because helper functions do not exist.

**Step 3: Implement minimal helpers**

Add helper functions to `bootstrap.php`:
- `qr_nav_items_for_role(string $role): array`
- `qr_app_sidebar_html(string $active): string`
- `qr_app_shell_start(string $active, string $title, string $eyebrow, string $lede, array $actions = []): string`
- `qr_app_shell_end(): string`
- `qr_app_page_header(string $title, string $eyebrow, string $lede, array $actions = []): string`

**Step 4: Run test to verify it passes**

Run: `php tests/glass-layout-test.php`

Expected: pass.

### Task 2: Shared Glass CSS

**Files:**
- Modify: `admin/assets/admin.css`
- Test: `tests/glass-layout-test.php`

**Step 1: Extend failing test**

Assert CSS contains:
- `.app-layout`
- `.app-sidebar`
- `.app-content`
- `backdrop-filter`
- `.public-shell`
- `.glass-card`

**Step 2: Run test to verify it fails**

Run: `php tests/glass-layout-test.php`

Expected: fail because new CSS classes are absent.

**Step 3: Replace shared CSS**

Update `admin/assets/admin.css` with the new theme tokens, sidebar layout, public page layout, cards, tables, forms, buttons, and responsive rules.

**Step 4: Run test to verify it passes**

Run: `php tests/glass-layout-test.php`

Expected: pass.

### Task 3: Logged-In Page Conversion

**Files:**
- Modify: `admin/index.php`
- Modify: `admin/submissions.php`
- Modify: `admin/post-submit.php`
- Modify: `dashboard.php`
- Modify: `report.php`
- Modify: `change-password.php`
- Test: `tests/glass-layout-test.php`

**Step 1: Extend failing test**

Assert logged-in pages contain `qr_app_shell_start(` and `qr_app_shell_end()` where appropriate, and no longer use the old top-only `page-header` as the main shell.

**Step 2: Run test to verify it fails**

Run: `php tests/glass-layout-test.php`

Expected: fail because pages still use the old shell.

**Step 3: Convert pages**

Replace old `<main class="page-shell">` wrappers with helper output. Move page actions into helper action arrays. Keep all existing forms and business logic unchanged.

**Step 4: Run test to verify it passes**

Run: `php tests/glass-layout-test.php`

Expected: pass.

### Task 4: Public Page Conversion

**Files:**
- Modify: `index.php`
- Modify: `r.php`
- Modify: `success.php`
- Test: `tests/glass-layout-test.php`

**Step 1: Extend failing test**

Assert public pages contain `public-shell` or `public-card`, and success page still contains `相关会议信息`.

**Step 2: Run test to verify it fails**

Run: `php tests/glass-layout-test.php`

Expected: fail because public pages still use old custom classes.

**Step 3: Convert public pages**

Use `public-shell`, `public-grid`, `glass-card`, and compact form/card classes. Keep all form names, CSRF fields, and submit behavior unchanged.

**Step 4: Run test to verify it passes**

Run: `php tests/glass-layout-test.php`

Expected: pass.

### Task 5: Server Deploy And Browser Verification

**Files:**
- Upload changed PHP/CSS/JS files to `/www/wwwroot/OJS/qr-redirect`

**Step 1: Run local syntax and tests**

Run: `php -l` on each changed PHP file and `php tests/glass-layout-test.php`.

Expected: all pass.

**Step 2: Back up remote files**

Create a timestamped `.codex-backups/<timestamp>-glass-dashboard` directory and copy changed remote files there.

**Step 3: Upload files**

Use `scp` for changed PHP/CSS/JS files and restore `www:www` ownership plus `0644` permissions.

**Step 4: Run server verification**

Run remote `php -l` and `php /tmp/qr-glass-layout-test.php`.

Expected: all pass.

**Step 5: Browser verify**

Use the browser to inspect:
- Login page
- Admin dashboard
- Post-submit settings page
- Success page
- One student form URL
- Mobile-width admin dashboard and public form

Expected: sidebar appears on logged-in pages, public pages use glass cards, no obvious overlap or blank content.

