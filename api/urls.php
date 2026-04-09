<?php
/**
 * API: URL management — GET, PATCH, DELETE
 */
require_once __DIR__ . '/../includes/url.php';
require_once __DIR__ . '/../includes/auth.php';

$user = requireAuthApi();
$method = $_SERVER['REQUEST_METHOD'];
$urlId = isset($_GET['id']) ? (int)$_GET['id'] : null;

switch ($method) {
    case 'GET':
        $params = $_GET;
        $result = listUrlsByOwner($user['id'], $params);
        jsonResponse($result);
        break;

    case 'PATCH':
        if (!$urlId) jsonResponse(['error' => 'URL ID required'], 400);
        $data = getJsonBody();
        try {
            $result = updateUrl($urlId, $user['id'], $data);
            jsonResponse(['message' => 'URL updated', 'url' => $result]);
        } catch (Exception $e) {
            jsonResponse(['error' => $e->getMessage()], 400);
        }
        break;

    case 'DELETE':
        if (!$urlId) jsonResponse(['error' => 'URL ID required'], 400);
        try {
            deleteUrl($urlId, $user['id']);
            jsonResponse(['message' => 'URL deleted', 'id' => $urlId]);
        } catch (Exception $e) {
            jsonResponse(['error' => $e->getMessage()], 400);
        }
        break;

    default:
        jsonResponse(['error' => 'Method not allowed'], 405);
}
