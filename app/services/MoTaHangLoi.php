<?php
declare(strict_types=1);

namespace Kho;

/**
 * Mô tả lỗi của hàng nằm ở kho hàng lỗi (kho CONTROLLED) hoặc nhóm chất lượng khác DAT,
 * lấy từ lý do QC loại hàng gần nhất của lô, để phân biệt "hàng X lỗi, hàng Y lỗi".
 */
final class MoTaHangLoi
{
    /** @var array<string,string|null> */
    private static array $boNho = [];

    /** Trả về mô tả lỗi, hoặc null nếu dòng tồn không thuộc diện hàng lỗi / chưa có lý do. */
    public static function cho(mixed $c, string $lotKind, string $lotId, string $warehouseId, string $qualityBucket): ?string
    {
        if ($lotId === '' || $warehouseId === '') {
            return null;
        }
        $kho = self::mot($c, 'SELECT type FROM Kho WHERE id=?', [$warehouseId]);
        $loai = $kho === null ? '' : (string) TuongThich::lay($kho, 'type');
        if ($qualityBucket === 'DAT' && $loai !== 'CONTROLLED') {
            return null;
        }
        $khoa = $lotKind . ':' . $lotId . ':' . $qualityBucket;
        if (!array_key_exists($khoa, self::$boNho)) {
            self::$boNho[$khoa] = self::tim($c, $lotKind, $lotId, $qualityBucket);
        }
        return self::$boNho[$khoa] === null ? null : 'Hàng lỗi: ' . self::$boNho[$khoa];
    }

    /** Thứ tự ưu tiên: mô tả đặt sẵn trên lô → lý do QC loại gần nhất → ghi chú tình trạng khi kiểm kê. */
    private static function tim(mixed $c, string $lotKind, string $lotId, string $qualityBucket): ?string
    {
        $cot = $lotKind === 'MATERIAL' ? 'material_lot_id' : 'product_lot_id';
        $bangQc = $lotKind === 'MATERIAL' ? 'ChiTietQCNguyenLieu' : 'ChiTietQCThanhPham';
        $truyVan = [];
        if ($lotKind !== 'MATERIAL') {
            // Bản dữ liệu cũ có thể chưa có cột ghi chú trên lô.
            $lo = self::mot($c, 'SELECT * FROM LoThanhPham WHERE id=?', [$lotId]);
            $ghiChu = TuongThich::lay($lo, 'defect_note');
            if (is_string($ghiChu) && trim($ghiChu) !== '') {
                return trim($ghiChu);
            }
        }
        $truyVan[] = ["SELECT rejection_reason AS v FROM $bangQc WHERE id=(SELECT MAX(id) FROM $bangQc WHERE $cot=? AND rejection_reason IS NOT NULL AND rejection_reason<>'')", [$lotId]];
        $truyVan[] = ["SELECT condition_note AS v FROM ChiTietLanDem WHERE id=(SELECT MAX(id) FROM ChiTietLanDem WHERE $cot=? AND quality_bucket=? AND condition_note IS NOT NULL AND condition_note<>'' AND condition_note<>'NGUYEN_VEN')", [$lotId, $qualityBucket]];
        foreach ($truyVan as [$sql, $thamSo]) {
            $dong = self::mot($c, $sql, $thamSo);
            $v = $dong === null ? null : TuongThich::lay($dong, 'v');
            if (is_string($v) && trim($v) !== '') {
                return trim($v);
            }
        }
        return null;
    }

    private static function mot(mixed $c, string $sql, array $params): mixed
    {
        $kq = TuongThich::lay(TuongThich::goi($c, 'execute', [$sql, TuongThich::mang($params)]), 0);
        $dong = TuongThich::lay($kq, 0);
        return is_object($dong) || is_array($dong) ? $dong : null;
    }
}
