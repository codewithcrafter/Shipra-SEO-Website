<?php
declare(strict_types=1);
// Run via PHP CLI only, from any directory. Never exposed as a web action.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require_once __DIR__ . '/../config/site.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/markdown.php';
require_once __DIR__ . '/markdown_cleanup.php';
$baseDir = dirname(__DIR__);
$rows = db()->query("SELECT slug,title,published_at,updated_at FROM blogs WHERE status='published' ORDER BY published_at DESC")->fetchAll(PDO::FETCH_ASSOC);
$oldOrigin = null;
$old = @simplexml_load_file($baseDir . '/sitemap.xml');
if ($old) {
    $ns = $old->getNamespaces(true);
    if (isset($ns[''])) $old->registerXPathNamespace('s', $ns['']);
    $nodes = $old->xpath(isset($ns['']) ? '//s:loc' : '//loc');
    if ($nodes) {
        $parts = parse_url((string)$nodes[0]);
        if (isset($parts['scheme'],$parts['host'])) $oldOrigin = $parts['scheme'].'://'.$parts['host'].(isset($parts['port'])?':'.$parts['port']:'');
    }
}
$paths = site_static_pages();
$urls = [];
foreach ($paths as $path=>$info) {
    $dates=[];
    foreach ([$info[0],$info[1]] as $file) if (is_file($baseDir.'/'.$file)) $dates[]=filemtime($baseDir.'/'.$file);
    $urls[$path] = $dates ? date('Y-m-d',max($dates)) : null;
}
foreach ($rows as $row) {
    $slug=(string)$row['slug'];
    if (!preg_match('~^[a-z0-9-]+$~',$slug)) continue;
    $raw=$row['updated_at']?:$row['published_at'];
    $ts=$raw&&strpos($raw,'0000-00-00')!==0?strtotime($raw):false;
    $urls['/blog/'.$slug]=$ts===false?null:date('Y-m-d',$ts);
}
// Rebase existing Markdown and policies to the configured origin; preserve their content.
$templateByMarkdown = [$baseDir.'/markdown/blog.md' => $baseDir.'/blog.html'];
foreach (markdown_page_map() as $entry) {
    $templateByMarkdown[$baseDir.'/'.$entry['markdown']] = $baseDir.'/'.$entry['template'];
}
$iterator=new RecursiveIteratorIterator(new RecursiveDirectoryIterator($baseDir.'/markdown',FilesystemIterator::SKIP_DOTS));
foreach ($iterator as $file) {
    if (!$file->isFile() || strtolower($file->getExtension())!=='md') continue;
    $p=$file->getPathname(); $text=(string)file_get_contents($p); $next=site_rebase_text($text,$oldOrigin);
    if (isset($templateByMarkdown[$p]) && is_file($templateByMarkdown[$p])) {
        $next = seo_md_clean_document($next, (string)file_get_contents($templateByMarkdown[$p]));
    }
    if ($next!==$text) file_put_contents($p,$next,LOCK_EX);
}
$robotsPath=$baseDir.'/robots.txt';
$robots=(string)file_get_contents($robotsPath);
$robots=preg_replace('~^[ \t]*Sitemap:[^\r\n]*$~mi','Sitemap: '.site_url('/sitemap.xml'),$robots,-1,$n)??$robots;
if (!$n) $robots=rtrim($robots)."\nSitemap: ".site_url('/sitemap.xml')."\n";
file_put_contents($robotsPath,$robots,LOCK_EX);
$llmsPath=$baseDir.'/llms.txt';
$llms=site_rebase_text((string)file_get_contents($llmsPath),$oldOrigin);
file_put_contents($llmsPath,site_update_markdown_index($llms,$rows),LOCK_EX);
$xml=new DOMDocument('1.0','UTF-8');$xml->formatOutput=true;
$urlset=$xml->createElementNS('http://www.sitemaps.org/schemas/sitemap/0.9','urlset');$xml->appendChild($urlset);
foreach ($urls as $path=>$lastmod) {
    $node=$xml->createElement('url');$node->appendChild($xml->createElement('loc',site_url($path)));
    if ($lastmod) $node->appendChild($xml->createElement('lastmod',$lastmod));
    $urlset->appendChild($node);
}
$xml->save($baseDir.'/sitemap.xml');
echo count($urls)." canonical sitemap routes; SEO artifacts regenerated for ".SITE_URL.PHP_EOL;
