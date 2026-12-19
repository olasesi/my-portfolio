<?php
// ===  ===  ===  ===  ===  ===  ===  ===  ===  ===  ===  ===  ===  ===  ===  ===  ===  ===  ===  ===
//  Blog Configuration
//  Edit these values to match your environment.
// ===  ===  ===  ===  ===  ===  ===  ===  ===  ===  ===  ===  ===  ===  ===  ===  ===  ===  ===  ===

// ── Database ──────────────────────────────────────────────
define( 'DB_HOST', 'localhost' );
define( 'DB_NAME', 'efgvferg_ahmed_olusesi' );
define( 'DB_USER', 'efgvferg_ahmed_olusesi_db' );
define( 'DB_PASS', 's5xCt*h!gbsY![V*' );
define( 'DB_CHARSET', 'utf8mb4' );

// ── Site URLs ─────────────────────────────────────────────
// Auto-detects which domain is serving the request:
//   - blog.ahmed-olusesi.com  → blog subdomain URLs
//   - ahmed-olusesi.com       → main site URLs
//   - localhost:*             → local dev (php -S / XAMPP)
$__host    = strtolower( (string) ( $_SERVER[ 'HTTP_HOST' ] ?? '' ) );
$__isLocal = ( strpos( $__host, 'localhost' ) === 0 || strpos( $__host, '127.0.0.1' ) === 0 );
$__isBlog  = ( strpos( $__host, 'blog.' ) === 0 );

if ( $__isLocal ) {
    define( 'SITE_URL', 'http://localhost:8000' );
} elseif ( $__isBlog ) {
    define( 'SITE_URL', 'https://blog.ahmed-olusesi.com' );
} else {
    define( 'SITE_URL', 'https://ahmed-olusesi.com' );
}
define( 'ADMIN_URL',     SITE_URL . '/admin' );
define( 'MAIN_SITE_URL', $__isLocal ? SITE_URL : 'https://ahmed-olusesi.com' );
define( 'BLOG_URL',      $__isBlog ? SITE_URL : ( $__isLocal ? SITE_URL . '/blog' : 'https://blog.ahmed-olusesi.com' ) );

// Uploads physically live in public/uploads and are served from the main domain
// so both sites (and every post) share one image location.
define( 'UPLOAD_URL', MAIN_SITE_URL . '/uploads' );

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
define( 'TINYMCE_API_KEY', '6z7qm82fwc83gmvflic3a05avjor8k6ve06k1ynqjs2r6aoy' );

// ── SMTP ( PHPMailer ) ───────────────────────────────────
define( 'SMTP_HOST',     'mail.ahmed-olusesi.com' );
define( 'SMTP_PORT',     587 );
define( 'SMTP_USERNAME', 'hello@ahmed-olusesi.com' );
define( 'SMTP_PASSWORD', 'gN.s3Ub}P7gf!&7e' );
define( 'SMTP_FROM',     'hello@ahmed-olusesi.com' );
define( 'SMTP_FROM_NAME', 'Ahmed Olusesi — Portfolio' );
define( 'SMTP_ENCRYPTION', 'tls' );

// ── Cron / Worker Secret ───────────────────────────────────
// Protects the newsletter batch worker when called via cron.
// Set this to a long random string on production.
define( 'CRON_SECRET', 'CHANGE_ME_TO_A_LONG_RANDOM_STRING' );
