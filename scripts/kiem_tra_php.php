<?php
declare(strict_types=1);

use Kho\BaoMatPhien;
use Kho\CauHinh;
use Kho\KetNoi;

require dirname(__DIR__) . '/core/bootstrap.php';

if (PHP_SAPI !== 'cli') {
    exit(1);
}
if (PHP_VERSION_ID < 80200 || PHP_INT_SIZE < 8) {
    fwrite(STDERR, "Can PHP 8.2+ x64 doc lap. Kiem tra php -v va PATH.\n");
    exit(1);
}
foreach ([KetNoi::extension(), 'bcmath', 'mbstring', 'fileinfo'] as $extension) {
    if (!extension_loaded($extension)) {
        fwrite(STDERR, "Thieu extension PHP $extension. Kiem tra php --ini.\n");
        exit(1);
    }
}
if (!in_array('argon2id', password_algos(), true)) {
    fwrite(STDERR, "Ban PHP can ho tro Argon2id.\n");
    exit(1);
}
try {
    $url = parse_url(CauHinh::lay('APP_URL', 'http://localhost:8000'));
    $host = $url['host'] ?? '';
    $port = $url['port'] ?? 80;
    if (($url['scheme'] ?? '') !== 'http' || !in_array($host, ['localhost', '127.0.0.1', '[::1]'], true)) {
        throw new RuntimeException('APP_URL must point to local HTTP for this launcher.');
    }
    CauHinh::duongDanGoc();
    BaoMatPhien::csrf('kiểm tra cấu hình');
} catch (Throwable) {
    fwrite(STDERR, "Kiem tra APP_URL local va CSRF_SECRET trong .env (tu 32 byte).\n");
    exit(1);
}
try {
    KetNoi::pdo()->query('SELECT COUNT(*) FROM TaiKhoan')->fetchColumn();
} catch (Throwable) {
    fwrite(STDERR, "Database hoac schema chua san sang. Kiem tra dich vu va DB_* trong .env.\n");
    exit(1);
}
echo $host, ':', $port, PHP_EOL;
