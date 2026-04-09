<?php
/**
 * Helper / utility functions
 */
require_once __DIR__ . '/../config.php';

/**
 * Generate a random short code
 */
function generateAlias(int $length = ALIAS_LENGTH): string {
    $chars = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';
    $alias = '';
    $max = strlen($chars) - 1;
    for ($i = 0; $i < $length; $i++) {
        $alias .= $chars[random_int(0, $max)];
    }
    return $alias;
}

/**
 * Generate a unique alias that doesn't exist in DB
 */
function generateUniqueAlias(PDO $db, int $length = ALIAS_LENGTH): string {
    for ($attempt = 0; $attempt < 10; $attempt++) {
        $alias = generateAlias($length);
        $stmt = $db->prepare('SELECT COUNT(*) FROM urls WHERE alias = ?');
        $stmt->execute([$alias]);
        if ($stmt->fetchColumn() == 0) {
            return $alias;
        }
    }
    throw new RuntimeException('Could not generate a unique alias');
}

/**
 * Validate a URL
 */
function isValidUrl(string $url): bool {
    if (!filter_var($url, FILTER_VALIDATE_URL)) return false;
    $scheme = parse_url($url, PHP_URL_SCHEME);
    if (!in_array(strtolower($scheme), ['http', 'https'])) return false;
    return true;
}

/**
 * Check if URL is a self-link (points to our own domain)
 */
function isSelfLink(string $url): bool {
    global $BLOCKED_DOMAINS;
    $host = parse_url($url, PHP_URL_HOST);
    if (!$host) return false;
    $host = strtolower($host);
    foreach ($BLOCKED_DOMAINS as $blocked) {
        if ($host === strtolower($blocked) || str_ends_with($host, '.' . strtolower($blocked))) {
            return true;
        }
    }
    return false;
}

/**
 * Validate custom alias format
 */
function isValidAlias(string $alias): bool {
    return preg_match('/^[a-zA-Z0-9_-]+$/', $alias)
        && strlen($alias) >= ALIAS_MIN_LENGTH
        && strlen($alias) <= ALIAS_MAX_LENGTH;
}

/**
 * Check if user agent is a bot
 */
function isBot(string $userAgent): bool {
    global $BOT_USER_AGENTS;
    $ua = strtolower($userAgent);
    foreach ($BOT_USER_AGENTS as $bot) {
        if (str_contains($ua, strtolower($bot))) {
            return true;
        }
    }
    return false;
}

/**
 * Get client IP address (supports proxies)
 */
function getClientIP(): string {
    $headers = ['HTTP_CF_CONNECTING_IP', 'HTTP_X_FORWARDED_FOR', 'HTTP_X_REAL_IP', 'REMOTE_ADDR'];
    foreach ($headers as $header) {
        if (!empty($_SERVER[$header])) {
            $ip = explode(',', $_SERVER[$header])[0];
            $ip = trim($ip);
            if (filter_var($ip, FILTER_VALIDATE_IP)) {
                return $ip;
            }
        }
    }
    return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
}

/**
 * Parse user agent to extract browser, OS, device type
 */
function parseUserAgent(string $ua): array {
    $browser = 'Unknown';
    $os = 'Unknown';
    $device = 'Desktop';

    // Browser detection
    if (preg_match('/Edg\//i', $ua)) $browser = 'Edge';
    elseif (preg_match('/OPR|Opera/i', $ua)) $browser = 'Opera';
    elseif (preg_match('/Chrome/i', $ua)) $browser = 'Chrome';
    elseif (preg_match('/Firefox/i', $ua)) $browser = 'Firefox';
    elseif (preg_match('/Safari/i', $ua) && !preg_match('/Chrome/i', $ua)) $browser = 'Safari';
    elseif (preg_match('/MSIE|Trident/i', $ua)) $browser = 'Internet Explorer';

    // OS detection
    if (preg_match('/Windows/i', $ua)) $os = 'Windows';
    elseif (preg_match('/Macintosh|Mac OS/i', $ua)) $os = 'macOS';
    elseif (preg_match('/Linux/i', $ua) && !preg_match('/Android/i', $ua)) $os = 'Linux';
    elseif (preg_match('/Android/i', $ua)) $os = 'Android';
    elseif (preg_match('/iPhone|iPad|iPod/i', $ua)) $os = 'iOS';

    // Device type
    if (preg_match('/Mobile|Android.*Mobile|iPhone/i', $ua)) $device = 'Mobile';
    elseif (preg_match('/iPad|Tablet|Android(?!.*Mobile)/i', $ua)) $device = 'Tablet';

    return ['browser' => $browser, 'os' => $os, 'device_type' => $device];
}

/**
 * Send JSON response
 */
function jsonResponse(array $data, int $statusCode = 200): void {
    http_response_code($statusCode);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

/**
 * Get JSON request body
 */
function getJsonBody(): array {
    $raw = file_get_contents('php://input');
    $data = json_decode($raw, true);
    if (!is_array($data)) {
        jsonResponse(['error' => 'Invalid JSON'], 400);
    }
    return $data;
}

/**
 * CSRF token helpers
 */
function generateCsrfToken(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verifyCsrfToken(string $token): bool {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Format relative time
 */
function timeAgo(string $datetime): string {
    $now = new DateTime();
    $past = new DateTime($datetime);
    $diff = $now->diff($past);

    if ($diff->y > 0) return $diff->y . ' year' . ($diff->y > 1 ? 's' : '') . ' ago';
    if ($diff->m > 0) return $diff->m . ' month' . ($diff->m > 1 ? 's' : '') . ' ago';
    if ($diff->d > 0) return $diff->d . ' day' . ($diff->d > 1 ? 's' : '') . ' ago';
    if ($diff->h > 0) return $diff->h . ' hour' . ($diff->h > 1 ? 's' : '') . ' ago';
    if ($diff->i > 0) return $diff->i . ' min' . ($diff->i > 1 ? 's' : '') . ' ago';
    return 'Just now';
}

/**
 * Sanitize output for HTML
 */
function e(string $str): string {
    return htmlspecialchars($str, ENT_QUOTES | ENT_HTML5, 'UTF-8');
}
