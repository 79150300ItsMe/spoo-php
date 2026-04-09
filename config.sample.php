<?php
/**
 * spoo.me PHP — Configuration Template
 * 
 * Copy this file to config.php and fill in your details.
 * For Hostinger: Get DB details from hPanel → Databases → MySQL
 */

// ── App Settings ────────────────────────────────────────────────────────────
define('APP_NAME', 'spoo.me');
define('APP_URL', 'https://yourdomain.com');  // No trailing slash
define('APP_ENV', 'production');               // 'development' or 'production'

// ── Database (MySQL) ────────────────────────────────────────────────────────
define('DB_HOST', 'localhost');
define('DB_NAME', 'your_database_name');
define('DB_USER', 'your_database_user');
define('DB_PASS', 'your_database_password');
define('DB_CHARSET', 'utf8mb4');

// ── Auth & Security ─────────────────────────────────────────────────────────
define('SECRET_KEY', 'change-this-to-a-random-string-at-least-32-chars');
define('SESSION_LIFETIME', 86400 * 7); // 7 days

// ── SMTP Email (Hostinger) ──────────────────────────────────────────────────
define('SMTP_ENABLED', true);
define('SMTP_HOST', 'smtp.hostinger.com');
define('SMTP_PORT', 465);
define('SMTP_SECURE', 'ssl');              // 'ssl' or 'tls'
define('SMTP_USER', 'noreply@yourdomain.com');
define('SMTP_PASS', 'your_email_password');
define('SMTP_FROM_NAME', 'spoo.me');
define('SMTP_FROM_EMAIL', 'noreply@yourdomain.com');

// ── URL Shortener Settings ──────────────────────────────────────────────────
define('ALIAS_LENGTH', 7);                 // Default alias length
define('ALIAS_MAX_LENGTH', 16);            // Max custom alias length
define('ALIAS_MIN_LENGTH', 3);             // Min custom alias length
define('MAX_BULK_URLS', 50);               // Max URLs per bulk request

// ── Blocked domains (self-link prevention) ──────────────────────────────────
$BLOCKED_DOMAINS = [
    parse_url(APP_URL, PHP_URL_HOST),
];

// ── Bot User Agents ─────────────────────────────────────────────────────────
$BOT_USER_AGENTS = [
    'bot', 'crawl', 'spider', 'slurp', 'mediapartners', 'facebookexternalhit',
    'twitterbot', 'linkedinbot', 'discordbot', 'telegrambot', 'whatsapp',
    'googlebot', 'bingbot', 'yandexbot', 'baiduspider', 'duckduckbot',
    'semrushbot', 'ahrefsbot', 'mj12bot', 'dotbot', 'petalbot',
    'curl', 'wget', 'python-requests', 'go-http-client', 'java',
    'applebot', 'pinterestbot', 'redditbot', 'skypebot',
];

// ── Error Reporting ─────────────────────────────────────────────────────────
if (APP_ENV === 'development') {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
} else {
    error_reporting(0);
    ini_set('display_errors', 0);
}

// ── Timezone ────────────────────────────────────────────────────────────────
date_default_timezone_set('UTC');

// ── Session ─────────────────────────────────────────────────────────────────
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.cookie_httponly', 1);
    ini_set('session.cookie_secure', APP_ENV === 'production' ? 1 : 0);
    ini_set('session.gc_maxlifetime', SESSION_LIFETIME);
    session_start();
}
