<?php
declare(strict_types=1);

namespace Kho;

// Chuyển từ backend/src/modules/reports/repository.js.
$ledger = function ($c = GiaTri::Thieu, $principal = GiaTri::Thieu, $_giaTri1 = GiaTri::Thieu) {
    $_giaTri3 = (($_giaTri2 = $_giaTri1) === GiaTri::Thieu ? (object) [] : $_giaTri2);
    $page = (($_giaTri4 = TuongThich::lay($_giaTri3, 'page')) === GiaTri::Thieu ? 1 : $_giaTri4);
    $pageSize = (($_giaTri5 = TuongThich::lay($_giaTri3, 'pageSize')) === GiaTri::Thieu ? 20 : $_giaTri5);
    $warehouseId = TuongThich::lay($_giaTri3, 'warehouseId');
    $lotId = TuongThich::lay($_giaTri3, 'lotId');
    $lotCode = TuongThich::lay($_giaTri3, 'lotCode');
    $itemId = TuongThich::lay($_giaTri3, 'itemId');
    $from = TuongThich::lay($_giaTri3, 'from');
    $to = TuongThich::lay($_giaTri3, 'to');
    $status = TuongThich::lay($_giaTri3, 'status');
    $clauses = TuongThich::mang(['EXISTS(SELECT 1 AS present FROM TaiKhoan_Kho a WHERE a.warehouse_id=v.warehouse_id AND a.account_id=?)']);
    $params = TuongThich::mang([TuongThich::lay($principal, 'accountId')]);
    foreach (TuongThich::lap(TuongThich::mang([TuongThich::mang([$warehouseId, 'v.warehouse_id=?']), TuongThich::mang([$lotId, 'COALESCE(t.material_lot_id,t.product_lot_id)=?']), TuongThich::mang([$itemId, 'COALESCE(ml.material_id,pl.product_id)=?']), TuongThich::mang([$status, 't.quality_bucket=?'])])) as $_giaTri6) {
        $_giaTri7 = $_giaTri6;
        $value = TuongThich::lay($_giaTri7, 0);
        $sql = TuongThich::lay($_giaTri7, 1);
        if (TuongThich::dung($value)) {
            TuongThich::goi($clauses, 'push', [$sql]);
            TuongThich::goi($params, 'push', [$value]);
        }
    }
    if (is_string($lotCode) && trim($lotCode) !== '') {
        TuongThich::goi($clauses, 'push', ['UPPER(COALESCE(ml.code,pl.code))=UPPER(?)']);
        TuongThich::goi($params, 'push', [trim($lotCode)]);
    }
    if (TuongThich::dung($from)) {
        TuongThich::goi($clauses, 'push', ['l.created_at>=DATEADD(hour,-7,CONVERT(datetime2(3),?))']);
        TuongThich::goi($params, 'push', [$from]);
    }
    if (TuongThich::dung($to)) {
        TuongThich::goi($clauses, 'push', ['l.created_at<DATEADD(day,1,DATEADD(hour,-7,CONVERT(datetime2(3),?)))']);
        TuongThich::goi($params, 'push', [$to]);
    }
    $joins = TuongThich::toan('+', ' FROM LichSuBienDongTon l JOIN TonKho t ON t.id=l.balance_id JOIN ViTriLuuKho v ON v.id=t.location_id JOIN StockPosting p ON p.id=l.posting_id LEFT JOIN LoNguyenLieu ml ON ml.id=t.material_lot_id LEFT JOIN LoThanhPham pl ON pl.id=t.product_lot_id LEFT JOIN NguyenLieu nl ON nl.id=ml.material_id LEFT JOIN ThanhPham tp ON tp.id=pl.product_id WHERE ', TuongThich::goi($clauses, 'join', [' AND ']));
    $_giaTri8 = TuongThich::goi($c, 'execute', [TuongThich::toan('+', 'SELECT COUNT(*) AS n', $joins), $params]);
    $_giaTri9 = TuongThich::lay($_giaTri8, 0);
    $count = TuongThich::lay($_giaTri9, 0);
    $_giaTri10 = TuongThich::goi($c, 'execute', [TuongThich::toan('+', TuongThich::toan('+', TuongThich::toan('+', TuongThich::toan('+', TuongThich::toan('+', TuongThich::toan('+', 'SELECT l.*,v.warehouse_id,t.location_id,COALESCE(t.material_lot_id,t.product_lot_id) AS lot_id,COALESCE(ml.code,pl.code) AS lot_code,COALESCE(ml.expires_on,pl.expires_on) AS expires_on,COALESCE(nl.base_unit_id,tp.base_unit_id) AS unit_id,p.created_by_id AS actor_id,t.material_lot_id,t.product_lot_id,t.quality_bucket,p.receipt_id,p.issue_id,p.return_reception_id,p.adjustment_id,p.disposition_id,p.transfer_id,(SELECT code FROM PhieuNhapKho WHERE id=p.receipt_id) AS receipt_code,(SELECT code FROM PhieuXuatKho WHERE id=p.issue_id) AS issue_code,(SELECT code FROM PhieuChuyenViTri WHERE id=p.transfer_id) AS transfer_code', $joins), ' ORDER BY l.created_at DESC,l.id DESC OFFSET '), TuongThich::toan('*', TuongThich::toan('-', $page, 1), $pageSize)), ' ROWS FETCH NEXT '), TuongThich::chuyen('Number', [$pageSize])), ' ROWS ONLY'), $params]);
    $rows = TuongThich::lay($_giaTri10, 0);
    return (object) [
        'rows' => $rows,
        'total' => TuongThich::chuyen('Number', [TuongThich::lay($count, 'n')]),
    ];
};
$balances = function ($c_2 = GiaTri::Thieu, $principal_2 = GiaTri::Thieu, $warehouseId_2 = GiaTri::Thieu) {
    return TuongThich::lay(TuongThich::goi($c_2, 'execute', [TuongThich::toan('+', TuongThich::toan('+', 'SELECT t.*,v.warehouse_id,CAST(CASE WHEN k.status=\'ACTIVE\' AND v.status=\'ACTIVE\' AND COALESCE(m.status,p.status)=\'ACTIVE\' AND NOT EXISTS(SELECT 1 AS present FROM KhoaViTriKiemKe x WHERE x.location_id=v.id AND x.expires_at>SYSUTCDATETIME()) THEN 1 ELSE 0 END AS bit) AS eligible,COALESCE(m.material_id,p.product_id) AS item_id,COALESCE(m.code,p.code) AS lot_code,COALESCE(m.expires_on,p.expires_on) AS expires_on,COALESCE(n.base_unit_id,f.base_unit_id) AS unit_id,(SELECT MAX(l.created_at) FROM LichSuBienDongTon l WHERE l.balance_id=t.id) AS last_movement_at,(SELECT COALESCE(SUM(h.qty_initial-h.qty_consumed-h.qty_released),0) FROM DatGiuTon h WHERE h.balance_id=t.id AND h.status=\'ACTIVE\' AND h.expires_at>SYSUTCDATETIME()) AS active_reserved FROM TonKho t JOIN ViTriLuuKho v ON v.id=t.location_id JOIN Kho k ON k.id=v.warehouse_id LEFT JOIN LoNguyenLieu m ON m.id=t.material_lot_id LEFT JOIN LoThanhPham p ON p.id=t.product_lot_id LEFT JOIN NguyenLieu n ON n.id=m.material_id LEFT JOIN ThanhPham f ON f.id=p.product_id WHERE EXISTS(SELECT 1 AS present FROM TaiKhoan_Kho s WHERE s.warehouse_id=v.warehouse_id AND s.account_id=?)', (TuongThich::dung($warehouseId_2) ? ' AND v.warehouse_id=?' : '')), ' ORDER BY v.warehouse_id,t.id'), TuongThich::mang([TuongThich::lay($principal_2, 'accountId'), ...TuongThich::phanTu((TuongThich::dung($warehouseId_2) ? TuongThich::mang([$warehouseId_2]) : TuongThich::mang([])))])]), 0);
};
$rules = function ($c_3 = GiaTri::Thieu, $actor = GiaTri::Thieu, $warehouseId_3 = GiaTri::Thieu) {
    return TuongThich::lay(TuongThich::goi($c_3, 'execute', [TuongThich::toan('+', TuongThich::toan('+', 'SELECT r.* FROM CauHinhNghiepVu r WHERE EXISTS(SELECT 1 AS present FROM TaiKhoan_Kho s WHERE s.warehouse_id=r.warehouse_id AND s.account_id=?) AND NOT EXISTS(SELECT 1 AS present FROM CauHinhNghiepVu n WHERE n.warehouse_id=r.warehouse_id AND n.item_kind=r.item_kind AND n.item_key=r.item_key AND n.revision>r.revision)', (TuongThich::dung($warehouseId_3) ? ' AND r.warehouse_id=?' : '')), ' ORDER BY r.warehouse_id,r.id'), TuongThich::mang([$actor, ...TuongThich::phanTu((TuongThich::dung($warehouseId_3) ? TuongThich::mang([$warehouseId_3]) : TuongThich::mang([])))])]), 0);
};
$variances = function ($c_4 = GiaTri::Thieu, $principal_3 = GiaTri::Thieu, $_giaTri11 = GiaTri::Thieu) {
    $_giaTri13 = (($_giaTri12 = $_giaTri11) === GiaTri::Thieu ? (object) [] : $_giaTri12);
    $page_2 = (($_giaTri14 = TuongThich::lay($_giaTri13, 'page')) === GiaTri::Thieu ? 1 : $_giaTri14);
    $pageSize_2 = (($_giaTri15 = TuongThich::lay($_giaTri13, 'pageSize')) === GiaTri::Thieu ? 20 : $_giaTri15);
    $warehouseId_4 = TuongThich::lay($_giaTri13, 'warehouseId');
    $locationId = TuongThich::lay($_giaTri13, 'locationId');
    $itemId_2 = TuongThich::lay($_giaTri13, 'itemId');
    $lotId_2 = TuongThich::lay($_giaTri13, 'lotId');
    $status_2 = TuongThich::lay($_giaTri13, 'status');
    $from_2 = TuongThich::lay($_giaTri13, 'from');
    $to_2 = TuongThich::lay($_giaTri13, 'to');
    $clauses_2 = TuongThich::mang(['EXISTS(SELECT 1 AS present FROM TaiKhoan_Kho s WHERE s.warehouse_id=h.warehouse_id AND s.account_id=?)']);
    $params_2 = TuongThich::mang([TuongThich::lay($principal_3, 'accountId')]);
    foreach (TuongThich::lap(TuongThich::mang([TuongThich::mang([$warehouseId_4, 'h.warehouse_id=?']), TuongThich::mang([$locationId, 'v.location_id=?']), TuongThich::mang([$itemId_2, 'COALESCE(m.material_id,p.product_id)=?']), TuongThich::mang([$lotId_2, 'COALESCE(v.material_lot_id,v.product_lot_id)=?']), TuongThich::mang([$status_2, 'v.status=?'])])) as $_giaTri16) {
        $_giaTri17 = $_giaTri16;
        $value_2 = TuongThich::lay($_giaTri17, 0);
        $sql_2 = TuongThich::lay($_giaTri17, 1);
        if (TuongThich::dung($value_2)) {
            TuongThich::goi($clauses_2, 'push', [$sql_2]);
            TuongThich::goi($params_2, 'push', [$value_2]);
        }
    }
    if (TuongThich::dung($from_2)) {
        TuongThich::goi($clauses_2, 'push', ['h.cutoff_at>=DATEADD(hour,-7,CONVERT(datetime2(3),?))']);
        TuongThich::goi($params_2, 'push', [$from_2]);
    }
    if (TuongThich::dung($to_2)) {
        TuongThich::goi($clauses_2, 'push', ['h.cutoff_at<DATEADD(day,1,DATEADD(hour,-7,CONVERT(datetime2(3),?)))']);
        TuongThich::goi($params_2, 'push', [$to_2]);
    }
    $joins_2 = TuongThich::toan('+', ' FROM ChiTietKiemKe v JOIN BienBanKiemKe h ON h.id=v.stocktake_id LEFT JOIN LoNguyenLieu m ON m.id=v.material_lot_id LEFT JOIN LoThanhPham p ON p.id=v.product_lot_id LEFT JOIN XuLyChenhLech x ON x.stocktake_line_id=v.id WHERE ', TuongThich::goi($clauses_2, 'join', [' AND ']));
    $_giaTri18 = TuongThich::goi($c_4, 'execute', [TuongThich::toan('+', 'SELECT COUNT(*) AS n', $joins_2), $params_2]);
    $_giaTri19 = TuongThich::lay($_giaTri18, 0);
    $count_2 = TuongThich::lay($_giaTri19, 0);
    return (object) [
        'rows' => TuongThich::lay(TuongThich::goi($c_4, 'execute', [TuongThich::toan('+', TuongThich::toan('+', TuongThich::toan('+', TuongThich::toan('+', TuongThich::toan('+', TuongThich::toan('+', 'SELECT v.*,h.warehouse_id,h.code AS stocktake_code,h.cutoff_at,x.reason,COALESCE(m.material_id,p.product_id) AS item_id,COALESCE(v.material_lot_id,v.product_lot_id) AS lot_id', $joins_2), ' ORDER BY v.id DESC OFFSET '), TuongThich::toan('*', TuongThich::toan('-', $page_2, 1), $pageSize_2)), ' ROWS FETCH NEXT '), TuongThich::chuyen('Number', [$pageSize_2])), ' ROWS ONLY'), $params_2]), 0),
        'total' => TuongThich::chuyen('Number', [TuongThich::lay($count_2, 'n')]),
    ];
};
$inventoryPeriod = function ($c_5 = GiaTri::Thieu, $principal_4 = GiaTri::Thieu, $_giaTri20 = GiaTri::Thieu) {
    $_giaTri22 = (($_giaTri21 = $_giaTri20) === GiaTri::Thieu ? (object) [] : $_giaTri21);
    $from_3 = TuongThich::lay($_giaTri22, 'from');
    $to_3 = TuongThich::lay($_giaTri22, 'to');
    $warehouseId_5 = TuongThich::lay($_giaTri22, 'warehouseId');
    $itemId_3 = TuongThich::lay($_giaTri22, 'itemId');
    $lotId_3 = TuongThich::lay($_giaTri22, 'lotId');
    $status_3 = TuongThich::lay($_giaTri22, 'status');
    $clauses_3 = TuongThich::mang(['EXISTS(SELECT 1 AS present FROM TaiKhoan_Kho a WHERE a.warehouse_id=v.warehouse_id AND a.account_id=?)', 'l.created_at<DATEADD(day,1,DATEADD(hour,-7,CONVERT(datetime2(3),?)))']);
    $params_3 = TuongThich::mang([TuongThich::lay($principal_4, 'accountId'), $to_3]);
    foreach (TuongThich::lap(TuongThich::mang([TuongThich::mang([$warehouseId_5, 'v.warehouse_id=?']), TuongThich::mang([$itemId_3, 'COALESCE(m.material_id,p.product_id)=?']), TuongThich::mang([$lotId_3, 'COALESCE(t.material_lot_id,t.product_lot_id)=?']), TuongThich::mang([$status_3, 't.quality_bucket=?'])])) as $_giaTri23) {
        $_giaTri24 = $_giaTri23;
        $value_3 = TuongThich::lay($_giaTri24, 0);
        $sql_3 = TuongThich::lay($_giaTri24, 1);
        if (TuongThich::dung($value_3)) {
            TuongThich::goi($clauses_3, 'push', [$sql_3]);
            TuongThich::goi($params_3, 'push', [$value_3]);
        }
    }
    $start = 'DATEADD(hour,-7,CONVERT(datetime2(3),?))';
    $_giaTri25 = TuongThich::goi($c_5, 'execute', [TuongThich::toan('+', TuongThich::toan('+', TuongThich::toan('+', TuongThich::toan('+', TuongThich::toan('+', TuongThich::toan('+', TuongThich::toan('+', TuongThich::toan('+', TuongThich::toan('+', TuongThich::toan('+', TuongThich::toan('+', TuongThich::toan('+', 'SELECT v.warehouse_id,t.lot_kind,COALESCE(m.material_id,p.product_id) AS item_id,COALESCE(n.base_unit_id,f.base_unit_id) AS unit_id,t.quality_bucket,', 'SUM(CASE WHEN l.created_at<'), $start), ' THEN l.quantity_delta ELSE 0 END) AS opening_base,'), 'SUM(CASE WHEN l.created_at>='), $start), ' AND l.quantity_delta>0 THEN l.quantity_delta ELSE 0 END) AS increases_base,'), 'SUM(CASE WHEN l.created_at>='), $start), ' AND l.quantity_delta<0 THEN -l.quantity_delta ELSE 0 END) AS decreases_base,SUM(l.quantity_delta) AS closing_base'), ' FROM LichSuBienDongTon l JOIN TonKho t ON t.id=l.balance_id JOIN ViTriLuuKho v ON v.id=t.location_id LEFT JOIN LoNguyenLieu m ON m.id=t.material_lot_id LEFT JOIN LoThanhPham p ON p.id=t.product_lot_id LEFT JOIN NguyenLieu n ON n.id=m.material_id LEFT JOIN ThanhPham f ON f.id=p.product_id WHERE '), TuongThich::goi($clauses_3, 'join', [' AND '])), ' GROUP BY v.warehouse_id,t.lot_kind,COALESCE(m.material_id,p.product_id),COALESCE(n.base_unit_id,f.base_unit_id),t.quality_bucket ORDER BY v.warehouse_id,t.lot_kind,item_id,t.quality_bucket'), TuongThich::mang([$from_3, $from_3, $from_3, ...TuongThich::phanTu($params_3)])]);
    $rows_2 = TuongThich::lay($_giaTri25, 0);
    return $rows_2;
};
$base = CacMoDun::lay('shared/business-repository');
return (object) [
    ...TuongThich::thuocTinh($base),
    'ledger' => $ledger,
    'balances' => $balances,
    'rules' => $rules,
    'variances' => $variances,
    'inventoryPeriod' => $inventoryPeriod,
];
