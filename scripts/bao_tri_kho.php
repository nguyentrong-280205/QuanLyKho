<?php
declare(strict_types=1);

use Kho\CacMoDun;
use Kho\CauHinh;
use Kho\DuLieuNghiepVu;
use Kho\KetNoi;
use Kho\PhienTruyVan;
use Kho\YeuCau;

require dirname(__DIR__) . '/core/bootstrap.php';

if (PHP_SAPI !== 'cli' || !in_array($argc, [1, 2], true)
    || ($argc === 2 && $argv[1] !== '--theo-doi') || CauHinh::lay('APP_ENV') === 'test') {
    fwrite(STDERR, "Dùng: php scripts/bao_tri_kho.php [--theo-doi]\n");
    exit(1);
}
$watch = $argc === 2;
$stocktake = CacMoDun::lay('modules/stocktake/lifecycle');
$inventory = CacMoDun::lay('modules/inventory/stock-service');
do {
    try {
        $stmt = PhienTruyVan::chuanBi(KetNoi::pdo(),
            "SELECT DISTINCT warehouse_id FROM (
                SELECT warehouse_id FROM PhieuXuatKho WHERE status='DA_XAC_NHAN' AND expires_at<=SYSUTCDATETIME()
                UNION SELECT b.warehouse_id FROM BienBanKiemKe b JOIN KhoaViTriKiemKe k ON k.stocktake_id=b.id
                WHERE k.expires_at<=SYSUTCDATETIME()
            ) x ORDER BY warehouse_id OFFSET 0 ROWS FETCH NEXT 100 ROWS ONLY"
        );
        $stmt->execute();
        $ids = $stmt->fetchAll(PDO::FETCH_COLUMN);
        foreach ($ids as $id) {
            KetNoi::giaoDich(static function (PDO $pdo) use ($id, $stocktake, $inventory): void {
                $db = new PhienTruyVan($pdo);
                $warehouse = DuLieuNghiepVu::one($db, 'Kho', (object) ['id' => (string) $id], (object) ['lock' => true]);
                if (!$warehouse instanceof stdClass) {
                    return;
                }
                $request = (object) [
                    'principal' => (object) ['accountId' => null, 'system' => true],
                    'body' => (object) ['reason' => 'Hết hạn theo chính sách FS04/FS07'],
                    'correlationId' => YeuCau::maNgauNhien(),
                ];
                ($stocktake->recover)($db, $request, $warehouse->id);
                ($inventory->expire)($db, $request, $warehouse->id);
            }, true);
        }
    } catch (Throwable $e) {
        fwrite(STDERR, "[warehouse] Bảo trì thất bại. Kiểm tra kết nối và cấu trúc dữ liệu.\n");
        if (!$watch) {
            exit(1);
        }
    }
    if ($watch) {
        sleep(30);
    }
} while ($watch);
