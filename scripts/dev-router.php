<?php

declare(strict_types=1);

/**
 * Router untuk PHP built-in server pada lingkungan lokal.
 *
 * Berkas statis di public/ dilayani langsung dengan header keamanan dasar,
 * sedangkan seluruh permintaan dinamis diteruskan ke public/index.php agar
 * melewati middleware Laravel.
 */

$publicPath = realpath(__DIR__.'/../public');

if ($publicPath === false) {
    http_response_code(500);
    echo 'Public directory not found.';
    return true;
}

$uri = urldecode(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?? '/');
$uri = str_replace("\0", '', $uri);

if ($uri !== '/' && ! str_contains($uri, '..')) {
    $candidate = $publicPath.$uri;
    $real = realpath($candidate);

    if (
        $real !== false
        && is_file($real)
        && str_starts_with($real, $publicPath.DIRECTORY_SEPARATOR)
        && ! str_starts_with(basename($real), '.')
        && strtolower(pathinfo($real, PATHINFO_EXTENSION)) !== 'php'
    ) {
        $mimeTypes = [
            'css' => 'text/css; charset=UTF-8',
            'js' => 'application/javascript; charset=UTF-8',
            'json' => 'application/json',
            'txt' => 'text/plain; charset=UTF-8',
            'xml' => 'application/xml; charset=UTF-8',
            'html' => 'text/html; charset=UTF-8',
            'svg' => 'image/svg+xml',
            'png' => 'image/png',
            'jpg' => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'gif' => 'image/gif',
            'webp' => 'image/webp',
            'ico' => 'image/x-icon',
            'woff' => 'font/woff',
            'woff2' => 'font/woff2',
            'ttf' => 'font/ttf',
            'eot' => 'application/vnd.ms-fontobject',
            'map' => 'application/json',
        ];

        $extension = strtolower(pathinfo($real, PATHINFO_EXTENSION));
        $mime = $mimeTypes[$extension] ?? (mime_content_type($real) ?: 'application/octet-stream');

        header('Content-Type: '.$mime);
        header('Content-Length: '.(string) filesize($real));
        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: SAMEORIGIN');
        header('Referrer-Policy: strict-origin-when-cross-origin');
        header('Cache-Control: public, max-age=3600');

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'HEAD') {
            readfile($real);
        }

        return true;
    }
}

require_once $publicPath.'/index.php';
