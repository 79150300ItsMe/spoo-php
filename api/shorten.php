<?php
/**
 * API: POST /api/shorten — Single URL shortening
 */
require_once __DIR__ . '/../includes/url.php';
require_once __DIR__ . '/../includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['error' => 'Method not allowed'], 405);
}

$user = getCurrentUser();
$data = getJsonBody();

try {
    $result = createUrl($data, $user ? $user['id'] : null);
    jsonResponse($result, 201);
} catch (InvalidArgumentException $e) {
    jsonResponse(['error' => $e->getMessage()], 422);
} catch (RuntimeException $e) {
    jsonResponse(['error' => $e->getMessage()], 409);
} catch (Exception $e) {
    jsonResponse(['error' => 'Server error'], 500);
}
