<?php
declare(strict_types=1);

/**
 * Secure Google Places API (New) review fetcher with server-side caching.
 * Never exposes API keys or private configuration to the frontend.
 */

function google_places_config(): array
{
    $apiKey = trim((string)(getenv('GOOGLE_PLACES_API_KEY') ?: ''));
    $placeId = trim((string)(getenv('GOOGLE_PLACE_ID') ?: ''));

    $localFile = __DIR__ . '/../config/google_places.local.php';
    if (($apiKey === '' || $placeId === '') && is_file($localFile)) {
        $local = require $localFile;
        if (is_array($local)) {
            if ($apiKey === '' && !empty($local['api_key'])) {
                $apiKey = trim((string)$local['api_key']);
            }
            if ($placeId === '' && !empty($local['place_id'])) {
                $placeId = trim((string)$local['place_id']);
            }
        }
    }

    return ['api_key' => $apiKey, 'place_id' => $placeId];
}

function google_reviews_fetch(): array
{
    $cfg = google_places_config();
    $apiKey = $cfg['api_key'];
    $placeId = $cfg['place_id'];

    if ($apiKey === '' || $placeId === '') {
        return [
            'ok' => false,
            'configured' => false,
            'missing' => array_values(array_filter([
                $apiKey === '' ? 'GOOGLE_PLACES_API_KEY' : '',
                $placeId === '' ? 'GOOGLE_PLACE_ID' : '',
            ])),
            'error' => 'Google Places API key and Place ID are not configured.',
            'reviews' => [],
        ];
    }

    $cacheFile = rtrim(sys_get_temp_dir(), "\\/") . DIRECTORY_SEPARATOR . 'sc_google_reviews_' . md5($placeId) . '.json';
    $cacheTtl = 21600; // 6 hours
    if (is_file($cacheFile) && (time() - filemtime($cacheFile)) < $cacheTtl) {
        $cached = json_decode((string)file_get_contents($cacheFile), true);
        if (is_array($cached) && !empty($cached['ok'])) {
            $cached['cached'] = true;
            return $cached;
        }
    }

    if (!function_exists('curl_init')) {
        return [
            'ok' => false,
            'configured' => true,
            'error' => 'PHP cURL extension is not enabled on this server.',
            'reviews' => [],
        ];
    }

    $endpoint = 'https://places.googleapis.com/v1/places/' . rawurlencode($placeId);
    $ch = curl_init($endpoint);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 10,
        CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_HTTPHEADER => [
            'X-Goog-Api-Key: ' . $apiKey,
            'X-Goog-FieldMask: displayName,rating,userRatingCount,reviews,googleMapsUri',
            'Accept: application/json',
        ],
    ]);

    $body = curl_exec($ch);
    $curlErr = curl_error($ch);
    $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($body === false || $curlErr !== '') {
        return [
            'ok' => false,
            'configured' => true,
            'error' => 'Unable to reach Google Places API.',
            'reviews' => [],
        ];
    }

    $data = json_decode($body, true);
    if (!is_array($data) || $httpCode >= 400) {
        $apiMsg = is_array($data) && !empty($data['error']['message'])
            ? (string)$data['error']['message']
            : 'Google Places API returned HTTP ' . $httpCode . '.';
        // Never echo back the API key in error strings.
        $safeMsg = str_replace($apiKey, '[REDACTED]', $apiMsg);
        return [
            'ok' => false,
            'configured' => true,
            'http_status' => $httpCode,
            'error' => $safeMsg,
            'reviews' => [],
        ];
    }

    $reviews = [];
    if (!empty($data['reviews']) && is_array($data['reviews'])) {
        foreach ($data['reviews'] as $rev) {
            if (!is_array($rev)) {
                continue;
            }
            $author = trim((string)($rev['authorAttribution']['displayName'] ?? ''));
            $text = trim((string)($rev['text']['text'] ?? $rev['originalText']['text'] ?? ''));
            $rating = isset($rev['rating']) && is_numeric($rev['rating']) ? (int)$rev['rating'] : null;
            if ($author === '' || $rating === null) {
                continue;
            }
            $reviews[] = [
                'author' => $author,
                'authorUri' => trim((string)($rev['authorAttribution']['uri'] ?? '')),
                'rating' => max(1, min(5, $rating)),
                'text' => $text,
                'relativeTime' => trim((string)($rev['relativePublishTimeDescription'] ?? '')),
                'publishTime' => trim((string)($rev['publishTime'] ?? '')),
            ];
        }
    }

    $result = [
        'ok' => true,
        'configured' => true,
        'cached' => false,
        'placeName' => trim((string)($data['displayName']['text'] ?? '')),
        'rating' => isset($data['rating']) && is_numeric($data['rating']) ? round((float)$data['rating'], 1) : null,
        'userRatingCount' => isset($data['userRatingCount']) && is_numeric($data['userRatingCount']) ? (int)$data['userRatingCount'] : null,
        'googleMapsUri' => trim((string)($data['googleMapsUri'] ?? '')),
        'reviews' => $reviews,
    ];

    @file_put_contents($cacheFile, json_encode($result, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
    return $result;
}
