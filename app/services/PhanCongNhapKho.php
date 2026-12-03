<?php
declare(strict_types=1);

namespace Kho;

/*
 * Phân công nhân viên kho cho phiếu nhập thành phẩm (FINISHED) — yêu cầu ngày 01/12/2026.
 * - Quản lý kho lập/sửa phiếu phải chọn ≥1 nhân viên ACTIVE có quyền receipts.postProduct và scope kho tiếp nhận.
 * - Phiếu được gửi ngay cho nhân viên (xác nhận phân bổ trong cùng transaction, xem NhapXuatKhoService::allocate).
 * - Nhân viên chỉ thấy/ghi sổ phiếu giao cho mình; ghi sổ (Xác nhận đã nhập kho) mới cộng tồn.
 * - Phiếu FINISHED cũ chưa có phân công giữ cách cũ: mọi nhân viên của kho đều ghi sổ được.
 * Lớp con PhanCongXuatBan dùng cùng cơ chế cho phiếu xuất bán (nhân viên giao hàng).
 * $c là kết nối nghiệp vụ trong transaction (execute trả [rows, ...]).
 */
class PhanCongNhapKho
{
    public const LOAI = 'FINISHED';          // kind của chứng từ áp dụng
    protected const LOAI_KHO = 'FINISHED';   // loại kho của nhân viên được chọn
    protected const BANG = 'PhanCongNhapKho';
    protected const KHOA = 'receipt_id';
    protected const QUYEN_THUC_HIEN = 'receipts.postProduct';
    protected const QUYEN_QUAN_LY = ['receipts.allocate', 'receipts.confirmAllocation'];
    protected const MA = 'RECEIPT';
    protected const VIEC = 'nhập kho thành phẩm';
    protected const TEN_PHIEU = 'Phiếu nhập';

    protected static function truyVan(mixed $c, string $sql, array $params = []): array
    {
        $rows = TuongThich::lay(TuongThich::goi($c, 'execute', [$sql, TuongThich::mang($params)]), 0);
        $out = [];
        if (!is_iterable($rows)) {
            return $out; // INSERT/DELETE không trả tập dòng
        }
        foreach ($rows as $row) {
            $out[] = $row;
        }
        return $out;
    }

    protected static function loi(int $status, string $code, string $message): never
    {
        TuongThich::goi(CacMoDun::lay('shared/business-context'), 'fail', [$status, $code, $message]);
        throw new \LogicException($code);
    }

    /** Lớp phân công áp dụng cho chứng từ (family receipts/issues + kind); null nếu loại chứng từ không phân công. */
    public static function lop(string $family, string $kind): ?string
    {
        return match (true) {
            $family === 'receipts' && $kind === PhanCongNhapKho::LOAI => PhanCongNhapKho::class,
            $family === 'receipts' && $kind === PhanCongNhapHangTra::LOAI => PhanCongNhapHangTra::class,
            $family === 'receipts' && $kind === PhanCongNhapHangLoi::LOAI => PhanCongNhapHangLoi::class,
            $family === 'receipts' && $kind === PhanCongNhapNguyenLieu::LOAI => PhanCongNhapNguyenLieu::class,
            $family === 'issues' && $kind === PhanCongXuatBan::LOAI => PhanCongXuatBan::class,
            default => null,
        };
    }

    /** Người quản lý phiếu (lập/xác nhận phân bổ) thấy mọi phiếu trong scope; nhân viên chỉ thấy phiếu được giao. */
    public static function laQuanLy(mixed $principal): bool
    {
        $quyen = TuongThich::lay($principal, 'permissions');
        foreach (static::QUYEN_QUAN_LY as $q) {
            if (TuongThich::dung(TuongThich::goi($quyen, 'includes', [$q]))) {
                return true;
            }
        }
        return false;
    }

    /** Ghi (thay thế) danh sách nhân viên của phiếu; kiểm tra quyền, trạng thái và scope kho của từng người. */
    public static function gan(mixed $c, mixed $principal, mixed $phieu, mixed $staffIds): void
    {
        $ids = [];
        foreach (TuongThich::lap($staffIds === GiaTri::Thieu || $staffIds === null ? TuongThich::mang([]) : $staffIds) as $id) {
            $ids[(string) $id] = true;
        }
        $ids = array_keys($ids);
        if ($ids === []) {
            static::loi(422, static::MA . '_STAFF_REQUIRED', 'Chọn ít nhất một nhân viên thực hiện ' . static::VIEC . '.');
        }
        $nguoiLap = (string) TuongThich::lay($principal, 'accountId');
        if (in_array($nguoiLap, $ids, true)) {
            static::loi(422, static::MA . '_STAFF_MAKER_CHECKER', 'Người lập/xác nhận phiếu không được tự giao cho mình thực hiện ' . static::VIEC . '.');
        }
        $kho = (string) TuongThich::lay($phieu, 'warehouse_id');
        $dauHoi = implode(',', array_fill(0, count($ids), '?'));
        $hopLe = static::truyVan($c, 'SELECT a.id FROM TaiKhoan a JOIN VaiTroQuyen r ON r.id=a.role_id'
            . ' JOIN TaiKhoan_Kho s ON s.account_id=a.id AND s.warehouse_id=?'
            . " WHERE a.id IN ($dauHoi) AND a.status='ACTIVE' AND r.status='ACTIVE' AND a.customer_id IS NULL"
            . ' AND EXISTS(SELECT 1 FROM VaiTro_Quyen v JOIN Quyen q ON q.id=v.permission_id WHERE v.role_id=a.role_id AND q.code=?)',
            [$kho, ...$ids, static::QUYEN_THUC_HIEN]);
        if (count($hopLe) !== count($ids)) {
            static::loi(422, static::MA . '_STAFF_INVALID', 'Nhân viên được chọn phải đang hoạt động, có quyền ' . static::VIEC . ' và thuộc kho của phiếu.');
        }
        $phieuId = (string) TuongThich::lay($phieu, 'id');
        static::truyVan($c, 'DELETE FROM ' . static::BANG . ' WHERE ' . static::KHOA . '=?', [$phieuId]);
        foreach ($ids as $id) {
            static::truyVan($c, 'INSERT INTO ' . static::BANG . ' (' . static::KHOA . ',staff_id,warehouse_id,assigned_by_id) VALUES (?,?,?,?)',
                [$phieuId, $id, $kho, $nguoiLap]);
        }
    }

    /** Danh sách nhân viên được giao: [['id' => '..', 'name' => '..'], ...]. */
    public static function danhSach(mixed $c, mixed $phieuId): array
    {
        $out = [];
        foreach (static::truyVan($c, 'SELECT p.staff_id, a.display_name FROM ' . static::BANG . ' p JOIN TaiKhoan a ON a.id=p.staff_id'
            . ' WHERE p.' . static::KHOA . '=? ORDER BY a.display_name', [(string) $phieuId]) as $row) {
            $out[] = ['id' => (string) TuongThich::lay($row, 'staff_id'), 'name' => (string) TuongThich::lay($row, 'display_name')];
        }
        return $out;
    }

    /** Nhân viên không phải quản lý chỉ được đọc/thực hiện phiếu đã gửi và (nếu có phân công) giao cho mình. */
    public static function kiemTraNhanVien(mixed $c, mixed $phieu, mixed $principal, bool $thucHien = false): void
    {
        if ((string) TuongThich::lay($phieu, 'kind') !== static::LOAI || (!$thucHien && static::laQuanLy($principal))) {
            return;
        }
        if (!$thucHien && in_array((string) TuongThich::lay($phieu, 'status'), ['NHAP', 'DA_PHAN_BO'], true)) {
            static::loi(404, 'NOT_FOUND', 'Không tìm thấy phiếu đã gửi trong phạm vi truy cập.');
        }
        $giao = static::danhSach($c, TuongThich::lay($phieu, 'id'));
        if ($giao === []) {
            return; // phiếu cũ chưa phân công
        }
        $toi = (string) TuongThich::lay($principal, 'accountId');
        foreach ($giao as $nv) {
            if ($nv['id'] === $toi) {
                return;
            }
        }
        if ($thucHien) {
            static::loi(403, static::MA . '_STAFF_ASSIGNMENT_REQUIRED', static::TEN_PHIEU . ' này được giao cho nhân viên khác; bạn không được thực hiện ' . static::VIEC . '.');
        }
        static::loi(404, 'NOT_FOUND', 'Không tìm thấy phiếu đã gửi trong phạm vi truy cập.');
    }

    /** Điều kiện SQL cho danh sách của nhân viên (alias h = header): phiếu đã gửi và giao cho mình hoặc chưa phân công. */
    public static function dieuKienDanhSach(): string
    {
        return "(h.kind<>'" . static::LOAI . "' OR (h.status NOT IN ('NHAP','DA_PHAN_BO') AND (NOT EXISTS(SELECT 1 FROM " . static::BANG
            . ' a WHERE a.' . static::KHOA . '=h.id) OR EXISTS(SELECT 1 FROM ' . static::BANG . ' a WHERE a.' . static::KHOA . '=h.id AND a.staff_id=?))))';
    }

    /** Lựa chọn nhân viên cho form: nhân viên có quyền thực hiện ở các kho thành phẩm thuộc scope người hỏi. */
    public static function luaChon(mixed $c, mixed $principal): array
    {
        $out = [];
        foreach (static::truyVan($c, 'SELECT a.id, a.display_name, s.warehouse_id FROM TaiKhoan a JOIN VaiTroQuyen r ON r.id=a.role_id'
            . ' JOIN TaiKhoan_Kho s ON s.account_id=a.id JOIN Kho k ON k.id=s.warehouse_id'
            . ' JOIN TaiKhoan_Kho own ON own.warehouse_id=s.warehouse_id AND own.account_id=?'
            . " WHERE a.status='ACTIVE' AND r.status='ACTIVE' AND a.customer_id IS NULL AND k.status='ACTIVE' AND k.type=?"
            . ' AND EXISTS(SELECT 1 FROM VaiTro_Quyen v JOIN Quyen q ON q.id=v.permission_id WHERE v.role_id=a.role_id AND q.code=?)'
            . ' ORDER BY a.display_name, s.warehouse_id',
            [(string) TuongThich::lay($principal, 'accountId'), static::LOAI_KHO, static::QUYEN_THUC_HIEN]) as $row) {
            $id = (string) TuongThich::lay($row, 'id');
            $kho = (string) TuongThich::lay($row, 'warehouse_id');
            // Một nhân viên thuộc nhiều kho → một lựa chọn, warehouseId ghép bằng dấu cách để form lọc theo kho.
            $out[$id] ??= (object) ['id' => $id, 'name' => (string) TuongThich::lay($row, 'display_name'), 'warehouseId' => '', 'loai' => static::LOAI];
            $out[$id]->warehouseId = trim($out[$id]->warehouseId . ' ' . $kho);
        }
        return array_values($out);
    }
}
