<?php
/**
 * Login page
 */
require_once __DIR__ . '/../includes/auth.php';

if (getCurrentUser()) { header('Location: /dashboard'); exit; }

$error = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        loginUser($_POST['email'] ?? '', $_POST['password'] ?? '');
        header('Location: /dashboard');
        exit;
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}

$pageTitle = 'Login — ' . APP_NAME;
$bodyClass = 'page-auth';
$extraCss = ['auth.css'];
include __DIR__ . '/../templates/header.php';
?>
<div class="auth-page">
    <div class="auth-card">
        <div class="auth-header">
            <a href="/" class="auth-logo">🔗 <?= APP_NAME ?></a>
            <h1>Welcome back</h1>
            <p>Sign in to manage your links</p>
        </div>
        <?php if ($error): ?>
        <div class="alert alert-error"><i class="ti ti-alert-circle"></i> <?= e($error) ?></div>
        <?php endif; ?>
        <form method="POST" class="auth-form">
            <div class="field">
                <label for="email">Email</label>
                <input type="email" id="email" name="email" placeholder="you@example.com" required autofocus value="<?= e($_POST['email'] ?? '') ?>">
            </div>
            <div class="field">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" placeholder="••••••••" required>
            </div>
            <button type="submit" class="btn btn-primary btn-full">
                <i class="ti ti-login"></i>
                <span>Sign In</span>
            </button>
        </form>
        <div class="auth-footer">
            Don't have an account? <a href="/register">Create one</a>
        </div>
    </div>
</div>
<?php include __DIR__ . '/../templates/footer.php'; ?>
