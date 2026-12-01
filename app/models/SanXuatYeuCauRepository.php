<?php
declare(strict_types=1);

namespace Kho;

use stdClass;

// Chuyển từ backend/src/modules/production/request-repository.js.
$requested = function ($c = GiaTri::Thieu, $kind = GiaTri::Thieu, $sourceId = GiaTri::Thieu) {
    $sql = (TuongThich::dung((TuongThich::bang($kind, 'materialRequests'))) ? 'SELECT COALESCE(SUM(l.qty_base),0) AS qty FROM ChiTietYeuCauXuatNL l JOIN PhieuXuatKhoNguyenLieu h ON h.id=l.request_id WHERE l.demand_id=? AND h.status<>\'HUY\'' : 'SELECT COALESCE(SUM(qty_completed),0) AS qty FROM ChiTietYeuCauNhapTP WHERE plan_line_id=?');
    return TuongThich::lay(TuongThich::lay(TuongThich::lay(TuongThich::goi($c, 'execute', [$sql, TuongThich::mang([$sourceId])]), 0), 0), 'qty');
};
// Ghi sổ xuất và xác nhận của xưởng là hai sự kiện riêng trên cùng một phiếu xuất.
$ackAction = 'materialRequests.confirmReceipt';
$postedIssue = "i.kind='MATERIAL' AND i.status='HOAN_THANH' AND i.posted_at IS NOT NULL";
$ackMatch = "a.target_type='PhieuXuatKho' AND a.target_id=i.id AND a.action='$ackAction'";
$postedForRequest = "SELECT 1 FROM PhieuXuatKho i WHERE i.material_request_id=h.id AND $postedIssue";
$receiptStatusSql = "CASE
    WHEN h.status IN ('DANG_CAP','HOAN_THANH') AND EXISTS($postedForRequest
        AND NOT EXISTS(SELECT 1 FROM AuditLog a WHERE $ackMatch)) THEN 'CHO_XAC_NHAN_NGUYEN_LIEU'
    WHEN h.status='HOAN_THANH' AND EXISTS($postedForRequest) THEN 'DA_NHAN_NGUYEN_LIEU'
    ELSE NULL END";

$receiptStatus = static function (PhienTruyVan $db, string $id) use ($receiptStatusSql): ?string {
    $row = $db->execute("SELECT $receiptStatusSql AS receipt_status FROM PhieuXuatKhoNguyenLieu h WHERE h.id=?", [$id])->lay(0)->lay(0);
    return $row->receipt_status ?? null;
};
$received = static function (PhienTruyVan $db, string $issueId) use ($ackAction): bool {
    $row = $db->execute("SELECT TOP 1 id FROM AuditLog
        WHERE target_type='PhieuXuatKho' AND target_id=? AND action=?", [$issueId, $ackAction])->lay(0)->lay(0);
    return $row instanceof stdClass;
};
$deliveries = static function (PhienTruyVan $db, string $requestId) use ($postedIssue, $ackAction): array {
    $rows = $db->execute("SELECT i.id,i.code,i.posted_at,a.received_at,l.material_request_line_id,l.qty_base
        FROM PhieuXuatKho i
        LEFT JOIN (SELECT target_id,MIN(created_at) AS received_at FROM AuditLog a
            WHERE a.target_type='PhieuXuatKho' AND a.action='$ackAction'
            GROUP BY target_id) a ON a.target_id=i.id
        JOIN ChiTietPhieuXuat l ON l.issue_id=i.id AND l.generation=i.allocation_generation
        WHERE i.material_request_id=? AND $postedIssue ORDER BY i.id,l.id", [$requestId])->lay(0);
    $deliveries = [];
    foreach ($rows as $row) {
        $delivery = $deliveries[$row->id] ??= (object) [
            'id' => (string) $row->id,
            'code' => $row->code,
            'postedAt' => str_replace(' ', 'T', $row->posted_at) . 'Z',
            'receivedAt' => $row->received_at === null ? null : str_replace(' ', 'T', $row->received_at) . 'Z',
            'quantities' => [],
        ];
        $lineId = $row->material_request_line_id;
        $delivery->quantities[$lineId] = bcadd($delivery->quantities[$lineId] ?? '0', $row->qty_base, 6);
    }
    foreach ($deliveries as $delivery) {
        $delivery->quantities = (object) $delivery->quantities;
    }
    return array_values($deliveries);
};
$list = static function (PhienTruyVan $db, string $table, stdClass $principal, stdClass $query) use ($receiptStatusSql): object {
    if (!in_array($table, ['PhieuXuatKhoNguyenLieu', 'PhieuNhapKhoThanhPham'], true)) {
        throw new \RuntimeException('INVALID_REQUEST_TABLE');
    }
    $material = $table === 'PhieuXuatKhoNguyenLieu';
    $where = 'EXISTS(SELECT 1 FROM TaiKhoan_Xuong s WHERE s.workshop_id=h.workshop_id AND s.account_id=?)';
    $params = [$principal->accountId];
    if (isset($query->status) && is_string($query->status) && $query->status !== '') {
        // Giữ bộ lọc HOAN_THANH cho các API đang tra trạng thái ghi sổ.
        $status = $material && $query->status !== 'HOAN_THANH'
            ? "COALESCE(($receiptStatusSql), h.status)" : 'h.status';
        $where .= " AND $status=?";
        $params[] = $query->status;
    }
    $count = $db->execute("SELECT COUNT(*) AS n FROM $table h WHERE $where", $params)->lay(0)->lay(0);
    $columns = $material ? "h.*, $receiptStatusSql AS receipt_status" : 'h.*';
    $size = (int) $query->pageSize;
    $offset = ((int) $query->page - 1) * $size;
    $rows = $db->execute("SELECT $columns FROM $table h WHERE $where
        ORDER BY h.id DESC OFFSET $offset ROWS FETCH NEXT $size ROWS ONLY", $params)->lay(0);
    return (object) ['rows' => $rows, 'total' => (int) $count->n];
};
$productRequestReminders = static function (PhienTruyVan $db, string $accountId, string $cutoff) use ($receiptStatusSql): array {
    return $db->execute("SELECT l.id AS plan_line_id,p.code AS plan_code,o.code AS order_code,o.due_date,
            t.name AS product_name,x.name AS workshop_name,l.qty_base,u.name AS unit_name
        FROM DonHang o
        JOIN KeHoachSanXuat p ON p.order_id=o.id
        JOIN ChiTietKeHoachSanXuat l ON l.plan_id=p.id
        JOIN TaiKhoan_Xuong s ON s.workshop_id=l.workshop_id AND s.account_id=?
        JOIN ThanhPham t ON t.id=l.product_id
        JOIN XuongSanXuat x ON x.id=l.workshop_id
        JOIN DonViTinh u ON u.id=t.base_unit_id
        WHERE o.status IN ('XAC_NHAN','DANG_GIAO') AND o.due_date<=?
          AND p.status IN ('DA_DUYET','DANG_THUC_HIEN')
          AND EXISTS (SELECT 1 FROM PhieuXuatKhoNguyenLieu h WHERE h.plan_line_id=l.id
              AND h.workshop_id=l.workshop_id AND ($receiptStatusSql)='DA_NHAN_NGUYEN_LIEU')
          AND NOT EXISTS (SELECT 1 FROM PhieuNhapKhoThanhPham r WHERE r.plan_line_id=l.id)
        ORDER BY o.due_date,l.id", [$accountId, $cutoff])->lay(0)->phanTu();
};
$base = CacMoDun::lay('shared/business-repository');
return (object) [
    ...TuongThich::thuocTinh($base),
    'requested' => $requested,
    'list' => $list,
    'receiptStatus' => $receiptStatus,
    'received' => $received,
    'deliveries' => $deliveries,
    'productRequestReminders' => $productRequestReminders,
];
