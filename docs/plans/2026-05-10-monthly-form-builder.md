# Monthly Form Builder Implementation Plan

> **For Claude:** REQUIRED SUB-SKILL: Use superpowers:executing-plans to implement this plan task-by-task.

**Goal:** Add an admin form settings feature so each month has its own configurable registration form and submissions are grouped/exported by month.

**Architecture:** Store form configuration in a PHP settings file, following the existing post-submit settings pattern. Add a `form_month` marker to submissions while falling back to `submitted_at` month for old records. Render and validate the public form from the active monthly config.

**Tech Stack:** PHP, MySQL, existing glass admin shell, source-level PHP tests plus server-side syntax checks.

---

### Task 1: Form Settings Helpers

**Files:**
- Modify: `bootstrap.php`
- Test: `tests/form-settings-test.php`

**Steps:**
1. Write failing tests for default monthly form config, visible/required field flags, option parsing, and active month resolution.
2. Add helpers for form settings path, default config, load/save, field visibility, field requirement, option parsing, and `form_month` schema migration.
3. Run the tests on a server copy where PHPMailer dependencies exist.

### Task 2: Admin Form Settings Page

**Files:**
- Create: `admin/form-settings.php`
- Modify: `bootstrap.php`
- Modify: `admin/assets/admin.css`
- Test: `tests/form-settings-page-test.php`

**Steps:**
1. Write failing tests that assert the nav item exists, the page contains field controls, month controls, and a preview area.
2. Add `qr_admin_form_settings_path()` and a sidebar item named `报名表设置`.
3. Build the admin page for selecting a month, copying an existing month into a new one, editing field labels/placeholders/options, toggling visible/required, saving, setting current active month, and previewing the form.
4. Add scoped CSS for the form editor and preview.

### Task 3: Dynamic Public Form

**Files:**
- Modify: `r.php`
- Test: `tests/form-settings-test.php`

**Steps:**
1. Write failing source/behavior tests for dynamic field labels, visible/required validation, options, active form month, and optional email behavior.
2. Update public form rendering to read the active form config.
3. Update POST validation so only visible required fields are required, email is validated only when filled, and selected options must match the monthly config.
4. Save `form_month` on insert and skip email sending when parent email is empty.

### Task 4: Monthly Records And Export

**Files:**
- Modify: `admin/submissions.php`
- Modify: `admin/index.php`
- Modify: `dashboard.php`
- Modify: `export-submissions.php`
- Test: `tests/monthly-submissions-test.php`

**Steps:**
1. Write failing tests for month selectors, month-filtered queries, export URLs with `month`, and fallback from `form_month` to `submitted_at`.
2. Add month selector UI to admin submissions and counselor dashboard.
3. Default record pages and exports to the active/current month while allowing month switching.
4. Keep existing counselor sorting within the selected month.

### Task 5: Deployment Verification

**Files:**
- Upload changed PHP/CSS/test files to server.

**Steps:**
1. Run PHP syntax checks for changed files.
2. Run all new and existing tests on the server.
3. Back up live files.
4. Deploy.
5. Verify in browser that admin can edit a monthly form, public form changes accordingly, submissions page filters by month, and export remains available.
