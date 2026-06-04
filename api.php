<?php
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');

define('CACHE_DIR', __DIR__ . '/cache/');
define('CACHE_TTL', 30); // seconds

// ── Firebase URLs — one per endpoint ────────────────────────────────────────
$FIREBASE_URLS = [
    'getCategories' => 'https://a4a4-40e59-default-rtdb.firebaseio.com/.json',
    'getMaintance'   => 'https://nachman-f0d8e-default-rtdb.firebaseio.com/nachman.json',
    'getFlights'      => 'https://a2a2-4dec9-default-rtdb.firebaseio.com/.json',
    'getInventorySeizures'  => 'https://a1a1-afbf2-default-rtdb.firebaseio.com/.json',
    'getDeals' => 'https://a3a3-2b272-default-rtdb.firebaseio.com/.json',
    'getAirlinePolicy' => 'https://a5a5-baeba-default-rtdb.firebaseio.com/.json',
    'getSubmissionIds' => 'https://a6a6-276c0-default-rtdb.firebaseio.com/.json',
];

// ── Router ───────────────────────────────────────────────────────────────────
$action = $_GET['action'] ?? '';

if (!isset($FIREBASE_URLS[$action])) {
    http_response_code(400);
    echo json_encode(['error' => 'Unknown action']);
    exit;
}

echo firebaseGet($FIREBASE_URLS[$action], $action);

// ── Firebase helper ──────────────────────────────────────────────────────────
function firebaseGet(string $url, string $cacheKey): string
{
    $cacheFile = CACHE_DIR . $cacheKey . '.json';

    if (file_exists($cacheFile) && (time() - filemtime($cacheFile)) < CACHE_TTL) {
        return file_get_contents($cacheFile);
    }

    $ctx = stream_context_create([
        'http' => [
            'method'  => 'GET',
            'timeout' => 10,
            'header'  => "Accept: application/json\r\n",
        ],
        'ssl' => [
            'verify_peer'      => true,
            'verify_peer_name' => true,
        ],
    ]);

    $response = @file_get_contents($url, false, $ctx);

    if ($response === false) {
        http_response_code(502);
        return json_encode(['error' => 'Failed to reach Firebase']);
    }

    if (json_decode($response) === null && json_last_error() !== JSON_ERROR_NONE) {
        http_response_code(502);
        return json_encode(['error' => 'Invalid response from Firebase']);
    }

    if (!is_dir(CACHE_DIR)) {
        mkdir(CACHE_DIR, 0755, true);
    }
    file_put_contents($cacheFile, $response);

    return $response;
}