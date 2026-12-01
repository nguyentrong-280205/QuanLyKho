<?php
declare(strict_types=1);

namespace Kho;

/*
 * Phân công nhân viên cho phiếu "Nhập hàng trả đạt QC" (receipts kind RETURN) — yêu cầu ngày 01/12/2026.
 * Dùng chung bảng PhanCongNhapKho với phiếu nhập thành phẩm; quyền thực hiện receipts.postReturn,
 * nhân viên thuộc Kho thành phẩm — hàng trả đạt QC được nhập về đây (trừ phần cách ly ở kho kiểm soát).
 */
final class PhanCongNhapHangTra extends PhanCongNhapKho
{
    public const LOAI = 'RETURN';
    protected const LOAI_KHO = 'FINISHED';
    protected const QUYEN_THUC_HIEN = 'receipts.postReturn';
    protected const VIEC = 'nhập hàng trả đạt QC';
}
