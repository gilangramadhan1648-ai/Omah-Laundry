<?php
declare(strict_types=1);

/**
 * Router script for PHP's built-in development server:
 *   php -S 127.0.0.1:8000 router.php
 */

$uriPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';

// Deny direct access to internal folders/files
if (
    preg_match('#^/(config|database|includes|pages)(/|$)#', $uriPath) ||
    preg_match('#^/(\.env|\.env\.example|\.htaccess|router\.php)$#', $uriPath)
) {
    http_response_code(403);
    echo 'Forbidden';
    exit;
}

// Serve static assets directly
$fullPath = __DIR__ . $uriPath;
if ($uriPath !== '/' && is_file($fullPath)) {
    return false;
}

require __DIR__ . '/index.php';
