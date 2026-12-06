<?php
declare(strict_types=1);

namespace Kho;

use PDO;

final class DonHangSanSangXuat
{
    /** @var array<string,bool> */
    private static array $boNho = [];

    /** @var array<string,bool> */
    private static array $boNhoConXuat = [];

    /**
     * Đơn còn dòng có số lượng chưa nằm trên phiếu xuất bán đang hiệu lực (nháp, đã phân bổ, đang giữ tồn còn hạn, đã ghi sổ).
     * Đơn đã lập phiếu cho đủ số lượng thì không hiện ở "Đơn hàng chờ xuất kho" nữa; phiếu hủy/hết hạn giữ tồn thì đơn hiện lại.
     */
    public static function conPhaiLapPhieu(string $orderId): bool
    {
        if (array_key_exists($orderId, self::$boNhoConXuat)) {
            return self::$boNhoConXuat[$orderId];
        }
        $st = KetNoi::pdo()->prepare("SELECT 1 FROM ChiTietDonHang d
            WHERE d.order_id=? AND d.qty_base>COALESCE((SELECT SUM(l.qty_base)
                FROM ChiTietPhieuXuat l JOIN PhieuXuatKho h ON h.id=l.issue_id AND h.allocation_generation=l.generation
                WHERE l.order_line_id=d.id AND (h.status IN ('NHAP','DA_PHAN_BO','HOAN_THANH')
                    OR (h.status='DA_XAC_NHAN' AND h.expires_at>UTC_TIMESTAMP(3)))),0)
            LIMIT 1");
        $st->execute([$orderId]);
        return self::$boNhoConXuat[$orderId] = $st->fetchColumn() !== false;
    }

    /** Đơn đủ điều kiện xuất khi đã nhập thành phẩm từ phân công thuộc kế hoạch của đơn. */
    public static function sanSang(string $orderId, ?PDO $pdo = null): bool
    {
        if ($pdo === null && array_key_exists($orderId, self::$boNho)) {
            return self::$boNho[$orderId];
        }
        $daNhap = ($pdo ?? KetNoi::pdo())->prepare("SELECT 1 FROM ChiTietDonHang d
            JOIN ChiTietKeHoachSanXuat p ON p.order_line_id=d.id
            JOIN KeHoachSanXuat k ON k.id=p.plan_id AND k.status NOT IN ('TU_CHOI','HUY')
            JOIN ChiTietYeuCauNhapTP r ON r.plan_line_id=p.id
            JOIN ChiTietQCThanhPham q ON q.source_line_id=r.id
            JOIN ChiTietPhieuNhap l ON l.product_qc_line_id=q.id
            JOIN PhieuNhapKho h ON h.id=l.receipt_id AND l.generation=h.allocation_generation AND h.kind='FINISHED' AND h.status='HOAN_THANH'
            WHERE d.order_id=? LIMIT 1");
        $daNhap->execute([$orderId]);
        $sanSang = $daNhap->fetchColumn() !== false;
        if ($pdo === null) {
            self::$boNho[$orderId] = $sanSang;
        }
        return $sanSang;
    }
}
