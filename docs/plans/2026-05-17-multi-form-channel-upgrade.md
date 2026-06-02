# Multi Form Channel Upgrade Implementation Plan

> **For Claude:** REQUIRED SUB-SKILL: Use superpowers:executing-plans to implement this plan task-by-task.

**Goal:** Allow each counselor QR code to expose one or more channel-specific registration forms, with independent form fields, submit-success content, and auto-reply email content per channel.

**Architecture:** Keep the current PHP app and file-backed `channel-settings.php` architecture. Extend channel settings to store multiple counselor channel assignments, custom field definitions, success-page module settings, and email content. Use a public channel-selection page in `r.php` when a counselor has more than one enabled channel, otherwise route directly to the selected form.

**Tech Stack:** PHP 8.3, mysqli, file-backed settings, existing admin CSS/JS, source/string tests plus server-side PHP tests.

---

### Task 1: Counselor Multi-Channel Routing

**Files:**
- Modify: `bootstrap.php`
- Modify: `admin/index.php`
- Modify: `r.php`
- Test: `tests/multi-channel-selection-test.php`

**Steps:**
1. Write a failing test asserting channel settings support `counselor_channels` as arrays, admin dashboard renders checkbox-style channel assignment for each counselor, and `r.php` renders a card selection page when a counselor has multiple channels.
2. Run `php tests/multi-channel-selection-test.php` and confirm it fails.
3. Add helpers:
   - `qr_channel_keys_for_counselor(array $settings, string $code): array`
   - `qr_primary_channel_key_for_counselor(array $settings, string $code, ?string $requested = null): string`
   - normalize old single string assignments into one-item arrays.
4. Update `admin/index.php` so each counselor row can save multiple selected channels with checkboxes or a compact multi-select control.
5. Update `r.php` so:
   - explicit `channel` still opens that form;
   - one assigned channel opens directly;
   - multiple assigned channels show large card buttons for the user to pick.
6. Run routing and counselor-channel tests.

### Task 2: Independent Form Builder Fields

**Files:**
- Modify: `bootstrap.php`
- Modify: `admin/form-settings.php`
- Modify: `r.php`
- Modify: `sql/schema.sql`
- Test: `tests/dynamic-form-fields-test.php`

**Steps:**
1. Write a failing test for custom fields with `type` in `text`, `textarea`, `radio`, `checkboxes`; `label`, `placeholder`, `options`, `visible`, and `required`.
2. Add schema support for `custom_answers` if missing already, and keep existing core columns for reporting.
3. Extend form config normalization so each channel can store `custom_fields`.
4. Update the admin form editor to let staff add/edit up to a practical number of custom questions with type selector and options textarea.
5. Update public form rendering and validation for text/textarea/radio/checkboxes custom fields.
6. Store submitted custom answers as JSON in `lead_submissions.custom_answers`.
7. Run form settings and routing tests.

### Task 3: Success Page Module Configuration

**Files:**
- Modify: `bootstrap.php`
- Modify: `admin/post-submit.php`
- Modify: `success.php`
- Test: `tests/channel-success-modules-test.php`

**Steps:**
1. Write a failing test for per-channel success modules:
   - show/hide PDF
   - show/hide paper links
   - show/hide website link
   - show/hide service QR
   - show/hide group QR
   - custom success title/body
   - meeting info modal.
2. Extend `qr_default_post_submit_settings()` with module switches and custom copy fields.
3. Update `admin/post-submit.php` with simple checkboxes and textareas for each channel.
4. Update `success.php` so all hard-coded project blocks obey those switches and copy fields.
5. Remove public-facing admin-ish copy such as “以下内容会根据后台设置保持更新”.
6. Run meeting-info and success module tests.

### Task 4: Auto-Reply Email Configuration

**Files:**
- Modify: `bootstrap.php`
- Modify: `admin/post-submit.php`
- Test: `tests/channel-email-modules-test.php`

**Steps:**
1. Write a failing test that email subject/body and included modules are loaded from the selected channel.
2. Add channel settings for email subject, intro text, module checkboxes, and optional custom email body.
3. Update `qr_success_email_html()` to use channel-specific email settings and the same module visibility logic as the success page where appropriate.
4. Keep SMTP settings shared unless explicitly changed later.
5. Run email and meeting-info tests on server temp copy because local vendor is missing.

### Task 5: UX And Verification

**Files:**
- Modify: `admin/assets/admin.css`
- Modify: `admin/assets/admin.js`
- Test: existing mobile/glass tests plus new tests above.

**Steps:**
1. Add responsive large channel-selection cards for public QR selection page.
2. Keep admin controls compact: channel assignment in the counselor table, custom field rows in bordered editors, module switches grouped by success page and email.
3. Run local tests that do not require PHPMailer.
4. Copy to a server temp directory and run every `tests/*-test.php`.
5. Backup live files under `.codex-backups/<timestamp>-multi-form-channel-upgrade`.
6. Deploy, run live tests, and browser/curl-check public QR, admin dashboard, form settings, post-submit settings, and refresh endpoint.
