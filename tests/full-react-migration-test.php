<?php
declare(strict_types=1);

$root = getenv('QR_REDIRECT_ROOT') ?: dirname(__DIR__);

function fail_full_react_migration(string $message): void
{
    fwrite(STDERR, $message . "\n");
    exit(1);
}

function assert_full_react_contains(string $needle, string $haystack, string $message): void
{
    if (strpos($haystack, $needle) === false) {
        fail_full_react_migration($message . "\nMissing: " . $needle);
    }
}

function assert_full_react_not_contains(string $needle, string $haystack, string $message): void
{
    if (strpos($haystack, $needle) !== false) {
        fail_full_react_migration($message . "\nUnexpected: " . $needle);
    }
}

foreach ([
    'index.php' => "qr_react_mount_html('login')",
    'success.php' => "qr_react_mount_html('success')",
] as $page => $mountMarker) {
    $source = (string)file_get_contents($root . '/' . $page);
    assert_full_react_contains($mountMarker, $source, $page . ' should be a React host.');
    assert_full_react_contains('qr_react_asset_tags()', $source, $page . ' should load React assets.');
    assert_full_react_not_contains('<form', $source, $page . ' should not render PHP forms.');
    assert_full_react_not_contains('<button', $source, $page . ' should not render PHP buttons.');
}

foreach ([
    'admin/index.php' => "#counselors",
    'admin/submissions.php' => "#submissions",
    'admin/channels.php' => "#channels",
    'admin/form-settings.php' => "#forms",
    'admin/post-submit.php' => "#post-submit",
    'admin/form-preview.php' => "#forms",
] as $page => $hash) {
    $source = (string)file_get_contents($root . '/' . $page);
    assert_full_react_contains('qr_admin_react_path()', $source, $page . ' should redirect to React admin.');
    assert_full_react_contains($hash, $source, $page . ' should target the matching React module.');
    assert_full_react_not_contains('qr_app_shell_start(', $source, $page . ' should not render the PHP app shell.');
    assert_full_react_not_contains('<form', $source, $page . ' should not render PHP forms.');
}

$loginApi = (string)@file_get_contents($root . '/api/auth/login.php');
assert_full_react_contains('qr_verify_csrf', $loginApi, 'Login API should verify CSRF.');
assert_full_react_contains('qr_login_admin()', $loginApi, 'Login API should keep admin authentication in PHP.');
assert_full_react_contains('qr_login_counselor($row)', $loginApi, 'Login API should keep counselor authentication in PHP.');
assert_full_react_contains('redirectUrl', $loginApi, 'Login API should return the post-login destination.');

$successApi = (string)@file_get_contents($root . '/api/public/success.php');
assert_full_react_contains('qr_post_submit_settings_for_channel', $successApi, 'Success API should load channel-specific success settings.');
assert_full_react_contains('paperCases', $successApi, 'Success API should expose paper cases as structured data.');
assert_full_react_contains('meetingInfo', $successApi, 'Success API should expose meeting info as structured data.');

$uploadApi = (string)@file_get_contents($root . '/api/admin/post-submit-upload.php');
assert_full_react_contains("require __DIR__ . '/_bootstrap.php'", $uploadApi, 'Post-submit upload API should use admin API bootstrap.');
assert_full_react_contains('qr_api_require_csrf', $uploadApi, 'Post-submit upload API should verify CSRF.');
foreach (['service_qr', 'group_qr', 'plan_pdf', 'move_uploaded_file', 'qr_touch_refresh_version'] as $needle) {
    assert_full_react_contains($needle, $uploadApi, 'Post-submit upload API should support: ' . $needle);
}

$reactApi = (string)file_get_contents($root . '/admin-react/src/api.ts');
foreach (['loginAccount', 'fetchLoginContext', 'fetchPublicSuccess', 'uploadPostSubmitAsset'] as $needle) {
    assert_full_react_contains($needle, $reactApi, 'React API helper should include: ' . $needle);
}

$reactPostSubmit = (string)file_get_contents($root . '/admin-react/src/features/postSubmit/PostSubmitPage.tsx');
assert_full_react_contains('Upload', $reactPostSubmit, 'React post-submit page should upload assets directly.');
assert_full_react_contains('uploadPostSubmitAsset', $reactPostSubmit, 'React post-submit page should call the upload API.');
assert_full_react_not_contains('继续使用原页面上传', $reactPostSubmit, 'React post-submit page should not send users to the legacy PHP upload page.');
assert_full_react_not_contains('dangerouslySetInnerHTML', $reactPostSubmit, 'React post-submit preview should render structured data instead of PHP HTML.');

$postSubmitApi = (string)@file_get_contents($root . '/api/admin/post-submit.php');
assert_full_react_not_contains('previewHtml', $postSubmitApi, 'Post-submit API should not return PHP-rendered preview HTML.');

$bootstrap = (string)file_get_contents($root . '/bootstrap.php');
foreach (['qr_app_shell_start', 'qr_app_sidebar_html', 'qr_app_page_header', 'qr_admin_post_submit_preview', 'qr_meeting_info_success_html'] as $legacyFunction) {
    assert_full_react_not_contains('function ' . $legacyFunction, $bootstrap, 'Bootstrap should not keep legacy PHP frontend helper: ' . $legacyFunction);
}

$reactApp = (string)file_get_contents($root . '/admin-react/src/App.tsx');
foreach (['LoginPage', 'PublicSuccessPage', "mountMode === 'login'", "mountMode === 'success'"] as $needle) {
    assert_full_react_contains($needle, $reactApp, 'React app should route mount mode: ' . $needle);
}

echo "full React migration tests passed\n";
