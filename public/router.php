<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/core/bootstrap.php';

use Kho\CauHinh;

$base = CauHinh::duongDanGoc();
$path = explode('?', $_SERVER['REQUEST_URI'] ?? '/', 2)[0];
$relative = str_starts_with($path, $base . '/') ? substr($path, strlen($base)) : '';
if (in_array($_SERVER['REQUEST_METHOD'] ?? 'GET', ['GET', 'HEAD'], true)
    && preg_match('~^/assets/(?:[A-Za-z0-9_-]+/)*[A-Za-z0-9_-][A-Za-z0-9_.-]*$~D', $relative)) {
    $file = realpath(__DIR__ . $relative);
    $assets = realpath(__DIR__ . '/assets');
    if ($file !== false && $assets !== false && str_starts_with($file, $assets . DIRECTORY_SEPARATOR) && is_file($file)) {
        $mime = match (strtolower(pathinfo($file, PATHINFO_EXTENSION))) {
            'js' => 'text/javascript; charset=utf-8', 'css' => 'text/css; charset=utf-8',
            'svg' => 'image/svg+xml', 'png' => 'image/png', 'jpg', 'jpeg' => 'image/jpeg',
            'webp' => 'image/webp', 'ico' => 'image/x-icon', 'woff', 'woff2' => 'font/' . pathinfo($file, PATHINFO_EXTENSION),
            default => 'application/octet-stream',
        };
        header('Content-Type: ' . $mime);
        header('X-Content-Type-Options: nosniff');
        header('Content-Length: ' . filesize($file));
        if ($_SERVER['REQUEST_METHOD'] !== 'HEAD') {
            readfile($file);
        }
        return true;
    }
}
require __DIR__ . '/index.php';
return true;
