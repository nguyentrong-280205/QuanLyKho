<?php
declare(strict_types=1);

/* Chạy một câu SELECT chỉ đọc trên quan_ly_kho_test qua KetNoi::pdo() (bộ chặn test). In kết quả dạng bảng. */
require dirname(__DIR__, 2) . '/core/bootstrap.php';

use Kho\CauHinh;
use Kho\KetNoi;

if (CauHinh::lay('APP_ENV') !== 'test') {
    fwrite(STDERR, "Chỉ chạy trong môi trường test.\n");
    exit(2);
}
$sql = (string) ($argv[1] ?? '');
if (is_file($sql)) {
    $sql = (string) file_get_contents($sql);
}
if (!preg_match('/^\s*(SELECT|WITH)\b/i', $sql) || preg_match('/\b(INSERT|UPDATE|DELETE|MERGE|DROP|ALTER|CREATE|EXEC|GRANT|TRUNCATE)\b/i', $sql)) {
    fwrite(STDERR, "Chỉ cho phép SELECT.\n");
    exit(2);
}
foreach (KetNoi::pdo()->query($sql)->fetchAll() as $row) {
    unset($row['password_hash']);
    echo implode(' | ', array_map(static fn ($v) => $v === null ? 'NULL' : (string) $v, $row)), "\n";
}
