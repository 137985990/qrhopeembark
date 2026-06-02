<?php
declare(strict_types=1);

$root = getenv('QR_REDIRECT_ROOT') ?: dirname(__DIR__);
require $root . '/bootstrap.php';

function fail_paper_case_links(string $message): void
{
    fwrite(STDERR, $message . "\n");
    exit(1);
}

function assert_paper_case_contains(string $needle, string $haystack, string $message): void
{
    if (strpos($haystack, $needle) === false) {
        fail_paper_case_links($message . "\nMissing: " . $needle);
    }
}

function assert_paper_case_not_contains(string $needle, string $haystack, string $message): void
{
    if (strpos($haystack, $needle) !== false) {
        fail_paper_case_links($message . "\nUnexpected: " . $needle);
    }
}

function assert_paper_case_same($expected, $actual, string $message): void
{
    if ($expected !== $actual) {
        fail_paper_case_links($message . "\nExpected: " . var_export($expected, true) . "\nActual: " . var_export($actual, true));
    }
}

$bootstrap = (string)file_get_contents($root . '/bootstrap.php');
$postSubmitReact = (string)file_get_contents($root . '/admin-react/src/features/postSubmit/PostSubmitPage.tsx');
$postSubmitSaveApi = (string)file_get_contents($root . '/api/admin/post-submit-save.php');
$successApi = (string)file_get_contents($root . '/api/public/success.php');

assert_paper_case_contains("'paper_cases' =>", $bootstrap, 'Default settings should store paper cases as a dynamic list.');
assert_paper_case_contains('qr_normalize_paper_cases', $bootstrap, 'Bootstrap should normalize dynamic paper case rows.');
assert_paper_case_contains('paper_cases', $postSubmitReact, 'React post-submit page should edit paper cases as a dynamic array.');
assert_paper_case_contains('添加论文案例', $postSubmitReact, 'React post-submit page should include an add paper case button.');
assert_paper_case_contains('删除论文案例', $postSubmitReact, 'React post-submit page should include remove buttons for paper cases.');
assert_paper_case_not_contains('paper_case_4_label', $postSubmitReact, 'React post-submit page should not hardcode four paper case inputs.');
assert_paper_case_contains('paper_cases', $postSubmitSaveApi, 'Post-submit save API should save paper cases.');
assert_paper_case_contains('paperCases', $successApi, 'Success API should expose paper cases from settings.');
assert_paper_case_contains('qr_paper_case_links_inline_html', $bootstrap, 'Email and success preview should share paper case rendering.');
assert_paper_case_not_contains('$paperOne', $bootstrap, 'Email should not keep hardcoded paper case variables.');

$defaults = qr_default_post_submit_settings();
assert_paper_case_same(2, count($defaults['paper_cases'] ?? []), 'Default settings should keep the two existing paper examples.');

$links = qr_paper_case_links([
    'paper_cases' => [
        ['label' => 'AI 研究案例', 'url' => 'https://example.com/ai'],
        ['label' => '', 'url' => 'https://example.com/hidden'],
        ['label' => '空链接案例', 'url' => ''],
        ['label' => '科研案例', 'url' => 'https://example.com/research'],
    ],
]);

assert_paper_case_same(2, count($links), 'Only rows with both label and URL should be rendered.');
assert_paper_case_same('AI 研究案例', $links[0]['label'] ?? null, 'First editable paper case label should be returned.');
assert_paper_case_same('https://example.com/research', $links[1]['url'] ?? null, 'Later editable paper case URL should be returned.');

$html = qr_paper_case_links_inline_html([
    'paper_cases' => [
        ['label' => 'AI <案例>', 'url' => 'https://example.com/?a=1&b=2'],
    ],
]);
assert_paper_case_contains('AI &lt;案例&gt;', $html, 'Paper case label should be escaped.');
assert_paper_case_contains('https://example.com/?a=1&amp;b=2', $html, 'Paper case URL should be escaped.');

echo "paper case links tests passed\n";
