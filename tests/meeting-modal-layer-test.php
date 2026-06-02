<?php
declare(strict_types=1);

$root = getenv('QR_REDIRECT_ROOT') ?: dirname(__DIR__);

function fail_modal_layer(string $message): void
{
    fwrite(STDERR, $message . "\n");
    exit(1);
}

function assert_modal_layer_contains(string $needle, string $haystack, string $message): void
{
    if (strpos($haystack, $needle) === false) {
        fail_modal_layer($message . "\nMissing: " . $needle);
    }
}

$js = (string)file_get_contents($root . '/admin/assets/admin.js');
$css = (string)file_get_contents($root . '/admin/assets/admin.css');

assert_modal_layer_contains('document.body.appendChild(modal);', $js, 'Meeting modal should be moved to the body so glass/card stacking contexts cannot cover it.');
assert_modal_layer_contains("modal.setAttribute('data-meeting-modal-root', 'body');", $js, 'Meeting modal should mark that it has been promoted to the page root.');
assert_modal_layer_contains('z-index: 1000;', $css, 'Meeting modal should use a high page-level z-index.');
assert_modal_layer_contains('background: rgba(15, 23, 42, 0.58);', $css, 'Meeting modal backdrop should add a gray transparent overlay across the page.');
assert_modal_layer_contains('isolation: isolate;', $css, 'Meeting modal should isolate its backdrop and panel layering.');

echo "meeting modal layer tests passed\n";
