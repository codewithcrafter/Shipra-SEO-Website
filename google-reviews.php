<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/google_reviews.php';

header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: public, max-age=300');

echo json_encode(google_reviews_fetch(), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
