<?php
declare(strict_types=1);

namespace Kho;

/*
 * Đơn hàng sẵn sàng lập phiếu xuất thành phẩm — yêu cầu ngày 03/12/2026.
 * Chỉ hiện đơn ở "Đơn hàng chờ xuất kho" / ô chọn đơn của phiếu xuất / số đỏ menu khi:
 *  (a) kế hoạch sản xuất (không bị từ chối/hủy) của đơn đã có thành phẩm nhập kho xong
 *      (phiếu nhập FINISHED HOAN_THANH, truy theo QC → yêu cầu nhập TP → phân công KHSX → dòng đơn); hoặc
 *  (b) đơn không có kế hoạch sản xuất và không nằm trong hàng chờ lập kế hoạch, tức kho thành phẩm đã đủ hàng
 *      (luồng "đủ hàng thì kho xuất thẳng" của DonHangChoLapKeHoach).
 * Khi ghi phiếu xuất, backend vẫn kiểm tra tồn đã nhập kho (TonKhaDungXuatBan) và hạn mức theo đơn.
 */
final class DonHangSanSangXuat
{
    /** @var array<string,bool> */
    private static array $boNho = [];
    /** @var array<string,true>|null */
    private static ?array $choLapKeHoach = null;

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

    public static function sanSang(string $orderId): bool
    {
        if (array_key_exists($orderId, self::$boNho)) {
            return self::$boNho[$orderId];
        }
        $pdo = KetNoi::pdo();
        $daNhap = $pdo->prepare("SELECT 1 FROM ChiTietDonHang d
            JOIN ChiTietKeHoachSanXuat p ON p.order_line_id=d.id
            JOIN KeHoachSanXuat k ON k.id=p.plan_id AND k.status NOT IN ('TU_CHOI','HUY')
            JOIN ChiTietYeuCauNhapTP r ON r.plan_line_id=p.id
            JOIN ChiTietQCThanhPham q ON q.source_line_id=r.id
            JOIN ChiTietPhieuNhap l ON l.product_qc_line_id=q.id
            JOIN PhieuNhapKho h ON h.id=l.receipt_id AND l.generation=h.allocation_generation AND h.kind='FINISHED' AND h.status='HOAN_THANH'
            WHERE d.order_id=? LIMIT 1");
        $daNhap->execute([$orderId]);
        if ($daNhap->fetchColumn() !== false) {
            return self::$boNho[$orderId] = true;
        }
        $coKeHoach = $pdo->prepare("SELECT 1 FROM KeHoachSanXuat k WHERE k.order_id=? AND k.status NOT IN ('TU_CHOI','HUY') LIMIT 1");
        $coKeHoach->execute([$orderId]);
        if ($coKeHoach->fetchColumn() !== false) {
            return self::$boNho[$orderId] = false; // có kế hoạch nhưng chưa nhập kho thành phẩm
        }
        if (self::$choLapKeHoach === null) {
            self::$choLapKeHoach = [];
            foreach (DonHangChoLapKeHoach::danhSach() as $don) {
                self::$choLapKeHoach[(string) $don->id] = true;
            }
        }
        return self::$boNho[$orderId] = !isset(self::$choLapKeHoach[$orderId]);
    }
}
