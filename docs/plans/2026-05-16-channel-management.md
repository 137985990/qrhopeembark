# Channel Management Implementation Plan

> **For Claude:** REQUIRED SUB-SKILL: Use superpowers:executing-plans to implement this plan task-by-task.

**Goal:** Add activity channels so existing counselor QR codes can route to the currently selected channel, with per-channel form settings, post-submit content, and channel-tagged submission records.

**Architecture:** Store channel configuration in a PHP settings file for form/post-submit content and active-channel selection. Add `channel_key` to `lead_submissions` so records/export/admin filters can separate project-interest submissions from event submissions. Keep all existing QR URLs unchanged.

**Tech Stack:** PHP 8, mysqli, file-backed settings, MySQL schema migrations, current admin CSS/JS.

---

### Task 1: Channel Config Core

**Files:**
- Modify: `bootstrap.php`
- Modify: `sql/schema.sql`
- Test: `tests/channel-management-test.php`

**Steps:**
1. Write failing tests for default `project` channel, active channel lookup, per-channel form/post-submit settings, and `channel_key` migration strings.
2. Run `php tests/channel-management-test.php` and confirm failure.
3. Add channel helpers and schema migration support.
4. Run the test and related form/meeting tests.

### Task 2: Public Form And Success Page

**Files:**
- Modify: `r.php`
- Modify: `success.php`
- Test: `tests/channel-routing-test.php`

**Steps:**
1. Write failing tests that public QR page loads active channel settings, posts `channel_key`, and redirects success page with channel context.
2. Implement active channel capture and channel-specific success content.
3. Verify tests.

### Task 3: Admin Channel Management

**Files:**
- Create: `admin/channels.php`
- Modify: `bootstrap.php`
- Modify: `admin/form-settings.php`
- Modify: `admin/post-submit.php`
- Test: `tests/channel-admin-test.php`

**Steps:**
1. Write failing tests for sidebar, channel admin page, active channel switch, and links from form/post-submit pages.
2. Implement admin channel page and adapt existing pages to edit selected channel.
3. Verify tests.

### Task 4: Submission Records And Export

**Files:**
- Modify: `admin/submissions.php`
- Modify: `dashboard.php`
- Modify: `export-submissions.php`
- Modify: `report.php`
- Test: `tests/channel-submissions-test.php`

**Steps:**
1. Write failing tests for channel filter, channel column, export channel filter/column, and default old data as `project`.
2. Implement filters and output.
3. Verify tests.

### Task 5: Deployment

**Steps:**
1. Run local tests that do not require server vendor.
2. Copy to remote temp directory and run full tests.
3. Back up live files and upload modified files.
4. Run live tests.
5. Browser-check admin channel switch and public QR route.
