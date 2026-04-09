<?php
/**
 * Dashboard: Links Management
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/url.php';

$user = requireAuth();
$pageTitle = 'Dashboard — ' . APP_NAME;
$bodyClass = 'page-dashboard';
$extraCss = ['dashboard.css'];
$extraJs = ['dashboard.js', 'bulk.js'];
include __DIR__ . '/../templates/header.php';
$hostUrl = APP_URL;
?>

<!-- Sidebar -->
<aside class="sidebar">
    <div class="sidebar-logo">
        <a href="/">🔗 <?= APP_NAME ?></a>
    </div>
    <nav class="sidebar-nav">
        <a href="/dashboard/links" class="nav-item active">
            <i class="ti ti-link"></i><span>Links</span>
        </a>
        <a href="/" class="nav-item">
            <i class="ti ti-home"></i><span>Home</span>
        </a>
    </nav>
    <div class="sidebar-footer">
        <div class="user-info">
            <div class="user-avatar"><?= strtoupper(substr($user['email'], 0, 2)) ?></div>
            <span class="user-email"><?= e($user['email']) ?></span>
        </div>
        <a href="/logout" class="nav-item"><i class="ti ti-logout"></i><span>Logout</span></a>
    </div>
</aside>

<!-- Main Content -->
<main class="main-content">
    <div class="page-header">
        <div class="page-header-content">
            <div class="page-header-text">
                <h1 class="page-title">All Links</h1>
                <p class="page-subtitle">View, filter, and organize all your shortened links below.</p>
            </div>
            <div class="page-header-actions">
                <button class="btn btn-outline" id="btn-bulk-create">
                    <i class="ti ti-layers-linked"></i>
                    <span>Bulk Create</span>
                </button>
                <button class="btn btn-primary" id="btn-create-link">
                    <i class="ti ti-plus"></i>
                    <span>Create Link</span>
                </button>
            </div>
        </div>
    </div>

    <div class="links-container surface">
        <!-- Search & Options -->
        <div class="toolbar">
            <div class="search-box">
                <i class="ti ti-search"></i>
                <input type="text" id="f-search" placeholder="Search alias or destination...">
            </div>
            <button class="btn btn-secondary" id="btn-options">
                Options <i class="ti ti-adjustments-horizontal"></i>
            </button>
        </div>

        <!-- Options Dropdown -->
        <div id="options-dropdown" class="options-panel">
            <div class="options-grid">
                <div class="field">
                    <label>Status</label>
                    <select id="f-status">
                        <option value="">All</option>
                        <option value="ACTIVE">Active</option>
                        <option value="INACTIVE">Inactive</option>
                        <option value="EXPIRED">Expired</option>
                        <option value="BLOCKED">Blocked</option>
                    </select>
                </div>
                <div class="field">
                    <label>Sort By</label>
                    <select id="f-sortby">
                        <option value="created_at">Created</option>
                        <option value="last_click">Last Click</option>
                        <option value="total_clicks">Total Clicks</option>
                    </select>
                </div>
                <div class="field">
                    <label>Order</label>
                    <select id="f-order">
                        <option value="desc">Newest First</option>
                        <option value="asc">Oldest First</option>
                    </select>
                </div>
                <div class="field">
                    <label>Per Page</label>
                    <select id="f-pagesize">
                        <option value="10">10</option>
                        <option value="20" selected>20</option>
                        <option value="50">50</option>
                    </select>
                </div>
            </div>
            <div class="options-actions">
                <button class="btn btn-secondary" id="btn-reset">Reset</button>
                <button class="btn btn-primary" id="btn-apply">Apply</button>
            </div>
        </div>

        <!-- Links Table -->
        <div id="list-loading" class="loading" style="display:none">Loading...</div>
        <div id="list-empty" class="empty-state" style="display:none">
            <i class="ti ti-link-off"></i>
            <p>No links found. Create your first short link!</p>
        </div>
        <table class="links-table" id="links-table" style="display:none">
            <thead>
                <tr>
                    <th>Short URL</th>
                    <th>Destination</th>
                    <th>Created</th>
                    <th>Clicks</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody id="links-list"></tbody>
        </table>

        <!-- Pagination -->
        <div id="pagination" class="pagination" style="display:none"></div>
    </div>
</main>

<!-- Create Link Modal -->
<div id="create-modal" class="modal">
    <div class="modal-backdrop"></div>
    <div class="modal-container">
        <div class="modal-content">
            <div class="modal-header">
                <div>
                    <h2 class="modal-title">Create New Link</h2>
                    <p class="modal-subtitle">Create a new shortened URL with custom settings</p>
                </div>
                <button class="modal-close" onclick="closeCreateModal()"><i class="ti ti-x"></i></button>
            </div>
            <div class="modal-body">
                <form id="create-form">
                    <div class="tabs" id="create-tabs">
                        <button type="button" class="tab active" data-tab="create-basic"><i class="ti ti-link"></i> Basic</button>
                        <button type="button" class="tab" data-tab="create-security"><i class="ti ti-shield-lock"></i> Security</button>
                        <button type="button" class="tab" data-tab="create-advanced"><i class="ti ti-settings"></i> Advanced</button>
                    </div>
                    <div class="tab-content active" data-tab="create-basic">
                        <div class="field">
                            <label for="c-url">Destination URL</label>
                            <input type="url" id="c-url" placeholder="https://example.com" required>
                            <small class="field-hint">The URL users will be redirected to</small>
                        </div>
                        <div class="field">
                            <label for="c-alias">Custom Alias (optional)</label>
                            <div class="alias-input">
                                <span class="alias-prefix"><?= e($hostUrl) ?>/</span>
                                <input type="text" id="c-alias" placeholder="my-link" maxlength="<?= ALIAS_MAX_LENGTH ?>">
                            </div>
                            <small class="field-hint">Leave empty for auto-generated alias</small>
                        </div>
                    </div>
                    <div class="tab-content" data-tab="create-security">
                        <div class="field">
                            <label for="c-password">Password Protection (optional)</label>
                            <input type="password" id="c-password" placeholder="Enter password" autocomplete="new-password">
                            <small class="field-hint">Require users to enter a password to access the link</small>
                        </div>
                        <div class="field">
                            <div class="checkbox-field">
                                <input type="checkbox" id="c-private-stats" checked>
                                <label for="c-private-stats">
                                    <strong>Private Statistics</strong>
                                    <small>Hide click statistics from public view</small>
                                </label>
                            </div>
                        </div>
                    </div>
                    <div class="tab-content" data-tab="create-advanced">
                        <div class="field">
                            <label for="c-max-clicks">Maximum Clicks (optional)</label>
                            <input type="number" id="c-max-clicks" placeholder="Leave empty for unlimited" min="1">
                            <small class="field-hint">Link will be disabled after reaching this limit</small>
                        </div>
                        <div class="field">
                            <label for="c-expire">Expiration Date (optional)</label>
                            <input type="datetime-local" id="c-expire">
                            <small class="field-hint">Link will be disabled after this date</small>
                        </div>
                        <div class="field">
                            <div class="checkbox-field">
                                <input type="checkbox" id="c-block-bots" checked>
                                <label for="c-block-bots">
                                    <strong>Block Bots</strong>
                                    <small>Prevent automated bot traffic from accessing this link</small>
                                </label>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button class="btn btn-secondary" onclick="closeCreateModal()">Cancel</button>
                <button class="btn btn-primary" id="btn-create-submit">
                    <i class="ti ti-plus"></i> Create Link
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Bulk Create Modal -->
<div id="bulk-modal" class="modal">
    <div class="modal-backdrop"></div>
    <div class="modal-container">
        <div class="modal-content">
            <div class="modal-header">
                <div>
                    <h2 class="modal-title">Bulk Create Links</h2>
                    <p class="modal-subtitle">Shorten multiple URLs at once with shared settings</p>
                </div>
                <button class="modal-close" onclick="closeBulkModal()"><i class="ti ti-x"></i></button>
            </div>
            <div class="modal-body">
                <form id="bulk-form">
                    <div class="tabs" id="bulk-tabs">
                        <button type="button" class="tab active" data-tab="bulk-basic"><i class="ti ti-link"></i> Basic</button>
                        <button type="button" class="tab" data-tab="bulk-security"><i class="ti ti-shield-lock"></i> Security</button>
                        <button type="button" class="tab" data-tab="bulk-advanced"><i class="ti ti-settings"></i> Advanced</button>
                    </div>
                    <div class="tab-content active" data-tab="bulk-basic">
                        <div class="field">
                            <label for="b-urls">Destination URLs</label>
                            <textarea id="b-urls" rows="10" placeholder="https://example.com/page1&#10;https://example.com/page2&#10;https://example.com/page3"></textarea>
                            <small class="field-hint"><span id="bulk-url-count">0</span> URLs detected • One URL per line • Max <?= MAX_BULK_URLS ?> per batch</small>
                        </div>
                    </div>
                    <div class="tab-content" data-tab="bulk-security">
                        <div class="field">
                            <label for="b-password">Password Protection (optional)</label>
                            <input type="password" id="b-password" placeholder="Enter password" autocomplete="new-password">
                            <small class="field-hint">Require users to enter a password to access all links</small>
                        </div>
                        <div class="field">
                            <div class="checkbox-field">
                                <input type="checkbox" id="b-private-stats" checked>
                                <label for="b-private-stats">
                                    <strong>Private Statistics</strong>
                                    <small>Hide click statistics from public view</small>
                                </label>
                            </div>
                        </div>
                    </div>
                    <div class="tab-content" data-tab="bulk-advanced">
                        <div class="field">
                            <label for="b-max-clicks">Maximum Clicks (optional)</label>
                            <input type="number" id="b-max-clicks" placeholder="Leave empty for unlimited" min="1">
                            <small class="field-hint">All links will be disabled after reaching this limit</small>
                        </div>
                        <div class="field">
                            <label for="b-expire">Expiration Date (optional)</label>
                            <input type="datetime-local" id="b-expire">
                            <small class="field-hint">All links will be disabled after this date</small>
                        </div>
                        <div class="field">
                            <div class="checkbox-field">
                                <input type="checkbox" id="b-block-bots" checked>
                                <label for="b-block-bots">
                                    <strong>Block Bots</strong>
                                    <small>Prevent automated bot traffic from accessing these links</small>
                                </label>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button class="btn btn-secondary" onclick="closeBulkModal()">Cancel</button>
                <button class="btn btn-primary" id="btn-bulk-submit" disabled>
                    <i class="ti ti-bolt"></i> Shorten All
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Bulk Results Modal -->
<div id="bulk-results-modal" class="modal">
    <div class="modal-backdrop"></div>
    <div class="modal-container modal-wide">
        <div class="modal-content">
            <div class="modal-header">
                <div>
                    <h2 class="modal-title">Bulk Results</h2>
                    <p class="modal-subtitle" id="bulk-results-subtitle"></p>
                </div>
                <button class="modal-close" onclick="closeBulkResultsModal()"><i class="ti ti-x"></i></button>
            </div>
            <div class="modal-body" style="max-height:450px;overflow-y:auto">
                <div id="bulk-results-list"></div>
            </div>
            <div class="modal-footer">
                <button class="btn btn-secondary" id="btn-bulk-copy-all">
                    <i class="ti ti-copy"></i> Copy All Short URLs
                </button>
                <button class="btn btn-primary" onclick="closeBulkResultsModal()">Done</button>
            </div>
        </div>
    </div>
</div>

<!-- Edit Modal -->
<div id="edit-modal" class="modal">
    <div class="modal-backdrop"></div>
    <div class="modal-container">
        <div class="modal-content">
            <div class="modal-header">
                <div>
                    <h2 class="modal-title">Edit Link</h2>
                    <p class="modal-subtitle">Update link settings</p>
                </div>
                <button class="modal-close" onclick="closeEditModal()"><i class="ti ti-x"></i></button>
            </div>
            <div class="modal-body">
                <input type="hidden" id="e-id">
                <div class="field">
                    <label for="e-url">Destination URL</label>
                    <input type="url" id="e-url" required>
                </div>
                <div class="field">
                    <label for="e-status">Status</label>
                    <select id="e-status">
                        <option value="ACTIVE">Active</option>
                        <option value="INACTIVE">Inactive</option>
                    </select>
                </div>
                <div class="field">
                    <label for="e-max-clicks">Max Clicks</label>
                    <input type="number" id="e-max-clicks" placeholder="Unlimited" min="0">
                </div>
                <div class="field">
                    <label for="e-expire">Expiration</label>
                    <input type="datetime-local" id="e-expire">
                </div>
                <div class="field">
                    <div class="checkbox-field">
                        <input type="checkbox" id="e-block-bots">
                        <label for="e-block-bots"><strong>Block Bots</strong></label>
                    </div>
                </div>
                <div class="field">
                    <div class="checkbox-field">
                        <input type="checkbox" id="e-private-stats">
                        <label for="e-private-stats"><strong>Private Statistics</strong></label>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button class="btn btn-danger" id="btn-delete-link"><i class="ti ti-trash"></i> Delete</button>
                <button class="btn btn-primary" id="btn-save-edit"><i class="ti ti-check"></i> Save</button>
            </div>
        </div>
    </div>
</div>

<!-- Notification -->
<div id="notification" class="notification"></div>

<script>
window.appConfig = { hostUrl: '<?= e($hostUrl) ?>' };
</script>
<?php include __DIR__ . '/../templates/footer.php'; ?>
