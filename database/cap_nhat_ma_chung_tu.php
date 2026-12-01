<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    exit;
}

require dirname(__DIR__) . '/core/bootstrap.php';

use Kho\CauHinh;
use Kho\DuLieuNghiepVu;
use Kho\KetNoi;
use Kho\MaChungTu;
use Kho\PhienTruyVan;
use Kho\YeuCau;

$options = getopt('', ['database:', 'apply', 'doi-ma-cu']);
$database = $options['database'] ?? '';
if ($database === '' || $database !== CauHinh::lay('DB_DATABASE') || KetNoi::loai() !== 'mysql') {
    fwrite(STDERR, "Cần chỉ định đúng database MySQL/MariaDB của ứng dụng bằng --database.\n");
    exit(2);
}
$apply = isset($options['apply']);
$rename = isset($options['doi-ma-cu']);

try {
    $pdo = KetNoi::pdo();
    if ($pdo->query('SELECT DATABASE()')->fetchColumn() !== $database) {
        throw new RuntimeException('Đang kết nối sai database.');
    }
    $ready = $pdo->query("SELECT COUNT(*) FROM information_schema.TABLES
        WHERE TABLE_SCHEMA=DATABASE() AND LOWER(TABLE_NAME)='bodemmachungtu'")->fetchColumn();
    if ($apply && !$ready) {
        throw new RuntimeException('Hãy chạy database/ma_chung_tu.sql trên database đã chọn trước.');
    }
    $summary = KetNoi::giaoDich(static function (PDO $pdo) use ($apply, $rename, $ready): array {
        $db = new PhienTruyVan($pdo);
        $system = (object) ['accountId' => null, 'system' => true];
        $operationId = YeuCau::maNgauNhien();
        $readCounter = $ready ? $pdo->prepare('SELECT so_cuoi FROM BoDemMaChungTu WHERE tien_to=? FOR UPDATE') : null;
        $writeCounter = $ready ? $pdo->prepare('UPDATE BoDemMaChungTu SET so_cuoi=? WHERE tien_to=?') : null;
        $summary = [];
        foreach (MaChungTu::BANG_LUU_MA as $table => $prefix) {
            $last = '0';
            if ($readCounter !== null) {
                $readCounter->execute([$prefix]);
                $value = $readCounter->fetchColumn();
                if ($value === false) {
                    throw new RuntimeException('Thiếu cấu hình dãy mã ' . $prefix);
                }
                $last = (string) $value;
            }
            $rows = $pdo->query("SELECT id,code FROM $table ORDER BY id")->fetchAll();
            $legacy = [];
            foreach ($rows as $row) {
                $number = MaChungTu::soTuMa($prefix, $row['code']);
                if ($number === null) {
                    $legacy[] = $row;
                } elseif (bccomp($number, $last, 0) > 0) {
                    $last = $number;
                }
            }
            $changes = [];
            if ($rename && $legacy !== []) {
                $update = $pdo->prepare("UPDATE $table SET code=? WHERE id=? AND code=?");
                foreach ($legacy as $row) {
                    $last = bcadd($last, '1', 0);
                    $code = MaChungTu::dinhDang($prefix, $last);
                    if ($apply) {
                        $update->execute([$code, $row['id'], $row['code']]);
                        if ($update->rowCount() !== 1) {
                            throw new RuntimeException('Chứng từ đã thay đổi. Vui lòng kiểm tra lại.');
                        }
                        DuLieuNghiepVu::audit($db, $system, 'documents.renumber', $table, $row['id'],
                            (object) ['code' => $row['code']], (object) ['code' => $code], $operationId);
                    }
                    $changes[] = ['id' => $row['id'], 'ma_moi' => $code];
                }
            }
            if (bccomp($last, '9223372036854775806', 0) > 0) {
                throw new RuntimeException('Dãy mã ' . $prefix . ' đã vượt giới hạn.');
            }
            if ($apply) {
                $writeCounter->execute([$last, $prefix]);
            }
            $summary[$prefix] = ['doi_ma' => $changes, 'ma_tiep_theo' => MaChungTu::dinhDang($prefix, bcadd($last, '1', 0))];
        }
        return $summary;
    }, true);

    echo json_encode(['database' => $database, 'da_ap_dung' => $apply, 'day_ma' => $summary],
        JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR), PHP_EOL;
} catch (Throwable $error) {
    fwrite(STDERR, $error->getMessage() . PHP_EOL);
    exit(1);
}
