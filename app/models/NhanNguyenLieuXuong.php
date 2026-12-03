<?php
declare(strict_types=1);

namespace Kho;

/*
 * Điều kiện "xưởng đã nhận nguyên liệu" của một phân công KHSX (dòng ChiTietKeHoachSanXuat) — yêu cầu ngày 03/12/2026.
 * Chỉ phân công đã nhận nguyên liệu mới được lập yêu cầu nhập thành phẩm:
 * - có ít nhất một yêu cầu cấp nguyên liệu (không hủy) đã cấp xong (HOAN_THANH) và có phiếu xuất đã ghi sổ;
 * - không còn phiếu xuất nguyên liệu đã ghi sổ nào của phân công mà xưởng chưa xác nhận đã nhận.
 * Xác nhận của xưởng được lưu ở AuditLog (action materialRequests.confirmReceipt), giống SanXuatYeuCauRepository.
 */
final class NhanNguyenLieuXuong
{
    private const XUAT_DA_GHI_SO = "i.kind='MATERIAL' AND i.status='HOAN_THANH' AND i.posted_at IS NOT NULL";
    private const DA_XAC_NHAN = "EXISTS(SELECT 1 FROM AuditLog a WHERE a.target_type='PhieuXuatKho' AND a.target_id=i.id AND a.action='materialRequests.confirmReceipt')";

    public static function daNhan(mixed $c, string $planLineId): bool
    {
        $sql = 'SELECT CASE WHEN EXISTS(SELECT 1 FROM PhieuXuatKhoNguyenLieu r JOIN PhieuXuatKho i ON i.material_request_id=r.id AND ' . self::XUAT_DA_GHI_SO
            . " WHERE r.plan_line_id=? AND r.status='HOAN_THANH' AND " . self::DA_XAC_NHAN . ')'
            . ' AND NOT EXISTS(SELECT 1 FROM PhieuXuatKhoNguyenLieu r JOIN PhieuXuatKho i ON i.material_request_id=r.id AND ' . self::XUAT_DA_GHI_SO
            . " WHERE r.plan_line_id=? AND r.status<>'HUY' AND NOT " . self::DA_XAC_NHAN . ')'
            . ' THEN 1 ELSE 0 END AS ok';
        $rows = TuongThich::lay(TuongThich::goi($c, 'execute', [$sql, TuongThich::mang([$planLineId, $planLineId])]), 0);
        foreach (is_iterable($rows) ? $rows : [] as $row) {
            return (int) TuongThich::lay($row, 'ok') === 1;
        }
        return false;
    }
}
