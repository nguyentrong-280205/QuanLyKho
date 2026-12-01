<?php
declare(strict_types=1);

namespace Kho;

// Chuyển từ backend/src/modules/production/forecast-repository.js.
$warehouses = function ($c = GiaTri::Thieu, $req = GiaTri::Thieu) use (&$base) {
    foreach (TuongThich::lap(TuongThich::goi(TuongThich::mang([...TuongThich::phanTu(TuongThich::lay(TuongThich::lay($req, 'principal'), 'warehouseIds'))]), 'sort', [function ($a = GiaTri::Thieu, $b = GiaTri::Thieu) {
        return (TuongThich::dung(TuongThich::toan('<', TuongThich::chuyen('BigInt', [$a]), TuongThich::chuyen('BigInt', [$b]))) ? TuongThich::am(1) : 1);
    }])) as $_giaTri1) {
        $id = $_giaTri1;
        $warehouse = TuongThich::goi($base, 'one', [$c, 'Kho', (object) [
            'id' => $id,
        ], (object) [
            'lock' => true,
        ]]);
        if (TuongThich::dung(!TuongThich::dung($warehouse))) {
            continue;
        }
        TuongThich::goi(CacMoDun::lay('modules/stocktake/lifecycle'), 'recover', [$c, $req, $id]);
        TuongThich::goi(CacMoDun::lay('modules/inventory/stock-service'), 'expire', [$c, $req, $id]);
    }
};
$free = function ($c_2 = GiaTri::Thieu, $materialId = GiaTri::Thieu, $warehouseId = GiaTri::Thieu) use (&$d) {
    $rows = TuongThich::lay(TuongThich::goi($c_2, 'execute', ['SELECT t.qty_on_hand,t.qty_reserved FROM TonKho t WITH (HOLDLOCK,ROWLOCK) JOIN LoNguyenLieu l ON l.id=t.material_lot_id JOIN ViTriLuuKho v ON v.id=t.location_id JOIN Kho k ON k.id=v.warehouse_id WHERE v.warehouse_id=? AND l.material_id=? AND t.quality_bucket=\'DAT\' AND l.status=\'ACTIVE\' AND v.status=\'ACTIVE\' AND k.status=\'ACTIVE\' AND (l.expires_on IS NULL OR l.expires_on>=CONVERT(date,DATEADD(hour,7,SYSUTCDATETIME()))) AND NOT EXISTS(SELECT 1 AS present FROM KhoaViTriKiemKe x WHERE x.location_id=v.id) ORDER BY t.id', TuongThich::mang([$warehouseId, $materialId])]), 0);
    return TuongThich::goi($rows, 'reduce', [function ($n = GiaTri::Thieu, $r = GiaTri::Thieu) use (&$d) {
        return TuongThich::toan('-', TuongThich::toan('+', $n, TuongThich::goi($d, 'parse', [TuongThich::lay($r, 'qty_on_hand')])), TuongThich::goi($d, 'parse', [TuongThich::lay($r, 'qty_reserved')]));
    }, SoNguyenLon::tao('0')]);
};
$usage = function ($c_3 = GiaTri::Thieu, $demandId = GiaTri::Thieu, $warehouseId_2 = GiaTri::Thieu) use (&$d) {
    $_giaTri2 = TuongThich::goi($c_3, 'execute', ['SELECT COALESCE(SUM(l.qty_base),0) AS n FROM ChiTietPhieuXuat l JOIN PhieuXuatKho h ON h.id=l.issue_id JOIN ChiTietYeuCauXuatNL r ON r.id=l.material_request_line_id WHERE r.demand_id=? AND h.warehouse_id=? AND h.status=\'HOAN_THANH\' AND l.generation=h.allocation_generation', TuongThich::mang([$demandId, $warehouseId_2])]);
    $_giaTri3 = TuongThich::lay($_giaTri2, 0);
    $issued = TuongThich::lay($_giaTri3, 0);
    $_giaTri4 = TuongThich::goi($c_3, 'execute', ['SELECT COALESCE(SUM(q.qty_initial-q.qty_consumed-q.qty_released),0) AS n FROM DatGiuTon q JOIN PhieuXuatKho h ON h.id=q.issue_id WHERE q.demand_id=? AND h.warehouse_id=? AND q.status=\'ACTIVE\' AND q.expires_at>SYSUTCDATETIME()', TuongThich::mang([$demandId, $warehouseId_2])]);
    $_giaTri5 = TuongThich::lay($_giaTri4, 0);
    $held = TuongThich::lay($_giaTri5, 0);
    return TuongThich::toan('+', TuongThich::goi($d, 'parse', [TuongThich::lay($issued, 'n')]), TuongThich::goi($d, 'parse', [TuongThich::lay($held, 'n')]));
};
$otherAssignments = function ($c_4 = GiaTri::Thieu, $materialId_2 = GiaTri::Thieu, $warehouseId_3 = GiaTri::Thieu, $excludeDemand = GiaTri::Thieu, $excludePlanId = GiaTri::Thieu) use (&$d, &$usage) {
    $excludeDemand = (($_giaTri6 = $excludeDemand) === GiaTri::Thieu ? '0' : $_giaTri6);
    $excludePlanId = (($_giaTri7 = $excludePlanId) === GiaTri::Thieu ? '0' : $_giaTri7);
    $rows_2 = TuongThich::lay(TuongThich::goi($c_4, 'execute', ['SELECT f.* FROM PhanBoTonDuKien f WITH (HOLDLOCK,ROWLOCK) JOIN NhuCauNguyenLieuKHSX n ON n.id=f.demand_id JOIN ChiTietKeHoachSanXuat l ON l.id=n.plan_line_id JOIN KeHoachSanXuat h ON h.id=l.plan_id WHERE f.warehouse_id=? AND n.material_id=? AND f.demand_id<>? AND h.id<>? AND h.status IN (\'CHO_DUYET\',\'DA_DUYET\',\'DANG_THUC_HIEN\') ORDER BY f.id', TuongThich::mang([$warehouseId_3, $materialId_2, $excludeDemand, $excludePlanId])]), 0);
    $claimed = SoNguyenLon::tao('0');
    foreach (TuongThich::lap($rows_2) as $_giaTri8) {
        $row = $_giaTri8;
        $remaining_2 = TuongThich::toan('-', TuongThich::goi($d, 'parse', [TuongThich::lay($row, 'qty_assigned')]), ($usage)($c_4, TuongThich::lay($row, 'demand_id'), $warehouseId_3));
        if (TuongThich::dung(TuongThich::toan('>', $remaining_2, SoNguyenLon::tao('0')))) {
            ($claimed = TuongThich::toan('+', $claimed, $remaining_2));
        }
    }
    return $claimed;
};
$remaining = function ($c_5 = GiaTri::Thieu, $materialId_3 = GiaTri::Thieu, $principal = GiaTri::Thieu, $excludeDemand_2 = GiaTri::Thieu, $excludePlanId_2 = GiaTri::Thieu) use (&$free, &$otherAssignments) {
    $excludePlanId_2 = (($_giaTri9 = $excludePlanId_2) === GiaTri::Thieu ? '0' : $_giaTri9);
    $result = TuongThich::mang([]);
    foreach (TuongThich::lap(TuongThich::goi(TuongThich::mang([...TuongThich::phanTu(TuongThich::lay($principal, 'warehouseIds'))]), 'sort', [function ($a_2 = GiaTri::Thieu, $b_2 = GiaTri::Thieu) {
        return (TuongThich::dung(TuongThich::toan('<', TuongThich::chuyen('BigInt', [$a_2]), TuongThich::chuyen('BigInt', [$b_2]))) ? TuongThich::am(1) : 1);
    }])) as $_giaTri10) {
        $id_2 = $_giaTri10;
        $available = ($free)($c_5, $materialId_3, $id_2);
        $claimed_2 = ($otherAssignments)($c_5, $materialId_3, $id_2, $excludeDemand_2, $excludePlanId_2);
        TuongThich::goi($result, 'push', [(object) [
            'warehouseId' => $id_2,
            'quantity' => (TuongThich::dung(TuongThich::toan('>', $available, $claimed_2)) ? TuongThich::toan('-', $available, $claimed_2) : SoNguyenLon::tao('0')),
        ]]);
    }
    return $result;
};
$allocate = function ($c_6 = GiaTri::Thieu, $demandId_2 = GiaTri::Thieu, $materialId_4 = GiaTri::Thieu, $quantity = GiaTri::Thieu, $principal_2 = GiaTri::Thieu) use (&$remaining, &$base, &$d) {
    $unassigned = $quantity;
    $total = SoNguyenLon::tao('0');
    foreach (TuongThich::lap(($remaining)($c_6, $materialId_4, $principal_2, $demandId_2)) as $_giaTri11) {
        $free_2 = $_giaTri11;
        $take = (TuongThich::dung(TuongThich::toan('<', $unassigned, TuongThich::lay($free_2, 'quantity'))) ? $unassigned : TuongThich::lay($free_2, 'quantity'));
        if (TuongThich::dung(TuongThich::toan('>', $take, SoNguyenLon::tao('0')))) {
            TuongThich::goi($base, 'insert', [$c_6, 'PhanBoTonDuKien', (object) [
                'demand_id' => $demandId_2,
                'warehouse_id' => TuongThich::lay($free_2, 'warehouseId'),
                'qty_assigned' => TuongThich::goi($d, 'format', [$take]),
            ]]);
            ($total = TuongThich::toan('+', $total, $take));
            ($unassigned = TuongThich::toan('-', $unassigned, $take));
        }
        if (TuongThich::dung(!TuongThich::dung($unassigned))) {
            break;
        }
    }
    return $total;
};
$availableForDemand = function ($c_7 = GiaTri::Thieu, $demandId_3 = GiaTri::Thieu, $materialId_5 = GiaTri::Thieu, $principal_3 = GiaTri::Thieu) use (&$remaining, &$base, &$usage, &$d) {
    $total_2 = SoNguyenLon::tao('0');
    foreach (TuongThich::lap(($remaining)($c_7, $materialId_5, $principal_3, $demandId_3)) as $_giaTri12) {
        $r_2 = $_giaTri12;
        $own = TuongThich::goi($base, 'one', [$c_7, 'PhanBoTonDuKien', (object) [
            'demand_id' => $demandId_3,
            'warehouse_id' => TuongThich::lay($r_2, 'warehouseId'),
        ]]);
        $used = ($usage)($c_7, $demandId_3, TuongThich::lay($r_2, 'warehouseId'));
        $remaining_3 = (TuongThich::dung($own) ? TuongThich::toan('-', TuongThich::goi($d, 'parse', [TuongThich::lay($own, 'qty_assigned')]), $used) : SoNguyenLon::tao('0'));
        $assigned = (TuongThich::dung(TuongThich::toan('>', $remaining_3, SoNguyenLon::tao('0'))) ? $remaining_3 : SoNguyenLon::tao('0'));
        ($total_2 = TuongThich::toan('+', $total_2, (TuongThich::dung(TuongThich::toan('<', $assigned, TuongThich::lay($r_2, 'quantity'))) ? $assigned : TuongThich::lay($r_2, 'quantity'))));
    }
    return $total_2;
};
$refresh = function ($c_8 = GiaTri::Thieu, $demand = GiaTri::Thieu, $principal_4 = GiaTri::Thieu, $required = GiaTri::Thieu, $req_2 = GiaTri::Thieu) use (&$remaining, &$base, &$usage, &$d) {
    $rest = $required;
    foreach (TuongThich::lap(($remaining)($c_8, TuongThich::lay($demand, 'material_id'), $principal_4, TuongThich::lay($demand, 'id'))) as $_giaTri13) {
        $free_3 = $_giaTri13;
        $take_2 = (TuongThich::dung(TuongThich::toan('<', $rest, TuongThich::lay($free_3, 'quantity'))) ? $rest : TuongThich::lay($free_3, 'quantity'));
        $own_2 = TuongThich::goi($base, 'one', [$c_8, 'PhanBoTonDuKien', (object) [
            'demand_id' => TuongThich::lay($demand, 'id'),
            'warehouse_id' => TuongThich::lay($free_3, 'warehouseId'),
        ], (object) [
            'lock' => true,
        ]]);
        $used_2 = ($usage)($c_8, TuongThich::lay($demand, 'id'), TuongThich::lay($free_3, 'warehouseId'));
        $quantity_2 = TuongThich::toan('+', $used_2, $take_2);
        if (TuongThich::dung($own_2)) {
            $previous = TuongThich::goi($d, 'parse', [TuongThich::lay($own_2, 'qty_assigned')]);
            if (TuongThich::dung((!TuongThich::bang($quantity_2, $previous)))) {
                TuongThich::goi($base, 'update', [$c_8, 'PhanBoTonDuKien', (object) [
                    'id' => TuongThich::lay($own_2, 'id'),
                ], (object) [
                    'qty_assigned' => TuongThich::goi($d, 'format', [$quantity_2]),
                ]]);
                TuongThich::goi($base, 'audit', [$c_8, $principal_4, 'forecast.refresh', 'NhuCauNguyenLieuKHSX', TuongThich::lay($demand, 'id'), $own_2, (object) [
                    'warehouseId' => TuongThich::lay($free_3, 'warehouseId'),
                    'quantityAssigned' => TuongThich::goi($d, 'format', [$quantity_2]),
                ], TuongThich::lay($req_2, 'correlationId')]);
            }
        } else {
            if (TuongThich::dung(TuongThich::toan('>', $quantity_2, SoNguyenLon::tao('0')))) {
                TuongThich::goi($base, 'insert', [$c_8, 'PhanBoTonDuKien', (object) [
                    'demand_id' => TuongThich::lay($demand, 'id'),
                    'warehouse_id' => TuongThich::lay($free_3, 'warehouseId'),
                    'qty_assigned' => TuongThich::goi($d, 'format', [$quantity_2]),
                ]]);
                TuongThich::goi($base, 'audit', [$c_8, $principal_4, 'forecast.assign', 'NhuCauNguyenLieuKHSX', TuongThich::lay($demand, 'id'), null, (object) [
                    'warehouseId' => TuongThich::lay($free_3, 'warehouseId'),
                    'quantityAssigned' => TuongThich::goi($d, 'format', [$quantity_2]),
                ], TuongThich::lay($req_2, 'correlationId')]);
            }
        }
        ($rest = TuongThich::toan('-', $rest, $take_2));
    }
    return TuongThich::toan('-', $required, $rest);
};
$planningAvailability = function ($c_9 = GiaTri::Thieu, $materialId_6 = GiaTri::Thieu, $principal_5 = GiaTri::Thieu, $excludePlanId_3 = GiaTri::Thieu) use (&$remaining, &$d) {
    $excludePlanId_3 = (($_giaTri14 = $excludePlanId_3) === GiaTri::Thieu ? '0' : $_giaTri14);
    $rows_3 = ($remaining)($c_9, $materialId_6, $principal_5, '0', $excludePlanId_3);
    return (object) [
        'availableBase' => TuongThich::goi($d, 'format', [TuongThich::goi($rows_3, 'reduce', [function ($total_3 = GiaTri::Thieu, $r_3 = GiaTri::Thieu) {
            return TuongThich::toan('+', $total_3, TuongThich::lay($r_3, 'quantity'));
        }, SoNguyenLon::tao('0')])]),
        'byWarehouse' => TuongThich::goi($rows_3, 'map', [function ($r_4 = GiaTri::Thieu) use (&$d) {
            return (object) [
                'warehouseId' => TuongThich::lay($r_4, 'warehouseId'),
                'availableBase' => TuongThich::goi($d, 'format', [TuongThich::lay($r_4, 'quantity')]),
            ];
        }]),
    ];
};
$base = CacMoDun::lay('shared/business-repository');
$d = CacMoDun::lay('shared/decimal');
return (object) [
    'warehouses' => $warehouses,
    'allocate' => $allocate,
    'availableForDemand' => $availableForDemand,
    'refresh' => $refresh,
    'planningAvailability' => $planningAvailability,
];
