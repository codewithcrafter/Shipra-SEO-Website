<?php
require_once __DIR__ . '/includes/bootstrap.php';

$slug = trim((string)($_GET['slug'] ?? ''));
if (!preg_match('/^[a-z0-9-]+$/', $slug)) {
    http_response_code(404);
    header('Content-Type: text/plain; charset=UTF-8');
    echo '404 Not Found';
    exit;
}

try {
    $stmt = db()->prepare("SELECT slug FROM blogs WHERE slug = ? AND status = 'published' LIMIT 1");
    $stmt->execute([$slug]);
    $found = $stmt->fetchColumn();
} catch (Throwable $e) {
    $found = false;
}

$mdFile = __DIR__ . '/markdown/blogs/' . $slug . '.md';
if (!$found || !is_file($mdFile)) {
    http_response_code(404);
    header('Content-Type: text/plain; charset=UTF-8');
    echo '404 Not Found';
    exit;
}

header('Content-Type: text/markdown; charset=UTF-8');
header('X-Content-Type-Options: nosniff');
readfile($mdFile);
