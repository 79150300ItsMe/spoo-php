<?php
/**
 * API: GET /api/stats/{alias} — Click statistics
 */
require_once __DIR__ . '/../includes/url.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/db.php';

$alias = $_GET['alias'] ?? '';
if (empty($alias)) jsonResponse(['error' => 'Alias required'], 400);

$url = findUrlByAlias($alias);
if (!$url) jsonResponse(['error' => 'URL not found'], 404);

// Check if stats are private
$user = getCurrentUser();
if ($url['private_stats'] && (!$user || $user['id'] != $url['owner_id'])) {
    jsonResponse(['error' => 'Stats are private'], 403);
}

$db = getDB();
$urlId = $url['id'];

// Click counts by browser
$browsers = $db->prepare('SELECT browser, COUNT(*) as count FROM clicks WHERE url_id = ? GROUP BY browser ORDER BY count DESC LIMIT 10');
$browsers->execute([$urlId]);

// Click counts by OS
$oses = $db->prepare('SELECT os, COUNT(*) as count FROM clicks WHERE url_id = ? GROUP BY os ORDER BY count DESC LIMIT 10');
$oses->execute([$urlId]);

// Click counts by device
$devices = $db->prepare('SELECT device_type, COUNT(*) as count FROM clicks WHERE url_id = ? GROUP BY device_type ORDER BY count DESC');
$devices->execute([$urlId]);

// Click counts by referer (top 10)
$referers = $db->prepare('SELECT referer, COUNT(*) as count FROM clicks WHERE url_id = ? AND referer IS NOT NULL AND referer != "" GROUP BY referer ORDER BY count DESC LIMIT 10');
$referers->execute([$urlId]);

// Clicks over time (last 30 days)
$timeline = $db->prepare('SELECT DATE(clicked_at) as date, COUNT(*) as count FROM clicks WHERE url_id = ? AND clicked_at >= DATE_SUB(NOW(), INTERVAL 30 DAY) GROUP BY DATE(clicked_at) ORDER BY date');
$timeline->execute([$urlId]);

// Recent clicks
$recent = $db->prepare('SELECT clicked_at, ip_address, browser, os, device_type, referer FROM clicks WHERE url_id = ? ORDER BY clicked_at DESC LIMIT 20');
$recent->execute([$urlId]);

jsonResponse([
    'alias'        => $url['alias'],
    'long_url'     => $url['long_url'],
    'total_clicks' => (int)$url['total_clicks'],
    'created_at'   => $url['created_at'],
    'last_click'   => $url['last_click'],
    'status'       => $url['status'],
    'browsers'     => $browsers->fetchAll(),
    'os'           => $oses->fetchAll(),
    'devices'      => $devices->fetchAll(),
    'referers'     => $referers->fetchAll(),
    'timeline'     => $timeline->fetchAll(),
    'recent_clicks'=> $recent->fetchAll(),
]);
