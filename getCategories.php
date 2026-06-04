<?php
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');

define('FIREBASE_URL', 'https://a4a4-40e59-default-rtdb.firebaseio.com/.json');
define('CACHE_FILE',   __DIR__ . '/cache/categories.json');
define('CACHE_TTL',    60); // seconds

$action = $_GET['action'] ?? '';

if ($action !== 'getCategories') {
    http_response_code(400);
    echo json_encode(['error' => 'Unknown action']);
    exit;
}

// Serve from cache if fresh
if (file_exists(CACHE_FILE) && (time() - filemtime(CACHE_FILE)) < CACHE_TTL) {
    echo file_get_contents(CACHE_FILE);
    exit;
}

// Fetch from Firebase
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

$response = @file_get_contents(FIREBASE_URL, false, $ctx);

if ($response === false) {
    http_response_code(502);
    echo json_encode(['error' => 'Failed to reach Firebase']);
    exit;
}

// Validate it's real JSON before caching
$decoded = json_decode($response);
if (json_last_error() !== JSON_ERROR_NONE) {
    http_response_code(502);
    echo json_encode(['error' => 'Invalid response from Firebase']);
    exit;
}

// Save to cache
if (!is_dir(__DIR__ . '/cache')) {
    mkdir(__DIR__ . '/cache', 0755, true);
}
file_put_contents(CACHE_FILE, $response);

echo $response;
