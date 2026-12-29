<?php
require_once __DIR__ . '/includes/markdown.php';

$pageKey = trim((string)($_GET['page'] ?? 'home'));
$map = markdown_page_map();

if (!isset($map[$pageKey])) {
    http_response_code(404);
    echo 'Page not found.';
    exit;
}

header('Content-Type: text/html; charset=UTF-8');
echo render_markdown_page($pageKey, __DIR__);
