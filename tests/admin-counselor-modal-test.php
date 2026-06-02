<?php
declare(strict_types=1);

$root = getenv('QR_REDIRECT_ROOT') ?: dirname(__DIR__);

function fail_admin_counselor_modal(string $message): void
{
    fwrite(STDERR, $message . "\n");
    exit(1);
}

function assert_admin_counselor_modal_contains(string $needle, string $haystack, string $message): void
{
    if (strpos($haystack, $needle) === false) {
        fail_admin_counselor_modal($message . "\nMissing: " . $needle);
    }
}

function assert_admin_counselor_modal_not_contains(string $needle, string $haystack, string $message): void
{
    if (strpos($haystack, $needle) !== false) {
        fail_admin_counselor_modal($message . "\nUnexpected: " . $needle);
    }
}

$reactPage = (string)file_get_contents($root . '/admin-react/src/features/counselors/CounselorsPage.tsx');
$actionApi = (string)file_get_contents($root . '/api/admin/counselor-action.php');
$adminIndex = (string)file_get_contents($root . '/admin/index.php');

foreach (['新增顾问', '编辑顾问', 'Modal', 'openAddModal', 'openEditModal', 'form.submit()', 'saveCounselor'] as $needle) {
    assert_admin_counselor_modal_contains($needle, $reactPage, 'React counselor page should keep modal add/edit flow: ' . $needle);
}
assert_admin_counselor_modal_contains("action === 'saveCounselor'", $actionApi, 'Counselor API should save add/edit requests.');
assert_admin_counselor_modal_contains('UPDATE counselors SET code = ?', $actionApi, 'Counselor API should update existing counselors.');
assert_admin_counselor_modal_contains('INSERT INTO counselors', $actionApi, 'Counselor API should create new counselors.');
assert_admin_counselor_modal_not_contains('qr_app_shell_start(', $adminIndex, 'Legacy admin index should no longer render PHP UI.');

echo "admin counselor modal tests passed\n";
