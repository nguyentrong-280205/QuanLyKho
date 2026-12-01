<?php
declare(strict_types=1);

namespace Kho;

/*
 * Phân công nhân viên giao hàng cho phiếu xuất kho thành phẩm (SALE) — yêu cầu ngày 01/12/2026.
 * - Quản lý bấm "Xác nhận" trên phiếu phải chọn ≥1 nhân viên có quyền issues.postSale và scope kho xuất;
 *   phiếu được giữ tồn và gửi đến nhân viên đó.
 * - Nhân viên chỉ thấy/thực hiện phiếu giao cho mình; bấm "Giao hàng thành công" thì ghi sổ xuất (trừ tồn lô)
 *   và ghi nhận đã giao đủ trong cùng transaction (NhapXuatKhoService::post, markDelivered).
 * - Phiếu SALE cũ chưa phân công giữ cách cũ: mọi nhân viên của kho đều ghi sổ được.
 */
final class PhanCongXuatBan extends PhanCongNhapKho
{
    public const LOAI = 'SALE';
    protected const LOAI_KHO = 'FINISHED';
    protected const BANG = 'PhanCongXuatBan';
    protected const KHOA = 'issue_id';
    protected const QUYEN_THUC_HIEN = 'issues.postSale';
    protected const QUYEN_QUAN_LY = ['issues.allocate', 'issues.confirmAllocation'];
    protected const MA = 'SALE_ISSUE';
    protected const VIEC = 'giao hàng';
    protected const TEN_PHIEU = 'Phiếu xuất';
}
