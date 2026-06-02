<?php
declare(strict_types=1);

$root = getenv('QR_REDIRECT_ROOT') ?: dirname(__DIR__);

function fail_public_intake_submit_json(string $message): void
{
    fwrite(STDERR, $message . "\n");
    exit(1);
}

function assert_public_intake_submit_contains(string $needle, string $haystack, string $message): void
{
    if (strpos($haystack, $needle) === false) {
        fail_public_intake_submit_json($message . "\nMissing: " . $needle);
    }
}

$submitApiPath = $root . '/api/public/intake-submit.php';
$reactApiPath = $root . '/admin-react/src/api.ts';
if (!is_file($submitApiPath)) {
    fail_public_intake_submit_json('Public intake submit API should exist.' . "\nMissing file: " . $submitApiPath);
}
if (!is_file($reactApiPath)) {
    fail_public_intake_submit_json('React API helper should exist.' . "\nMissing file: " . $reactApiPath);
}

$submitApi = (string)file_get_contents($submitApiPath);
$reactApi = (string)file_get_contents($reactApiPath);

assert_public_intake_submit_contains(
    'qr_public_submit_install_json_error_guard();',
    $submitApi,
    'Public submit API should install a JSON fatal-error guard before request processing.'
);
assert_public_intake_submit_contains(
    '$cleanAnswers = [];',
    $submitApi,
    'Public submit API must initialize clean answers before passing them by reference.'
);
assert_public_intake_submit_contains(
    'qr_validate_dynamic_submission($formConfig, $answers, $cleanAnswers)',
    $submitApi,
    'Public submit API should validate dynamic submissions with the initialized clean answers array.'
);
assert_public_intake_submit_contains(
    'readJsonPayload',
    $reactApi,
    'React public APIs should parse JSON through a helper that handles non-JSON server errors gracefully.'
);
assert_public_intake_submit_contains(
    '服务器返回了非 JSON 内容，请刷新后重试。',
    $reactApi,
    'React public APIs should not expose raw JSON parse errors to users.'
);

echo "public intake submit JSON tests passed\n";
