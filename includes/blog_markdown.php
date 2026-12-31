<?php
declare(strict_types=1);

/**
 * Blog Markdown generator and sitemap.xml / llms.txt synchronizer.
 * Scoped strictly to blog articles.
 */

require_once __DIR__ . '/../config/site.php';

require_once __DIR__ . '/markdown_cleanup.php';

function blog_html_to_markdown(string $html): string
{
    $html = trim($html);
    if ($html === '') {
        return '';
    }

    $dom = new DOMDocument('1.0', 'UTF-8');
    $prev = libxml_use_internal_errors(true);
    $dom->loadHTML('<?xml encoding="utf-8" ?><div id="__blog_md_root">' . $html . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
    libxml_clear_errors();
    libxml_use_internal_errors($prev);

    $root = $dom->getElementById('__blog_md_root');
    if (!$root instanceof DOMElement) {
        return trim(html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    }

    $blocks = [];
    seo_md_remove_ui_nodes($root);
    foreach ($root->childNodes as $child) {
        $md = blog_dom_block_to_md($child);
        if ($md !== '') {
            $blocks[] = $md;
        }
    }

    return implode("\n\n", $blocks);
}

function blog_dom_inline_to_md(DOMNode $node): string
{
    if ($node instanceof DOMText) {
        return $node->wholeText;
    }
    if (!$node instanceof DOMElement) {
        return '';
    }

    $tag = strtolower($node->tagName);
    if ($tag === 'br') {
        return "\n";
    }

    $inner = '';
    foreach ($node->childNodes as $c) {
        $inner .= blog_dom_inline_to_md($c);
    }

    if ($tag === 'strong' || $tag === 'b') {
        $t = trim($inner);
        return $t !== '' ? '**' . $t . '**' : '';
    }
    if ($tag === 'em' || $tag === 'i') {
        $t = trim($inner);
        return $t !== '' ? '*' . $t . '*' : '';
    }
    if ($tag === 'code') {
        $t = trim($inner);
        return $t !== '' ? '`' . $t . '`' : '';
    }
    if ($tag === 'a') {
        $href = trim($node->getAttribute('href'));
        $t = trim($inner);
        if ($href !== '' && $t !== '') {
            return '[' . $t . '](' . $href . ')';
        }
        return $t;
    }

    return $inner;
}

function blog_dom_block_to_md(DOMNode $node): string
{
    if ($node instanceof DOMText) {
        return trim(preg_replace('/\s+/u', ' ', $node->wholeText) ?? '');
    }
    if (!$node instanceof DOMElement) {
        return '';
    }

    $tag = strtolower($node->tagName);
    $inline = static function (DOMElement $el): string {
        $raw = '';
        foreach ($el->childNodes as $c) {
            $raw .= blog_dom_inline_to_md($c);
        }
        return trim(preg_replace('/[ \t]+/u', ' ', $raw) ?? '');
    };

    if (in_array($tag, ['h1', 'h2', 'h3', 'h4', 'h5', 'h6'], true)) {
        $lvl = (int)substr($tag, 1);
        $text = $inline($node);
        return $text !== '' ? str_repeat('#', $lvl) . ' ' . $text : '';
    }

    if ($tag === 'p') {
        return $inline($node);
    }

    if ($tag === 'blockquote') {
        $text = $inline($node);
        if ($text === '') {
            return '';
        }
        $lines = preg_split("/\r?\n/", $text) ?: [];
        return implode("\n", array_map(static fn(string $l): string => '> ' . trim($l), $lines));
    }

    if ($tag === 'ul' || $tag === 'ol') {
        $items = [];
        $n = 1;
        foreach ($node->childNodes as $li) {
            if ($li instanceof DOMElement && strtolower($li->tagName) === 'li') {
                $t = $inline($li);
                if ($t !== '') {
                    $prefix = $tag === 'ol' ? ($n++ . '. ') : '- ';
                    $items[] = $prefix . $t;
                }
            }
        }
        return implode("\n", $items);
    }

    if ($tag === 'hr') {
        return '---';
    }

    // Fallback container element
    $parts = [];
    foreach ($node->childNodes as $c) {
        $m = blog_dom_block_to_md($c);
        if ($m !== '') {
            $parts[] = $m;
        }
    }
    return implode("\n\n", $parts);
}

function blog_article_faqs_for_slug(string $slug): array
{
    static $faqs = null;
    if ($faqs === null) {
        $faqs = [
            'voice-search-local-seo' => [
                ['q' => 'How do people phrase voice searches for local businesses?', 'a' => 'Voice queries are usually spoken as full questions or immediate requests, such as asking who is open nearby right now or whether a service covers a specific neighbourhood.'],
                ['q' => 'Does voice search require a separate website?', 'a' => 'No. A single clear website with accurate business details, conversational service descriptions, and consistent local listings serves both typed and spoken searches.'],
                ['q' => 'Why do business hours and phone numbers matter so much for voice SEO?', 'a' => 'Voice assistants often read one direct answer aloud. Outdated hours or mismatched phone numbers can send a customer to a closed location or competitor.'],
                ['q' => 'Can local FAQ sections help with voice search visibility?', 'a' => 'Yes. Short, direct answers to real customer questions about pricing, service areas, and bookings align closely with how spoken queries are answered.'],
            ],
            'multi-location-seo-cannibalization' => [
                ['q' => 'What causes keyword cannibalization across multi-location pages?', 'a' => 'Cannibalization usually happens when multiple city or branch pages reuse the same text with only the city name swapped, giving search engines no clear reason to rank one over another.'],
                ['q' => 'Should every city or branch have its own landing page?', 'a' => 'Only when there is a real local presence or genuinely distinct local service information. Otherwise, a well-organized locations hub is stronger than thin duplicate pages.'],
                ['q' => 'What makes a city page genuinely unique for SEO?', 'a' => 'Include branch-specific addresses, local team details, service coverage, parking or directions, local case notes, and questions specific to that area.'],
                ['q' => 'How should internal links connect multi-location pages?', 'a' => 'Link from a central locations overview page and relevant service pages using clear city-specific anchor text without pointing multiple pages to identical generic terms.'],
            ],
            'review-response-local-seo' => [
                ['q' => 'Do review responses directly boost Google Map Pack rankings?', 'a' => 'Responding to reviews shows active customer engagement and builds user trust, while the review content and response clarity reinforce local service relevance.'],
                ['q' => 'How quickly should a business reply to new Google reviews?', 'a' => 'Replying within a few business days is a practical standard. Consistency matters more than instant automated replies.'],
                ['q' => 'How should a business respond to a negative review?', 'a' => 'Stay calm, acknowledge the customer’s concern, avoid sharing private details, and offer a direct offline contact path to resolve the issue professionally.'],
                ['q' => 'Should keywords be stuffed into every review reply?', 'a' => 'No. Natural, helpful responses that mention the specific service or experience when relevant read better to customers and avoid looking spammy.'],
            ],
            'ai-overviews-local-search' => [
                ['q' => 'How do AI Overviews change local search behaviour?', 'a' => 'AI Overviews summarize options, requirements, and local context directly on the results page, so users often compare trust signals before clicking through.'],
                ['q' => 'What signals help a local business appear in AI summaries?', 'a' => 'Clear service pages, consistent NAP details across profiles, verified reviews, and transparent pricing or process explanations make facts easier for AI systems to confirm.'],
                ['q' => 'Does structured data help with AI Overviews?', 'a' => 'Yes, when LocalBusiness and Service schema accurately match the visible text on your page rather than adding unsupported claims.'],
                ['q' => 'Should businesses rewrite all pages just for AI Overviews?', 'a' => 'No. Focus on making existing core service and location pages accurate, scannable, and directly helpful to real customers.'],
            ],
            'link-building-ai-search-citations' => [
                ['q' => 'How is earning AI search citations different from traditional link building?', 'a' => 'Traditional link building often focused on anchor text and volume, whereas AI citations favour verifiable facts, original data, and mentions on authoritative industry sources.'],
                ['q' => 'Do unlinked mentions still help AI search visibility?', 'a' => 'Yes. Consistent brand references in credible publications help AI models associate your brand with specific expertise even without a clickable hyperlink.'],
                ['q' => 'What kind of content attracts natural citations?', 'a' => 'Original surveys, clear pricing or benchmark guides, practical checklists, and well-documented case studies give journalists and writers concrete facts to cite.'],
                ['q' => 'Is buying bulk backlinks effective for AI citations?', 'a' => 'No. Low-quality link networks rarely appear in credible training or retrieval sources and can create spam risk for your domain.'],
            ],
            'toxic-backlinks-disavow' => [
                ['q' => 'When should you actually use the Google Disavow Tool?', 'a' => 'Only when you have a manual action for unnatural links or clear evidence of a large-scale manipulative link pattern that cannot be removed directly.'],
                ['q' => 'Can automated SEO tool toxicity scores be trusted blindly?', 'a' => 'No. Third-party toxicity scores are estimates and often flag harmless scraper or directory links that Google already ignores automatically.'],
                ['q' => 'What happens if you disavow good backlinks by mistake?', 'a' => 'Disavowing legitimate editorial or industry links can remove valuable authority signals and cause rankings to drop.'],
                ['q' => 'Should you try link removal before disavowing?', 'a' => 'Yes, for paid or spammy placements you or a previous vendor created, requesting removal first and documenting the effort is good practice.'],
            ],
            'unlinked-brand-mentions-seo' => [
                ['q' => 'Do unlinked brand mentions help SEO rankings?', 'a' => 'Yes. Credible unlinked mentions reinforce entity authority, build brand recognition, and support branded search demand over time.'],
                ['q' => 'Should you always ask publishers to turn mentions into links?', 'a' => 'Only when a link genuinely helps the reader—such as linking to a cited study or resource. Polite, selective outreach works best.'],
                ['q' => 'Where do valuable unlinked brand mentions come from?', 'a' => 'Podcasts, local news, industry roundups, expert quotes, partner directories, and social discussions often mention brands without linking.'],
                ['q' => 'How can you track unlinked brand mentions?', 'a' => 'Set up brand name alerts, monitor industry publications, and review new branded search queries in Google Search Console.'],
            ],
            'digital-pr-vs-link-building' => [
                ['q' => 'What is the main difference between Digital PR and traditional link building?', 'a' => 'Digital PR earns editorial coverage through newsworthy stories and data, while traditional link building focuses on direct outreach for resource links and partnerships.'],
                ['q' => 'Which strategy works better for small or local businesses?', 'a' => 'Local partnerships, community sponsorships, and targeted resource outreach often deliver faster relevance than national PR campaigns for local businesses.'],
                ['q' => 'Can Digital PR and link building work together?', 'a' => 'Yes. Digital PR builds high-authority homepage and brand signals, while targeted outreach strengthens specific commercial or guide pages.'],
                ['q' => 'How do you measure success beyond link count?', 'a' => 'Track referral traffic, branded search growth, target page ranking improvements, and the relevance of the referring publications.'],
            ],
            'title-tag-optimization-best-practices' => [
                ['q' => 'How long should a title tag be in 2026?', 'a' => 'Aim for roughly 50–60 characters so the core topic and differentiator remain visible without awkward truncation on desktop or mobile.'],
                ['q' => 'Why does Google sometimes rewrite title tags?', 'a' => 'Google rewrites titles that are stuffed with keywords, too long, duplicated across pages, or mismatched with the main on-page H1 heading.'],
                ['q' => 'Do meta descriptions directly improve rankings?', 'a' => 'Meta descriptions are not a direct ranking factor, but clear, honest descriptions improve click-through rate from search results.'],
                ['q' => 'Should every page have a unique title and meta description?', 'a' => 'Yes. Unique titles and descriptions clarify each page’s specific purpose for both users and search engines.'],
            ],
            'internal-linking-strategy-seo' => [
                ['q' => 'Is there a strict maximum number of internal links per page?', 'a' => 'No fixed number exists, but every link should be genuinely useful to the reader rather than crowding the page with repetitive navigation links.'],
                ['q' => 'Why do internal links matter for SEO?', 'a' => 'Internal links help search engines discover pages, understand topic relationships, and pass authority toward your most important service or guide pages.'],
                ['q' => 'What makes good anchor text for internal links?', 'a' => 'Use concise, descriptive phrases that tell the reader what the destination page covers instead of vague text like "click here".'],
                ['q' => 'How often should internal links be audited?', 'a' => 'Review internal links whenever you publish new articles or update core service pages so important pages never become orphaned.'],
            ],
        ];
    }
    return $faqs[$slug] ?? [];
}

function blog_build_markdown(array $row): string
{
    $slug = trim((string)($row['slug'] ?? ''));
    $title = trim((string)($row['title'] ?? ''));
    $desc = trim((string)($row['description'] ?? ''));
    $author = trim((string)($row['author_name'] ?? 'Shipra Chauhan')) ?: 'Shipra Chauhan';
    $rawDate = trim((string)($row['published_at'] ?? '')) ?: trim((string)($row['created_at'] ?? ''));
    $publishedDate = $rawDate !== '' ? date('Y-m-d', strtotime($rawDate)) : date('Y-m-d');
    $featured = trim((string)($row['featured_image'] ?? ''));
    $featuredUrl = $featured !== ''
        ? (preg_match('#^https?://#i', $featured) ? $featured : SITE_URL . '/' . ltrim($featured, '/'))
        : 'None';
    $canonical = SITE_URL . '/blog/' . $slug;

    $contentMd = blog_html_to_markdown((string)($row['content'] ?? ''));
    $faqs = blog_article_faqs_for_slug($slug);

    $lines = [
        '# ' . $title,
        '',
        '* Original page: ' . $canonical,
        '* Canonical URL: ' . $canonical,
        '* Published on: ' . $publishedDate,
        '* Author: ' . $author,
        '* Featured Image: ' . $featuredUrl,
        '',
        '## Summary',
        '',
        $desc,
        '',
        '## Content',
        '',
        $contentMd,
    ];

    if ($faqs) {
        $lines[] = '';
        $lines[] = '## Clarity Starts Here (FAQs)';
        foreach ($faqs as $faq) {
            $lines[] = '';
            $lines[] = '### ' . trim((string)$faq['q']);
            $lines[] = '';
            $lines[] = trim((string)$faq['a']);
        }
    }

    return site_rebase_text(implode("\n", $lines) . "\n");
}

function blog_sync_all(PDO $pdo, string $baseDir, ?string $oldSlug = null): void
{
    $blogsMdDir = $baseDir . DIRECTORY_SEPARATOR . 'markdown' . DIRECTORY_SEPARATOR . 'blogs';
    if (!is_dir($blogsMdDir)) {
        @mkdir($blogsMdDir, 0775, true);
    }

    if ($oldSlug !== null && $oldSlug !== '' && preg_match('/^[a-z0-9-]+$/', $oldSlug)) {
        $oldFile = $blogsMdDir . DIRECTORY_SEPARATOR . $oldSlug . '.md';
        if (is_file($oldFile)) {
            @unlink($oldFile);
        }
    }

    $stmt = $pdo->query("SELECT id, title, slug, description, content, author_name, featured_image, published_at, created_at, updated_at FROM blogs WHERE status='published' ORDER BY COALESCE(published_at, created_at) DESC, id DESC");
    $published = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $activeSlugs = [];
    foreach ($published as $row) {
        $slug = trim((string)$row['slug']);
        if (!preg_match('/^[a-z0-9-]+$/', $slug)) {
            continue;
        }
        $activeSlugs[$slug] = true;
        $mdContent = blog_build_markdown($row);
        file_put_contents($blogsMdDir . DIRECTORY_SEPARATOR . $slug . '.md', $mdContent);
    }

    // Remove any .md file in markdown/blogs/ that is not currently published
    foreach (glob($blogsMdDir . DIRECTORY_SEPARATOR . '*.md') ?: [] as $filePath) {
        $fileSlug = basename($filePath, '.md');
        if (!isset($activeSlugs[$fileSlug])) {
            @unlink($filePath);
        }
    }

    blog_sync_sitemap($baseDir, $published);
    blog_sync_llms($baseDir, $published);
}

function blog_sync_sitemap(string $baseDir, array $published): void
{
    $sitemapPath = $baseDir . DIRECTORY_SEPARATOR . 'sitemap.xml';
    if (!is_file($sitemapPath)) {
        return;
    }

    $xmlStr = (string)file_get_contents($sitemapPath);
    $dom = new DOMDocument('1.0', 'UTF-8');
    $dom->preserveWhiteSpace = false;
    $dom->formatOutput = true;
    if (!@$dom->loadXML($xmlStr)) {
        return;
    }

    $urlset = $dom->documentElement;
    if (!$urlset instanceof DOMElement) {
        return;
    }

    $ns = $urlset->namespaceURI ?: 'http://www.sitemaps.org/schemas/sitemap/0.9';
    $blogPrefix = SITE_URL . '/blog/';

    // Remove only existing individual blog article <url> nodes, preserving all non-blog URLs and /blog listing
    $toRemove = [];
    foreach ($urlset->childNodes as $child) {
        if (!$child instanceof DOMElement || $child->localName !== 'url') {
            continue;
        }
        $locs = $child->getElementsByTagName('loc');
        if ($locs->length > 0) {
            $locVal = trim((string)$locs->item(0)->textContent);
            if (str_starts_with($locVal, $blogPrefix)) {
                $toRemove[] = $child;
            }
        }
    }
    foreach ($toRemove as $node) {
        $urlset->removeChild($node);
    }

    // Find <url> for the configured contact URL so we insert blog articles right before it (or append at end)
    $contactNode = null;
    foreach ($urlset->childNodes as $child) {
        if (!$child instanceof DOMElement || $child->localName !== 'url') {
            continue;
        }
        $locs = $child->getElementsByTagName('loc');
        if ($locs->length > 0 && trim((string)$locs->item(0)->textContent) === SITE_URL . '/contact') {
            $contactNode = $child;
            break;
        }
    }

    $seen = [];
    foreach ($published as $row) {
        $slug = trim((string)$row['slug']);
        if (!preg_match('/^[a-z0-9-]+$/', $slug) || isset($seen[$slug])) {
            continue;
        }
        $seen[$slug] = true;

        $lastmodRaw = trim((string)($row['updated_at'] ?? '')) ?: trim((string)($row['published_at'] ?? ''));
        $lastmod = $lastmodRaw !== '' ? date('Y-m-d', strtotime($lastmodRaw)) : date('Y-m-d');

        $urlEl = $dom->createElementNS($ns, 'url');
        $urlEl->appendChild($dom->createElementNS($ns, 'loc', $blogPrefix . $slug));
        $urlEl->appendChild($dom->createElementNS($ns, 'lastmod', $lastmod));
        $urlEl->appendChild($dom->createElementNS($ns, 'changefreq', 'monthly'));
        $urlEl->appendChild($dom->createElementNS($ns, 'priority', '0.7'));

        if ($contactNode !== null) {
            $urlset->insertBefore($urlEl, $contactNode);
        } else {
            $urlset->appendChild($urlEl);
        }
    }

    $dom->save($sitemapPath);
}

function blog_sync_llms(string $baseDir, array $published): void
{
    $llmsPath = $baseDir . DIRECTORY_SEPARATOR . 'llms.txt';
    if (!is_file($llmsPath)) {
        return;
    }

    $content = (string)file_get_contents($llmsPath);
    $blogListingPattern = '/(- \[[^\]]+\]\(' . preg_quote(SITE_URL, '/') . '\/blog\):[^\r\n]*\r?\n)(.*?)(\r?\n## Contact)/s';

    $blogLines = [];
    $seen = [];
    foreach ($published as $row) {
        $slug = trim((string)$row['slug']);
        if (!preg_match('/^[a-z0-9-]+$/', $slug) || isset($seen[$slug])) {
            continue;
        }
        $seen[$slug] = true;
        $title = str_replace(["\r", "\n"], ' ', trim((string)$row['title']));
        $desc = str_replace(["\r", "\n"], ' ', trim((string)$row['description']));
        $blogLines[] = '- [' . $title . '](' . SITE_URL . '/blog/' . $slug . '): ' . $desc;
    }

    $replacementBlock = implode("\n", $blogLines) . "\n";
    if (preg_match($blogListingPattern, $content)) {
        $updated = preg_replace_callback(
            $blogListingPattern,
            static fn(array $m): string => $m[1] . $replacementBlock . $m[3],
            $content,
            1
        );
        if (is_string($updated)) {
            file_put_contents($llmsPath, site_update_markdown_index($updated, $published));
        }
    }
}
