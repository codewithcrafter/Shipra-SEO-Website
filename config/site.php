<?php
declare(strict_types=1);

// The only deployment-specific website origin. Set SITE_URL in the environment
// or change this fallback, then run: php includes/regenerate_seo.php
$siteOrigin = rtrim((string)(getenv('SITE_URL') ?: 'https://demo.shiprachauhan.in'), '/');
if (!preg_match('~^https?://[a-z0-9.-]+(?::[0-9]+)?$~i', $siteOrigin) || !filter_var($siteOrigin, FILTER_VALIDATE_URL)) {
    throw new RuntimeException('Invalid SITE_URL (expected an origin without a path).');
}
define('SITE_URL', $siteOrigin);

function site_owned_origin_pattern(): string
{
    return '~https?://(?:www\.)?(?:demo\.shiprachauhan\.in|shiprachauhan\.in|shiprachauhan\.com|shiprachauhan\.vercel\.app)(?![a-z0-9.-])~i';
}

function site_rebase_text(string $text, ?string $previousOrigin = null): string
{
    $text = preg_replace(site_owned_origin_pattern(), SITE_URL, $text) ?? $text;
    if ($previousOrigin && $previousOrigin !== SITE_URL) {
        $text = preg_replace('~' . preg_quote(rtrim($previousOrigin, '/'), '~') . '(?![a-z0-9.-])~i', SITE_URL, $text) ?? $text;
    }
    return $text;
}

function site_url(string $path = '/'): string
{
    if (preg_match('~^https?://~i', $path)) {
        return site_rebase_text($path);
    }
    if (strpos($path, '//') === 0) {
        return site_rebase_text('https:' . $path);
    }
    return SITE_URL . '/' . ltrim($path, '/');
}

function site_page_path(string $key): string
{
    if ($key === 'home') return '/';
    if (in_array($key, ['about','services','contact','blog'], true)) return '/' . $key;
    if (in_array($key, ['on-page-seo','technical-seo','off-page-seo','local-seo','ecommerce-seo','geo-services'], true)) return '/services/' . $key;
    throw new InvalidArgumentException('Unrecognized public page key.');
}

function site_static_pages(): array
{
    return [
      '/' => ['index.html','markdown/home.md','Home'],
      '/about' => ['about.html','markdown/about.md','About'],
      '/services' => ['services.html','markdown/services.md','Services'],
      '/services/on-page-seo' => ['services/on-page-seo.html','markdown/on-page-seo.md','On-page SEO'],
      '/services/technical-seo' => ['services/technical-seo.html','markdown/technical-seo.md','Technical SEO'],
      '/services/off-page-seo' => ['services/off-page-seo.html','markdown/off-page-seo.md','Off-page SEO'],
      '/services/local-seo' => ['services/local-seo.html','markdown/local-seo.md','Local SEO'],
      '/services/ecommerce-seo' => ['services/ecommerce-seo.html','markdown/ecommerce-seo.md','Ecommerce SEO'],
      '/services/geo-services' => ['services/geo-services.html','markdown/geo-services.md','GEO Services'],
      '/blog' => ['blog.php','markdown/blog.md','Blog'],
      '/contact' => ['contact.html','markdown/contact.md','Contact'],
    ];
}

function site_update_markdown_index(string $content, array $published): string
{
    // Keep the HTML page index only; never append Markdown references.
    if (strncmp($content, "\xEF\xBB\xBF", 3) === 0) {
        $content = substr($content, 3);
    }
    $content = preg_replace('~^## Markdown versions[ \t]*\r?\n.*?(?=^##[ \t]+|\z)~ms', '', $content) ?? $content;
    return rtrim($content, "\r\n") . "\n";
}
