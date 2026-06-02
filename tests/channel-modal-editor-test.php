<?php
declare(strict_types=1);

$root = getenv('QR_REDIRECT_ROOT') ?: dirname(__DIR__);

function fail_channel_modal_editor(string $message): void
{
    fwrite(STDERR, $message . "\n");
    exit(1);
}

function assert_channel_modal_editor_contains(string $needle, string $haystack, string $message): void
{
    if (strpos($haystack, $needle) === false) {
        fail_channel_modal_editor($message . "\nMissing: " . $needle);
    }
}

function assert_channel_modal_editor_not_contains(string $needle, string $haystack, string $message): void
{
    if (strpos($haystack, $needle) !== false) {
        fail_channel_modal_editor($message . "\nUnexpected: " . $needle);
    }
}

$reactPage = (string)file_get_contents($root . '/admin-react/src/features/channels/ChannelsPage.tsx');
$legacy = (string)file_get_contents($root . '/admin/channels.php');

foreach (['通道列表', '新建通道', '编辑通道', 'Modal', 'openCreateModal', 'openEditModal', 'saveChannel'] as $needle) {
    assert_channel_modal_editor_contains($needle, $reactPage, 'React channel page should keep list and modal editing: ' . $needle);
}
assert_channel_modal_editor_contains('Table', $reactPage, 'React channel page should render channels as a table.');
assert_channel_modal_editor_contains('Switch', $reactPage, 'React channel modal should edit active status.');
assert_channel_modal_editor_not_contains('isset($_GET[\'edit\'])', $legacy, 'Legacy channel redirect should not depend on GET edit state.');
assert_channel_modal_editor_not_contains('<section class="panel-grid">', $legacy, 'Legacy channel redirect should not keep old layout.');

echo "channel modal editor tests passed\n";
