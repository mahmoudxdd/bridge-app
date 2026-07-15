<?php

// Let PHP's built-in server serve real static assets directly. All other
// requests must go through Symfony so API routes such as /api/auth/login work.
if (PHP_SAPI === 'cli-server') {
    $path = __DIR__.parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
    if (is_file($path)) {
        return false;
    }
}

require __DIR__.'/index.php';
