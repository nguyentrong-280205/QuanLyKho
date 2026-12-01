<?php
declare(strict_types=1);

namespace Kho;

/*
 * Ràng buộc yêu cầu ngày 01/12/2026: quản lý chỉ lập/sửa được phiếu xuất kho thành phẩm (SALE) từ hàng ĐÃ được
 * nhân viên kho xác nhận nhập kho (đã ghi sổ → có tồn DAT). Hàng của phiếu nhập chưa xác nhận chưa có tồn nên bị chặn.
 * Kiểm tra theo từng lô + vị trí: tổng lượng xuất trong phiếu ≤ tồn khả dụng (qty_on_hand − qty_reserved).
 * Bước xác nhận phân bổ/ghi sổ vẫn kiểm tra lại tồn, FEFO và giữ tồn như cũ.
 */
final class TonKhaDungXuatBan
{
    /** @param array<string,string> $daCan lượng đã cộng dồn của các dòng trước trong cùng phiếu (lot|location => qty) */
    public static function kiemTra(mixed $c, string $locationId, string $lotId, string $lotCode, string $qty, array &$daCan): void
    {
        $key = $lotId . '|' . $locationId;
        $daCan[$key] = bcadd($daCan[$key] ?? '0', $qty, 6);
        $row = self::mot($c, "SELECT COALESCE(SUM(qty_on_hand - qty_reserved),0) AS avail FROM TonKho WHERE location_id=? AND product_lot_id=? AND quality_bucket='DAT'",
            [$locationId, $lotId]);
        $avail = (string) (TuongThich::lay($row, 'avail') ?? '0');
        if (bccomp($daCan[$key], $avail, 6) <= 0) {
            return;
        }
        $cho = self::mot($c, "SELECT h.code FROM PhieuNhapKho h JOIN ChiTietPhieuNhap l ON l.receipt_id=h.id AND l.generation=h.allocation_generation"
            . " WHERE h.kind='FINISHED' AND h.status IN ('NHAP','DA_PHAN_BO','DA_XAC_NHAN') AND l.product_lot_id=? AND l.location_id=? ORDER BY h.id DESC LIMIT 1",
            [$lotId, $locationId]);
        $soLuong = SoLuongHienThi::dinhDang(rtrim(rtrim($avail, '0'), '.') ?: '0');
        $message = $cho !== null && TuongThich::lay($cho, 'code')
            ? 'Lô ' . $lotCode . ' tại vị trí đã chọn chỉ còn ' . $soLuong . ' khả dụng; phiếu nhập ' . TuongThich::lay($cho, 'code')
                . ' chưa được nhân viên xác nhận đã nhập kho nên chưa thể xuất.'
            : 'Lô ' . $lotCode . ' tại vị trí đã chọn chỉ còn ' . $soLuong . ' khả dụng (đã trừ lượng đang giữ), không đủ để xuất.';
        TuongThich::goi(CacMoDun::lay('shared/business-context'), 'fail', [409, 'STOCK_NOT_RECEIVED', $message]);
        throw new \LogicException('STOCK_NOT_RECEIVED');
    }

    private static function mot(mixed $c, string $sql, array $params): mixed
    {
        $rows = TuongThich::lay(TuongThich::goi($c, 'execute', [$sql, TuongThich::mang($params)]), 0);
        if (!is_iterable($rows)) {
            return null;
        }
        foreach ($rows as $row) {
            return $row;
        }
        return null;
    }
}
