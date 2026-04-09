# 🔗 spoo.me PHP — URL Shortener for Shared Hosting

Self-hosted URL shortener with dashboard, analytics, bulk shortening, and password protection.  
Runs on **PHP 8.x + MySQL** — perfect for **Hostinger** and other shared hosting.

## ✨ Features

- 🔗 **URL Shortening** — Single & Bulk (up to 50 URLs at once)
- 📊 **Click Analytics** — Browser, OS, Device, Referrer tracking
- 🔒 **Password Protection** — Secure links with passwords
- ⏱️ **Expiration** — Auto-expire by date or max clicks
- 🤖 **Bot Blocking** — Block automated traffic
- 📱 **Responsive** — Works on desktop & mobile
- 🎨 **Premium Dark UI** — Beautiful glassmorphism design

## 🚀 Quick Install

### 1. Upload Files
Upload the entire `spoo-php/` folder to your hosting's `public_html/` directory.

### 2. Configure
Edit `config.php` with your details:

```php
// Database
define('DB_HOST', 'localhost');
define('DB_NAME', 'your_database_name');
define('DB_USER', 'your_database_user');
define('DB_PASS', 'your_database_password');

// App URL (no trailing slash)
define('APP_URL', 'https://yourdomain.com');

// SMTP (Hostinger)
define('SMTP_HOST', 'smtp.hostinger.com');
define('SMTP_PORT', 465);
define('SMTP_USER', 'noreply@yourdomain.com');
define('SMTP_PASS', 'your_email_password');
```

### 3. Create Database
Go to **Hostinger hPanel → Databases → MySQL** and create a new database.

### 4. Install Tables
Open in browser:
```
https://yourdomain.com/install.php?key=YOUR_KEY
```
The install key is `md5(SECRET_KEY)` from your config.

### 5. Done! 🎉
- Visit `https://yourdomain.com` — Landing page
- Visit `https://yourdomain.com/register` — Create account
- Visit `https://yourdomain.com/dashboard` — Manage links

### 6. Secure
**DELETE `install.php`** after installation!

## 📁 Project Structure

```
spoo-php/
├── .htaccess          # URL rewriting
├── config.php         # Configuration
├── index.php          # Landing page
├── install.php        # Database installer
├── redirect.php       # Short URL handler
├── api/               # REST API endpoints
├── auth/              # Login/Register pages
├── dashboard/         # Dashboard pages
├── includes/          # PHP backend logic
├── assets/            # CSS & JavaScript
├── templates/         # Shared HTML templates
└── sql/               # Database schema
```

## 🔧 Requirements

- PHP 8.0+
- MySQL 5.7+ / MariaDB 10.3+
- Apache with mod_rewrite
- SSL certificate (recommended)

## 📧 Email Setup (Hostinger)

1. Create email account in hPanel → Emails
2. Update `config.php` SMTP settings
3. Verification emails will be sent automatically on registration

## 🛡️ Security Notes

- All passwords are bcrypt-hashed
- CSRF protection on forms
- SQL injection prevention via PDO prepared statements
- Session-based authentication with HTTP-only cookies
- Blocked file access via .htaccess
