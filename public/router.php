<?php
// Dev-only router for `php -S`.
// Emulates the clean-URL rules in the root .htaccess so local navigation
// works without Apache. Run with:
//   php -S 127.0.0.1:8000 -t public public/router.php
$path = parse_url( $_SERVER[ 'REQUEST_URI' ], PHP_URL_PATH );

if ( $path !== '/' && !is_file( __DIR__ . $path ) && !is_dir( __DIR__ . $path ) ) {
    if ( is_file( __DIR__ . $path . '.php' ) ) {
        require __DIR__ . $path . '.php';
        return true;
    }
}

return false;
