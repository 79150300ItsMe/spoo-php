<?php
/**
 * Email verification handler
 */
require_once __DIR__ . '/../includes/auth.php';

$token = $_GET['token'] ?? '';
$pageTitle = 'Verify Email — ' . APP_NAME;
$bodyClass = 'page-auth';
$extraCss = ['auth.css'];

if (empty($token)) {
    // Resend verification
    $user = getCurrentUser();
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && $user) {
        resendVerification($user['id']);
        $message = 'Verification email sent! Check your inbox.';
    }
    include __DIR__ . '/../templates/header.php';
    ?>
    <div class="auth-page">
        <div class="auth-card">
            <div class="auth-header">
                <div class="auth-icon"><i class="ti ti-mail"></i></div>
                <h1>Verify your email</h1>
                <p>Check your inbox for a verification link.</p>
            </div>
            <?php if (!empty($message)): ?>
            <div class="alert alert-success"><i class="ti ti-check"></i> <?= e($message) ?></div>
            <?php endif; ?>
            <?php if ($user): ?>
            <form method="POST" class="auth-form">
                <button type="submit" class="btn btn-primary btn-full">
                    <i class="ti ti-refresh"></i>
                    <span>Resend Verification Email</span>
                </button>
            </form>
            <?php endif; ?>
            <div class="auth-footer"><a href="/dashboard">← Back to Dashboard</a></div>
        </div>
    </div>
    <?php
    include __DIR__ . '/../templates/footer.php';
    exit;
}

// Verify token
$verified = verifyEmail($token);
include __DIR__ . '/../templates/header.php';
?>
<div class="auth-page">
    <div class="auth-card">
        <div class="auth-header">
            <?php if ($verified): ?>
            <div class="auth-icon success"><i class="ti ti-circle-check"></i></div>
            <h1>Email Verified!</h1>
            <p>Your email has been verified successfully.</p>
            <?php else: ?>
            <div class="auth-icon error"><i class="ti ti-circle-x"></i></div>
            <h1>Verification Failed</h1>
            <p>Invalid or expired verification link.</p>
            <?php endif; ?>
        </div>
        <a href="/dashboard" class="btn btn-primary btn-full" style="text-decoration:none;text-align:center">
            <span>Go to Dashboard</span>
        </a>
    </div>
</div>
<?php include __DIR__ . '/../templates/footer.php'; ?>
