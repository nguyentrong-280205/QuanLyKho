<?php
declare(strict_types=1);

namespace Kho;

use stdClass;

final class ViecChoXuLyRepository
{
    private const DONG_QC = [
        'MATERIAL' => ['ChiTietQCNguyenLieu', 'material_qc_line_id'],
        'FINISHED' => ['ChiTietQCThanhPham', 'product_qc_line_id'],
        'RETURN' => ['ChiTietQCHangTra', 'return_qc_line_id'],
    ];

    public static function demDonMuaChoGiao(array $purchases): int
    {
        $query = PhienTruyVan::chuanBi(KetNoi::pdo(), 'SELECT COUNT(*) FROM ChiTietDonMuaNguyenLieu l
            WHERE l.purchase_id=? AND l.qty_base>COALESCE((SELECT SUM(d.qty_received)
                FROM ChiTietGiaoNL d WHERE d.purchase_line_id=l.id), 0)');
        $total = 0;
        foreach ($purchases as $purchase) {
            $query->execute([$purchase->id]);
            $total += (int) ($query->fetchColumn() > 0);
            $query->closeCursor();
        }
        return $total;
    }

    public static function demNguonNhap(array $sources, string $kind, array $warehouses): int
    {
        $warehouseKind = in_array($kind, ['MATERIAL', 'FINISHED'], true) ? $kind : 'CONTROLLED';
        if (!array_intersect([$warehouseKind, 'CONTROLLED'], array_column($warehouses, 'type'))) {
            return 0;
        }
        $rejected = $kind === 'REJECTED';
        $quantity = $rejected ? 'qty_rejected' : 'qty_accepted';
        $receiptKind = $rejected ? '=\'REJECTED\'' : '<>\'REJECTED\'';
        $queries = $pending = [];
        foreach ($sources as $source) {
            if ($source->family !== 'RECEIPT' || (!$rejected && $source->kind !== $kind) || ($rejected && $source->kind === 'MATERIAL')) {
                continue; // nguyên liệu không đạt đã trả NCC khi giao
            }
            [$table, $field] = self::DONG_QC[$source->kind];
            $query = $queries[$source->kind] ??= PhienTruyVan::chuanBi(KetNoi::pdo(), "SELECT q.qc_id FROM $table q
                WHERE q.id=? AND q.$quantity>COALESCE((SELECT SUM(l.qty_base) FROM ChiTietPhieuNhap l
                JOIN PhieuNhapKho h ON h.id=l.receipt_id AND h.allocation_generation=l.generation
                WHERE l.$field=q.id AND h.kind$receiptKind AND h.status IN ('DA_PHAN_BO','DA_XAC_NHAN','HOAN_THANH')),0)");
            $query->execute([$source->id]);
            $qcId = $query->fetchColumn();
            $query->closeCursor();
            if ($qcId !== false) {
                $pending[$source->kind . ':' . $qcId] = true;
            }
        }
        return count($pending);
    }

    public static function demDonChoXuat(array $sources, stdClass $principal): int
    {
        if ($principal->warehouseIds === []) {
            return 0;
        }
        $query = PhienTruyVan::chuanBi(KetNoi::pdo(), "SELECT COUNT(*) FROM ChiTietDonHang d
            WHERE d.order_id=? AND d.qty_base>COALESCE((SELECT SUM(l.qty_base)
                FROM ChiTietPhieuXuat l JOIN PhieuXuatKho h ON h.id=l.issue_id AND h.allocation_generation=l.generation
                WHERE l.order_line_id=d.id AND (h.status IN ('DA_PHAN_BO','HOAN_THANH')
                    OR (h.status='DA_XAC_NHAN' AND h.expires_at>SYSUTCDATETIME()))),0)");
        $total = 0;
        foreach ($sources as $source) {
            if ($source->family !== 'ISSUE' || $source->kind !== 'SALE' || !DonHangSanSangXuat::sanSang((string) $source->id)
                || !DonHangSanSangXuat::conPhaiLapPhieu((string) $source->id)) {
                continue;
            }
            $query->execute([$source->id]);
            $total += (int) ($query->fetchColumn() > 0);
            $query->closeCursor();
        }
        return $total;
    }

    public static function demHangLoiChoDeXuat(array $sources, stdClass $principal): int
    {
        $queries = $pending = [];
        foreach ($sources as $source) {
            if ($source->family !== 'RECEIPT' || bccomp((string) $source->rejectedBase, '0', 6) <= 0) {
                continue;
            }
            [$table, $field] = self::DONG_QC[$source->kind];
            $query = $queries[$source->kind] ??= PhienTruyVan::chuanBi(KetNoi::pdo(), "SELECT q.qc_id FROM $table q
                WHERE q.id=?
                AND COALESCE((SELECT SUM(l.qty_base) FROM ChiTietPhieuNhap l
                    JOIN PhieuNhapKho h ON h.id=l.receipt_id AND h.allocation_generation=l.generation
                    JOIN TaiKhoan_Kho s ON s.warehouse_id=h.warehouse_id AND s.account_id=?
                    WHERE l.$field=q.id AND h.kind='REJECTED' AND h.status='HOAN_THANH'),0)
                > COALESCE((SELECT SUM(d.qty_base) FROM XuLyHangLoiTraVe d WHERE d.$field=q.id
                    AND d.status IN ('NHAP','CHO_DUYET','DA_DUYET','DA_THUC_HIEN')),0)");
            $query->execute([$source->id, $principal->accountId]);
            $qcId = $query->fetchColumn();
            $query->closeCursor();
            if ($qcId !== false) {
                $pending[$source->kind . ':' . $qcId] = true;
            }
        }
        return count($pending);
    }
}
