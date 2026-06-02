<?php
declare(strict_types=1);

$root = getenv('QR_REDIRECT_ROOT') ?: dirname(__DIR__);

function fail_success_modules(string $message): void
{
    fwrite(STDERR, $message . "\n");
    exit(1);
}

function assert_success_modules_contains(string $needle, string $haystack, string $message): void
{
    if (strpos($haystack, $needle) === false) {
        fail_success_modules($message . "\nMissing: " . $needle);
    }
}

$bootstrap = (string)file_get_contents($root . '/bootstrap.php');
$postSubmitReact = (string)file_get_contents($root . '/admin-react/src/features/postSubmit/PostSubmitPage.tsx');
$postSubmitSaveApi = (string)file_get_contents($root . '/api/admin/post-submit-save.php');
$successApi = (string)file_get_contents($root . '/api/public/success.php');
$successReact = (string)file_get_contents($root . '/admin-react/src/features/publicSuccess/PublicSuccessPage.tsx');

foreach (['show_plan_pdf', 'show_paper_links', 'show_website_link', 'show_meeting_info', 'success_title', 'success_body'] as $key) {
    assert_success_modules_contains("'" . $key . "'", $bootstrap, 'Default post-submit settings should include ' . $key . '.');
    assert_success_modules_contains($key, $postSubmitReact, 'React post-submit page should edit ' . $key . '.');
    assert_success_modules_contains($key, $postSubmitSaveApi, 'Post-submit save API should persist ' . $key . '.');
}

foreach (['showPlanPdf', 'showPaperLinks', 'showWebsiteLink', 'showMeetingInfo'] as $key) {
    assert_success_modules_contains($key, $successApi, 'Success API should expose visibility: ' . $key);
    assert_success_modules_contains($key, $successReact, 'React success page should render visibility: ' . $key);
}
assert_success_modules_contains('data.copy.title', $successReact, 'React success page should use configured title.');
assert_success_modules_contains('data.copy.body', $successReact, 'React success page should use configured body.');

echo "channel success modules tests passed\n";
