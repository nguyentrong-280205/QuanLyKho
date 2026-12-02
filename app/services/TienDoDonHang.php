<?php
declare(strict_types=1);

namespace Kho;

/**
 * Tiến độ xử lý của một đơn hàng sau khi giám đốc xác nhận, để khách, giám đốc, kho đều biết đơn đang ở bước nào
 * (trạng thái đơn chỉ đổi khi ghi sổ xuất kho / giao hàng, nên cần diễn giải thêm các bước ở giữa).
 */
final class TienDoDonHang
{
    public static function cho(mixed $c, string $orderId, string $status): ?string
    {
        if ($status === 'CHO_XAC_NHAN') {
            return 'Chờ giám đốc xác nhận';
        }
        if (!in_array($status, ['XAC_NHAN', 'DANG_GIAO', 'DA_GIAO'], true)) {
            return null;
        }
        $pdo = KetNoi::pdo();
        $issue = $pdo->prepare("SELECT id, code, status FROM PhieuXuatKho WHERE order_id=? AND kind='SALE' AND status IN ('NHAP','DA_PHAN_BO','DA_XAC_NHAN','HOAN_THANH') ORDER BY id DESC LIMIT 1");
        $issue->execute([$orderId]);
        $px = $issue->fetch(\PDO::FETCH_OBJ);
        if ($status === 'DA_GIAO') {
            return 'Đã giao hàng đủ';
        }
        if ($px !== false) {
            return match ($px->status) {
                'HOAN_THANH' => 'Đã xuất kho (' . $px->code . '), nhân viên kho đang giao hàng',
                'DA_XAC_NHAN' => 'Kho đã duyệt phiếu xuất ' . $px->code . ', chờ nhân viên kho xuất và giao hàng',
                default => 'Kho đang lập phiếu xuất ' . $px->code,
            };
        }
        $plan = $pdo->prepare("SELECT code FROM KeHoachSanXuat WHERE order_id=? AND status NOT IN ('TU_CHOI','HUY') ORDER BY id DESC LIMIT 1");
        $plan->execute([$orderId]);
        $kh = $plan->fetchColumn();
        if ($kh !== false) {
            return 'Đang sản xuất theo kế hoạch ' . $kh;
        }
        return 'Chờ kho lập phiếu xuất (hoặc bộ phận kế hoạch lập kế hoạch sản xuất nếu thiếu hàng)';
    }
}
