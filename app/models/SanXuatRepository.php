<?php
declare(strict_types=1);

namespace Kho;

// Chuyển từ backend/src/modules/production/repository.js.
$planned = function ($c = GiaTri::Thieu, $orderLineId = GiaTri::Thieu, $excludePlanId = GiaTri::Thieu) {
    $excludePlanId = (($_giaTri1 = $excludePlanId) === GiaTri::Thieu ? '0' : $_giaTri1);
    return TuongThich::lay(TuongThich::lay(TuongThich::lay(TuongThich::goi($c, 'execute', ['SELECT COALESCE(SUM(l.qty_base),0) AS n FROM ChiTietKeHoachSanXuat l JOIN KeHoachSanXuat p ON p.id=l.plan_id WHERE l.order_line_id=? AND p.id<>? AND p.status NOT IN (\'TU_CHOI\',\'HUY\')', TuongThich::mang([$orderLineId, $excludePlanId])]), 0), 0), 'n');
};
$calendar = function ($c_2 = GiaTri::Thieu, $workshop = GiaTri::Thieu, $product = GiaTri::Thieu, $start = GiaTri::Thieu, $end = GiaTri::Thieu) {
    return TuongThich::lay(TuongThich::goi($c_2, 'execute', ['SELECT * FROM LichNangLucXuong WITH (UPDLOCK,HOLDLOCK,ROWLOCK) WHERE workshop_id=? AND product_id=? AND business_date BETWEEN ? AND ? ORDER BY business_date,id', TuongThich::mang([$workshop, $product, $start, $end])]), 0);
};
$scheduled = function ($c_3 = GiaTri::Thieu, $calendarId = GiaTri::Thieu) {
    return TuongThich::lay(TuongThich::lay(TuongThich::lay(TuongThich::goi($c_3, 'execute', ['SELECT COALESCE(SUM(s.qty_base),0) AS n FROM PhanBoLichSanXuat s JOIN ChiTietKeHoachSanXuat l ON l.id=s.plan_line_id JOIN KeHoachSanXuat p ON p.id=l.plan_id WHERE s.calendar_id=? AND p.status NOT IN (\'TU_CHOI\',\'HUY\')', TuongThich::mang([$calendarId])]), 0), 0), 'n');
};
$plans = function ($c_4 = GiaTri::Thieu, $principal = GiaTri::Thieu, $_giaTri2 = GiaTri::Thieu) {
    $_giaTri4 = (($_giaTri3 = $_giaTri2) === GiaTri::Thieu ? (object) [] : $_giaTri3);
    $page = (($_giaTri5 = TuongThich::lay($_giaTri4, 'page')) === GiaTri::Thieu ? 1 : $_giaTri5);
    $pageSize = (($_giaTri6 = TuongThich::lay($_giaTri4, 'pageSize')) === GiaTri::Thieu ? 20 : $_giaTri6);
    $status = TuongThich::lay($_giaTri4, 'status');
    $q = TuongThich::lay($_giaTri4, 'q');
    $criteria = TuongThich::toan('+', (TuongThich::dung($status) ? ' AND p.status=?' : ' AND p.status<>\'HUY\''), (TuongThich::dung($q) ? ' AND UPPER(p.code) LIKE ? ESCAPE N\'~\'' : ''));
    $params = TuongThich::mang([TuongThich::lay($principal, 'accountId'), ...TuongThich::phanTu((TuongThich::dung($status) ? TuongThich::mang([$status]) : TuongThich::mang([]))), ...TuongThich::phanTu((TuongThich::dung($q) ? TuongThich::mang([TuongThich::goi(CacMoDun::lay('shared/sql-pattern'), 'contains', [TuongThich::goi($q, 'toUpperCase', [])])]) : TuongThich::mang([])))]);
    $filter = (TuongThich::dung(TuongThich::goi(CacMoDun::lay('modules/production/workshop-access'), 'workshopReader', [$principal])) ? 'EXISTS(SELECT 1 FROM ChiTietKeHoachSanXuat l JOIN TaiKhoan_Xuong s ON s.workshop_id=l.workshop_id WHERE l.plan_id=p.id AND s.account_id=?)' : 'EXISTS (SELECT 1 AS present FROM ChiTietKeHoachSanXuat l WHERE l.plan_id=p.id) AND NOT EXISTS (SELECT 1 AS present FROM ChiTietKeHoachSanXuat l WHERE l.plan_id=p.id AND NOT EXISTS (SELECT 1 AS present FROM TaiKhoan_Xuong s WHERE s.workshop_id=l.workshop_id AND s.account_id=?))');
    $_giaTri7 = TuongThich::goi($c_4, 'execute', [TuongThich::toan('+', TuongThich::toan('+', 'SELECT COUNT(*) AS n FROM KeHoachSanXuat p WHERE ', $filter), $criteria), $params]);
    $_giaTri8 = TuongThich::lay($_giaTri7, 0);
    $count = TuongThich::lay($_giaTri8, 0);
    $_giaTri9 = TuongThich::goi($c_4, 'execute', [TuongThich::toan('+', TuongThich::toan('+', TuongThich::toan('+', TuongThich::toan('+', TuongThich::toan('+', TuongThich::toan('+', TuongThich::toan('+', 'SELECT p.* FROM KeHoachSanXuat p WHERE ', $filter), $criteria), ' ORDER BY p.id DESC OFFSET '), TuongThich::toan('*', TuongThich::toan('-', $page, 1), $pageSize)), ' ROWS FETCH NEXT '), TuongThich::chuyen('Number', [$pageSize])), ' ROWS ONLY'), $params]);
    $rows = TuongThich::lay($_giaTri9, 0);
    return (object) [
        'rows' => $rows,
        'total' => TuongThich::chuyen('Number', [TuongThich::lay($count, 'n')]),
    ];
};
$available = function ($c_5 = GiaTri::Thieu, $materialId = GiaTri::Thieu, $actor = GiaTri::Thieu) {
    $_giaTri10 = TuongThich::goi($c_5, 'execute', ['SELECT COUNT(*) AS n FROM information_schema.TABLES WHERE TABLE_CATALOG=DB_NAME() AND TABLE_SCHEMA=\'dbo\' AND TABLE_NAME=\'TonKho\'']);
    $_giaTri11 = TuongThich::lay($_giaTri10, 0);
    $exists = TuongThich::lay($_giaTri11, 0);
    if (TuongThich::dung(!TuongThich::dung(TuongThich::chuyen('Number', [TuongThich::lay($exists, 'n')])))) {
        return '0.000000';
    }
    return TuongThich::lay(TuongThich::lay(TuongThich::lay(TuongThich::goi($c_5, 'execute', ['SELECT COALESCE(SUM(t.qty_on_hand-t.qty_reserved),0) AS n FROM TonKho t JOIN LoNguyenLieu l ON l.id=t.material_lot_id JOIN ViTriLuuKho v ON v.id=t.location_id JOIN Kho k ON k.id=v.warehouse_id JOIN TaiKhoan_Kho s ON s.warehouse_id=k.id AND s.account_id=? WHERE l.material_id=? AND l.status=\'ACTIVE\' AND (l.expires_on IS NULL OR l.expires_on>=CONVERT(date,DATEADD(hour,7,SYSUTCDATETIME()))) AND t.quality_bucket=\'DAT\' AND v.status=\'ACTIVE\' AND k.status=\'ACTIVE\' AND NOT EXISTS(SELECT 1 AS present FROM KhoaViTriKiemKe x WHERE x.location_id=v.id AND x.expires_at>SYSUTCDATETIME())', TuongThich::mang([$actor, $materialId])]), 0), 0), 'n');
};
$demandUsage = function ($c_6 = GiaTri::Thieu, $demandId = GiaTri::Thieu) {
    $_giaTri12 = TuongThich::goi($c_6, 'execute', ['SELECT COUNT(*) AS n FROM information_schema.TABLES WHERE TABLE_CATALOG=DB_NAME() AND TABLE_SCHEMA=\'dbo\' AND TABLE_NAME IN (\'PhieuXuatKho\',\'ChiTietPhieuXuat\',\'DatGiuTon\')']);
    $_giaTri13 = TuongThich::lay($_giaTri12, 0);
    $schema = TuongThich::lay($_giaTri13, 0);
    if (TuongThich::dung((TuongThich::bang(TuongThich::chuyen('Number', [TuongThich::lay($schema, 'n')]), 0)))) {
        return (object) [
            'issued' => '0.000000',
            'held' => '0.000000',
        ];
    }
    if (TuongThich::dung((!TuongThich::bang(TuongThich::chuyen('Number', [TuongThich::lay($schema, 'n')]), 3)))) {
        throw new LoiHttp(503, 'MIGRATION_REQUIRED', 'Schema inventory chưa được triển khai đầy đủ.');
    }
    $_giaTri14 = TuongThich::goi($c_6, 'execute', ['SELECT COALESCE(SUM(l.qty_base),0) AS n FROM ChiTietPhieuXuat l JOIN PhieuXuatKho h ON h.id=l.issue_id JOIN ChiTietYeuCauXuatNL r ON r.id=l.material_request_line_id WHERE r.demand_id=? AND h.status=\'HOAN_THANH\' AND l.generation=h.allocation_generation', TuongThich::mang([$demandId])]);
    $_giaTri15 = TuongThich::lay($_giaTri14, 0);
    $issued = TuongThich::lay($_giaTri15, 0);
    $_giaTri16 = TuongThich::goi($c_6, 'execute', ['SELECT COALESCE(SUM(qty_initial-qty_consumed-qty_released),0) AS n FROM DatGiuTon WHERE demand_id=? AND status=\'ACTIVE\' AND expires_at>SYSUTCDATETIME()', TuongThich::mang([$demandId])]);
    $_giaTri17 = TuongThich::lay($_giaTri16, 0);
    $held = TuongThich::lay($_giaTri17, 0);
    return (object) [
        'issued' => TuongThich::lay($issued, 'n'),
        'held' => TuongThich::lay($held, 'n'),
    ];
};
$clearPendingLines = function ($c_7 = GiaTri::Thieu, $planId = GiaTri::Thieu) {
    $_giaTri18 = TuongThich::goi($c_7, 'execute', [('SELECT
 (SELECT COUNT(*) FROM NhuCauNguyenLieuKHSX n JOIN ChiTietKeHoachSanXuat l ON l.id=n.plan_line_id WHERE l.plan_id=?) +
 (SELECT COUNT(*) FROM DonMuaNguyenLieu WHERE plan_id=?) +
 (SELECT COUNT(*) FROM PhieuXuatKhoNguyenLieu r JOIN ChiTietKeHoachSanXuat l ON l.id=r.plan_line_id WHERE l.plan_id=?) +
 (SELECT COUNT(*) FROM PhieuNhapKhoThanhPham r JOIN ChiTietKeHoachSanXuat l ON l.id=r.plan_line_id WHERE l.plan_id=?) +
 (SELECT COUNT(*) FROM ChiTietYeuCauNhapTP r JOIN ChiTietKeHoachSanXuat l ON l.id=r.plan_line_id WHERE l.plan_id=?) AS n'), TuongThich::goi(TuongThich::chuyen('Array', [5]), 'fill', [$planId])]);
    $_giaTri19 = TuongThich::lay($_giaTri18, 0);
    $dependencies = TuongThich::lay($_giaTri19, 0);
    if (TuongThich::dung(TuongThich::chuyen('Number', [TuongThich::lay($dependencies, 'n')]))) {
        TuongThich::goi(CacMoDun::lay('shared/business-context'), 'fail', [409, 'PLAN_HAS_DEPENDENCIES', 'Kế hoạch đã có dữ liệu phụ thuộc, không thể sửa.']);
    }
    TuongThich::goi($c_7, 'execute', ['DELETE a FROM PhanBoLichSanXuat a JOIN ChiTietKeHoachSanXuat l ON l.id=a.plan_line_id WHERE l.plan_id=?', TuongThich::mang([$planId])]);
    TuongThich::goi($c_7, 'execute', ['DELETE FROM ChiTietKeHoachSanXuat WHERE plan_id=?', TuongThich::mang([$planId])]);
};
$lastEditor = function ($c_8 = GiaTri::Thieu, $planId_2 = GiaTri::Thieu) {
    return TuongThich::lay(TuongThich::lay(TuongThich::lay(TuongThich::goi($c_8, 'execute', ['SELECT TOP(1) actor_id FROM AuditLog WHERE target_type=\'KeHoachSanXuat\' AND target_id=? AND action=\'plans.update\' ORDER BY id DESC', TuongThich::mang([$planId_2])]), 0), 0), 'actor_id');
};
$queueCandidates = function ($c_9 = GiaTri::Thieu, $principal_2 = GiaTri::Thieu, $audience = GiaTri::Thieu) {
    if (TuongThich::dung((TuongThich::bang($audience, 'PURCHASING')))) {
        return TuongThich::lay(TuongThich::goi($c_9, 'execute', ['SELECT p.* FROM KeHoachSanXuat p WHERE p.status IN (\'DA_DUYET\',\'DANG_THUC_HIEN\') AND EXISTS(SELECT 1 FROM ChiTietKeHoachSanXuat l JOIN NhuCauNguyenLieuKHSX n ON n.plan_line_id=l.id WHERE l.plan_id=p.id) ORDER BY p.id DESC']), 0);
    }
    if (TuongThich::dung((TuongThich::bang($audience, 'WORKSHOP')))) {
        return TuongThich::lay(TuongThich::goi($c_9, 'execute', ['SELECT p.* FROM KeHoachSanXuat p WHERE p.status IN (\'DA_DUYET\',\'DANG_THUC_HIEN\') AND EXISTS(SELECT 1 FROM ChiTietKeHoachSanXuat l JOIN TaiKhoan_Xuong s ON s.workshop_id=l.workshop_id WHERE l.plan_id=p.id AND s.account_id=?) ORDER BY p.id DESC', TuongThich::mang([TuongThich::lay($principal_2, 'accountId')])]), 0);
    }
    $states = (TuongThich::dung((TuongThich::bang($audience, 'PLANNING'))) ? '(\'TU_CHOI\')' : '(\'DA_DUYET\',\'DANG_THUC_HIEN\')');
    return TuongThich::lay(TuongThich::goi($c_9, 'execute', [('SELECT p.* FROM KeHoachSanXuat p WHERE p.status IN ' . TuongThich::chuoi($states) . '
 AND EXISTS(SELECT 1 FROM ChiTietKeHoachSanXuat l WHERE l.plan_id=p.id)
 AND NOT EXISTS(SELECT 1 FROM ChiTietKeHoachSanXuat l WHERE l.plan_id=p.id AND NOT EXISTS(SELECT 1 FROM TaiKhoan_Xuong s WHERE s.workshop_id=l.workshop_id AND s.account_id=?)) ORDER BY p.id DESC'), TuongThich::mang([TuongThich::lay($principal_2, 'accountId')])]), 0);
};
$pendingPurchase = function ($c_10 = GiaTri::Thieu, $demandId_2 = GiaTri::Thieu) {
    return TuongThich::lay(TuongThich::lay(TuongThich::lay(TuongThich::goi($c_10, 'execute', ['SELECT COALESCE(SUM(a.qty_base),0) AS n FROM PhanBoMuaChoNhuCau a JOIN ChiTietDonMuaNguyenLieu l ON l.id=a.purchase_line_id JOIN DonMuaNguyenLieu p ON p.id=l.purchase_id WHERE a.demand_id=? AND p.status IN (\'NHAP\',\'CHO_DUYET\')', TuongThich::mang([$demandId_2])]), 0), 0), 'n');
};
$base = CacMoDun::lay('shared/business-repository');
return (object) [
    ...TuongThich::thuocTinh($base),
    'planned' => $planned,
    'calendar' => $calendar,
    'scheduled' => $scheduled,
    'plans' => $plans,
    'available' => $available,
    'demandUsage' => $demandUsage,
    'clearPendingLines' => $clearPendingLines,
    'lastEditor' => $lastEditor,
    'queueCandidates' => $queueCandidates,
    'pendingPurchase' => $pendingPurchase,
];
