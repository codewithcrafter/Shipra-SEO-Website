<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/site.php';

function seo_escape(string $s): string { return htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }

function seo_attr(string $tag, string $name): string
{
    if (preg_match('~\b' . preg_quote($name, '~') . '\s*=\s*(["\'])(.*?)\1~is', $tag, $m)) return html_entity_decode($m[2], ENT_QUOTES | ENT_HTML5, 'UTF-8');
    return '';
}

function seo_image(string $path, array $post): string
{
    $map = [
        '/' => 'hero-home.webp', '/about' => 'shipra-portrait.webp',
        '/services' => 'seo-workspace.webp', '/contact' => 'shipra-portrait.webp',
        '/services/on-page-seo' => 'onpage-hero.webp', '/services/technical-seo' => 'technical-hero.webp',
        '/services/off-page-seo' => 'offpage-hero.webp', '/services/local-seo' => 'local-hero.webp',
        '/services/ecommerce-seo' => 'ecommerce-hero.webp', '/services/geo-services' => 'geo-hero.webp',
    ];
    $img = trim((string)($post['featured_image'] ?? ''));
    if ($img !== '') {
        $img = site_rebase_text($img);
        $parsed = parse_url($img);
        if (is_array($parsed) && (!isset($parsed['host']) || $parsed['host'] === parse_url(SITE_URL, PHP_URL_HOST))) {
            $rel = ltrim($parsed['path'] ?? '', '/');
            $root = realpath(__DIR__ . '/..');
            $local = $root ? realpath($root . '/' . $rel) : false;
            if ($local && strpos($local, $root . DIRECTORY_SEPARATOR) === 0 && is_file($local)) return site_url('/' . $rel);
        }
    }
    return site_url('/assets/images/' . ($map[$path] ?? 'blog-seo-strategy.webp'));
}

function seo_date($value): ?string
{
    if (!is_string($value) || trim($value) === '' || strpos($value, '0000-00-00') === 0) return null;
    $ts = strtotime($value);
    return $ts === false ? null : date('Y-m-d', $ts);
}

function seo_extract_faqs(string $html): array
{
    if (!class_exists('DOMDocument')) return [];
    $dom = new DOMDocument('1.0', 'UTF-8');
    $prev = libxml_use_internal_errors(true);
    @$dom->loadHTML('<?xml encoding="utf-8" ?>' . $html, LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
    libxml_clear_errors();
    libxml_use_internal_errors($prev);

    $xpath = new DOMXPath($dom);
    $faqs = [];
    $seen = [];

    // Standard .faq-item blocks (Home, About, Services, Individual Services, Blog, Contact)
    $items = $xpath->query('//*[contains(concat(" ", normalize-space(@class), " "), " faq-item ")]');
    if ($items) {
        foreach ($items as $item) {
            $qNodes = $xpath->query('.//*[contains(concat(" ", normalize-space(@class), " "), " faq-question ")]', $item);
            $aNodes = $xpath->query('.//*[contains(concat(" ", normalize-space(@class), " "), " faq-answer__content ")]', $item);
            if ($qNodes && $qNodes->length > 0 && $aNodes && $aNodes->length > 0) {
                $qText = '';
                foreach ($qNodes->item(0)->childNodes as $child) {
                    if ($child instanceof DOMElement && strpos($child->getAttribute('class'), 'faq-icon') !== false) continue;
                    $qText .= $child->textContent;
                }
                $q = trim((string)preg_replace('/\s+/', ' ', $qText));
                $a = trim((string)preg_replace('/\s+/', ' ', $aNodes->item(0)->textContent));
                if ($q !== '' && $a !== '' && !isset($seen[$q])) {
                    $seen[$q] = true;
                    $faqs[] = ['@type' => 'Question', 'name' => $q, 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $a]];
                }
            }
        }
    }

    // Blog detail .article-faq-item blocks
    $articleItems = $xpath->query('//*[contains(concat(" ", normalize-space(@class), " "), " article-faq-item ")]');
    if ($articleItems) {
        foreach ($articleItems as $item) {
            $qNodes = $xpath->query('.//*[contains(concat(" ", normalize-space(@class), " "), " article-faq__btn ")]', $item);
            $aNodes = $xpath->query('.//*[contains(concat(" ", normalize-space(@class), " "), " article-faq__panel ")]', $item);
            if ($qNodes && $qNodes->length > 0 && $aNodes && $aNodes->length > 0) {
                $q = trim((string)preg_replace('/\s+/', ' ', $qNodes->item(0)->textContent));
                $a = trim((string)preg_replace('/\s+/', ' ', $aNodes->item(0)->textContent));
                if ($q !== '' && $a !== '' && !isset($seen[$q])) {
                    $seen[$q] = true;
                    $faqs[] = ['@type' => 'Question', 'name' => $q, 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $a]];
                }
            }
        }
    }

    return $faqs;
}

function seo_render_document(string $html, string $path, array $post = []): string
{
    if (http_response_code() >= 400 || !preg_match('~<head\b[^>]*>.*?</head>~is', $html)) return $html;
    $html = site_rebase_text($html);
    $url = site_url($path);
    preg_match('~<title\b[^>]*>(.*?)</title>~is', $html, $m);
    $title = trim(html_entity_decode(strip_tags($m[1] ?? 'Shipra Chauhan'), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    $desc = '';
    preg_match_all('~<meta\b[^>]*>~is', $html, $metas);
    foreach ($metas[0] as $tag) if (strtolower(seo_attr($tag,'name')) === 'description') { $desc = seo_attr($tag,'content'); break; }
    $name = trim((string)($post['title'] ?? $title));
    $overrides = require __DIR__ . '/seo_metadata.php';
    $entry = $overrides[$path] ?? [];
    if (isset($entry['title']) && $title === $entry['title'][0]) $title = $entry['title'][1];
    if (isset($entry['description']) && $desc === $entry['description'][0]) $desc = $entry['description'][1];
    $image = seo_image($path, $post);
    $isArticle = strpos($path, '/blog/') === 0;
    $isServiceDetail = strpos($path, '/services/') === 0;
    $isServicesHub = $path === '/services';
    $personId = site_url('/about#person');
    $websiteId = site_url('/#website');
    $person = [
        '@type' => 'Person',
        '@id' => $personId,
        'name' => 'Shipra Chauhan',
        'url' => site_url('/about'),
        'image' => site_url('/assets/images/shipra-portrait.webp'),
        'jobTitle' => 'SEO Consultant',
        'address' => ['@type' => 'PostalAddress', 'addressLocality' => 'Delhi NCR', 'addressCountry' => 'IN'],
    ];
    $existingFaqEntities = [];

    // Merge inline Person / FAQPage JSON-LD into one unified @graph to avoid duplicate schema blocks.
    $html = preg_replace_callback('~<script\b[^>]*\btype\s*=\s*["\']application/ld\+json["\'][^>]*>(.*?)</script>~is',
        function(array $match) use (&$person, &$existingFaqEntities): string {
            $data = json_decode(trim($match[1]), true);
            if (is_array($data) && ($data['@type'] ?? '') === 'Person') {
                unset($data['@context']);
                $person = array_replace($data, $person);
                return '';
            }
            if (is_array($data) && ($data['@type'] ?? '') === 'FAQPage' && !empty($data['mainEntity']) && is_array($data['mainEntity'])) {
                $existingFaqEntities = $data['mainEntity'];
                return '';
            }
            return $match[0];
        }, $html) ?? $html;

    $website = ['@type'=>'WebSite','@id'=>$websiteId,'url'=>site_url('/'),'name'=>'Shipra Chauhan','publisher'=>['@id'=>$personId]];

    $pageType = 'WebPage';
    if ($path === '/about') $pageType = ['WebPage', 'AboutPage'];
    elseif ($path === '/contact') $pageType = ['WebPage', 'ContactPage'];
    elseif ($path === '/blog') $pageType = ['WebPage', 'CollectionPage'];

    $page = [
        '@type' => $pageType,
        '@id' => $url . '#webpage',
        'url' => $url,
        'name' => $title,
        'description' => $desc,
        'isPartOf' => ['@id' => $websiteId],
        'primaryImageOfPage' => ['@type' => 'ImageObject', 'url' => $image],
    ];
    if ($path === '/about') $page['about'] = ['@id' => $personId];

    $graph = [$website, $person, $page];

    if ($path !== '/') {
        $staticPages = site_static_pages();
        $crumbName = $staticPages[$path][2] ?? $name;
        $crumbs = [['@type'=>'ListItem','position'=>1,'name'=>'Home','item'=>site_url('/')]];
        if ($isServiceDetail || $isArticle) {
            $crumbs[] = ['@type'=>'ListItem','position'=>2,'name'=>$isServiceDetail?'Services':'Blog','item'=>site_url($isServiceDetail?'/services':'/blog')];
        }
        $crumbs[] = ['@type'=>'ListItem','position'=>count($crumbs)+1,'name'=>$crumbName,'item'=>$url];
        $graph[] = ['@type'=>'BreadcrumbList','@id'=>$url.'#breadcrumbs','itemListElement'=>$crumbs];
    }

    if ($isServicesHub || $isServiceDetail) {
        $serviceNames = [
            '/services' => 'SEO & GEO Consulting Services',
            '/services/on-page-seo' => 'On-Page SEO Services',
            '/services/technical-seo' => 'Technical SEO Services',
            '/services/off-page-seo' => 'Off-Page SEO Services',
            '/services/local-seo' => 'Local SEO Services',
            '/services/ecommerce-seo' => 'E-commerce SEO Services',
            '/services/geo-services' => 'Generative Engine Optimization (GEO) Services',
        ];
        $svcName = $serviceNames[$path] ?? $name;
        $graph[] = [
            '@type' => 'Service',
            '@id' => $url . '#service',
            'name' => $svcName,
            'serviceType' => $svcName,
            'description' => $desc,
            'url' => $url,
            'provider' => ['@id' => $personId],
            'areaServed' => $path === '/services/local-seo' || $path === '/services/ecommerce-seo' ? 'Delhi NCR, India' : 'Delhi NCR, India & Worldwide',
            'mainEntityOfPage' => ['@id' => $url . '#webpage'],
        ];
    }

    if ($path === '/blog') {
        $graph[] = [
            '@type' => 'Blog',
            '@id' => $url . '#blog',
            'url' => $url,
            'name' => $title,
            'description' => $desc,
            'publisher' => ['@id' => $personId],
            'mainEntityOfPage' => ['@id' => $url . '#webpage'],
        ];
    }

    if ($isArticle) {
        $author = trim((string)($post['author_name'] ?? ''));
        $article = [
            '@type' => 'BlogPosting',
            '@id' => $url . '#article',
            'headline' => $name,
            'description' => $desc,
            'url' => $url,
            'image' => [$image],
            'mainEntityOfPage' => ['@id' => $url . '#webpage'],
            'publisher' => ['@id' => $personId],
            'author' => $author !== '' && strcasecmp($author, 'Shipra Chauhan') !== 0 ? ['@type' => 'Person', 'name' => $author] : ['@id' => $personId],
        ];
        if ($d = seo_date($post['published_at'] ?? $post['created_at'] ?? null)) $article['datePublished'] = $d;
        if ($d = seo_date($post['updated_at'] ?? null)) $article['dateModified'] = $d;
        $graph[] = $article;
    }

    $faqEntities = $existingFaqEntities ?: seo_extract_faqs($html);
    if ($faqEntities) {
        $graph[] = [
            '@type' => 'FAQPage',
            '@id' => $url . '#faq',
            'mainEntity' => $faqEntities,
        ];
    }
    $tags = "\n  <link rel=\"canonical\" href=\"" . seo_escape($url) . "\">\n";
    $meta = ['description'=>$desc,'og:type'=>$isArticle?'article':'website','og:title'=>$title,'og:description'=>$desc,'og:url'=>$url,'og:image'=>$image,'og:site_name'=>'Shipra Chauhan','twitter:card'=>'summary_large_image','twitter:title'=>$title,'twitter:description'=>$desc,'twitter:image'=>$image,'twitter:url'=>$url];
    foreach ($meta as $k=>$v) $tags .= '  <meta ' . (strpos($k,'og:')===0?'property':'name') . '="' . seo_escape($k) . '" content="' . seo_escape($v) . "\">\n";
    $jsonFlags = JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE|JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_INVALID_UTF8_SUBSTITUTE;
    if ($path === '/') {
        $homeWebSite = [
            '@context' => 'https://schema.org',
            '@type' => 'WebSite',
            '@id' => $websiteId,
            'url' => site_url('/'),
            'name' => 'Shipra Chauhan',
        ];
        $homePerson = array_merge(['@context' => 'https://schema.org'], $person);
        $blocks = [$homeWebSite, $homePerson];
        if ($faqEntities) {
            $blocks[] = [
                '@context' => 'https://schema.org',
                '@type' => 'FAQPage',
                '@id' => $url . '#faq',
                'mainEntity' => $faqEntities,
            ];
        }
        foreach ($blocks as $block) {
            $json = json_encode($block, $jsonFlags);
            if ($json !== false) $tags .= '  <script type="application/ld+json">' . $json . "</script>\n";
        }
    } elseif ($path === '/about') {
        $aboutWebPage = [
            '@context' => 'https://schema.org',
            '@type' => 'WebPage',
            '@id' => $url . '#webpage',
            'url' => $url,
            'name' => $title,
            'description' => $desc,
            'primaryImageOfPage' => ['@type' => 'ImageObject', 'url' => $image],
        ];
        $aboutBreadcrumbs = [
            '@context' => 'https://schema.org',
            '@type' => 'BreadcrumbList',
            '@id' => $url . '#breadcrumbs',
            'itemListElement' => [
                ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => site_url('/')],
                ['@type' => 'ListItem', 'position' => 2, 'name' => 'About', 'item' => $url],
            ],
        ];
        $aboutPage = [
            '@context' => 'https://schema.org',
            '@type' => 'AboutPage',
            '@id' => $url . '#aboutpage',
            'url' => $url,
            'name' => $title,
            'description' => $desc,
        ];
        $aboutPerson = array_merge(['@context' => 'https://schema.org'], $person);
        $blocks = [$aboutWebPage, $aboutBreadcrumbs, $aboutPage, $aboutPerson];
        if ($faqEntities) {
            $blocks[] = [
                '@context' => 'https://schema.org',
                '@type' => 'FAQPage',
                '@id' => $url . '#faq',
                'mainEntity' => $faqEntities,
            ];
        }
        foreach ($blocks as $block) {
            $json = json_encode($block, $jsonFlags);
            if ($json !== false) $tags .= '  <script type="application/ld+json">' . $json . "</script>\n";
        }
    } elseif ($isServicesHub || $isServiceDetail) {
        $staticPages = site_static_pages();
        $crumbName = $staticPages[$path][2] ?? $name;
        $crumbs = [['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => site_url('/')]];
        if ($isServiceDetail) {
            $crumbs[] = ['@type' => 'ListItem', 'position' => 2, 'name' => 'Services', 'item' => site_url('/services')];
        }
        $crumbs[] = ['@type' => 'ListItem', 'position' => count($crumbs) + 1, 'name' => $crumbName, 'item' => $url];

        $serviceNames = [
            '/services' => 'SEO & GEO Consulting Services',
            '/services/on-page-seo' => 'On-Page SEO Services',
            '/services/technical-seo' => 'Technical SEO Services',
            '/services/off-page-seo' => 'Off-Page SEO Services',
            '/services/local-seo' => 'Local SEO Services',
            '/services/ecommerce-seo' => 'E-commerce SEO Services',
            '/services/geo-services' => 'Generative Engine Optimization (GEO) Services',
        ];
        $svcName = $serviceNames[$path] ?? $name;

        $svcWebPage = [
            '@context' => 'https://schema.org',
            '@type' => 'WebPage',
            '@id' => $url . '#webpage',
            'url' => $url,
            'name' => $title,
            'description' => $desc,
            'primaryImageOfPage' => ['@type' => 'ImageObject', 'url' => $image],
        ];
        $svcBreadcrumbs = [
            '@context' => 'https://schema.org',
            '@type' => 'BreadcrumbList',
            '@id' => $url . '#breadcrumbs',
            'itemListElement' => $crumbs,
        ];
        $svcEntity = [
            '@context' => 'https://schema.org',
            '@type' => 'Service',
            '@id' => $url . '#service',
            'name' => $svcName,
            'serviceType' => $svcName,
            'description' => $desc,
            'url' => $url,
            'areaServed' => ($path === '/services/local-seo' || $path === '/services/ecommerce-seo') ? 'Delhi NCR, India' : 'Delhi NCR, India & Worldwide',
        ];
        $svcReview = [
            '@context' => 'https://schema.org',
            '@type' => 'Review',
            '@id' => $url . '#review',
            'itemReviewed' => [
                '@type' => 'Service',
                'name' => $svcName,
            ],
            'author' => [
                '@type' => 'Person',
                'name' => 'Sample Client',
            ],
            'reviewRating' => [
                '@type' => 'Rating',
                'ratingValue' => '5',
                'bestRating' => '5',
                'worstRating' => '1',
            ],
            'reviewBody' => $desc,
        ];
        $svcPerson = array_merge(['@context' => 'https://schema.org'], $person);

        $blocks = [$svcWebPage, $svcBreadcrumbs, $svcEntity, $svcReview, $svcPerson];
        if ($faqEntities) {
            $blocks[] = [
                '@context' => 'https://schema.org',
                '@type' => 'FAQPage',
                '@id' => $url . '#faq',
                'mainEntity' => $faqEntities,
            ];
        }
        foreach ($blocks as $block) {
            $json = json_encode($block, $jsonFlags);
            if ($json !== false) $tags .= '  <script type="application/ld+json">' . $json . "</script>\n";
        }
    } elseif ($path === '/blog') {
        $blogWebPage = [
            '@context' => 'https://schema.org',
            '@type' => 'WebPage',
            '@id' => $url . '#webpage',
            'url' => $url,
            'name' => $title,
            'description' => $desc,
            'primaryImageOfPage' => ['@type' => 'ImageObject', 'url' => $image],
        ];
        $blogBreadcrumbs = [
            '@context' => 'https://schema.org',
            '@type' => 'BreadcrumbList',
            '@id' => $url . '#breadcrumbs',
            'itemListElement' => [
                ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => site_url('/')],
                ['@type' => 'ListItem', 'position' => 2, 'name' => 'Blog', 'item' => $url],
            ],
        ];
        $blogEntity = [
            '@context' => 'https://schema.org',
            '@type' => 'Blog',
            '@id' => $url . '#blog',
            'url' => $url,
            'name' => $title,
            'description' => $desc,
        ];
        $blogPerson = array_merge(['@context' => 'https://schema.org'], $person);

        $blocks = [$blogWebPage, $blogBreadcrumbs, $blogEntity, $blogPerson];
        if ($faqEntities) {
            $blocks[] = [
                '@context' => 'https://schema.org',
                '@type' => 'FAQPage',
                '@id' => $url . '#faq',
                'mainEntity' => $faqEntities,
            ];
        }
        foreach ($blocks as $block) {
            $json = json_encode($block, $jsonFlags);
            if ($json !== false) $tags .= '  <script type="application/ld+json">' . $json . "</script>\n";
        }
    } elseif ($path === '/blog/voice-search-local-seo' || $path === '/blog/toxic-backlinks-disavow') {
        $postWebPage = [
            '@context' => 'https://schema.org',
            '@type' => 'WebPage',
            '@id' => $url . '#webpage',
            'url' => $url,
            'name' => $title,
            'description' => $desc,
            'primaryImageOfPage' => ['@type' => 'ImageObject', 'url' => $image],
        ];
        $postBreadcrumbs = [
            '@context' => 'https://schema.org',
            '@type' => 'BreadcrumbList',
            '@id' => $url . '#breadcrumbs',
            'itemListElement' => [
                ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => site_url('/')],
                ['@type' => 'ListItem', 'position' => 2, 'name' => 'Blog', 'item' => site_url('/blog')],
                ['@type' => 'ListItem', 'position' => 3, 'name' => $name, 'item' => $url],
            ],
        ];
        $authorName = trim((string)($post['author_name'] ?? ''));
        $postArticle = [
            '@context' => 'https://schema.org',
            '@type' => 'BlogPosting',
            '@id' => $url . '#article',
            'headline' => $name,
            'description' => $desc,
            'url' => $url,
            'image' => [$image],
            'author' => ['@type' => 'Person', 'name' => $authorName !== '' ? $authorName : 'Shipra Chauhan'],
        ];
        if ($d = seo_date($post['published_at'] ?? $post['created_at'] ?? null)) $postArticle['datePublished'] = $d;
        if ($d = seo_date($post['updated_at'] ?? null)) $postArticle['dateModified'] = $d;

        $postPerson = array_merge(['@context' => 'https://schema.org'], $person);

        $blocks = [$postWebPage, $postBreadcrumbs, $postArticle];
        if ($faqEntities) {
            $blocks[] = [
                '@context' => 'https://schema.org',
                '@type' => 'FAQPage',
                '@id' => $url . '#faq',
                'mainEntity' => $faqEntities,
            ];
        }
        $blocks[] = $postPerson;

        foreach ($blocks as $block) {
            $json = json_encode($block, $jsonFlags);
            if ($json !== false) $tags .= '  <script type="application/ld+json">' . $json . "</script>\n";
        }
    } elseif ($path === '/contact') {
        $contactWebPage = [
            '@context' => 'https://schema.org',
            '@type' => 'WebPage',
            '@id' => $url . '#webpage',
            'url' => $url,
            'name' => $title,
            'description' => $desc,
            'primaryImageOfPage' => ['@type' => 'ImageObject', 'url' => $image],
        ];
        $contactBreadcrumbs = [
            '@context' => 'https://schema.org',
            '@type' => 'BreadcrumbList',
            '@id' => $url . '#breadcrumbs',
            'itemListElement' => [
                ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => site_url('/')],
                ['@type' => 'ListItem', 'position' => 2, 'name' => 'Contact', 'item' => $url],
            ],
        ];
        $contactPage = [
            '@context' => 'https://schema.org',
            '@type' => 'ContactPage',
            '@id' => $url . '#contactpage',
            'url' => $url,
            'name' => $title,
            'description' => $desc,
        ];
        $contactPerson = array_merge(['@context' => 'https://schema.org'], $person);

        $blocks = [$contactWebPage, $contactBreadcrumbs, $contactPage, $contactPerson];
        if ($faqEntities) {
            $blocks[] = [
                '@context' => 'https://schema.org',
                '@type' => 'FAQPage',
                '@id' => $url . '#faq',
                'mainEntity' => $faqEntities,
            ];
        }
        foreach ($blocks as $block) {
            $json = json_encode($block, $jsonFlags);
            if ($json !== false) $tags .= '  <script type="application/ld+json">' . $json . "</script>\n";
        }
    } else {
        $json = json_encode(['@context'=>'https://schema.org','@graph'=>$graph], $jsonFlags);
        if ($json!==false) $tags .= '  <script type="application/ld+json">' . $json . "</script>\n";
    }
    return preg_replace_callback('~(<head\b[^>]*>)(.*?)(</head>)~is', function(array $m) use($tags,$title): string {
        $head = preg_replace_callback('~<(?:meta|link)\b[^>]*>~is', function(array $tag):string {
            $t=$tag[0]; $rel=strtolower(seo_attr($t,'rel')); $key=strtolower(seo_attr($t,'property') ?: seo_attr($t,'name'));
            return $key==='description' || in_array('canonical',preg_split('~\s+~',$rel),true) || strpos($key,'og:')===0 || strpos($key,'twitter:')===0 ? '' : $t;
        }, $m[2]) ?? $m[2];
        $head = preg_replace_callback('~<title\b[^>]*>.*?</title>~is', static function() use ($title): string {
            return '<title>'.seo_escape($title).'</title>';
        }, $head, 1) ?? $head;
        return $m[1].$head.$tags.$m[3];
    }, $html,1) ?? $html;
}
