<?php
// ===  ===  ===  ===  ===  ===  ===  ===  ===  ===  ===  ===  ===  ===  ===  ===  ===  ===  ===  ===
//  Blog Configuration
//  Edit these values to match your environment.
// ===  ===  ===  ===  ===  ===  ===  ===  ===  ===  ===  ===  ===  ===  ===  ===  ===  ===  ===  ===

// ── Database local────────────────────────────────────────────────
define( 'DB_HOST', '' );
define( 'DB_NAME', '' );
// create this database in phpMyAdmin
define( 'DB_USER', '' );
define( 'DB_PASS', '' );
// XAMPP default ( empty )
define( 'DB_CHARSET', 'utf8mb4' );

// ── Database live────────────────────────────────────────────────
define( 'DB_NAME', '' );
define( 'DB_USER', '' );
define( 'DB_PASS', '' );
// ── Site URLs ────────────────────────────────────────────────
// XAMPP local development:
define( 'SITE_URL',  '' );
define( 'ADMIN_URL', '' );
define( 'UPLOAD_URL', SITE_URL . '/uploads' );

// Live subdomain ( uncomment when deployed ):
define( 'SITE_URL',  '' );
define( 'ADMIN_URL', '' );
define( 'UPLOAD_URL', SITE_URL . '/uploads' );

// ── File Uploads ──────────────────────────────────────────
define( 'UPLOAD_DIR', __DIR__ . '/public/uploads/' );
define( 'MAX_FILE_SIZE', 5 * 1024 * 1024 );
// 5 MB
define( 'ALLOWED_TYPES', [ 'image/jpeg', 'image/png', 'image/webp', 'image/gif' ] );

// ── Site Meta ─────────────────────────────────────────────
define( 'SITE_NAME',  'Ahmed Olusesi — Blog' );
define( 'SITE_DESC',  'Engineering and Software development insights on full-stack development, React, Laravel, Node.js, and mobile.' );
define( 'POSTS_PER_PAGE', 9 );

// ── Session name ( avoids conflicts with other PHP apps ) ──
define( 'SESSION_NAME', 'ahmed_blog_session' );

// ── TinyMCE API Key ───────────────────────────────────────
// Get a free key at https://www.tiny.cloud ( free tier allows local + 1 domain )
define( 'TINYMCE_API_KEY', 'no-api-key' );

// ── SMTP ( PHPMailer ) ───────────────────────────────────
define( 'SMTP_HOST',     '' );
define( 'SMTP_PORT',     587 );
define( 'SMTP_USERNAME', '' );
define( 'SMTP_PASSWORD', '' );
define( 'SMTP_FROM',     '' );
define( 'SMTP_FROM_NAME', 'Ahmed Olusesi — Portfolio' );
define( 'SMTP_ENCRYPTION', 'tls' );

// ── Cron / Worker Secret ───────────────────────────────────
// Protects the newsletter batch worker when called via cron.
// Set this to a long random string on production.
define( 'CRON_SECRET', 'CHANGE_ME_TO_A_LONG_RANDOM_STRING' );
