<?php
declare(strict_types=1);

namespace Kho;

use LogicException;
use PDOException;

final class MaChungTu
{
    public const BANG_LUU_MA = [
        'DonHang' => 'DH',
        'KeHoachSanXuat' => 'KHSX',
        'DonMuaNguyenLieu' => 'DMNL',
        'PhieuXuatKhoNguyenLieu' => 'YCX',
        'PhieuNhapKhoThanhPham' => 'YCN',
        'DotGiaoNguyenLieu' => 'GN',
        'PhieuNhapKho' => 'PN',
        'PhieuXuatKho' => 'PX',
        'YeuCauTraHang' => 'YCT',
        'BienBanKiemKe' => 'KK',
        'PhieuChuyenViTri' => 'CVT',
    ];

    private const BANG_DUNG_SO_HO_SO = [
        'BienBanQCNguyenLieu' => 'QCNL',
        'BienBanQCThanhPham' => 'QCTP',
        'KetQuaKiemTraHangTra' => 'QCTRA',
        'DotGiaoHang' => 'GH',
        'TiepNhanTra' => 'TNTH',
        'TiepNhanChuaDinhDanh' => 'HCDD',
        'XuLyHangLoiTraVe' => 'XLHL',
        'DotTaiXuLy' => 'TXL',
        'LanDemKiemKe' => 'LDKK',
        'DeNghiDieuChinhTon' => 'DCT',
        'StockPosting' => 'BT',
    ];

    public static function dinhDang(string $prefix, int|string $number): string
    {
        return $prefix . str_pad((string) $number, 2, '0', STR_PAD_LEFT);
    }

    public static function theoId(string $table, int|string $id): string
    {
        return self::dinhDang(self::BANG_DUNG_SO_HO_SO[$table], $id);
    }

    public static function cap(PhienTruyVan $db, string $table): string
    {
        if (!$db->pdo->inTransaction()) {
            throw new LogicException('Cần giao dịch để cấp mã chứng từ.');
        }
        $prefix = self::BANG_LUU_MA[$table];
        try {
            $changed = $db->execute('UPDATE BoDemMaChungTu SET so_cuoi=so_cuoi+1 WHERE tien_to=?', [$prefix])->lay(0);
        } catch (PDOException $error) {
            if ((string) $error->getCode() === '42S02') {
                throw new LoiHttp(503, 'DOCUMENT_NUMBERING_REQUIRED', 'Cơ sở dữ liệu chưa được cập nhật bộ đếm mã chứng từ.');
            }
            throw $error;
        }
        if ($changed->affectedRows !== 1) {
            throw new LoiHttp(503, 'DOCUMENT_NUMBERING_REQUIRED', 'Bộ đếm mã chứng từ chưa được khởi tạo.');
        }
        $number = $db->execute('SELECT so_cuoi FROM BoDemMaChungTu WHERE tien_to=?', [$prefix])->lay(0)->lay(0)->so_cuoi;
        return self::dinhDang($prefix, $number);
    }

    public static function soTuMa(string $prefix, string $code): ?string
    {
        $pattern = $prefix === 'KHSX' ? '(?:KH|KHSX)' : preg_quote($prefix, '/');
        if (!preg_match('/\\A' . $pattern . '([0-9]{2,19})\\z/', $code, $groups)) {
            return null;
        }
        $digits = ltrim($groups[1], '0');
        return $digits !== '' && str_pad($digits, 2, '0', STR_PAD_LEFT) === $groups[1] ? $digits : null;
    }
}
