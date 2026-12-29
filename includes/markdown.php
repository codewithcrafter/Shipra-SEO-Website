<?php
declare(strict_types=1);

/**
 * Central Markdown content loader, parser, and template injector
 * for all non-blog public pages.
 */

function markdown_page_map(): array
{
    return [
        'home' => ['template' => 'index.html', 'markdown' => 'markdown/home.md'],
        'about' => ['template' => 'about.html', 'markdown' => 'markdown/about.md'],
        'services' => ['template' => 'services.html', 'markdown' => 'markdown/services.md'],
        'contact' => ['template' => 'contact.html', 'markdown' => 'markdown/contact.md'],
        'on-page-seo' => ['template' => 'services/on-page-seo.html', 'markdown' => 'markdown/on-page-seo.md'],
        'technical-seo' => ['template' => 'services/technical-seo.html', 'markdown' => 'markdown/technical-seo.md'],
        'off-page-seo' => ['template' => 'services/off-page-seo.html', 'markdown' => 'markdown/off-page-seo.md'],
        'local-seo' => ['template' => 'services/local-seo.html', 'markdown' => 'markdown/local-seo.md'],
        'ecommerce-seo' => ['template' => 'services/ecommerce-seo.html', 'markdown' => 'markdown/ecommerce-seo.md'],
        'geo-services' => ['template' => 'services/geo-services.html', 'markdown' => 'markdown/geo-services.md'],
    ];
}

function markdown_is_safe_url(string $url): bool
{
    $url = trim($url);
    if ($url === '') {
        return false;
    }
    if ($url[0] === '/' || $url[0] === '#' || str_starts_with($url, './') || str_starts_with($url, '../')) {
        return true;
    }
    if (preg_match('#^(https?|mailto|tel):#i', $url)) {
        return true;
    }
    return !preg_match('#^[a-z][a-z0-9+.-]*:#i', $url);
}

function markdown_inline_to_html(string $text): string
{
    $escaped = htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

    // Inline links: [text](url)
    $escaped = preg_replace_callback(
        '/\[([^\]]+)\]\(([^)\s]+)\)/',
        static function (array $m): string {
            $label = $m[1];
            $rawUrl = html_entity_decode($m[2], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            if (!markdown_is_safe_url($rawUrl)) {
                return $label;
            }
            $safeUrl = htmlspecialchars($rawUrl, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            $extra = preg_match('#^https?://#i', $rawUrl) ? ' target="_blank" rel="noopener noreferrer"' : '';
            return '<a href="' . $safeUrl . '"' . $extra . '>' . $label . '</a>';
        },
        $escaped
    );

    // Inline code: `code`
    $escaped = preg_replace('/`([^`]+)`/', '<code>$1</code>', $escaped);
    // Bold: **text** or __text__
    $escaped = preg_replace('/\*\*(.+?)\*\*/s', '<strong>$1</strong>', $escaped);
    $escaped = preg_replace('/__(.+?)__/s', '<strong>$1</strong>', $escaped);
    // Italic: *text*
    $escaped = preg_replace('/(?<!\*)\*(?!\*)(.+?)(?<!\*)\*(?!\*)/s', '<em>$1</em>', $escaped);

    return $escaped;
}

function markdown_to_html(string $md): string
{
    $lines = preg_split("/\r\n|\n|\r/", trim($md));
    if (!$lines) {
        return '';
    }

    $html = [];
    $para = [];
    $listType = '';
    $listItems = [];

    $flushPara = static function () use (&$para, &$html): void {
        if ($para) {
            $html[] = '<p>' . markdown_inline_to_html(implode(' ', $para)) . '</p>';
            $para = [];
        }
    };

    $flushList = static function () use (&$listType, &$listItems, &$html): void {
        if ($listItems) {
            $tag = $listType === 'ol' ? 'ol' : 'ul';
            $lis = array_map(static fn(string $item): string => '<li>' . markdown_inline_to_html($item) . '</li>', $listItems);
            $html[] = "<$tag>" . implode('', $lis) . "</$tag>";
            $listItems = [];
            $listType = '';
        }
    };

    foreach ($lines as $line) {
        $trim = trim($line);
        if ($trim === '' || preg_match('/^<!--.*-->$/', $trim)) {
            $flushPara();
            $flushList();
            continue;
        }
        if (preg_match('/^---+$|^\*\*\*+$/', $trim)) {
            $flushPara();
            $flushList();
            $html[] = '<hr />';
            continue;
        }
        if (preg_match('/^(#{1,6})\s+(.+)$/', $trim, $m)) {
            $flushPara();
            $flushList();
            $lvl = strlen($m[1]);
            $html[] = "<h$lvl>" . markdown_inline_to_html($m[2]) . "</h$lvl>";
            continue;
        }
        if (preg_match('/^>\s+(.+)$/', $trim, $m)) {
            $flushPara();
            $flushList();
            $html[] = '<blockquote><p>' . markdown_inline_to_html($m[1]) . '</p></blockquote>';
            continue;
        }
        if (preg_match('/^[-*]\s+(.+)$/', $trim, $m)) {
            $flushPara();
            if ($listType !== '' && $listType !== 'ul') {
                $flushList();
            }
            $listType = 'ul';
            $listItems[] = $m[1];
            continue;
        }
        if (preg_match('/^\d+\.\s+(.+)$/', $trim, $m)) {
            $flushPara();
            if ($listType !== '' && $listType !== 'ol') {
                $flushList();
            }
            $listType = 'ol';
            $listItems[] = $m[1];
            continue;
        }
        $flushList();
        $para[] = $trim;
    }

    $flushPara();
    $flushList();

    return implode("\n", $html);
}

/**
 * Parse a Markdown document into sections keyed by <!-- section: X --> markers
 * and ordered content blocks within each section.
 *
 * @return array{sections: array<string|int, array{blocks: list<array{type:string, text:string, raw:string}>}>, extra: list<string>}
 */
function markdown_parse_sections(string $md): array
{
    $lines = preg_split("/\r\n|\n|\r/", $md);
    $sections = [];
    $extra = [];
    $currentKey = null;
    $rawLines = [];

    $flushSection = static function () use (&$currentKey, &$rawLines, &$sections, &$extra): void {
        if ($currentKey === null) {
            return;
        }
        $sectionMd = implode("\n", $rawLines);
        $blocks = markdown_parse_section_blocks($sectionMd);
        if (is_int($currentKey) || ctype_digit((string)$currentKey)) {
            $sections[(int)$currentKey] = ['blocks' => $blocks, 'raw' => $sectionMd];
        } else {
            $extra[] = $sectionMd;
        }
        $rawLines = [];
    };

    foreach ($lines as $line) {
        if (preg_match('/^\s*<!--\s*section:\s*([a-z0-9_-]+)\s*-->\s*$/i', $line, $m)) {
            $flushSection();
            $currentKey = $m[1];
            continue;
        }
        if ($currentKey !== null) {
            $rawLines[] = $line;
        }
    }
    $flushSection();

    return ['sections' => $sections, 'extra' => $extra];
}

function markdown_parse_section_blocks(string $sectionMd): array
{
    $lines = preg_split("/\r\n|\n|\r/", trim($sectionMd));
    $blocks = [];
    $para = [];

    $flushPara = static function () use (&$para, &$blocks): void {
        if ($para) {
            $text = implode(' ', $para);
            $blocks[] = ['type' => 'paragraph', 'text' => $text, 'raw' => $text];
            $para = [];
        }
    };

    foreach ($lines as $line) {
        $trim = trim($line);
        if ($trim === '' || preg_match('/^<!--.*-->$/', $trim)) {
            $flushPara();
            continue;
        }
        if (preg_match('/^(#{1,6})\s+(.+)$/', $trim, $m)) {
            $flushPara();
            $blocks[] = ['type' => 'heading', 'level' => strlen($m[1]), 'text' => $m[2], 'raw' => $trim];
            continue;
        }
        if (preg_match('/^[-*]\s+(.+)$/', $trim, $m)) {
            $flushPara();
            $blocks[] = ['type' => 'list_item', 'text' => $m[1], 'raw' => $trim];
            continue;
        }
        if (preg_match('/^\d+\.\s+(.+)$/', $trim, $m)) {
            $flushPara();
            $blocks[] = ['type' => 'list_item', 'text' => $m[1], 'raw' => $trim];
            continue;
        }
        $para[] = $trim;
    }
    $flushPara();

    return $blocks;
}

function markdown_dom_collect_slots(DOMElement $sectionEl): array
{
    $xpath = new DOMXPath($sectionEl->ownerDocument);
    $nodes = $xpath->query('.//h1 | .//h2 | .//h3 | .//h4 | .//p | .//li | .//button[contains(concat(" ", normalize-space(@class), " "), " faq-question ")]', $sectionEl);
    $slots = [];
    if (!$nodes) {
        return $slots;
    }

    foreach ($nodes as $node) {
        if (!$node instanceof DOMElement) {
            continue;
        }
        // Skip elements inside forms, scripts, styles, or nested inside another slot
        $skip = false;
        $parent = $node->parentNode;
        while ($parent instanceof DOMElement) {
            $tag = strtolower($parent->tagName);
            if ($tag === 'form' || $tag === 'script' || $tag === 'style' || $tag === 'svg') {
                $skip = true;
                break;
            }
            if ($parent === $sectionEl) {
                break;
            }
            if (in_array($tag, ['h1', 'h2', 'h3', 'h4', 'p', 'li'], true)) {
                $skip = true;
                break;
            }
            $parent = $parent->parentNode;
        }
        if ($skip) {
            continue;
        }

        $text = markdown_node_to_inline_md($node);
        if (trim($text) === '') {
            continue;
        }
        $slots[] = ['node' => $node, 'text' => $text];
    }

    return $slots;
}

function markdown_node_to_inline_md(DOMElement $node): string
{
    $out = '';
    foreach ($node->childNodes as $child) {
        if ($child instanceof DOMText) {
            $out .= $child->wholeText;
        } elseif ($child instanceof DOMElement) {
            $tag = strtolower($child->tagName);
            if ($tag === 'svg') {
                continue;
            }
            $cls = $child->getAttribute('class');
            if ($tag === 'span' && str_contains($cls, 'faq-icon')) {
                continue;
            }
            if ($tag === 'a') {
                $href = trim($child->getAttribute('href'));
                $inner = trim(markdown_node_to_inline_md($child));
                if ($href !== '' && $inner !== '') {
                    $out .= '[' . $inner . '](' . $href . ')';
                } else {
                    $out .= $inner;
                }
            } elseif ($tag === 'strong' || $tag === 'b') {
                $inner = trim(markdown_node_to_inline_md($child));
                $out .= $inner !== '' ? '**' . $inner . '**' : '';
            } elseif ($tag === 'em' || $tag === 'i') {
                $inner = trim(markdown_node_to_inline_md($child));
                $out .= $inner !== '' ? '*' . $inner . '*' : '';
            } elseif ($tag === 'br') {
                $out .= ' ';
            } else {
                $inner = markdown_node_to_inline_md($child);
                if ($tag === 'span' && str_contains($cls, 'hero__title-line')) {
                    $out .= trim($inner) . ' ';
                } else {
                    $out .= $inner;
                }
            }
        }
    }
    return trim(preg_replace('/\s+/u', ' ', $out) ?? '');
}

function markdown_replace_slot_content(DOMElement $node, string $mdText): void
{
    $doc = $node->ownerDocument;
    $html = markdown_inline_to_html($mdText);

    // Preserve structural child elements like leading <svg> icons, <span class="faq-icon">, or <span class="hero__title-line">
    $preservedPrefix = [];
    $preservedSuffix = [];
    $titleLineSpan = null;

    foreach ($node->childNodes as $child) {
        if ($child instanceof DOMElement) {
            $tag = strtolower($child->tagName);
            $cls = $child->getAttribute('class');
            if ($tag === 'svg') {
                $preservedPrefix[] = $child->cloneNode(true);
            } elseif ($tag === 'span' && str_contains($cls, 'faq-icon')) {
                $preservedSuffix[] = $child->cloneNode(true);
            } elseif ($tag === 'span' && str_contains($cls, 'hero__title-line') && $titleLineSpan === null) {
                $titleLineSpan = $child->cloneNode(false);
            }
        }
    }

    while ($node->firstChild) {
        $node->removeChild($node->firstChild);
    }

    foreach ($preservedPrefix as $el) {
        $node->appendChild($el);
    }

    $frag = $doc->createDocumentFragment();
    $tmp = new DOMDocument('1.0', 'UTF-8');
    @$tmp->loadHTML('<?xml encoding="utf-8" ?><div>' . $html . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
    $wrapper = $tmp->getElementsByTagName('div')->item(0);

    if ($titleLineSpan !== null) {
        if ($wrapper) {
            foreach ($wrapper->childNodes as $c) {
                $titleLineSpan->appendChild($doc->importNode($c, true));
            }
        }
        $node->appendChild($titleLineSpan);
    } elseif ($wrapper) {
        foreach ($wrapper->childNodes as $c) {
            $frag->appendChild($doc->importNode($c, true));
        }
        $node->appendChild($frag);
    }

    foreach ($preservedSuffix as $el) {
        $node->appendChild($el);
    }
}

function markdown_collect_top_sections(DOMElement $root): array
{
    $xpath = new DOMXPath($root->ownerDocument);
    $nodes = $xpath->query('.//section', $root);
    $sections = [];
    if (!$nodes) {
        return $sections;
    }
    foreach ($nodes as $node) {
        if (!$node instanceof DOMElement) {
            continue;
        }
        $nested = false;
        $p = $node->parentNode;
        while ($p instanceof DOMElement && $p !== $root) {
            if (strtolower($p->tagName) === 'section') {
                $nested = true;
                break;
            }
            $p = $p->parentNode;
        }
        if (!$nested) {
            $sections[] = $node;
        }
    }
    return $sections;
}

function render_markdown_page(string $pageKey, string $baseDir): string
{
    $map = markdown_page_map();
    if (!isset($map[$pageKey])) {
        http_response_code(404);
        return 'Page not found.';
    }

    $templatePath = $baseDir . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $map[$pageKey]['template']);
    $markdownPath = $baseDir . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $map[$pageKey]['markdown']);

    if (!is_file($templatePath)) {
        http_response_code(404);
        return 'Template not found.';
    }

    $fullHtml = (string)file_get_contents($templatePath);

    // Fix relative asset/link paths when serving /services/* via root page.php
    // (Browser URL is /services/on-page-seo so relative ../ paths already resolve cleanly.)

    if (!is_file($markdownPath)) {
        return $fullHtml;
    }

    $mdContent = (string)file_get_contents($markdownPath);
    if (trim($mdContent) === '') {
        return $fullHtml;
    }

    if (!preg_match('/(<main\b[^>]*>)(.*?)(<\/main>)/is', $fullHtml, $m, PREG_OFFSET_CAPTURE)) {
        return $fullHtml;
    }

    $beforeMain = substr($fullHtml, 0, $m[0][1]);
    $mainOpen = $m[1][0];
    $mainInner = $m[2][0];
    $mainClose = $m[3][0];
    $afterMain = substr($fullHtml, $m[0][1] + strlen($m[0][0]));

    $parsed = markdown_parse_sections($mdContent);
    $hasSectionMarkers = (bool)($parsed['sections'] || $parsed['extra']);

    $dom = new DOMDocument('1.0', 'UTF-8');
    $prevUseErrors = libxml_use_internal_errors(true);
    $dom->loadHTML('<?xml encoding="utf-8" ?><main id="__md_main_root">' . $mainInner . '</main>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
    libxml_clear_errors();
    libxml_use_internal_errors($prevUseErrors);

    $root = $dom->getElementById('__md_main_root');
    if (!$root instanceof DOMElement) {
        return $fullHtml;
    }

    if (!$hasSectionMarkers) {
        // Format B: plain Markdown file (with optional ## Content section)
        $bodyMd = $mdContent;
        if (preg_match('/^##\s+Content\s*$/im', $mdContent, $cm, PREG_OFFSET_CAPTURE)) {
            $bodyMd = substr($mdContent, $cm[0][1] + strlen($cm[0][0]));
        }
        $blocks = markdown_parse_section_blocks($bodyMd);
        $byType = ['h1' => [], 'h2' => [], 'h3' => [], 'h4' => [], 'p' => [], 'li' => []];
        foreach ($blocks as $b) {
            if ($b['type'] === 'heading') {
                $k = 'h' . min(4, max(1, (int)$b['level']));
                $byType[$k][] = $b['text'];
            } elseif ($b['type'] === 'list_item') {
                $byType['li'][] = $b['text'];
            } elseif ($b['type'] === 'paragraph') {
                $t = trim($b['text']);
                // Skip eyebrow labels (e.g. "01 // ...") and standalone CTA button links ("[Label](url)")
                if (preg_match('/^\d{2}\s*\/\//', $t) || preg_match('/^\[[^\]]+\]\([^)]+\)$/', $t)) {
                    continue;
                }
                $byType['p'][] = $t;
            }
        }
        $idx = ['h1' => 0, 'h2' => 0, 'h3' => 0, 'h4' => 0, 'p' => 0, 'li' => 0];
        foreach (markdown_collect_top_sections($root) as $child) {
            foreach (markdown_dom_collect_slots($child) as $slot) {
                $tag = strtolower($slot['node']->tagName);
                if (!isset($byType[$tag])) {
                    continue;
                }
                if ($idx[$tag] < count($byType[$tag])) {
                    markdown_replace_slot_content($slot['node'], $byType[$tag][$idx[$tag]]);
                    $idx[$tag]++;
                }
            }
        }
    } else {
        $sectionIdx = 0;
    foreach (markdown_collect_top_sections($root) as $child) {
        $sectionIdx++;
        if (!isset($parsed['sections'][$sectionIdx])) {
            continue;
        }

        $blocks = $parsed['sections'][$sectionIdx]['blocks'];
        $slots = markdown_dom_collect_slots($child);
        $slotCount = count($slots);
        $blockCount = count($blocks);
        $limit = min($slotCount, $blockCount);

        for ($i = 0; $i < $limit; $i++) {
            markdown_replace_slot_content($slots[$i]['node'], $blocks[$i]['text']);
        }

        // If user added extra Markdown blocks in this section, render them cleanly at the end of the section's container
        if ($blockCount > $slotCount) {
            $extraMd = implode("\n\n", array_map(static fn(array $b): string => $b['raw'], array_slice($blocks, $slotCount)));
            $extraHtml = markdown_to_html($extraMd);
            if ($extraHtml !== '') {
                $targetContainer = $child;
                $xpath = new DOMXPath($dom);
                $containers = $xpath->query('./div[contains(concat(" ", normalize-space(@class), " "), " container ")]', $child);
                if ($containers && $containers->length > 0 && $containers->item(0) instanceof DOMElement) {
                    $targetContainer = $containers->item(0);
                }
                $tmp = new DOMDocument('1.0', 'UTF-8');
                @$tmp->loadHTML('<?xml encoding="utf-8" ?><div class="md-extra-blocks" style="margin-top:20px;">' . $extraHtml . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
                $extraNode = $tmp->getElementsByTagName('div')->item(0);
                if ($extraNode) {
                    $targetContainer->appendChild($dom->importNode($extraNode, true));
                }
            }
        }
    }
    }

    // Append any extra custom sections added by the user at the bottom of the Markdown file
    foreach ($parsed['extra'] as $extraSectionMd) {
        $extraHtml = markdown_to_html($extraSectionMd);
        if ($extraHtml === '') {
            continue;
        }
        $tmp = new DOMDocument('1.0', 'UTF-8');
        @$tmp->loadHTML('<?xml encoding="utf-8" ?><section class="section"><div class="container article-content">' . $extraHtml . '</div></section>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        $secNode = $tmp->getElementsByTagName('section')->item(0);
        if ($secNode) {
            $root->appendChild($dom->importNode($secNode, true));
        }
    }

    $renderedMain = '';
    foreach ($root->childNodes as $c) {
        $renderedMain .= $dom->saveHTML($c);
    }

    return $beforeMain . $mainOpen . $renderedMain . $mainClose . $afterMain;
}
