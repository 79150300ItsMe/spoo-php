<?php
/**
 * Dashboard: URL Statistics
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/url.php';
require_once __DIR__ . '/../includes/db.php';

$user = requireAuth();
$alias = $_GET['alias'] ?? '';
if (empty($alias)) { header('Location: /dashboard/links'); exit; }

$url = findUrlByAlias($alias);
if (!$url || $url['owner_id'] != $user['id']) {
    header('Location: /dashboard/links');
    exit;
}

$pageTitle = 'Stats: ' . $alias . ' — ' . APP_NAME;
$bodyClass = 'page-dashboard';
$extraCss = ['dashboard.css'];
$extraJs = ['stats.js'];
include __DIR__ . '/../templates/header.php';
?>
<aside class="sidebar">
    <div class="sidebar-logo"><a href="/">🔗 <?= APP_NAME ?></a></div>
    <nav class="sidebar-nav">
        <a href="/dashboard/links" class="nav-item"><i class="ti ti-link"></i><span>Links</span></a>
    </nav>
    <div class="sidebar-footer">
        <div class="user-info">
            <div class="user-avatar"><?= strtoupper(substr($user['email'], 0, 2)) ?></div>
            <span class="user-email"><?= e($user['email']) ?></span>
        </div>
        <a href="/logout" class="nav-item"><i class="ti ti-logout"></i><span>Logout</span></a>
    </div>
</aside>

<main class="main-content">
    <div class="page-header">
        <div class="page-header-content">
            <div class="page-header-text">
                <h1 class="page-title">
                    <a href="/dashboard/links" class="back-link"><i class="ti ti-arrow-left"></i></a>
                    Stats: <?= e($alias) ?>
                </h1>
                <p class="page-subtitle"><?= e($url['long_url']) ?></p>
            </div>
        </div>
    </div>

    <!-- Summary Cards -->
    <div class="stats-summary">
        <div class="stat-card">
            <div class="stat-icon"><i class="ti ti-click"></i></div>
            <div class="stat-data">
                <span class="stat-value"><?= number_format($url['total_clicks']) ?></span>
                <span class="stat-label">Total Clicks</span>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon"><i class="ti ti-calendar"></i></div>
            <div class="stat-data">
                <span class="stat-value"><?= date('M d, Y', strtotime($url['created_at'])) ?></span>
                <span class="stat-label">Created</span>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon"><i class="ti ti-clock"></i></div>
            <div class="stat-data">
                <span class="stat-value"><?= $url['last_click'] ? timeAgo($url['last_click']) : 'Never' ?></span>
                <span class="stat-label">Last Click</span>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon <?= $url['status'] === 'ACTIVE' ? 'active' : 'inactive' ?>">
                <i class="ti ti-<?= $url['status'] === 'ACTIVE' ? 'circle-check' : 'circle-x' ?>"></i>
            </div>
            <div class="stat-data">
                <span class="stat-value"><?= e($url['status']) ?></span>
                <span class="stat-label">Status</span>
            </div>
        </div>
    </div>

    <!-- Charts Grid -->
    <div class="stats-grid">
        <div class="surface chart-card chart-wide">
            <h3><i class="ti ti-chart-line"></i> Clicks Over Time (30 Days)</h3>
            <canvas id="chart-timeline"></canvas>
        </div>
        <div class="surface chart-card">
            <h3><i class="ti ti-browser"></i> Browsers</h3>
            <canvas id="chart-browsers"></canvas>
        </div>
        <div class="surface chart-card">
            <h3><i class="ti ti-device-desktop"></i> Operating Systems</h3>
            <canvas id="chart-os"></canvas>
        </div>
        <div class="surface chart-card">
            <h3><i class="ti ti-device-mobile"></i> Devices</h3>
            <canvas id="chart-devices"></canvas>
        </div>
        <div class="surface chart-card">
            <h3><i class="ti ti-world"></i> Top Referrers</h3>
            <div id="referers-list" class="stat-list"></div>
        </div>
    </div>

    <!-- Recent Clicks -->
    <div class="surface" style="margin-top:24px">
        <h3 style="margin:0 0 16px;color:#e2e8f0"><i class="ti ti-history"></i> Recent Clicks</h3>
        <table class="links-table" id="recent-table">
            <thead>
                <tr><th>Time</th><th>Browser</th><th>OS</th><th>Device</th><th>Referrer</th></tr>
            </thead>
            <tbody id="recent-list"></tbody>
        </table>
    </div>
</main>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4/dist/chart.umd.min.js"></script>
<script>window.statsAlias = '<?= e($alias) ?>';</script>
<?php include __DIR__ . '/../templates/footer.php'; ?>
