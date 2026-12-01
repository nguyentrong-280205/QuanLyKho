<?php
declare(strict_types=1);

namespace Kho;

// Chuyển từ backend/src/modules/production/planning-context.js.
$planningContext = function ($c = GiaTri::Thieu, $req = GiaTri::Thieu) use (&$fail, &$requireRow, &$repo, &$expectState, &$d) {
    $_giaTri1 = TuongThich::lay($req, 'query');
    $startDate = TuongThich::lay($_giaTri1, 'startDate');
    $endDate = TuongThich::lay($_giaTri1, 'endDate');
    if (TuongThich::dung((TuongThich::dung($_giaTri2 = !TuongThich::dung($startDate)) ? $_giaTri2 : !TuongThich::dung($endDate)))) {
        ($fail)(422, 'SCHEDULE_REQUIRED', 'Cần chọn ngày bắt đầu và kết thúc sản xuất.');
    }
    if (TuongThich::dung(TuongThich::toan('>', $startDate, $endDate))) {
        ($fail)(422, 'SCHEDULE_INVALID', 'Ngày bắt đầu phải trước hoặc bằng ngày kết thúc.');
    }
    $order = ($requireRow)(TuongThich::goi($repo, 'one', [$c, 'DonHang', (object) [
        'id' => TuongThich::lay(TuongThich::lay($req, 'params'), 'id'),
    ]]));
    ($expectState)($order, TuongThich::mang(['XAC_NHAN', 'DANG_GIAO']));
    $excludePlanId = (TuongThich::dung($_giaTri3 = TuongThich::lay(TuongThich::lay($req, 'query'), 'editPlanId')) ? $_giaTri3 : '0');
    if (TuongThich::dung((!TuongThich::bang($excludePlanId, '0')))) {
        $plan = ($requireRow)(TuongThich::goi($repo, 'one', [$c, 'KeHoachSanXuat', (object) [
            'id' => $excludePlanId,
            'order_id' => TuongThich::lay($order, 'id'),
        ]]));
        ($expectState)($plan, TuongThich::mang(['CHO_DUYET']));
        foreach (TuongThich::lap(TuongThich::goi($repo, 'find', [$c, 'ChiTietKeHoachSanXuat', (object) [
            'plan_id' => TuongThich::lay($plan, 'id'),
        ]])) as $_giaTri4) {
            $line = $_giaTri4;
            if (TuongThich::dung(!TuongThich::dung(TuongThich::goi(TuongThich::lay(TuongThich::lay($req, 'principal'), 'workshopIds'), 'includes', [TuongThich::chuyen('String', [TuongThich::lay($line, 'workshop_id')])])))) {
                ($fail)(403, 'WORKSHOP_SCOPE', 'Không được cấp phạm vi xưởng của kế hoạch này.');
            }
        }
    }
    $customer = ($requireRow)(TuongThich::goi($repo, 'one', [$c, 'KhachHang', (object) [
        'id' => TuongThich::lay($order, 'customer_id'),
    ]]));
    $stocks = new BangGiaTri();
    $lines = TuongThich::mang([]);
    foreach (TuongThich::lap(TuongThich::goi($repo, 'find', [$c, 'NguyenLieu', (object) []])) as $_giaTri5) {
        $item = $_giaTri5;
        $unit = ($requireRow)(TuongThich::goi($repo, 'one', [$c, 'DonViTinh', (object) [
            'id' => TuongThich::lay($item, 'base_unit_id'),
        ]]));
        $snapshot = TuongThich::goi(CacMoDun::lay('modules/production/forecast-repository'), 'planningAvailability', [$c, TuongThich::lay($item, 'id'), TuongThich::lay($req, 'principal')]);
        $_giaTri6 = TuongThich::goi($c, 'execute', ['SELECT COALESCE(SUM(t.qty_on_hand),0) AS on_hand,COALESCE(SUM(t.qty_reserved),0) AS reserved FROM TonKho t JOIN LoNguyenLieu l ON l.id=t.material_lot_id JOIN ViTriLuuKho v ON v.id=t.location_id JOIN TaiKhoan_Kho s ON s.warehouse_id=v.warehouse_id WHERE s.account_id=? AND l.material_id=?', TuongThich::mang([TuongThich::lay(TuongThich::lay($req, 'principal'), 'accountId'), TuongThich::lay($item, 'id')])]);
        $_giaTri7 = TuongThich::lay($_giaTri6, 0);
        $physical = TuongThich::lay($_giaTri7, 0);
        TuongThich::goi($stocks, 'set', [TuongThich::lay($item, 'id'), (object) [
            'materialId' => TuongThich::lay($item, 'id'),
            'code' => TuongThich::lay($item, 'code'),
            'name' => TuongThich::lay($item, 'name'),
            'status' => TuongThich::lay($item, 'status'),
            'unitId' => TuongThich::lay($unit, 'id'),
            'unitName' => TuongThich::lay($unit, 'name'),
            'discrete' => !TuongThich::dung(!TuongThich::dung(TuongThich::lay($unit, 'discrete'))),
            ...TuongThich::thuocTinh($snapshot),
            'onHandBase' => TuongThich::lay($physical, 'on_hand'),
            'reservedBase' => TuongThich::lay($physical, 'reserved'),
        ]]);
    }
    foreach (TuongThich::lap(TuongThich::goi(CacMoDun::lay('modules/orders/repository'), 'displayLines', [$c, TuongThich::lay($order, 'id'), false])) as $_giaTri8) {
        $line_2 = $_giaTri8;
        $planned = TuongThich::goi($repo, 'planned', [$c, TuongThich::lay($line_2, 'id'), $excludePlanId]);
        $rest = TuongThich::toan('-', TuongThich::goi($d, 'parse', [TuongThich::lay($line_2, 'qty_base')]), TuongThich::goi($d, 'parse', [$planned]));
        // Trần lập kế hoạch gồm phần hao hụt cho phép (HaoHutSanXuat); "Còn cần lập" vẫn tính theo lượng đặt.
        $ceiling = HaoHutSanXuat::toiDa((string) TuongThich::lay($line_2, 'qty_base'));
        $restMax = TuongThich::toan('-', TuongThich::goi($d, 'parse', [$ceiling]), TuongThich::goi($d, 'parse', [$planned]));
        $boms = TuongThich::mang([]);
        foreach (TuongThich::lap(TuongThich::goi($repo, 'find', [$c, 'DinhMuc', (object) [
            'product_id' => TuongThich::lay($line_2, 'product_id'),
            'is_plan_override' => false,
        ]])) as $_giaTri9) {
            $bom = $_giaTri9;
            if (TuongThich::dung((TuongThich::dung($_giaTri10 = TuongThich::toan('>', TuongThich::lay($bom, 'effective_from'), $startDate)) ? $_giaTri10 : (TuongThich::dung($_giaTri11 = TuongThich::lay($bom, 'effective_to')) ? TuongThich::toan('<', TuongThich::lay($bom, 'effective_to'), $endDate) : $_giaTri11)))) {
                continue;
            }
            $materials = TuongThich::mang([]);
            foreach (TuongThich::lap(TuongThich::goi($repo, 'find', [$c, 'ChiTietDinhMuc', (object) [
                'bom_id' => TuongThich::lay($bom, 'id'),
            ]])) as $_giaTri12) {
                $b = $_giaTri12;
                $item_2 = ($requireRow)(TuongThich::goi($repo, 'one', [$c, 'NguyenLieu', (object) [
                    'id' => TuongThich::lay($b, 'material_id'),
                ]]));
                $unit_2 = ($requireRow)(TuongThich::goi($repo, 'one', [$c, 'DonViTinh', (object) [
                    'id' => TuongThich::lay($b, 'unit_id'),
                ]]));
                TuongThich::goi($materials, 'push', [(object) [
                    'materialId' => TuongThich::lay($item_2, 'id'),
                    'code' => TuongThich::lay($item_2, 'code'),
                    'name' => TuongThich::lay($item_2, 'name'),
                    'status' => TuongThich::lay($item_2, 'status'),
                    'unitId' => TuongThich::lay($unit_2, 'id'),
                    'unitName' => TuongThich::lay($unit_2, 'name'),
                    'discrete' => !TuongThich::dung(!TuongThich::dung(TuongThich::lay($unit_2, 'discrete'))),
                    'quantityPerOutputBase' => TuongThich::lay($b, 'qty_per_output'),
                    'unitValid' => (TuongThich::bang(TuongThich::chuyen('String', [TuongThich::lay($item_2, 'base_unit_id')]), TuongThich::chuyen('String', [TuongThich::lay($b, 'unit_id')]))),
                    ...TuongThich::thuocTinh(TuongThich::goi($stocks, 'get', [TuongThich::lay($item_2, 'id')])),
                ]]);
            }
            TuongThich::goi($boms, 'push', [(object) [
                'id' => TuongThich::lay($bom, 'id'),
                'revision' => TuongThich::lay($bom, 'revision'),
                'effectiveFrom' => TuongThich::lay($bom, 'effective_from'),
                'effectiveTo' => TuongThich::lay($bom, 'effective_to'),
                'outputQuantityBase' => TuongThich::lay($bom, 'output_qty_base'),
                'materials' => $materials,
            ]]);
        }
        $_giaTri13 = TuongThich::goi($c, 'execute', ['SELECT x.id,x.code,x.name,COALESCE(SUM(CASE WHEN c.capacity_base>COALESCE(used.quantity,0) THEN c.capacity_base-COALESCE(used.quantity,0) ELSE 0 END),0) AS free_capacity FROM XuongSanXuat x JOIN TaiKhoan_Xuong a ON a.workshop_id=x.id AND a.account_id=? JOIN LichNangLucXuong c ON c.workshop_id=x.id AND c.product_id=? AND c.business_date BETWEEN ? AND ? LEFT JOIN (SELECT s.calendar_id,SUM(s.qty_base) AS quantity FROM PhanBoLichSanXuat s JOIN ChiTietKeHoachSanXuat l ON l.id=s.plan_line_id JOIN KeHoachSanXuat p ON p.id=l.plan_id WHERE p.id<>? AND p.status NOT IN (\'TU_CHOI\',\'HUY\') GROUP BY s.calendar_id) used ON used.calendar_id=c.id WHERE x.status=\'ACTIVE\' GROUP BY x.id,x.code,x.name HAVING SUM(CASE WHEN c.capacity_base>COALESCE(used.quantity,0) THEN c.capacity_base-COALESCE(used.quantity,0) ELSE 0 END)>0 ORDER BY x.code', TuongThich::mang([TuongThich::lay(TuongThich::lay($req, 'principal'), 'accountId'), TuongThich::lay($line_2, 'product_id'), $startDate, $endDate, $excludePlanId])]);
        $workshops = TuongThich::lay($_giaTri13, 0);
        $product = ($requireRow)(TuongThich::goi($repo, 'one', [$c, 'ThanhPham', (object) [
            'id' => TuongThich::lay($line_2, 'product_id'),
        ]]));
        $baseUnit = ($requireRow)(TuongThich::goi($repo, 'one', [$c, 'DonViTinh', (object) [
            'id' => TuongThich::lay($product, 'base_unit_id'),
        ]]));
        $preferred = (TuongThich::dung(TuongThich::goi(TuongThich::mang(['TP011', 'TP012', 'TP013', 'TP014']), 'includes', [TuongThich::lay($product, 'code')])) ? 'XSX003' : (TuongThich::dung((TuongThich::bang(TuongThich::lay($product, 'code'), 'TP015'))) ? 'XSX004' : 'XSX002'));
        TuongThich::goi($workshops, 'sort', [function ($a = GiaTri::Thieu, $b_2 = GiaTri::Thieu) use (&$preferred) {
            return (TuongThich::dung($_giaTri14 = TuongThich::toan('-', TuongThich::chuyen('Number', [(TuongThich::bang(TuongThich::lay($b_2, 'code'), $preferred))]), TuongThich::chuyen('Number', [(TuongThich::bang(TuongThich::lay($a, 'code'), $preferred))]))) ? $_giaTri14 : TuongThich::goi(TuongThich::lay($a, 'code'), 'localeCompare', [TuongThich::lay($b_2, 'code')]));
        }]);
        TuongThich::goi($lines, 'push', [(object) [
            'id' => TuongThich::lay($line_2, 'id'),
            'productId' => TuongThich::lay($line_2, 'product_id'),
            'productCode' => TuongThich::lay($line_2, 'product_code'),
            'productName' => TuongThich::lay($line_2, 'product_name'),
            'productStatus' => TuongThich::lay($product, 'status'),
            'baseUnitName' => TuongThich::lay($baseUnit, 'name'),
            'quantity' => TuongThich::lay($line_2, 'qty_input'),
            'unitName' => TuongThich::lay($line_2, 'unit_name'),
            'factorSnapshot' => TuongThich::lay($line_2, 'factor_snapshot'),
            'quantityBase' => TuongThich::lay($line_2, 'qty_base'),
            'plannedBase' => $planned,
            'remainingBase' => TuongThich::goi($d, 'format', [(TuongThich::dung(TuongThich::toan('>', $rest, SoNguyenLon::tao('0'))) ? $rest : SoNguyenLon::tao('0'))]),
            'maxRemainingBase' => TuongThich::goi($d, 'format', [(TuongThich::dung(TuongThich::toan('>', $restMax, SoNguyenLon::tao('0'))) ? $restMax : SoNguyenLon::tao('0'))]),
            'allowanceBase' => HaoHutSanXuat::phanDu((string) TuongThich::lay($line_2, 'qty_base')),
            'allowancePercent' => HaoHutSanXuat::tyLe(),
            'unitPrice' => TuongThich::lay($line_2, 'unit_price'),
            'amount' => TuongThich::lay($line_2, 'amount'),
            'boms' => TuongThich::goi($boms, 'sort', [function ($a_2 = GiaTri::Thieu, $b_3 = GiaTri::Thieu) {
                return TuongThich::toan('-', TuongThich::chuyen('Number', [TuongThich::lay($a_2, 'revision')]), TuongThich::chuyen('Number', [TuongThich::lay($b_3, 'revision')]));
            }]),
            'workshops' => TuongThich::goi($workshops, 'map', [function ($w = GiaTri::Thieu) use (&$preferred) {
                return (object) [
                    'id' => TuongThich::lay($w, 'id'),
                    'code' => TuongThich::lay($w, 'code'),
                    'name' => TuongThich::lay($w, 'name'),
                    'freeCapacityBase' => TuongThich::lay($w, 'free_capacity'),
                    'preferred' => (TuongThich::bang(TuongThich::lay($w, 'code'), $preferred)),
                ];
            }]),
        ]]);
    }
    return (object) [
        'order' => (object) [
            'id' => TuongThich::lay($order, 'id'),
            'code' => TuongThich::lay($order, 'code'),
            'status' => TuongThich::lay($order, 'status'),
            'customerName' => TuongThich::lay($customer, 'name'),
            'dueDate' => TuongThich::lay($order, 'due_date'),
            'deliveryAddress' => TuongThich::lay($order, 'delivery_address'),
            'recipient' => TuongThich::lay($order, 'recipient'),
            'recipientPhone' => TuongThich::lay($order, 'recipient_phone'),
            'totalAmount' => TuongThich::lay($order, 'total_amount'),
            'lines' => $lines,
        ],
        'materials' => TuongThich::goi(TuongThich::mang([...TuongThich::phanTu(TuongThich::goi($stocks, 'values', []))]), 'filter', [function ($m = GiaTri::Thieu) {
            return (TuongThich::bang(TuongThich::lay($m, 'status'), 'ACTIVE'));
        }]),
        'startDate' => $startDate,
        'endDate' => $endDate,
        'observedAt' => TuongThich::goi(new NgayGio(), 'toISOString', []),
        'warehouseScopeIds' => TuongThich::lay(TuongThich::lay($req, 'principal'), 'warehouseIds'),
    ];
};
$repo = CacMoDun::lay('modules/production/repository');
$d = CacMoDun::lay('shared/decimal');
$_giaTri15 = CacMoDun::lay('shared/business-context');
$requireRow = TuongThich::lay($_giaTri15, 'requireRow');
$expectState = TuongThich::lay($_giaTri15, 'expectState');
$fail = TuongThich::lay($_giaTri15, 'fail');
return (object) [
    'planningContext' => $planningContext,
];
