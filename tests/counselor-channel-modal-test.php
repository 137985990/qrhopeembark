<?php
declare(strict_types=1);

$root = getenv('QR_REDIRECT_ROOT') ?: dirname(__DIR__);

function fail_channel_modal(string $message): void
{
    fwrite(STDERR, $message . "\n");
    exit(1);
}

function assert_channel_modal_contains(string $needle, string $haystack, string $message): void
{
    if (strpos($haystack, $needle) === false) {
        fail_channel_modal($message . "\nMissing: " . $needle);
    }
}

function assert_channel_modal_not_contains(string $needle, string $haystack, string $message): void
{
    if (strpos($haystack, $needle) !== false) {
        fail_channel_modal($message . "\nUnexpected: " . $needle);
    }
}

$reactPage = (string)file_get_contents($root . '/admin-react/src/features/counselors/CounselorsPage.tsx');
$legacyIndex = (string)file_get_contents($root . '/admin/index.php');

assert_channel_modal_contains('报名表通道', $reactPage, 'Counselor table should show a compact channel summary.');
assert_channel_modal_contains('channelLabel', $reactPage, 'Counselor table should show selected channel tags.');
assert_channel_modal_contains('openChannelModal', $reactPage, 'Counselor table should open channel assignment in a modal.');
assert_channel_modal_contains('setChannelRow(row)', $reactPage, 'Channel choices should live inside a modal state.');
assert_channel_modal_contains('mode="multiple"', $reactPage, 'Channel modal should support multiple selected forms.');
assert_channel_modal_contains('saveCounselorChannels', $reactPage, 'Channel modal should submit selected channel keys via API.');
assert_channel_modal_not_contains('class="inline-form channel-checkbox-form"', $legacyIndex, 'Legacy counselor page should not render the old inline checkbox form.');

echo "counselor channel modal tests passed\n";
