<?php
declare(strict_types=1);

$root = getenv('QR_REDIRECT_ROOT') ?: dirname(__DIR__);

function fail_public_form_redesign(string $message): void
{
    fwrite(STDERR, $message . "\n");
    exit(1);
}

function assert_public_form_redesign_contains(string $needle, string $haystack, string $message): void
{
    if (strpos($haystack, $needle) === false) {
        fail_public_form_redesign($message . "\nMissing: " . $needle);
    }
}

function assert_public_form_redesign_not_contains(string $needle, string $haystack, string $message): void
{
    if (strpos($haystack, $needle) !== false) {
        fail_public_form_redesign($message . "\nUnexpected: " . $needle);
    }
}

$publicHost = (string)file_get_contents($root . '/r.php');
$publicPagePath = $root . '/admin-react/src/features/publicIntake/PublicIntakePage.tsx';
if (!is_file($publicPagePath)) {
    fail_public_form_redesign('React public intake page should exist.' . "\nMissing file: " . $publicPagePath);
}
$publicPage = (string)file_get_contents($publicPagePath);
$css = (string)file_get_contents($root . '/admin/assets/admin.css');

assert_public_form_redesign_contains("qr_react_mount_html('intake')", $publicHost, 'Public r.php should mount the React intake mode.');
assert_public_form_redesign_contains('qr_react_asset_tags()', $publicHost, 'Public r.php should load React assets.');

foreach ([
    'intake-modern-shell',
    'intake-form-panel',
    'intake-question-list',
    'intake-submit-bar',
    'channel-choice-modern-grid',
    'channel-choice-modern-card',
] as $needle) {
    assert_public_form_redesign_contains($needle, $publicPage, 'React public form should use redesigned layout marker: ' . $needle);
}

foreach ([
    '.intake-modern-shell',
    '.intake-form-panel',
    '.intake-question-list',
    '.intake-submit-bar',
    '.intake-hero .gift-list',
    '.intake-react-field > span',
    '.channel-choice-modern-grid',
    '.channel-choice-modern-card',
    '@media (max-width: 40rem)',
] as $needle) {
    assert_public_form_redesign_contains($needle, $css, 'CSS should style redesigned public form marker: ' . $needle);
}

assert_public_form_redesign_contains(
    'grid-template-columns: minmax(18rem, 0.8fr) minmax(32rem, 1.2fr);',
    $css,
    'Desktop public intake layout should keep the intro column compact and give the form enough width.'
);
assert_public_form_redesign_contains(
    "justify-content: stretch;\n    justify-items: stretch;",
    $css,
    'Mobile public intake submit bar should stretch instead of keeping the desktop right-aligned width.'
);
assert_public_form_redesign_contains(
    "width: 100%;\n    justify-self: stretch;",
    $css,
    'Mobile public intake submit button should fill the form width.'
);
assert_public_form_redesign_not_contains(
    ".intake-submit-bar {\n  position: sticky",
    $css,
    'Public submit button should not use sticky positioning because it can overlap the last field.'
);

echo "public form redesign tests passed\n";
