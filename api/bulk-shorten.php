<?php
/**
 * API: POST /api/bulk-shorten — Bulk URL shortening
 */
require_once __DIR__ . '/../includes/url.php';
require_once __DIR__ . '/../includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['error' => 'Method not allowed'], 405);
}

$user = getCurrentUser();
$data = getJsonBody();
$urls = $data['urls'] ?? [];

if (empty($urls) || !is_array($urls)) {
    jsonResponse(['error' => 'urls array is required'], 422);
}
if (count($urls) > MAX_BULK_URLS) {
    jsonResponse(['error' => 'Maximum ' . MAX_BULK_URLS . ' URLs per request'], 422);
}

// Shared settings from request body
$sharedSettings = [
    'password'      => $data['password'] ?? null,
    'block_bots'    => $data['block_bots'] ?? false,
    'max_clicks'    => $data['max_clicks'] ?? null,
    'expire_after'  => $data['expire_after'] ?? null,
    'private_stats' => $data['private_stats'] ?? null,
];

$results = [];
$successCount = 0;
$errorCount = 0;

foreach ($urls as $i => $urlItem) {
    $longUrl = is_string($urlItem) ? $urlItem : ($urlItem['url'] ?? '');
    try {
        $createData = array_merge($sharedSettings, ['long_url' => $longUrl]);
        $result = createUrl($createData, $user ? $user['id'] : null);
        $results[] = [
            'index'     => $i,
            'success'   => true,
            'alias'     => $result['alias'],
            'short_url' => $result['short_url'],
            'long_url'  => $longUrl,
            'status'    => 'ACTIVE',
        ];
        $successCount++;
    } catch (Exception $e) {
        $results[] = [
            'index'   => $i,
            'success' => false,
            'long_url'=> $longUrl,
            'error'   => $e->getMessage(),
        ];
        $errorCount++;
    }
}

jsonResponse([
    'total'         => count($urls),
    'success_count' => $successCount,
    'error_count'   => $errorCount,
    'results'       => $results,
]);
