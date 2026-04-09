<?php
/**
 * Password protection wall
 */
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/helpers.php';
$pageTitle = 'Password Required — ' . APP_NAME;
$bodyClass = 'page-password';
include __DIR__ . '/header.php';
?>
<div class="auth-page">
    <div class="auth-card">
        <div class="auth-header">
            <div class="auth-icon"><i class="ti ti-lock"></i></div>
            <h1>Password Required</h1>
            <p>This link is protected. Enter the password to continue.</p>
        </div>
        <?php if (!empty($passwordError)): ?>
        <div class="alert alert-error">
            <i class="ti ti-alert-circle"></i>
            <?= e($passwordError) ?>
        </div>
        <?php endif; ?>
        <form method="POST" class="auth-form">
            <div class="field">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" placeholder="Enter password" required autofocus>
            </div>
            <button type="submit" class="btn btn-primary btn-full">
                <i class="ti ti-lock-open"></i>
                <span>Unlock</span>
            </button>
        </form>
        <div class="auth-footer">
            <a href="/">← Back to Home</a>
        </div>
    </div>
</div>
<?php include __DIR__ . '/footer.php'; ?>
