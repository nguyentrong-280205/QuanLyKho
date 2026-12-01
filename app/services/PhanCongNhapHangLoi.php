<?php
declare(strict_types=1);

namespace Kho;

/*
 * Phân công nhân viên cho phiếu "Tiếp nhận hàng lỗi vật lý" (receipts kind REJECTED) — yêu cầu ngày 01/12/2026.
 * Nghiệp vụ giống phiếu nhập hàng trả đạt QC, chỉ khác kho đích là Kho hàng lỗi (CONTROLLED) và hàng vào nhóm FAILED.
 * Dùng chung bảng PhanCongNhapKho; nhân viên thực hiện cần receipts.postReturn và scope kho kiểm soát.
 */
final class PhanCongNhapHangLoi extends PhanCongNhapKho
{
    public const LOAI = 'REJECTED';
    protected const LOAI_KHO = 'CONTROLLED';
    protected const QUYEN_THUC_HIEN = 'receipts.postReturn';
    protected const VIEC = 'nhập hàng lỗi vào kho';
}
