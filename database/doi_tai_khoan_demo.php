<?php
declare(strict_types=1);

/**
 * Đổi tên đăng nhập demo cũ (demo.<vai trò>) sang tên thống nhất và đặt mật khẩu chung cho mọi tài khoản.
 * Dùng: php database/doi_tai_khoan_demo.php --database=<tên DB> [--apply]   (không có --apply chỉ in kế hoạch)
 */
if (PHP_SAPI !== 'cli') {
    exit;
}

require dirname(__DIR__) . '/core/bootstrap.php';

use Kho\CauHinh;
use Kho\KetNoi;
use Kho\MatKhau;

const MAT_KHAU_DEMO = 'kho123456789';
const TEN_MOI = [
    'demo.customer' => 'khach01', 'demo.planner' => 'kehoach01', 'demo.purchasing' => 'muahang01',
    'demo.board' => 'giamdoc01', 'demo.warehouse' => 'quanlykho01', 'demo.staff' => 'nhanvienkho01',
    'demo.qc' => 'qc01', 'demo.workshop' => 'xuong01', 'demo.council' => 'kiemke01', 'demo.council2' => 'kiemke02',
];

$options = getopt('', ['database:', 'apply']);
$database = $options['database'] ?? '';
if ($database === '' || $database !== CauHinh::lay('DB_DATABASE') || KetNoi::loai() !== 'mysql') {
    fwrite(STDERR, "Cần chỉ định đúng database MySQL/MariaDB của ứng dụng bằng --database.\n");
    exit(2);
}
$apply = isset($options['apply']);

try {
    $pdo = KetNoi::pdo();
    $pdo->beginTransaction();
    $hash = MatKhau::tao(MAT_KHAU_DEMO);
    $doi = 0;
    foreach (TEN_MOI as $cu => $moi) {
        $found = $pdo->prepare('SELECT id FROM TaiKhoan WHERE login=? FOR UPDATE');
        $found->execute([$cu]);
        $id = $found->fetchColumn();
        if ($id === false) {
            echo "Bỏ qua $cu (không có).\n";
            continue;
        }
        $trung = $pdo->prepare('SELECT COUNT(*) FROM TaiKhoan WHERE login=?');
        $trung->execute([$moi]);
        if ((int) $trung->fetchColumn() > 0) {
            throw new RuntimeException("Tên $moi đã tồn tại, dừng.");
        }
        echo "$cu -> $moi\n";
        $pdo->prepare('UPDATE TaiKhoan SET login=? WHERE id=?')->execute([$moi, $id]);
        $doi++;
    }
    // Mọi tài khoản (kể cả đã đổi tên từ trước) dùng mật khẩu chung; xóa trạng thái khóa/đếm lỗi.
    $mk = $pdo->prepare("UPDATE TaiKhoan SET password_hash=? WHERE code LIKE 'PHP\_DEMO\_%'");
    $mk->execute([$hash]);
    echo "Đã đổi $doi tên, đặt mật khẩu cho {$mk->rowCount()} tài khoản.\n";
    if ($apply) {
        $pdo->commit();
        echo "ĐÃ ÁP DỤNG.\n";
    } else {
        $pdo->rollBack();
        echo "Chạy thử, chưa ghi. Thêm --apply để áp dụng.\n";
    }
} catch (Throwable $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    fwrite(STDERR, 'Lỗi: ' . $e->getMessage() . "\n");
    exit(1);
}
