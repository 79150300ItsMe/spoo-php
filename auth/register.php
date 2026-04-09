<?php
/**
 * Register page
 */
require_once __DIR__ . '/../includes/auth.php';

if (getCurrentUser()) { header('Location: /dashboard'); exit; }

$error = null;
$success = false;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $email = $_POST['email'] ?? '';
        $password = $_POST['password'] ?? '';
        $confirm = $_POST['password_confirm'] ?? '';
        if ($password !== $confirm) throw new InvalidArgumentException('Passwords do not match');
        registerUser($email, $password);
        // Auto login
        loginUser($email, $password);
        header('Location: /dashboard');
        exit;
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}

$pageTitle = 'Register — ' . APP_NAME;
$bodyClass = 'page-auth';
$extraCss = ['auth.css'];
include __DIR__ . '/../templates/header.php';
?>
<div class="auth-page">
    <div class="auth-card">
        <div class="auth-header">
            <a href="/" class="auth-logo">🔗 <?= APP_NAME ?></a>
            <h1>Create account</h1>
            <p>Start shortening URLs in seconds</p>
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
                <input type="password" id="password" name="password" placeholder="Min. 8 characters" required minlength="8">
            </div>
            <div class="field">
                <label for="password_confirm">Confirm Password</label>
                <input type="password" id="password_confirm" name="password_confirm" placeholder="Repeat password" required minlength="8">
            </div>
            <button type="submit" class="btn btn-primary btn-full">
                <i class="ti ti-user-plus"></i>
                <span>Create Account</span>
            </button>
        </form>
        <div class="auth-footer">
            Already have an account? <a href="/login">Sign in</a>
        </div>
    </div>
</div>
<?php include __DIR__ . '/../templates/footer.php'; ?>
