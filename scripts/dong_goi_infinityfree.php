<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    exit(1);
}

$root = dirname(__DIR__);
$dir = $root . '/.artifacts/infinityfree';
if (!is_dir($dir) && !mkdir($dir, 0700, true) && !is_dir($dir)) {
    throw new RuntimeException('Không tạo được thư mục gói.');
}
$output = $dir . '/wms-source-' . gmdate('Ymd-His') . '.zip';
$zip = new ZipArchive();
if ($zip->open($output, ZipArchive::CREATE | ZipArchive::EXCL) !== true) {
    throw new RuntimeException('Không tạo được gói mới.');
}

$add = static function (string $path, string $target) use ($zip): void {
    if (!is_file($path) || is_link($path) || filesize($path) >= 1000000 || !$zip->addFile($path, $target)) {
        throw new RuntimeException('Tệp vượt giới hạn hoặc không thể thêm: ' . $target);
    }
};
$copy = static function (string $relative, string $target) use ($root, $add): void {
    $directory = $root . '/' . $relative . '/';
    $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($directory, FilesystemIterator::SKIP_DOTS));
    foreach ($files as $file) {
        if ($file->isFile() && !str_starts_with($file->getFilename(), '.')) {
            $path = $file->getPathname();
            $add($path, $target . '/' . str_replace('\\', '/', substr($path, strlen($directory))));
        }
    }
};

try {
    $zip->addFromString('htdocs/.htaccess', <<<'HTACCESS'
DirectoryIndex index.php
RewriteEngine On
RewriteRule (^|/)\. - [F,L]
RewriteRule ^_wms(?:/|$) - [F,L,NC]
RewriteCond %{REQUEST_FILENAME} -f
RewriteRule ^assets/ - [L]
RewriteRule ^index\.php$ - [L]
RewriteRule ^ index.php [L,QSA]
HTACCESS);
    $zip->addFromString('htdocs/index.php', "<?php\nrequire __DIR__ . '/_wms/public/index.php';\n");
    $zip->addFromString('htdocs/_wms/.htaccess', "Require all denied\n");
    foreach (['app', 'core', 'routes', 'public/assets'] as $relative) {
        $copy($relative, 'htdocs/_wms/' . $relative);
    }
    $copy('public/assets', 'htdocs/assets');
    foreach (['public/index.php', 'docs/api_contract.yaml', 'docs/runtime_api.json'] as $relative) {
        $add($root . '/' . $relative, 'htdocs/_wms/' . $relative);
    }
    if (!$zip->close()) {
        throw new RuntimeException('Không ghi được gói zip.');
    }
    echo $output . PHP_EOL;
} catch (Throwable $error) {
    $zip->close();
    if (is_file($output)) {
        unlink($output);
    }
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(1);
}
