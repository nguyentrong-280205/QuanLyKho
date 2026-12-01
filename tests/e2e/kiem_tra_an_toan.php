<?php
declare(strict_types=1);

/* Kiểm tra an toàn trước khi chạy (chỉ đọc). Ghi kết quả vào docs/kiem_thu/an_toan.json, không in bí mật. */
require dirname(__DIR__, 2) . '/core/bootstrap.php';

use Kho\CauHinh;
use Kho\KetNoi;

$out = ['thoiDiem' => gmdate('c')];
if (CauHinh::lay('APP_ENV') !== 'test' || CauHinh::lay('DB_DATABASE') !== 'quan_ly_kho_test') {
    fwrite(STDERR, "Không ở môi trường test.\n");
    exit(2);
}
try {
    $pdo = KetNoi::pdo();
    $who = $pdo->query(KetNoi::loai() === 'mysql'
        ? 'SELECT DATABASE() AS db, CURRENT_USER() AS principal'
        : 'SELECT DB_NAME() AS db, ORIGINAL_LOGIN() AS principal')->fetch();
    $out['a_boChanTest'] = ['ketQua' => 'QUA', 'database' => $who['db'], 'login' => explode('@', (string) $who['principal'])[0]];
} catch (Throwable $error) {
    $out['a_boChanTest'] = ['ketQua' => 'KHÔNG QUA', 'loi' => $error->getMessage()];
    @mkdir(KHO_ROOT . '/docs/kiem_thu', 0777, true);
    file_put_contents(KHO_ROOT . '/docs/kiem_thu/an_toan.json', json_encode($out, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    fwrite(STDERR, "Bộ chặn test không qua: " . $error->getMessage() . "\n");
    exit(3);
}
try {
    $sql = KetNoi::loai() === 'mysql'
        ? 'SELECT 1 FROM kho_xampp.TaiKhoan LIMIT 1'
        : 'SELECT TOP 1 1 FROM kho.dbo.TaiKhoan';
    $pdo->query($sql)->fetchColumn();
    $out['b_docKho'] = ['ketQua' => 'CẢNH BÁO: login test đọc được kho.dbo.TaiKhoan'];
} catch (Throwable $error) {
    $out['b_docKho'] = ['ketQua' => 'BỊ TỪ CHỐI (đúng)', 'loi' => preg_replace('/\s+/', ' ', mb_substr($error->getMessage(), 0, 200))];
}
@mkdir(KHO_ROOT . '/docs/kiem_thu', 0777, true);
file_put_contents(KHO_ROOT . '/docs/kiem_thu/an_toan.json', json_encode($out, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
echo json_encode($out, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE), "\n";
