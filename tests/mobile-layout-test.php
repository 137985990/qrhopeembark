<?php
declare(strict_types=1);

$root = getenv('QR_REDIRECT_ROOT') ?: dirname(__DIR__);

function fail_test(string $message): void
{
    fwrite(STDERR, $message . "\n");
    exit(1);
}

function assert_contains_text(string $needle, string $haystack, string $message): void
{
    if (strpos($haystack, $needle) === false) {
        fail_test($message . "\nMissing: " . $needle);
    }
}

$css = (string)file_get_contents($root . '/admin/assets/admin.css');

assert_contains_text('overflow-x: hidden;', $css, 'Mobile layout should prevent whole-page horizontal overflow.');
assert_contains_text('overflow-wrap: anywhere;', $css, 'Long labels and mixed Chinese/English text should wrap on phones.');
assert_contains_text('max-width: 100vw;', $css, 'Mobile app shell should cap wide elements at the viewport.');
assert_contains_text('.form-month-toolbar .field,', $css, 'Month toolbar fields should have mobile width rules.');
assert_contains_text('.month-switcher .field {', $css, 'Month switcher fields should have mobile width rules.');
assert_contains_text('.month-switcher {', $css, 'Mobile month switcher should stack controls cleanly.');
assert_contains_text('-webkit-overflow-scrolling: touch;', $css, 'Scrollable mobile nav/table areas should use touch momentum scrolling.');

echo "mobile layout tests passed\n";
