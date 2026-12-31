<?php
// Shared Markdown-only filtering. Do not use this to alter rendered public HTML.
function seo_md_ui_nodes(DOMNode $scope): array
{
    $doc = $scope instanceof DOMDocument ? $scope : $scope->ownerDocument;
    $xpath = new DOMXPath($doc);
    $clauses = [
        './/form//label', './/form//button', './/form//input', './/form//select',
        './/form//option', './/form//textarea', './/form//*[@hidden]',
        './/form//*[@role="status" or @role="alert"]',
        './/form//*[@aria-hidden="true" or @aria-live="polite" or @aria-live="assertive"]',
        './/form//*[contains(translate(@style, " ", ""), "display:none") or contains(translate(@style, " ", ""), "visibility:hidden")]',
        './/*[@id="formSuccess" or @id="formError"]',
    ];
    foreach (['form-success','form-error','validation-error','invalid-feedback','valid-feedback','field-error'] as $class) {
        $clauses[] = './/*[contains(concat(" ", normalize-space(@class), " "), " '.$class.' ")]';
    }
    $matches = $xpath->query(implode(' | ', $clauses), $scope);
    $nodes = [];
    if ($matches) foreach ($matches as $node) $nodes[] = $node;
    return $nodes;
}
function seo_md_ui_normalize(string $line): string
{
    return trim(preg_replace('~\s+~u', ' ', html_entity_decode($line, ENT_QUOTES | ENT_HTML5, 'UTF-8')) ?? $line);
}
function seo_md_clean_document(string $markdown, string $template): string
{
    if ($template === '') return $markdown;
    $dom = new DOMDocument('1.0','UTF-8');
    $prev = libxml_use_internal_errors(true);
    $dom->loadHTML('<?xml encoding="utf-8" ?>'.$template, LIBXML_NONET);
    libxml_clear_errors();
    libxml_use_internal_errors($prev);
    $ui = [];
    foreach (seo_md_ui_nodes($dom) as $node) {
        $value = seo_md_ui_normalize($node->textContent);
        if ($value !== '') $ui[$value] = true;
    }
    if (!$ui) return $markdown;
    // Remove only complete UI-only lines that match elements in the corresponding template.
    // Do not strip general words like "success" or hidden FAQ answers from article content.
    $lines = explode("\n", $markdown);
    $filtered = [];
    foreach ($lines as $line) {
        if (!isset($ui[seo_md_ui_normalize($line)])) $filtered[] = $line;
    }
    return implode("\n", $filtered);
}
function seo_md_remove_ui_nodes(DOMElement $scope): void
{
    foreach (array_reverse(seo_md_ui_nodes($scope)) as $node) {
        if ($node->parentNode) $node->parentNode->removeChild($node);
    }
}
