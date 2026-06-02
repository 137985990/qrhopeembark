# Glass Dashboard Redesign Design

## Goal

Redesign every page in the QR redirect app with a modern glass dashboard theme. Logged-in admin and counselor pages use a common left navigation shell with a right content area. Public student pages use the same glass visual language without exposing dashboard navigation.

## Scope

- Admin pages: dashboard, submissions, post-submit content settings, monthly report.
- Counselor pages: personal dashboard, monthly report, password page.
- Public pages: login, student intake form, success page.
- Shared assets: `admin/assets/admin.css` and `admin/assets/admin.js`.

## Approach

Use a small set of shared PHP rendering helpers in `bootstrap.php` for the app shell, navigation, page headers, and logout form. Keep each existing page's data queries and business logic intact. Replace the scattered header action bars with shared navigation and compact top bars.

The theme stays operational rather than marketing-like: pale glass background, translucent white panels, compact metric cards, restrained teal/green accents, and dense but readable tables/forms. Public pages get centered glass cards and the same controls, but no sidebar.

## Navigation

Admins see: 仪表盘, 报名记录, 月度报表, 填表后内容, 导出报名表, 修改密码, 退出登录.

Counselors see: 我的看板, 月度报表, 导出报名表, 修改密码, 退出登录.

The mobile layout collapses the left rail into a top navigation strip so pages remain usable on phones.

## Verification

- PHP syntax check for every changed PHP file.
- A small PHP test verifies helper output, active navigation, public page theme classes, and key page markers.
- Browser checks for admin dashboard, post-submit settings, counselor dashboard if available, login page, student form, and success page at desktop and mobile widths.

