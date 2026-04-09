<?php
/**
 * Redirect handler — resolves short URL aliases
 */
require_once __DIR__ . '/includes/url.php';

$alias = $_GET['alias'] ?? '';
if (empty($alias)) { header('Location: /'); exit; }

$url = findUrlByAlias($alias);

if (!$url) {
    http_response_code(404);
    include __DIR__ . '/templates/header.php';
    echo '<div class="error-page"><div class="error-content"><h1>404</h1><p>Short URL not found</p><a href="/" class="btn btn-primary">Go Home</a></div></div>';
    include __DIR__ . '/templates/footer.php';
    exit;
}

// Check expiry
if (checkUrlExpiry($url)) {
    http_response_code(410);
    include __DIR__ . '/templates/header.php';
    echo '<div class="error-page"><div class="error-content"><h1>Gone</h1><p>This link has expired or is no longer active.</p><a href="/" class="btn btn-primary">Go Home</a></div></div>';
    include __DIR__ . '/templates/footer.php';
    exit;
}

// Block bots
if ($url['block_bots'] && isBot($_SERVER['HTTP_USER_AGENT'] ?? '')) {
    http_response_code(403);
    echo 'Access denied';
    exit;
}

// Password protection
if (!empty($url['password_hash'])) {
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['password'])) {
        if (password_verify($_POST['password'], $url['password_hash'])) {
            // Password correct — record click and redirect
            recordClick($url['id'], getClientIP(), $_SERVER['HTTP_USER_AGENT'] ?? '', $_SERVER['HTTP_REFERER'] ?? null);
            header('Location: ' . $url['long_url'], true, 302);
            exit;
        } else {
            $passwordError = 'Incorrect password';
        }
    }
    // Show password wall
    $passwordError = $passwordError ?? null;
    include __DIR__ . '/templates/password-wall.php';
    exit;
}

// Normal redirect — record click
recordClick($url['id'], getClientIP(), $_SERVER['HTTP_USER_AGENT'] ?? '', $_SERVER['HTTP_REFERER'] ?? null);
header('Location: ' . $url['long_url'], true, 302);
exit;
