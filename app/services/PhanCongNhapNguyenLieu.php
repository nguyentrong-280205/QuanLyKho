<?php
declare(strict_types=1);

namespace Kho;

/*
 * Phân công nhân viên cho phiếu "Nhập kho nguyên liệu" (receipts kind MATERIAL) — yêu cầu ngày 03/12/2026.
 * Quản lý kho lập phiếu từ phần nguyên liệu QC đạt và chọn nhân viên; phiếu được gửi ngay cho nhân viên đó.
 * Nhân viên bấm "Xác nhận đã nhập kho" thì ghi sổ, cộng tồn Kho nguyên liệu.
 * Dùng chung bảng PhanCongNhapKho; quyền thực hiện receipts.postMaterial; nhân viên thuộc Kho nguyên liệu.
 */
final class PhanCongNhapNguyenLieu extends PhanCongNhapKho
{
    public const LOAI = 'MATERIAL';
    protected const LOAI_KHO = 'MATERIAL';
    protected const QUYEN_THUC_HIEN = 'receipts.postMaterial';
    protected const VIEC = 'nhập kho nguyên liệu';
}
