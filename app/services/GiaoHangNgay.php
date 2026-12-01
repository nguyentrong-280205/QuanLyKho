<?php
declare(strict_types=1);

namespace Kho;

/*
 * "Giao hàng thành công" của nhân viên được phân công (yêu cầu 01/12/2026): ghi sổ xuất bán và ghi nhận giao đủ
 * trong cùng transaction. Lớp này chỉ tính đơn hàng đã giao đủ chưa để chuyển DA_GIAO (cùng quy tắc deliveries.confirm).
 */
final class GiaoHangNgay
{
    public static function donDaGiaoDu(mixed $c, mixed $orderId): bool
    {
        $rows = TuongThich::lay(TuongThich::goi($c, 'execute', [
            'SELECT d.id, d.qty_base, COALESCE((SELECT SUM(g.qty_delivered) FROM ChiTietGiaoHang g'
            . ' JOIN ChiTietPhieuXuat x ON x.id=g.issue_line_id WHERE x.order_line_id=d.id),0) AS delivered'
            . ' FROM ChiTietDonHang d WHERE d.order_id=?',
            TuongThich::mang([(string) $orderId]),
        ]), 0);
        $co = false;
        foreach (is_iterable($rows) ? $rows : [] as $row) {
            $co = true;
            if (bccomp((string) TuongThich::lay($row, 'delivered'), (string) TuongThich::lay($row, 'qty_base'), 6) < 0) {
                return false;
            }
        }
        return $co;
    }
}
