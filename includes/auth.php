<?php
/**
 * Auth functions — registration, login, email verification (SMTP)
 */
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/helpers.php';

/**
 * Register a new user
 */
function registerUser(string $email, string $password): array {
    $db = getDB();
    $email = strtolower(trim($email));

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        throw new InvalidArgumentException('Invalid email address');
    }
    if (strlen($password) < 8) {
        throw new InvalidArgumentException('Password must be at least 8 characters');
    }

    $stmt = $db->prepare('SELECT id FROM users WHERE email = ?');
    $stmt->execute([$email]);
    if ($stmt->fetch()) {
        throw new RuntimeException('Email is already registered');
    }

    $hash = password_hash($password, PASSWORD_BCRYPT);
    $verifyToken = bin2hex(random_bytes(32));
    $verifyExpires = date('Y-m-d H:i:s', time() + 3600); // 1 hour

    $db->prepare('INSERT INTO users (email, password_hash, verify_token, verify_expires) VALUES (?, ?, ?, ?)')
       ->execute([$email, $hash, $verifyToken, $verifyExpires]);

    $userId = (int)$db->lastInsertId();

    // Send verification email
    if (SMTP_ENABLED) {
        sendVerificationEmail($email, $verifyToken);
    }

    return ['id' => $userId, 'email' => $email];
}

/**
 * Login user — returns user data or throws
 */
function loginUser(string $email, string $password): array {
    $db = getDB();
    $email = strtolower(trim($email));

    $stmt = $db->prepare('SELECT * FROM users WHERE email = ?');
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($password, $user['password_hash'])) {
        throw new RuntimeException('Invalid email or password');
    }

    // Set session
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['user_email'] = $user['email'];
    $_SESSION['email_verified'] = (bool)$user['email_verified'];

    return $user;
}

/**
 * Verify email with token
 */
function verifyEmail(string $token): bool {
    $db = getDB();
    $stmt = $db->prepare('SELECT * FROM users WHERE verify_token = ? AND verify_expires > NOW()');
    $stmt->execute([$token]);
    $user = $stmt->fetch();

    if (!$user) return false;

    $db->prepare('UPDATE users SET email_verified = 1, verify_token = NULL, verify_expires = NULL WHERE id = ?')
       ->execute([$user['id']]);

    // Update session if logged in
    if (isset($_SESSION['user_id']) && $_SESSION['user_id'] == $user['id']) {
        $_SESSION['email_verified'] = true;
    }

    return true;
}

/**
 * Resend verification email
 */
function resendVerification(int $userId): bool {
    $db = getDB();
    $stmt = $db->prepare('SELECT * FROM users WHERE id = ?');
    $stmt->execute([$userId]);
    $user = $stmt->fetch();

    if (!$user || $user['email_verified']) return false;

    $verifyToken = bin2hex(random_bytes(32));
    $verifyExpires = date('Y-m-d H:i:s', time() + 3600);

    $db->prepare('UPDATE users SET verify_token = ?, verify_expires = ? WHERE id = ?')
       ->execute([$verifyToken, $verifyExpires, $userId]);

    if (SMTP_ENABLED) {
        sendVerificationEmail($user['email'], $verifyToken);
    }

    return true;
}

/**
 * Get current logged-in user or null
 */
function getCurrentUser(): ?array {
    if (empty($_SESSION['user_id'])) return null;
    return [
        'id' => $_SESSION['user_id'],
        'email' => $_SESSION['user_email'] ?? '',
        'email_verified' => $_SESSION['email_verified'] ?? false,
    ];
}

/**
 * Require authentication — redirect to login if not logged in
 */
function requireAuth(): array {
    $user = getCurrentUser();
    if (!$user) {
        header('Location: ' . APP_URL . '/login');
        exit;
    }
    return $user;
}

/**
 * Require auth for API — return 401 JSON
 */
function requireAuthApi(): array {
    $user = getCurrentUser();
    if (!$user) {
        jsonResponse(['error' => 'Authentication required'], 401);
    }
    return $user;
}

/**
 * Logout
 */
function logoutUser(): void {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params['path'], $params['domain'], $params['secure'], $params['httponly']);
    }
    session_destroy();
}

/**
 * Send verification email via SMTP (Hostinger)
 */
function sendVerificationEmail(string $toEmail, string $token): bool {
    $verifyUrl = APP_URL . '/verify?token=' . $token;
    $subject = 'Verify your email — ' . APP_NAME;
    $htmlBody = '
    <div style="font-family:Inter,sans-serif;max-width:600px;margin:0 auto;padding:40px 20px">
        <div style="background:linear-gradient(135deg,#1a1625,#2d1b4e);border-radius:16px;padding:40px;color:#fff">
            <h1 style="margin:0 0 8px;font-size:24px;color:#a78bfa">🔗 ' . APP_NAME . '</h1>
            <p style="color:#94a3b8;margin:0 0 32px">Email Verification</p>
            <p style="color:#e2e8f0;line-height:1.6">Click the button below to verify your email address:</p>
            <div style="text-align:center;margin:32px 0">
                <a href="' . $verifyUrl . '" style="display:inline-block;background:#7c3aed;color:#fff;padding:14px 32px;border-radius:10px;text-decoration:none;font-weight:600;font-size:16px">Verify Email</a>
            </div>
            <p style="color:#64748b;font-size:13px">This link expires in 1 hour. If you didn\'t create an account, ignore this email.</p>
        </div>
    </div>';

    return sendSmtpEmail($toEmail, $subject, $htmlBody);
}

/**
 * Raw SMTP email sender (no external library needed)
 * Uses PHP's built-in fsockopen for SMTP with SSL
 */
function sendSmtpEmail(string $to, string $subject, string $htmlBody): bool {
    try {
        $host = SMTP_SECURE === 'ssl' ? 'ssl://' . SMTP_HOST : SMTP_HOST;
        $socket = @fsockopen($host, SMTP_PORT, $errno, $errstr, 10);
        if (!$socket) return false;

        $response = fgets($socket, 512);

        // EHLO
        fwrite($socket, "EHLO " . gethostname() . "\r\n");
        $response = '';
        while ($line = fgets($socket, 512)) {
            $response .= $line;
            if (substr($line, 3, 1) === ' ') break;
        }

        // AUTH LOGIN
        fwrite($socket, "AUTH LOGIN\r\n");
        fgets($socket, 512);

        fwrite($socket, base64_encode(SMTP_USER) . "\r\n");
        fgets($socket, 512);

        fwrite($socket, base64_encode(SMTP_PASS) . "\r\n");
        $authResponse = fgets($socket, 512);
        if (substr($authResponse, 0, 3) !== '235') {
            fclose($socket);
            return false;
        }

        // MAIL FROM
        fwrite($socket, "MAIL FROM:<" . SMTP_FROM_EMAIL . ">\r\n");
        fgets($socket, 512);

        // RCPT TO
        fwrite($socket, "RCPT TO:<" . $to . ">\r\n");
        fgets($socket, 512);

        // DATA
        fwrite($socket, "DATA\r\n");
        fgets($socket, 512);

        // Headers + Body
        $boundary = md5(uniqid(time()));
        $headers = "From: " . SMTP_FROM_NAME . " <" . SMTP_FROM_EMAIL . ">\r\n";
        $headers .= "To: " . $to . "\r\n";
        $headers .= "Subject: " . $subject . "\r\n";
        $headers .= "MIME-Version: 1.0\r\n";
        $headers .= "Content-Type: text/html; charset=UTF-8\r\n";
        $headers .= "Date: " . date('r') . "\r\n";

        fwrite($socket, $headers . "\r\n" . $htmlBody . "\r\n.\r\n");
        fgets($socket, 512);

        fwrite($socket, "QUIT\r\n");
        fclose($socket);
        return true;

    } catch (Exception $e) {
        return false;
    }
}
