<?php
declare(strict_types=1);

namespace Kho;

use PDO;
use RuntimeException;
use stdClass;

final class BangChung
{
    public const KICH_THUOC_TOI_DA = 500 * 1024;
    private const KIEU_TEP = [
        'image/png' => "\x89PNG\r\n\x1A\n",
        'image/jpeg' => "\xFF\xD8\xFF",
        'application/pdf' => '%PDF-',
    ];

    public static function taiLen(PDO $pdo, stdClass $nguoiDung, stdClass $duLieu, string $maYeuCau): array
    {
        $kho = $duLieu->warehouseId;
        self::kiemTraKho($nguoiDung, $kho);
        $kiemKe = $duLieu->stocktakeId ?? null;
        $xuatKho = $duLieu->issueId ?? null;
        if (($kiemKe === null) === ($xuatKho === null)) {
            throw new LoiHttp(422, 'EVIDENCE_TARGET_REQUIRED', 'Chọn đúng một biên bản kiểm kê hoặc phiếu xuất.');
        }

        $truyVan = $pdo->prepare($kiemKe !== null
            ? 'SELECT id FROM BienBanKiemKe WHERE id = ? AND warehouse_id = ?'
            : 'SELECT id FROM PhieuXuatKho WHERE id = ? AND warehouse_id = ?');
        $truyVan->execute([$kiemKe ?? $xuatKho, $kho]);
        $maChungTu = $truyVan->fetchColumn();
        if ($maChungTu === false) {
            throw new LoiHttp(404, 'NOT_FOUND', 'Không tìm thấy dữ liệu trong phạm vi truy cập.');
        }
        if ($kiemKe !== null && !in_array('variances.verify', $nguoiDung->permissions, true)) {
            $truyVan = $pdo->prepare('SELECT 1 FROM ThanhVienKiemKe WHERE stocktake_id = ? AND account_id = ?');
            $truyVan->execute([$maChungTu, $nguoiDung->accountId]);
            if ($truyVan->fetchColumn() === false) {
                throw new LoiHttp(403, 'EVIDENCE_SCOPE', 'Chỉ thành viên hoặc người xác minh thêm bằng chứng kiểm kê.');
            }
        }

        $noiDung = self::giaiMaNoiDung($duLieu->mediaType, $duLieu->contentBase64);
        $khoa = YeuCau::maNgauNhien();
        $checksum = hash('sha256', $noiDung);
        self::luuTep($khoa, $noiDung);

        $kichThuoc = (string) strlen($noiDung);
        $id = PhienTruyVan::them(
            $pdo,
            'INSERT INTO BangChung (stocktake_id, issue_id, warehouse_id, storage_key, checksum, media_type, byte_size, original_name, uploader_id) '
            . 'OUTPUT INSERTED.id AS id VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [$kiemKe, $xuatKho, $kho, $khoa, $checksum, $duLieu->mediaType, $kichThuoc, $duLieu->fileName, $nguoiDung->accountId],
        );

        $truyVan = PhienTruyVan::chuanBi(
            $pdo,
            'INSERT INTO AuditLog (actor_id, actor_kind, action, target_type, target_id, [before], [after], correlation_id) '
            . "VALUES (?, 'ACCOUNT', 'evidence.create', 'BangChung', ?, NULL, ?, ?)"
        );
        $truyVan->execute([$nguoiDung->accountId, $id, json_encode([
            'checksum' => $checksum,
            'mediaType' => $duLieu->mediaType,
            'byteSize' => $kichThuoc,
            'targetId' => (string) $maChungTu,
        ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES), $maYeuCau]);

        return [
            'id' => $id,
            'fileName' => $duLieu->fileName,
            'checksum' => $checksum,
            'mediaType' => $duLieu->mediaType,
            'byteSize' => $kichThuoc,
        ];
    }

    public static function taiXuong(PDO $pdo, stdClass $nguoiDung, string $id): array
    {
        $truyVan = $pdo->prepare('SELECT warehouse_id, storage_key, checksum, media_type, original_name FROM BangChung WHERE id = ?');
        $truyVan->execute([$id]);
        $bangChung = $truyVan->fetch(PDO::FETCH_ASSOC);
        if ($bangChung === false) {
            throw new LoiHttp(404, 'NOT_FOUND', 'Không tìm thấy dữ liệu trong phạm vi truy cập.');
        }
        self::kiemTraKho($nguoiDung, (string) $bangChung['warehouse_id']);
        if (!preg_match('/\A[a-f0-9-]{36}\z/', $bangChung['storage_key']) || !isset(self::KIEU_TEP[$bangChung['media_type']])) {
            throw new LoiHttp(409, 'EVIDENCE_STORAGE_INVALID', 'Khóa lưu trữ không hợp lệ.');
        }
        $duongDan = self::thuMuc(false) . DIRECTORY_SEPARATOR . $bangChung['storage_key'];
        if (!is_file($duongDan) || is_link($duongDan)) {
            throw new RuntimeException('Không tìm thấy tệp bằng chứng.');
        }
        $noiDung = file_get_contents($duongDan, length: self::KICH_THUOC_TOI_DA + 1);
        if ($noiDung === false) {
            throw new RuntimeException('Không đọc được tệp bằng chứng.');
        }
        if (strlen($noiDung) > self::KICH_THUOC_TOI_DA || !hash_equals($bangChung['checksum'], hash('sha256', $noiDung))) {
            throw new LoiHttp(409, 'EVIDENCE_CHECKSUM', 'Bằng chứng không khớp checksum.');
        }
        return ['noiDung' => $noiDung, 'kieuTep' => $bangChung['media_type'], 'tenTep' => $bangChung['original_name']];
    }

    public static function giaiMaNoiDung(string $kieuTep, string $chuoiMaHoa): string
    {
        if (!isset(self::KIEU_TEP[$kieuTep]) || $chuoiMaHoa === '' || strlen($chuoiMaHoa) % 4 !== 0
            || preg_match('~\A[A-Za-z0-9+/]*={0,2}\z~', $chuoiMaHoa) !== 1) {
            throw new LoiHttp(422, 'EVIDENCE_FORMAT', 'Chỉ nhận PNG/JPEG/PDF mã hóa base64 hợp lệ.');
        }
        $noiDung = base64_decode($chuoiMaHoa, true);
        if ($noiDung === false || $noiDung === '' || strlen($noiDung) > self::KICH_THUOC_TOI_DA
            || !str_starts_with($noiDung, self::KIEU_TEP[$kieuTep]) || ($kieuTep === 'image/jpeg' && strlen($noiDung) <= 3)) {
            throw new LoiHttp(422, 'EVIDENCE_SIZE_OR_SIGNATURE', 'Tệp phải đúng định dạng và không quá ' . (self::KICH_THUOC_TOI_DA / 1024) . ' KiB.');
        }
        return $noiDung;
    }

    private static function kiemTraKho(stdClass $nguoiDung, string $kho): void
    {
        if (!in_array($kho, $nguoiDung->warehouseIds, true)) {
            throw new LoiHttp(403, 'SCOPE_FORBIDDEN', 'Không được cấp phạm vi kho này.');
        }
    }

    private static function luuTep(string $khoa, string $noiDung): void
    {
        $duongDan = self::thuMuc(true) . DIRECTORY_SEPARATOR . $khoa;
        $phanQuyenCu = umask(0077);
        try {
            $tep = fopen($duongDan, 'xb');
        } finally {
            umask($phanQuyenCu);
        }
        if ($tep === false) {
            throw new RuntimeException('Không tạo được tệp bằng chứng.');
        }
        try {
            if (fwrite($tep, $noiDung) !== strlen($noiDung) || !fflush($tep)) {
                throw new RuntimeException('Không ghi đủ tệp bằng chứng.');
            }
        } finally {
            fclose($tep);
        }
        // Bản ghi và audit cùng transaction. Tệp mồ côi khi rollback không có đường tải xuống.
    }

    private static function thuMuc(bool $tao): string
    {
        $thuMuc = CauHinh::lay('EVIDENCE_STORAGE', KHO_ROOT . '/storage/uploads/evidence');
        if (!$thuMuc) {
            throw new RuntimeException('Cấu hình thư mục bằng chứng không hợp lệ.');
        }
        if (!preg_match('~\A(?:[A-Za-z]:[/\\\\]|[/\\\\])~', $thuMuc)) {
            $thuMuc = KHO_ROOT . '/' . $thuMuc;
        }
        if ($tao && !is_dir($thuMuc) && !mkdir($thuMuc, 0700, true) && !is_dir($thuMuc)) {
            throw new RuntimeException('Không tạo được thư mục bằng chứng.');
        }
        $thuMucDaPhanGiai = realpath($thuMuc);
        $thuMucCongKhai = realpath(KHO_ROOT . '/public');
        if ($thuMucDaPhanGiai === false || $thuMucCongKhai === false || !is_dir($thuMucDaPhanGiai)) {
            throw new RuntimeException('Thư mục bằng chứng không hợp lệ.');
        }
        $duongDanTep = $thuMucDaPhanGiai . DIRECTORY_SEPARATOR;
        $duongDanCongKhai = $thuMucCongKhai . DIRECTORY_SEPARATOR;
        $benTrongPublic = DIRECTORY_SEPARATOR === '\\'
            ? strncasecmp($duongDanTep, $duongDanCongKhai, strlen($duongDanCongKhai)) === 0
            : str_starts_with($duongDanTep, $duongDanCongKhai);
        if ($benTrongPublic) {
            throw new RuntimeException('Thư mục bằng chứng phải nằm bên ngoài public.');
        }
        return $thuMucDaPhanGiai;
    }
}
