<?php
/**
 * Landing page — URL shortener form
 */
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/auth.php';

$user = getCurrentUser();
$pageTitle = APP_NAME . ' — Fast & Secure URL Shortener';
$bodyClass = 'page-home';
include __DIR__ . '/templates/header.php';
?>

<nav class="top-nav">
    <a href="/" class="nav-logo">🔗 <?= APP_NAME ?></a>
    <div class="nav-links">
        <?php if ($user): ?>
        <a href="/dashboard" class="btn btn-secondary">Dashboard</a>
        <?php else: ?>
        <a href="/login" class="btn btn-secondary">Login</a>
        <a href="/register" class="btn btn-primary">Sign Up</a>
        <?php endif; ?>
    </div>
</nav>

<section class="hero">
    <div class="hero-content">
        <h1 class="hero-title">
            <span class="gradient-text">Shorten</span> your links,<br>
            <span class="gradient-text">amplify</span> your reach
        </h1>
        <p class="hero-subtitle">
            Free URL shortener with click analytics, password protection, expiration, and bulk shortening.
        </p>

        <div class="shorten-card surface">
            <form id="shorten-form">
                <div class="shorten-input-row">
                    <input type="url" id="input-url" placeholder="Paste your long URL here..." required>
                    <button type="submit" class="btn btn-primary" id="btn-shorten">
                        <i class="ti ti-bolt"></i>
                        <span>Shorten</span>
                    </button>
                </div>
                <div class="shorten-options">
                    <div class="alias-option">
                        <label for="input-alias">Custom alias (optional)</label>
                        <div class="alias-input-compact">
                            <span><?= e(str_replace(['https://', 'http://'], '', APP_URL)) ?>/</span>
                            <input type="text" id="input-alias" placeholder="my-link" maxlength="<?= ALIAS_MAX_LENGTH ?>">
                        </div>
                    </div>
                </div>
            </form>

            <!-- Result -->
            <div id="result-container" class="result-container" style="display:none">
                <div class="result-url">
                    <a id="result-link" href="#" target="_blank"></a>
                    <button class="btn btn-icon" id="btn-copy" title="Copy">
                        <i class="ti ti-copy"></i>
                    </button>
                </div>
                <button class="btn btn-secondary btn-sm" id="btn-another">Shorten Another</button>
            </div>
        </div>
    </div>

    <!-- Features -->
    <div class="features">
        <div class="feature-card">
            <i class="ti ti-bolt"></i>
            <h3>Lightning Fast</h3>
            <p>Instant URL shortening with low-latency redirects</p>
        </div>
        <div class="feature-card">
            <i class="ti ti-chart-bar"></i>
            <h3>Click Analytics</h3>
            <p>Detailed stats: browsers, OS, devices, referrers</p>
        </div>
        <div class="feature-card">
            <i class="ti ti-lock"></i>
            <h3>Password Protection</h3>
            <p>Secure your links with password authentication</p>
        </div>
        <div class="feature-card">
            <i class="ti ti-layers-linked"></i>
            <h3>Bulk Shortening</h3>
            <p>Shorten up to 50 URLs at once in a single batch</p>
        </div>
    </div>
</section>

<footer class="site-footer">
    <p>&copy; <?= date('Y') ?> <?= APP_NAME ?>. Built with ❤️</p>
</footer>

<script src="<?= APP_URL ?>/assets/js/app.js?v=1" defer></script>
<?php include __DIR__ . '/templates/footer.php'; ?>
