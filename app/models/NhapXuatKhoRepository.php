<?php
declare(strict_types=1);

namespace Kho;

// Chuyển từ backend/src/modules/inventory/repository.js.
$occupied = function ($c = GiaTri::Thieu, $warehouseId = GiaTri::Thieu, $locationId = GiaTri::Thieu) {
    $_giaTri1 = TuongThich::goi($c, 'execute', [TuongThich::toan('+', 'SELECT t.qty_on_hand,t.capacity_factor_snapshot FROM TonKho t JOIN ViTriLuuKho v ON v.id=t.location_id WHERE v.warehouse_id=?', (TuongThich::dung($locationId) ? ' AND v.id=?' : '')), TuongThich::mang([$warehouseId, ...TuongThich::phanTu((TuongThich::dung($locationId) ? TuongThich::mang([$locationId]) : TuongThich::mang([])))])]);
    $rows = TuongThich::lay($_giaTri1, 0);
    $d = CacMoDun::lay('shared/decimal');
    $total = TuongThich::goi($rows, 'reduce', [function ($n = GiaTri::Thieu, $r = GiaTri::Thieu) use (&$d) {
        return TuongThich::toan('+', $n, TuongThich::toan('*', TuongThich::goi($d, 'parse', [TuongThich::lay($r, 'qty_on_hand')]), TuongThich::goi($d, 'parse', [TuongThich::lay($r, 'capacity_factor_snapshot'), 9])));
    }, SoNguyenLon::tao('0')]);
    $_giaTri2 = TuongThich::goi($c, 'execute', [TuongThich::toan('+', 'SELECT occupied_capacity FROM TiepNhanChuaDinhDanh WHERE warehouse_id=? AND status=\'CACH_LY\'', (TuongThich::dung($locationId) ? ' AND location_id=?' : '')), TuongThich::mang([$warehouseId, ...TuongThich::phanTu((TuongThich::dung($locationId) ? TuongThich::mang([$locationId]) : TuongThich::mang([])))])]);
    $unknown = TuongThich::lay($_giaTri2, 0);
    foreach (TuongThich::lap($unknown) as $_giaTri3) {
        $row = $_giaTri3;
        ($total = TuongThich::toan('+', $total, TuongThich::goi($d, 'parse', [TuongThich::lay($row, 'occupied_capacity'), 15, 35])));
    }
    return $total;
};
$candidates = function ($c_2 = GiaTri::Thieu, $warehouseId_2 = GiaTri::Thieu, $kind = GiaTri::Thieu, $itemId = GiaTri::Thieu) {
    $material = (TuongThich::bang($kind, 'MATERIAL'));
    $lot = (TuongThich::dung($material) ? 'LoNguyenLieu' : 'LoThanhPham');
    $key = (TuongThich::dung($material) ? 'material_lot_id' : 'product_lot_id');
    $item = (TuongThich::dung($material) ? 'material_id' : 'product_id');
    return TuongThich::lay(TuongThich::goi($c_2, 'execute', [TuongThich::toan('+', TuongThich::toan('+', TuongThich::toan('+', TuongThich::toan('+', TuongThich::toan('+', TuongThich::toan('+', 'SELECT t.*,l.expires_on,l.first_received_at FROM TonKho t WITH (UPDLOCK,HOLDLOCK,ROWLOCK) JOIN ', $lot), ' l ON l.id=t.'), $key), ' JOIN ViTriLuuKho v ON v.id=t.location_id WHERE v.warehouse_id=? AND l.'), $item), '=? AND t.quality_bucket=\'DAT\' AND t.qty_on_hand>t.qty_reserved AND l.status=\'ACTIVE\' AND v.status=\'ACTIVE\' AND (l.expires_on IS NULL OR l.expires_on>=CONVERT(date,DATEADD(hour,7,SYSUTCDATETIME()))) AND NOT EXISTS(SELECT 1 AS present FROM KhoaViTriKiemKe x WHERE x.location_id=v.id) ORDER BY CASE WHEN l.expires_on IS NULL THEN 1 ELSE 0 END,l.expires_on,CASE WHEN l.first_received_at IS NULL THEN 1 ELSE 0 END,l.first_received_at,l.id,v.id,t.id'), TuongThich::mang([$warehouseId_2, $itemId])]), 0);
};
$receiptUsed = function ($c_3 = GiaTri::Thieu, $qcField = GiaTri::Thieu, $qcLineId = GiaTri::Thieu, $excludeId = GiaTri::Thieu, $rejected = GiaTri::Thieu) {
    $rejected = (($_giaTri4 = $rejected) === GiaTri::Thieu ? false : $_giaTri4);
    if (TuongThich::dung(!TuongThich::dung(TuongThich::goi(TuongThich::mang(['material_qc_line_id', 'product_qc_line_id', 'return_qc_line_id']), 'includes', [$qcField])))) {
        throw new \RuntimeException('INVALID_QC_FIELD');
    }
    return TuongThich::lay(TuongThich::lay(TuongThich::lay(TuongThich::goi($c_3, 'execute', [TuongThich::toan('+', TuongThich::toan('+', TuongThich::toan('+', 'SELECT COALESCE(SUM(l.qty_base),0) AS n FROM ChiTietPhieuNhap l JOIN PhieuNhapKho h ON h.id=l.receipt_id WHERE l.', $qcField), '=? AND l.generation=h.allocation_generation AND h.status IN (\'DA_XAC_NHAN\',\'HOAN_THANH\') AND h.id<>? AND h.kind'), (TuongThich::dung($rejected) ? '=\'REJECTED\'' : '<>\'REJECTED\'')), TuongThich::mang([$qcLineId, $excludeId])]), 0), 0), 'n');
};
$issueUsed = function ($c_4 = GiaTri::Thieu, $field = GiaTri::Thieu, $sourceLineId = GiaTri::Thieu, $excludeId_2 = GiaTri::Thieu) {
    if (TuongThich::dung(!TuongThich::dung(TuongThich::goi(TuongThich::mang(['order_line_id', 'material_request_line_id']), 'includes', [$field])))) {
        throw new \RuntimeException('INVALID_SOURCE_FIELD');
    }
    return TuongThich::lay(TuongThich::lay(TuongThich::lay(TuongThich::goi($c_4, 'execute', [TuongThich::toan('+', TuongThich::toan('+', 'SELECT COALESCE(SUM(l.qty_base),0) AS n FROM ChiTietPhieuXuat l JOIN PhieuXuatKho h ON h.id=l.issue_id WHERE l.', $field), '=? AND l.generation=h.allocation_generation AND (h.status=\'HOAN_THANH\' OR (h.status=\'DA_XAC_NHAN\' AND h.expires_at>SYSUTCDATETIME())) AND h.id<>?'), TuongThich::mang([$sourceLineId, $excludeId_2])]), 0), 0), 'n');
};
$issuePosted = function ($c_5 = GiaTri::Thieu, $field_2 = GiaTri::Thieu, $sourceLineId_2 = GiaTri::Thieu) {
    if (TuongThich::dung(!TuongThich::dung(TuongThich::goi(TuongThich::mang(['order_line_id', 'material_request_line_id']), 'includes', [$field_2])))) {
        throw new \RuntimeException('INVALID_SOURCE_FIELD');
    }
    return TuongThich::lay(TuongThich::lay(TuongThich::lay(TuongThich::goi($c_5, 'execute', [TuongThich::toan('+', TuongThich::toan('+', 'SELECT COALESCE(SUM(l.qty_base),0) AS n FROM ChiTietPhieuXuat l JOIN PhieuXuatKho h ON h.id=l.issue_id WHERE l.', $field_2), '=? AND l.generation=h.allocation_generation AND h.status=\'HOAN_THANH\''), TuongThich::mang([$sourceLineId_2])]), 0), 0), 'n');
};
$expiredIssues = function ($c_6 = GiaTri::Thieu, $warehouseId_3 = GiaTri::Thieu) {
    return TuongThich::lay(TuongThich::goi($c_6, 'execute', ['SELECT * FROM PhieuXuatKho WITH (UPDLOCK,HOLDLOCK,ROWLOCK) WHERE warehouse_id=? AND status=\'DA_XAC_NHAN\' AND expires_at<=SYSUTCDATETIME() ORDER BY id', TuongThich::mang([$warehouseId_3])]), 0);
};
$capacityFactor = function ($c_7 = GiaTri::Thieu, $warehouseId_4 = GiaTri::Thieu, $materialId = GiaTri::Thieu, $productId = GiaTri::Thieu) {
    return TuongThich::lay(TuongThich::lay(TuongThich::goi($c_7, 'execute', [TuongThich::toan('+', TuongThich::toan('+', 'SELECT f.* FROM HeSoChiemCho f WITH (HOLDLOCK,ROWLOCK) JOIN Kho k ON k.capacity_unit_id=f.capacity_unit_id WHERE k.id=? AND ', (TuongThich::dung($materialId) ? 'f.material_id=?' : 'f.product_id=?')), ' AND f.effective_at<=SYSUTCDATETIME() ORDER BY f.revision DESC OFFSET 0 ROWS FETCH NEXT 1 ROWS ONLY'), TuongThich::mang([$warehouseId_4, (TuongThich::dung($_giaTri5 = $materialId) ? $_giaTri5 : $productId)])]), 0), 0);
};
$page = function ($c_8 = GiaTri::Thieu, $table = GiaTri::Thieu, $principal = GiaTri::Thieu, $_giaTri6 = GiaTri::Thieu) {
    $_giaTri8 = (($_giaTri7 = $_giaTri6) === GiaTri::Thieu ? (object) [] : $_giaTri7);
    $page_2 = (($_giaTri9 = TuongThich::lay($_giaTri8, 'page')) === GiaTri::Thieu ? 1 : $_giaTri9);
    $pageSize = (($_giaTri10 = TuongThich::lay($_giaTri8, 'pageSize')) === GiaTri::Thieu ? 20 : $_giaTri10);
    $status = TuongThich::lay($_giaTri8, 'status');
    $kind_2 = TuongThich::lay($_giaTri8, 'kind');
    $warehouseId_5 = TuongThich::lay($_giaTri8, 'warehouseId');
    $allowedKinds = TuongThich::lay($_giaTri8, 'allowedKinds');
    $q = TuongThich::lay($_giaTri8, 'q');
    if (TuongThich::dung(!TuongThich::dung(TuongThich::goi(TuongThich::mang(['PhieuNhapKho', 'PhieuXuatKho']), 'includes', [$table])))) {
        throw new \RuntimeException('INVALID_DOCUMENT_TABLE');
    }
    $clauses = TuongThich::mang(['EXISTS(SELECT 1 AS present FROM TaiKhoan_Kho s WHERE s.warehouse_id=h.warehouse_id AND s.account_id=?)']);
    $params = TuongThich::mang([TuongThich::lay($principal, 'accountId')]);
    if (TuongThich::dung((TuongThich::dung($_giaTri11 = (TuongThich::dung($_giaTri12 = (TuongThich::bang($table, 'PhieuXuatKho'))) ? !TuongThich::dung(TuongThich::goi(TuongThich::lay($principal, 'permissions'), 'includes', ['issues.allocate'])) : $_giaTri12)) ? !TuongThich::dung(TuongThich::goi(TuongThich::lay($principal, 'permissions'), 'includes', ['issues.confirmAllocation'])) : $_giaTri11))) {
        TuongThich::goi($clauses, 'push', ['(h.kind<>\'MATERIAL\' OR EXISTS(SELECT 1 FROM PhanCongCapNguyenLieu a WHERE a.request_id=h.material_request_id AND a.warehouse_id=h.warehouse_id AND a.staff_id=?))']);
        TuongThich::goi($params, 'push', [TuongThich::lay($principal, 'accountId')]);
    }
    if (TuongThich::dung((TuongThich::dung($_giaTri13 = (TuongThich::dung($_giaTri14 = (TuongThich::bang($table, 'PhieuXuatKho'))) ? !TuongThich::dung(TuongThich::goi(TuongThich::lay($principal, 'permissions'), 'includes', ['issues.allocate'])) : $_giaTri14)) ? !TuongThich::dung(TuongThich::goi(TuongThich::lay($principal, 'permissions'), 'includes', ['issues.confirmAllocation'])) : $_giaTri13))) {
        TuongThich::goi($clauses, 'push', ['(h.kind<>\'MATERIAL\' OR h.status NOT IN (\'NHAP\',\'DA_PHAN_BO\'))']);
    }
    // Nhân viên: phiếu nhập thành phẩm / xuất bán chỉ hiện khi đã gửi và (nếu có phân công) được giao cho chính mình.
    $phanCongs = $table === 'PhieuNhapKho' ? [PhanCongNhapKho::class, PhanCongNhapHangTra::class, PhanCongNhapHangLoi::class, PhanCongNhapNguyenLieu::class] : [PhanCongXuatBan::class];
    foreach ($phanCongs as $phanCong) {
        if (!$phanCong::laQuanLy($principal)) {
            TuongThich::goi($clauses, 'push', [$phanCong::dieuKienDanhSach()]);
            TuongThich::goi($params, 'push', [TuongThich::lay($principal, 'accountId')]);
        }
    }
    $isIssue = TuongThich::bang($table, 'PhieuXuatKho');
    if ($isIssue && TuongThich::bang($status, 'DA_XAC_NHAN')) {
        TuongThich::goi($clauses, 'push', ['h.expires_at>SYSUTCDATETIME()']);
    }
    if (TuongThich::dung($allowedKinds)) {
        if (TuongThich::dung(!TuongThich::dung(TuongThich::lay($allowedKinds, 'length')))) {
            return (object) [
                'rows' => TuongThich::mang([]),
                'total' => 0,
            ];
        }
        TuongThich::goi($clauses, 'push', [TuongThich::toan('+', TuongThich::toan('+', 'h.kind IN (', TuongThich::goi(TuongThich::goi($allowedKinds, 'map', [function () {
            return '?';
        }]), 'join', [','])), ')')]);
        TuongThich::goi($params, 'push', [...TuongThich::phanTu($allowedKinds)]);
    }
    if ($isIssue && TuongThich::bang($status, 'HET_HAN')) {
        TuongThich::goi($clauses, 'push', ["(h.status='HET_HAN' OR (h.status='DA_XAC_NHAN' AND h.expires_at<=SYSUTCDATETIME()))"]);
    } elseif (TuongThich::dung($status)) {
        TuongThich::goi($clauses, 'push', ['h.status=?']);
        TuongThich::goi($params, 'push', [$status]);
    }
    if (TuongThich::dung($kind_2)) {
        TuongThich::goi($clauses, 'push', ['h.kind=?']);
        TuongThich::goi($params, 'push', [$kind_2]);
    }
    if (TuongThich::dung($warehouseId_5)) {
        TuongThich::goi($clauses, 'push', ['h.warehouse_id=?']);
        TuongThich::goi($params, 'push', [$warehouseId_5]);
    }
    if (TuongThich::dung($q)) {
        TuongThich::goi($clauses, 'push', ['UPPER(h.code) LIKE ? ESCAPE N\'~\'']);
        TuongThich::goi($params, 'push', [TuongThich::goi(CacMoDun::lay('shared/sql-pattern'), 'contains', [TuongThich::goi($q, 'toUpperCase', [])])]);
    }
    $from = TuongThich::toan('+', TuongThich::toan('+', TuongThich::toan('+', ' FROM ', $table), ' h WHERE '), TuongThich::goi($clauses, 'join', [' AND ']));
    $_giaTri18 = TuongThich::goi($c_8, 'execute', [TuongThich::toan('+', 'SELECT COUNT(*) AS n', $from), $params]);
    $_giaTri19 = TuongThich::lay($_giaTri18, 0);
    $count = TuongThich::lay($_giaTri19, 0);
    return (object) [
        'rows' => TuongThich::lay(TuongThich::goi($c_8, 'execute', [TuongThich::toan('+', TuongThich::toan('+', TuongThich::toan('+', TuongThich::toan('+', TuongThich::toan('+', TuongThich::toan('+', 'SELECT h.*', $from), ' ORDER BY h.id DESC OFFSET '), TuongThich::toan('*', TuongThich::toan('-', $page_2, 1), $pageSize)), ' ROWS FETCH NEXT '), TuongThich::chuyen('Number', [$pageSize])), ' ROWS ONLY'), $params]), 0),
        'total' => TuongThich::chuyen('Number', [TuongThich::lay($count, 'n')]),
    ];
};
$search = function ($c_9 = GiaTri::Thieu, $principal_2 = GiaTri::Thieu, $_giaTri20 = GiaTri::Thieu) {
    $_giaTri22 = (($_giaTri21 = $_giaTri20) === GiaTri::Thieu ? (object) [] : $_giaTri21);
    $page_3 = (($_giaTri23 = TuongThich::lay($_giaTri22, 'page')) === GiaTri::Thieu ? 1 : $_giaTri23);
    $pageSize_2 = (($_giaTri24 = TuongThich::lay($_giaTri22, 'pageSize')) === GiaTri::Thieu ? 20 : $_giaTri24);
    $warehouseId_6 = TuongThich::lay($_giaTri22, 'warehouseId');
    $locationId_2 = TuongThich::lay($_giaTri22, 'locationId');
    $lotId = TuongThich::lay($_giaTri22, 'lotId');
    $itemId_2 = TuongThich::lay($_giaTri22, 'itemId');
    $qualityBucket = TuongThich::lay($_giaTri22, 'qualityBucket');
    $status_2 = TuongThich::lay($_giaTri22, 'status');
    $lotKind = TuongThich::lay($_giaTri22, 'lotKind');
    $q_2 = TuongThich::lay($_giaTri22, 'q');
    $clauses_2 = TuongThich::mang(['EXISTS(SELECT 1 AS present FROM TaiKhoan_Kho a WHERE a.warehouse_id=v.warehouse_id AND a.account_id=?)']);
    $params_2 = TuongThich::mang([TuongThich::lay($principal_2, 'accountId')]);
    TuongThich::goi($clauses_2, 'push', ['NOT (v.status=\'LOCKED\' AND t.qty_on_hand=0 AND t.qty_reserved=0)']);
    foreach (TuongThich::lap(TuongThich::mang([TuongThich::mang([$warehouseId_6, 'v.warehouse_id=?']), TuongThich::mang([$locationId_2, 'v.id=?']), TuongThich::mang([$lotId, 'COALESCE(t.material_lot_id,t.product_lot_id)=?']), TuongThich::mang([$itemId_2, 'COALESCE(ml.material_id,pl.product_id)=?']), TuongThich::mang([(TuongThich::dung($_giaTri26 = $qualityBucket) ? $_giaTri26 : $status_2), 't.quality_bucket=?'])])) as $_giaTri25) {
        $_giaTri27 = $_giaTri25;
        $value = TuongThich::lay($_giaTri27, 0);
        $clause = TuongThich::lay($_giaTri27, 1);
        if (TuongThich::dung($value)) {
            TuongThich::goi($clauses_2, 'push', [$clause]);
            TuongThich::goi($params_2, 'push', [$value]);
        }
    }
    if (TuongThich::dung($lotKind)) {
        TuongThich::goi($clauses_2, 'push', ['t.lot_kind=?']);
        TuongThich::goi($params_2, 'push', [(TuongThich::dung((TuongThich::bang($lotKind, 'MATERIAL'))) ? 'M' : 'P')]);
    }
    if (TuongThich::dung($q_2)) {
        TuongThich::goi($clauses_2, 'push', ['(UPPER(COALESCE(m.code,p.code)) LIKE UPPER(?) ESCAPE N\'~\' OR UPPER(COALESCE(m.name,p.name)) LIKE UPPER(?) ESCAPE N\'~\' OR UPPER(COALESCE(ml.code,pl.code)) LIKE UPPER(?) ESCAPE N\'~\')']);
        TuongThich::goi($params_2, 'push', [...TuongThich::phanTu(TuongThich::goi(TuongThich::chuyen('Array', [3]), 'fill', [TuongThich::goi(CacMoDun::lay('shared/sql-pattern'), 'contains', [$q_2])]))]);
    }
    $from_2 = TuongThich::toan('+', ' FROM TonKho t JOIN ViTriLuuKho v ON v.id=t.location_id JOIN Kho k ON k.id=v.warehouse_id LEFT JOIN LoNguyenLieu ml ON ml.id=t.material_lot_id LEFT JOIN LoThanhPham pl ON pl.id=t.product_lot_id LEFT JOIN NguyenLieu m ON m.id=ml.material_id LEFT JOIN ThanhPham p ON p.id=pl.product_id WHERE ', TuongThich::goi($clauses_2, 'join', [' AND ']));
    $_giaTri28 = TuongThich::goi($c_9, 'execute', [TuongThich::toan('+', 'SELECT COUNT(*) AS n', $from_2), $params_2]);
    $_giaTri29 = TuongThich::lay($_giaTri28, 0);
    $count_2 = TuongThich::lay($_giaTri29, 0);
    $_giaTri30 = TuongThich::goi($c_9, 'execute', [TuongThich::toan('+', TuongThich::toan('+', TuongThich::toan('+', TuongThich::toan('+', TuongThich::toan('+', TuongThich::toan('+', 'SELECT t.*,v.warehouse_id,COALESCE(m.base_unit_id,p.base_unit_id) AS unit_id,COALESCE(ml.material_id,pl.product_id) AS item_id,COALESCE(m.code,p.code) AS item_code,COALESCE(m.name,p.name) AS item_name,COALESCE(ml.code,pl.code) AS lot_code,COALESCE(ml.expires_on,pl.expires_on) AS expires_on,(SELECT COALESCE(SUM(h.qty_initial-h.qty_consumed-h.qty_released),0) FROM DatGiuTon h WHERE h.balance_id=t.id AND h.status=\'ACTIVE\' AND h.expires_at>SYSUTCDATETIME()) AS active_reserved,CAST(CASE WHEN EXISTS(SELECT 1 AS present FROM KhoaViTriKiemKe x WHERE x.location_id=v.id AND x.expires_at>SYSUTCDATETIME()) THEN 1 ELSE 0 END AS bit) AS count_locked,CAST(CASE WHEN k.status=\'ACTIVE\' AND v.status=\'ACTIVE\' AND COALESCE(ml.status,pl.status)=\'ACTIVE\' AND NOT EXISTS(SELECT 1 AS present FROM KhoaViTriKiemKe x WHERE x.location_id=v.id AND x.expires_at>SYSUTCDATETIME()) THEN 1 ELSE 0 END AS bit) AS eligible', $from_2), ' ORDER BY v.warehouse_id,v.id,t.id OFFSET '), TuongThich::toan('*', TuongThich::toan('-', $page_3, 1), $pageSize_2)), ' ROWS FETCH NEXT '), TuongThich::chuyen('Number', [$pageSize_2])), ' ROWS ONLY'), $params_2]);
    $rows_2 = TuongThich::lay($_giaTri30, 0);
    return (object) [
        'rows' => $rows_2,
        'total' => TuongThich::chuyen('Number', [TuongThich::lay($count_2, 'n')]),
    ];
};
$receivedFromSource = function ($c_10 = GiaTri::Thieu, $kind_3 = GiaTri::Thieu, $sourceLineId_3 = GiaTri::Thieu) {
    $config = TuongThich::lay(TuongThich::lay(CacMoDun::lay('modules/qc/repository'), 'definitions'), $kind_3);
    $field_3 = TuongThich::lay((object) [
        'materialQc' => 'material_qc_line_id',
        'productQc' => 'product_qc_line_id',
        'returnQc' => 'return_qc_line_id',
    ], $kind_3);
    if (TuongThich::dung((TuongThich::dung($_giaTri31 = !TuongThich::dung($config)) ? $_giaTri31 : !TuongThich::dung($field_3)))) {
        throw new \RuntimeException('INVALID_QC_KIND');
    }
    return TuongThich::lay(TuongThich::lay(TuongThich::lay(TuongThich::goi($c_10, 'execute', [TuongThich::toan('+', TuongThich::toan('+', TuongThich::toan('+', TuongThich::toan('+', 'SELECT COALESCE(SUM(l.qty_base),0) AS n FROM ChiTietPhieuNhap l JOIN PhieuNhapKho h ON h.id=l.receipt_id JOIN ', TuongThich::lay($config, 'line')), ' q ON q.id=l.'), $field_3), ' WHERE q.source_line_id=? AND h.status=\'HOAN_THANH\' AND l.generation=h.allocation_generation'), TuongThich::mang([$sourceLineId_3])]), 0), 0), 'n');
};
$base = CacMoDun::lay('shared/business-repository');
return (object) [
    ...TuongThich::thuocTinh($base),
    'occupied' => $occupied,
    'candidates' => $candidates,
    'receiptUsed' => $receiptUsed,
    'issueUsed' => $issueUsed,
    'issuePosted' => $issuePosted,
    'expiredIssues' => $expiredIssues,
    'capacityFactor' => $capacityFactor,
    'page' => $page,
    'search' => $search,
    'receivedFromSource' => $receivedFromSource,
];
