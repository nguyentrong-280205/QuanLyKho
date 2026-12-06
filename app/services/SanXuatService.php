<?php
declare(strict_types=1);

namespace Kho;

// Chuyển từ backend/src/modules/production/service.js.
$createProductionService = function ($context = GiaTri::Thieu) use (&$fail, &$repo, &$requireRow, &$d, &$expectState, &$expectVersion, &$now, &$policy) {
    $workshop = function ($principal = GiaTri::Thieu, $id = GiaTri::Thieu) use (&$fail) {
        if (TuongThich::dung(!TuongThich::dung(TuongThich::goi(TuongThich::lay($principal, 'workshopIds'), 'includes', [TuongThich::chuyen('String', [$id])])))) {
            ($fail)(403, 'WORKSHOP_SCOPE', 'Không được cấp phạm vi xưởng.');
        }
    };
    $canCancel = static fn ($row, $principal): bool => in_array($row->status, ['CHO_DUYET', 'TU_CHOI'], true)
        && (string) $row->created_by_id === (string) $principal->accountId;
    $result = function ($c = GiaTri::Thieu, $row = GiaTri::Thieu, $principal_2 = GiaTri::Thieu) use (&$repo, &$fail, &$workshop, &$requireRow, &$d, $canCancel) {
        $allLines = TuongThich::goi($repo, 'find', [$c, 'ChiTietKeHoachSanXuat', (object) [
            'plan_id' => TuongThich::lay($row, 'id'),
        ]]);
        $scoped = TuongThich::goi(CacMoDun::lay('modules/production/workshop-access'), 'workshopReader', [$principal_2]);
        $lines = (TuongThich::dung($scoped) ? TuongThich::goi($allLines, 'filter', [function ($l = GiaTri::Thieu) use (&$principal_2) {
            return TuongThich::goi(TuongThich::lay($principal_2, 'workshopIds'), 'includes', [TuongThich::chuyen('String', [TuongThich::lay($l, 'workshop_id')])]);
        }]) : $allLines);
        if (TuongThich::dung((TuongThich::dung($_giaTri1 = $scoped) ? !TuongThich::dung(TuongThich::lay($lines, 'length')) : $_giaTri1))) {
            ($fail)(404, 'NOT_FOUND', 'Kế hoạch không có phân công thuộc xưởng được cấp.');
        }
        foreach (TuongThich::lap($lines) as $_giaTri2) {
            $l_2 = $_giaTri2;
            ($workshop)($principal_2, TuongThich::lay($l_2, 'workshop_id'));
        }
        $order = ($requireRow)(TuongThich::goi($repo, 'one', [$c, 'DonHang', (object) [
            'id' => TuongThich::lay($row, 'order_id'),
        ]]));
        $output = TuongThich::mang([]);
        foreach (TuongThich::lap($lines) as $_giaTri3) {
            $l_3 = $_giaTri3;
            $demands = TuongThich::goi($repo, 'find', [$c, 'NhuCauNguyenLieuKHSX', (object) [
                'plan_line_id' => TuongThich::lay($l_3, 'id'),
            ]]);
            $metrics = TuongThich::mang([]);
            foreach (TuongThich::lap($demands) as $_giaTri4) {
                $r = $_giaTri4;
                $usage = TuongThich::goi($repo, 'demandUsage', [$c, TuongThich::lay($r, 'id')]);
                $gross = TuongThich::toan('-', TuongThich::toan('-', TuongThich::goi($d, 'parse', [TuongThich::lay($r, 'qty_required')]), TuongThich::goi($d, 'parse', [TuongThich::lay($usage, 'issued')])), TuongThich::goi($d, 'parse', [TuongThich::lay($usage, 'held')]));
                $remaining = (TuongThich::dung(TuongThich::toan('>', $gross, SoNguyenLon::tao('0'))) ? $gross : SoNguyenLon::tao('0'));
                $free = TuongThich::goi(CacMoDun::lay('modules/production/forecast-repository'), 'availableForDemand', [$c, TuongThich::lay($r, 'id'), TuongThich::lay($r, 'material_id'), $principal_2]);
                $assigned = (TuongThich::dung(TuongThich::toan('<', $remaining, $free)) ? $remaining : $free);
                $material = ($requireRow)(TuongThich::goi($repo, 'one', [$c, 'NguyenLieu', (object) [
                    'id' => TuongThich::lay($r, 'material_id'),
                ]]));
                $unit = ($requireRow)(TuongThich::goi($repo, 'one', [$c, 'DonViTinh', (object) [
                    'id' => TuongThich::lay($r, 'unit_id'),
                ]]));
                TuongThich::goi($metrics, 'push', [(object) [
                    'id' => TuongThich::chuyen('String', [TuongThich::lay($r, 'id')]),
                    'materialId' => TuongThich::chuyen('String', [TuongThich::lay($r, 'material_id')]),
                    'materialCode' => TuongThich::lay($material, 'code'),
                    'materialName' => TuongThich::lay($material, 'name'),
                    'unitId' => TuongThich::chuyen('String', [TuongThich::lay($r, 'unit_id')]),
                    'unitName' => TuongThich::lay($unit, 'name'),
                    'requiredBase' => TuongThich::lay($r, 'qty_required'),
                    'issuedBase' => TuongThich::lay($usage, 'issued'),
                    'heldForDemandBase' => TuongThich::lay($usage, 'held'),
                    'assignedFreeBase' => TuongThich::goi($d, 'format', [$assigned]),
                    'shortageBase' => TuongThich::goi($d, 'format', [TuongThich::toan('-', $remaining, $assigned)]),
                    'assignedFreeSnapshotBase' => TuongThich::lay($r, 'snapshot_available'),
                    'shortageSnapshotBase' => TuongThich::lay($r, 'shortage'),
                ]]);
            }
            $bom = ($requireRow)(TuongThich::goi($repo, 'one', [$c, 'DinhMuc', (object) [
                'id' => TuongThich::lay($l_3, 'bom_version_id'),
            ]]));
            $materials = TuongThich::mang([]);
            foreach (TuongThich::lap(TuongThich::goi($repo, 'find', [$c, 'ChiTietDinhMuc', (object) [
                'bom_id' => TuongThich::lay($bom, 'id'),
            ]])) as $_giaTri5) {
                $m = $_giaTri5;
                $item = ($requireRow)(TuongThich::goi($repo, 'one', [$c, 'NguyenLieu', (object) [
                    'id' => TuongThich::lay($m, 'material_id'),
                ]]));
                $unit_2 = ($requireRow)(TuongThich::goi($repo, 'one', [$c, 'DonViTinh', (object) [
                    'id' => TuongThich::lay($m, 'unit_id'),
                ]]));
                TuongThich::goi($materials, 'push', [(object) [
                    'materialId' => TuongThich::lay($m, 'material_id'),
                    'materialName' => TuongThich::lay($item, 'name'),
                    'unitId' => TuongThich::lay($m, 'unit_id'),
                    'unitName' => TuongThich::lay($unit_2, 'name'),
                    'quantityBase' => TuongThich::goi($d, 'demand', [TuongThich::lay($l_3, 'qty_base'), TuongThich::lay($m, 'qty_per_output'), TuongThich::lay($bom, 'output_qty_base'), !TuongThich::dung(!TuongThich::dung(TuongThich::lay($unit_2, 'discrete')))]),
                ]]);
            }
            $source = ($requireRow)(TuongThich::goi($repo, 'one', [$c, 'ChiTietDonHang', (object) [
                'id' => TuongThich::lay($l_3, 'order_line_id'),
                'order_id' => TuongThich::lay($row, 'order_id'),
            ]]));
            $product = ($requireRow)(TuongThich::goi($repo, 'one', [$c, 'ThanhPham', (object) [
                'id' => TuongThich::lay($l_3, 'product_id'),
            ]]));
            $baseUnit = ($requireRow)(TuongThich::goi($repo, 'one', [$c, 'DonViTinh', (object) [
                'id' => TuongThich::lay($product, 'base_unit_id'),
            ]]));
            $plant = ($requireRow)(TuongThich::goi($repo, 'one', [$c, 'XuongSanXuat', (object) [
                'id' => TuongThich::lay($l_3, 'workshop_id'),
            ]]));
            $sourceBom = (TuongThich::dung(TuongThich::lay($bom, 'source_bom_id')) ? ($requireRow)(TuongThich::goi($repo, 'one', [$c, 'DinhMuc', (object) [
                'id' => TuongThich::lay($bom, 'source_bom_id'),
            ]])) : $bom);
            TuongThich::goi($output, 'push', [(object) [
                'id' => TuongThich::chuyen('String', [TuongThich::lay($l_3, 'id')]),
                'orderLineId' => TuongThich::chuyen('String', [TuongThich::lay($l_3, 'order_line_id')]),
                'orderLineNumber' => TuongThich::chuyen('String', [TuongThich::lay($source, 'line_no')]),
                'productId' => TuongThich::chuyen('String', [TuongThich::lay($l_3, 'product_id')]),
                'productCode' => TuongThich::lay($product, 'code'),
                'productName' => TuongThich::lay($product, 'name'),
                'baseUnitName' => TuongThich::lay($baseUnit, 'name'),
                'workshopId' => TuongThich::chuyen('String', [TuongThich::lay($l_3, 'workshop_id')]),
                'workshopCode' => TuongThich::lay($plant, 'code'),
                'workshopName' => TuongThich::lay($plant, 'name'),
                'bomVersionId' => TuongThich::chuyen('String', [TuongThich::lay($l_3, 'bom_version_id')]),
                'bomRevision' => TuongThich::chuyen('String', [TuongThich::lay($bom, 'revision')]),
                'bomIsPlanOverride' => !TuongThich::dung(!TuongThich::dung(TuongThich::lay($bom, 'is_plan_override'))),
                'sourceBomRevision' => TuongThich::chuyen('String', [TuongThich::lay($sourceBom, 'revision')]),
                'sourceBomVersionId' => TuongThich::chuyen('String', [(TuongThich::dung($_giaTri6 = TuongThich::lay($bom, 'source_bom_id')) ? $_giaTri6 : TuongThich::lay($bom, 'id'))]),
                'quantityBase' => TuongThich::lay($l_3, 'qty_base'),
                'startDate' => TuongThich::lay($l_3, 'start_date'),
                'endDate' => TuongThich::lay($l_3, 'end_date'),
                'materialDemands' => $metrics,
                'materials' => $materials,
            ]]);
        }
        $supplyLines = TuongThich::mang([]);
        foreach (TuongThich::lap($allLines) as $_giaTri7) {
            $source_2 = $_giaTri7;
            $visible = TuongThich::goi($output, 'find', [function ($l_4 = GiaTri::Thieu) use ($source_2) {
                return (TuongThich::bang(TuongThich::lay($l_4, 'id'), TuongThich::chuyen('String', [TuongThich::lay($source_2, 'id')])));
            }]);
            if (TuongThich::dung($visible)) {
                TuongThich::goi($supplyLines, 'push', [$visible]);
                continue;
            }
            $materialDemands_2 = TuongThich::mang([]);
            foreach (TuongThich::lap(TuongThich::goi($repo, 'find', [$c, 'NhuCauNguyenLieuKHSX', (object) [
                'plan_line_id' => TuongThich::lay($source_2, 'id'),
            ]])) as $_giaTri8) {
                $n = $_giaTri8;
                $usage_2 = TuongThich::goi($repo, 'demandUsage', [$c, TuongThich::lay($n, 'id')]);
                TuongThich::goi($materialDemands_2, 'push', [(object) [
                    'materialId' => TuongThich::chuyen('String', [TuongThich::lay($n, 'material_id')]),
                    'unitId' => TuongThich::chuyen('String', [TuongThich::lay($n, 'unit_id')]),
                    'requiredBase' => TuongThich::lay($n, 'qty_required'),
                    'issuedBase' => TuongThich::lay($usage_2, 'issued'),
                    'heldForDemandBase' => TuongThich::lay($usage_2, 'held'),
                ]]);
            }
            $materials_2 = TuongThich::mang([]);
            if (TuongThich::dung(!TuongThich::dung(TuongThich::lay($materialDemands_2, 'length')))) {
                $bom_2 = ($requireRow)(TuongThich::goi($repo, 'one', [$c, 'DinhMuc', (object) [
                    'id' => TuongThich::lay($source_2, 'bom_version_id'),
                ]]));
                foreach (TuongThich::lap(TuongThich::goi($repo, 'find', [$c, 'ChiTietDinhMuc', (object) [
                    'bom_id' => TuongThich::lay($bom_2, 'id'),
                ]])) as $_giaTri9) {
                    $m_2 = $_giaTri9;
                    $unit_3 = ($requireRow)(TuongThich::goi($repo, 'one', [$c, 'DonViTinh', (object) [
                        'id' => TuongThich::lay($m_2, 'unit_id'),
                    ]]));
                    TuongThich::goi($materials_2, 'push', [(object) [
                        'materialId' => TuongThich::chuyen('String', [TuongThich::lay($m_2, 'material_id')]),
                        'unitId' => TuongThich::chuyen('String', [TuongThich::lay($m_2, 'unit_id')]),
                        'quantityBase' => TuongThich::goi($d, 'demand', [TuongThich::lay($source_2, 'qty_base'), TuongThich::lay($m_2, 'qty_per_output'), TuongThich::lay($bom_2, 'output_qty_base'), !TuongThich::dung(!TuongThich::dung(TuongThich::lay($unit_3, 'discrete')))]),
                    ]]);
                }
            }
            TuongThich::goi($supplyLines, 'push', [(object) [
                'materialDemands' => $materialDemands_2,
                'materials' => $materials_2,
            ]]);
        }
        $observed = new BangGiaTri();
        foreach (TuongThich::lap($supplyLines) as $_giaTri10) {
            $line = $_giaTri10;
            foreach (TuongThich::lap(TuongThich::lay($line, 'materialDemands')) as $_giaTri11) {
                $demand = $_giaTri11;
                if (TuongThich::dung(!TuongThich::dung(TuongThich::goi($observed, 'has', [TuongThich::lay($demand, 'materialId')])))) {
                    TuongThich::goi($observed, 'set', [TuongThich::lay($demand, 'materialId'), TuongThich::goi($d, 'parse', [TuongThich::lay(TuongThich::goi(CacMoDun::lay('modules/production/forecast-repository'), 'planningAvailability', [$c, TuongThich::lay($demand, 'materialId'), $principal_2, TuongThich::lay($row, 'id')]), 'availableBase')])]);
                }
                $gross_2 = TuongThich::toan('-', TuongThich::toan('-', TuongThich::goi($d, 'parse', [TuongThich::lay($demand, 'requiredBase')]), TuongThich::goi($d, 'parse', [TuongThich::lay($demand, 'issuedBase')])), TuongThich::goi($d, 'parse', [TuongThich::lay($demand, 'heldForDemandBase')]));
                $required = (TuongThich::dung(TuongThich::toan('>', $gross_2, SoNguyenLon::tao('0'))) ? $gross_2 : SoNguyenLon::tao('0'));
                $free_2 = TuongThich::goi($observed, 'get', [TuongThich::lay($demand, 'materialId')]);
                $assigned_2 = (TuongThich::dung(TuongThich::toan('<', $required, $free_2)) ? $required : $free_2);
                TuongThich::goi($observed, 'set', [TuongThich::lay($demand, 'materialId'), TuongThich::toan('-', $free_2, $assigned_2)]);
                TuongThich::gan($demand, 'assignedFreeBase', TuongThich::goi($d, 'format', [$assigned_2]));
                TuongThich::gan($demand, 'shortageBase', TuongThich::goi($d, 'format', [TuongThich::toan('-', $required, $assigned_2)]));
            }
        }
        $supply = TuongThich::goi(CacMoDun::lay('modules/production/material-status'), 'materialStatus', [$c, $supplyLines, $principal_2, TuongThich::lay($row, 'id')]);
        $routing = TuongThich::goi(CacMoDun::lay('modules/production/handoff'), 'handoff', [$c, $row, $supply, $principal_2]);
        if (TuongThich::dung($scoped)) {
            $own = new TapGiaTri(TuongThich::goi($output, 'flatMap', [function ($l_5 = GiaTri::Thieu) {
                return TuongThich::goi(TuongThich::lay($l_5, 'materials'), 'map', [function ($m_3 = GiaTri::Thieu) {
                    return TuongThich::chuyen('String', [TuongThich::lay($m_3, 'materialId')]);
                }]);
            }]));
            TuongThich::gan($supply, 'materialShortages', TuongThich::goi(TuongThich::lay($supply, 'materialShortages'), 'filter', [function ($m_4 = GiaTri::Thieu) use (&$own) {
                return TuongThich::goi($own, 'has', [TuongThich::chuyen('String', [TuongThich::lay($m_4, 'materialId')])]);
            }]));
        }
        return (object) [
            ...TuongThich::thuocTinh($supply),
            ...TuongThich::thuocTinh($routing),
            'workshopScoped' => !TuongThich::dung(!TuongThich::dung($scoped)),
            'canCancel' => $canCancel($row, $principal_2),
            'id' => TuongThich::chuyen('String', [TuongThich::lay($row, 'id')]),
            'code' => TuongThich::lay($row, 'code'),
            'status' => TuongThich::lay($row, 'status'),
            'version' => TuongThich::lay($row, 'version'),
            'orderId' => TuongThich::chuyen('String', [TuongThich::lay($row, 'order_id')]),
            'orderCode' => TuongThich::lay($order, 'code'),
            'startDate' => TuongThich::lay($row, 'start_date'),
            'endDate' => TuongThich::lay($row, 'end_date'),
            'lines' => $output,
        ];
    };
    $list = function ($req = GiaTri::Thieu) use (&$context, &$repo, &$result) {
        return TuongThich::goi($context, 'read', [function ($c_2 = GiaTri::Thieu) use (&$req, &$repo, &$result) {
            $page = (TuongThich::dung($_giaTri12 = TuongThich::lay(TuongThich::lay($req, 'query'), 'page')) ? $_giaTri12 : 1);
            $pageSize = (TuongThich::dung($_giaTri13 = TuongThich::lay(TuongThich::lay($req, 'query'), 'pageSize')) ? $_giaTri13 : 20);
            $_giaTri14 = TuongThich::goi($repo, 'plans', [$c_2, TuongThich::lay($req, 'principal'), (object) [
                ...TuongThich::thuocTinh(TuongThich::lay($req, 'query')),
                'page' => $page,
                'pageSize' => $pageSize,
            ]]);
            $rows = TuongThich::lay($_giaTri14, 'rows');
            $total = TuongThich::lay($_giaTri14, 'total');
            $data = TuongThich::mang([]);
            foreach (TuongThich::lap($rows) as $_giaTri15) {
                $row_2 = $_giaTri15;
                TuongThich::goi($data, 'push', [($result)($c_2, $row_2, TuongThich::lay($req, 'principal'))]);
            }
            return (object) [
                'data' => $data,
                'meta' => (object) [
                    'page' => $page,
                    'pageSize' => $pageSize,
                    'total' => $total,
                ],
            ];
        }]);
    };
    $read = function ($req_2 = GiaTri::Thieu) use (&$context, &$result, &$requireRow, &$repo) {
        return TuongThich::goi($context, 'read', [function ($c_3 = GiaTri::Thieu) use (&$result, &$requireRow, &$repo, &$req_2) {
            return ($result)($c_3, ($requireRow)(TuongThich::goi($repo, 'one', [$c_3, 'KeHoachSanXuat', (object) [
                'id' => TuongThich::lay(TuongThich::lay($req_2, 'params'), 'id'),
            ]])), TuongThich::lay($req_2, 'principal'));
        }]);
    };
    $saveLines = function ($c_4 = GiaTri::Thieu, $req_3 = GiaTri::Thieu, $b = GiaTri::Thieu, $id_2 = GiaTri::Thieu, $orderId = GiaTri::Thieu, $ownedBoms = GiaTri::Thieu) use (&$workshop, &$requireRow, &$repo, &$fail, &$d, &$expectState) {
        $ownedBoms = (($_giaTri16 = $ownedBoms) === GiaTri::Thieu ? new TapGiaTri() : $_giaTri16);
        $input = TuongThich::goi(TuongThich::mang([...TuongThich::phanTu(TuongThich::lay($b, 'lines'))]), 'sort', [function ($a = GiaTri::Thieu, $b_2 = GiaTri::Thieu) {
            return (TuongThich::dung(TuongThich::toan('<', TuongThich::chuyen('BigInt', [TuongThich::lay($a, 'orderLineId')]), TuongThich::chuyen('BigInt', [TuongThich::lay($b_2, 'orderLineId')]))) ? TuongThich::am(1) : (TuongThich::dung(TuongThich::toan('>', TuongThich::chuyen('BigInt', [TuongThich::lay($a, 'orderLineId')]), TuongThich::chuyen('BigInt', [TuongThich::lay($b_2, 'orderLineId')]))) ? 1 : 0));
        }]);
        foreach (TuongThich::lap($input) as $_giaTri17) {
            $l_6 = $_giaTri17;
            ($workshop)(TuongThich::lay($req_3, 'principal'), TuongThich::lay($l_6, 'workshopId'));
            $source_3 = ($requireRow)(TuongThich::goi($repo, 'one', [$c_4, 'ChiTietDonHang', (object) [
                'id' => TuongThich::lay($l_6, 'orderLineId'),
                'order_id' => $orderId,
            ], (object) [
                'lock' => true,
            ]]));
            if (TuongThich::dung((!TuongThich::bang(TuongThich::chuyen('String', [TuongThich::lay($source_3, 'product_id')]), TuongThich::lay($l_6, 'productId'))))) {
                ($fail)(422, 'SOURCE_PRODUCT_MISMATCH', 'SKU không trùng dòng đơn hàng.');
            }
            $qty = TuongThich::goi($d, 'positive', [TuongThich::lay($l_6, 'quantityBase')]);
            if (TuongThich::dung(TuongThich::toan('%', $qty, TuongThich::goi($d, 'ten', [6])))) {
                ($fail)(422, 'DISCRETE_QUANTITY', 'Sản lượng chai/lon phải nguyên.');
            }
            if (TuongThich::dung(TuongThich::toan('>', TuongThich::toan('+', TuongThich::goi($d, 'parse', [TuongThich::goi($repo, 'planned', [$c_4, TuongThich::lay($source_3, 'id')])]), $qty), TuongThich::goi($d, 'parse', [HaoHutSanXuat::toiDa((string) TuongThich::lay($source_3, 'qty_base'))])))) {
                // Cho phép lập dư trong tỷ lệ hao hụt (HaoHutSanXuat) để bù hàng QC không đạt.
                ($fail)(409, 'ORDER_QUOTA_EXCEEDED', 'Tổng KHSX vượt lượng đơn hàng cộng tỷ lệ hao hụt cho phép (' . HaoHutSanXuat::tyLe() . '%).');
            }
            if (TuongThich::dung((TuongThich::dung($_giaTri18 = (TuongThich::dung($_giaTri19 = TuongThich::toan('>', TuongThich::lay($l_6, 'startDate'), TuongThich::lay($l_6, 'endDate'))) ? $_giaTri19 : TuongThich::toan('<', TuongThich::lay($l_6, 'startDate'), TuongThich::lay($b, 'startDate')))) ? $_giaTri18 : TuongThich::toan('>', TuongThich::lay($l_6, 'endDate'), TuongThich::lay($b, 'endDate'))))) {
                ($fail)(422, 'LINE_SCHEDULE_INVALID', 'Lịch dòng phải nằm trong lịch KHSX.');
            }
            $x = ($requireRow)(TuongThich::goi($repo, 'one', [$c_4, 'XuongSanXuat', (object) [
                'id' => TuongThich::lay($l_6, 'workshopId'),
            ], (object) [
                'lock' => true,
            ]]));
            ($expectState)($x, TuongThich::mang(['ACTIVE']));
            $bom_3 = ($requireRow)(TuongThich::goi($repo, 'one', [$c_4, 'DinhMuc', (object) [
                'id' => TuongThich::lay($l_6, 'bomVersionId'),
                'product_id' => TuongThich::lay($l_6, 'productId'),
            ]]));
            if (TuongThich::dung(TuongThich::lay($bom_3, 'is_plan_override'))) {
                if (TuongThich::dung(!TuongThich::dung(TuongThich::goi($ownedBoms, 'has', [TuongThich::chuyen('String', [TuongThich::lay($bom_3, 'id')])])))) {
                    ($fail)(422, 'BOM_PRIVATE', 'Định mức riêng không thuộc kế hoạch chờ duyệt này.');
                }
                if (TuongThich::dung(!TuongThich::dung(TuongThich::lay($l_6, 'materials')))) {
                    ($fail)(422, 'PLAN_MATERIALS_REQUIRED', 'Cần gửi đầy đủ vật tư khi sửa định mức riêng của kế hoạch.');
                }
                ($bom_3 = ($requireRow)(TuongThich::goi($repo, 'one', [$c_4, 'DinhMuc', (object) [
                    'id' => TuongThich::lay($bom_3, 'source_bom_id'),
                    'product_id' => TuongThich::lay($l_6, 'productId'),
                ]])));
            }
            if (TuongThich::dung((TuongThich::dung($_giaTri20 = TuongThich::toan('>', TuongThich::lay($bom_3, 'effective_from'), TuongThich::lay($l_6, 'startDate'))) ? $_giaTri20 : (TuongThich::dung($_giaTri21 = TuongThich::lay($bom_3, 'effective_to')) ? TuongThich::toan('<', TuongThich::lay($bom_3, 'effective_to'), TuongThich::lay($l_6, 'endDate')) : $_giaTri21)))) {
                ($fail)(409, 'BOM_NOT_EFFECTIVE', 'Phiên bản định mức không hiệu lực trong lịch sản xuất.');
            }
            ($bom_3 = TuongThich::goi(CacMoDun::lay('modules/production/material-snapshot'), 'snapshot', [$c_4, $bom_3, TuongThich::lay($l_6, 'productId'), TuongThich::lay($l_6, 'quantityBase'), TuongThich::lay($l_6, 'materials'), TuongThich::lay(TuongThich::lay($req_3, 'principal'), 'accountId')]));
            $lineId = TuongThich::goi($repo, 'insert', [$c_4, 'ChiTietKeHoachSanXuat', (object) [
                'plan_id' => $id_2,
                'order_line_id' => TuongThich::lay($source_3, 'id'),
                'product_id' => TuongThich::lay($l_6, 'productId'),
                'workshop_id' => TuongThich::lay($x, 'id'),
                'bom_version_id' => TuongThich::lay($bom_3, 'id'),
                'qty_base' => TuongThich::lay($l_6, 'quantityBase'),
                'start_date' => TuongThich::lay($l_6, 'startDate'),
                'end_date' => TuongThich::lay($l_6, 'endDate'),
            ]]);
            $remaining_2 = $qty;
            foreach (TuongThich::lap(TuongThich::goi($repo, 'calendar', [$c_4, TuongThich::lay($x, 'id'), TuongThich::lay($l_6, 'productId'), TuongThich::lay($l_6, 'startDate'), TuongThich::lay($l_6, 'endDate')])) as $_giaTri22) {
                $day = $_giaTri22;
                $free_3 = TuongThich::toan('-', TuongThich::goi($d, 'parse', [TuongThich::lay($day, 'capacity_base')]), TuongThich::goi($d, 'parse', [TuongThich::goi($repo, 'scheduled', [$c_4, TuongThich::lay($day, 'id')])]));
                $take = (TuongThich::dung(TuongThich::toan('<', $remaining_2, $free_3)) ? $remaining_2 : $free_3);
                if (TuongThich::dung(TuongThich::toan('<=', $take, SoNguyenLon::tao('0')))) {
                    continue;
                }
                if (TuongThich::dung(TuongThich::toan('%', $take, TuongThich::goi($d, 'ten', [6])))) {
                    ($fail)(409, 'CAPACITY_CONFIGURATION_INVALID', 'Quota chai/lon của lịch xưởng phải nguyên.');
                }
                TuongThich::goi($repo, 'insert', [$c_4, 'PhanBoLichSanXuat', (object) [
                    'plan_line_id' => $lineId,
                    'calendar_id' => TuongThich::lay($day, 'id'),
                    'qty_base' => TuongThich::goi($d, 'format', [$take]),
                ]]);
                ($remaining_2 = TuongThich::toan('-', $remaining_2, $take));
                if (TuongThich::dung(!TuongThich::dung($remaining_2))) {
                    break;
                }
            }
            if (TuongThich::dung($remaining_2)) {
                ($fail)(409, 'WORKSHOP_CAPACITY_EXCEEDED', 'Lịch xưởng chưa cấu hình hoặc không đủ năng lực còn lại.');
            }
        }
    };
    $create = function ($req_4 = GiaTri::Thieu) use (&$context, &$requireRow, &$repo, &$expectState, &$fail, &$saveLines, &$result) {
        return TuongThich::goi($context, 'write', [$req_4, 'plans.create', function ($c_5 = GiaTri::Thieu) use (&$req_4, &$requireRow, &$repo, &$expectState, &$fail, &$saveLines, &$result) {
            $b_3 = TuongThich::lay($req_4, 'body');
            $order_2 = ($requireRow)(TuongThich::goi($repo, 'one', [$c_5, 'DonHang', (object) [
                'id' => TuongThich::lay($b_3, 'orderId'),
            ], (object) [
                'lock' => true,
            ]]));
            ($expectState)($order_2, TuongThich::mang(['XAC_NHAN', 'DANG_GIAO']));
            if (TuongThich::dung(TuongThich::toan('>', TuongThich::lay($b_3, 'startDate'), TuongThich::lay($b_3, 'endDate')))) {
                ($fail)(422, 'SCHEDULE_INVALID', 'Ngày bắt đầu phải trước hoặc bằng ngày kết thúc.');
            }
            // Chỉ lập kế hoạch từ ngày hôm nay trở đi (03/12/2026).
            if ((string) TuongThich::lay($b_3, 'startDate') < NguCanhNghiepVu::businessDate()) {
                ($fail)(422, 'SCHEDULE_IN_PAST', 'Ngày bắt đầu kế hoạch phải từ ngày hôm nay trở đi.');
            }
            $id_3 = TuongThich::goi($repo, 'insert', [$c_5, 'KeHoachSanXuat', (object) [
                'order_id' => TuongThich::lay($order_2, 'id'),
                'start_date' => TuongThich::lay($b_3, 'startDate'),
                'end_date' => TuongThich::lay($b_3, 'endDate'),
                'created_by_id' => TuongThich::lay(TuongThich::lay($req_4, 'principal'), 'accountId'),
            ]]);
            ($saveLines)($c_5, $req_4, $b_3, $id_3, TuongThich::lay($order_2, 'id'));
            $after = TuongThich::goi($repo, 'one', [$c_5, 'KeHoachSanXuat', (object) [
                'id' => $id_3,
            ]]);
            TuongThich::goi($repo, 'audit', [$c_5, TuongThich::lay($req_4, 'principal'), 'plans.create', 'KeHoachSanXuat', $id_3, null, $after, TuongThich::lay($req_4, 'correlationId')]);
            return ($result)($c_5, $after, TuongThich::lay($req_4, 'principal'));
        }, 201]);
    };
    $update = function ($req_5 = GiaTri::Thieu) use (&$context, &$requireRow, &$repo, &$expectVersion, &$expectState, &$fail, &$workshop, &$result, &$saveLines, &$now) {
        return TuongThich::goi($context, 'write', [$req_5, 'plans.update', function ($c_6 = GiaTri::Thieu) use (&$req_5, &$requireRow, &$repo, &$expectVersion, &$expectState, &$fail, &$workshop, &$result, &$saveLines, &$now) {
            $b_4 = TuongThich::lay($req_5, 'body');
            $initial = ($requireRow)(TuongThich::goi($repo, 'one', [$c_6, 'KeHoachSanXuat', (object) [
                'id' => TuongThich::lay(TuongThich::lay($req_5, 'params'), 'id'),
            ]]));
            $order_3 = ($requireRow)(TuongThich::goi($repo, 'one', [$c_6, 'DonHang', (object) [
                'id' => TuongThich::lay($initial, 'order_id'),
            ], (object) [
                'lock' => true,
            ]]));
            $row_3 = ($requireRow)(TuongThich::goi($repo, 'one', [$c_6, 'KeHoachSanXuat', (object) [
                'id' => TuongThich::lay(TuongThich::lay($req_5, 'params'), 'id'),
            ], (object) [
                'lock' => true,
            ]]));
            ($expectVersion)($row_3, TuongThich::lay($b_4, 'expectedVersion'));
            ($expectState)($row_3, TuongThich::mang(['CHO_DUYET']));
            if (TuongThich::dung((!TuongThich::bang(TuongThich::chuyen('String', [TuongThich::lay($b_4, 'orderId')]), TuongThich::chuyen('String', [TuongThich::lay($row_3, 'order_id')]))))) {
                ($fail)(422, 'PLAN_ORDER_IMMUTABLE', 'Không được đổi đơn hàng nguồn của kế hoạch đã lưu.');
            }
            ($expectState)($order_3, TuongThich::mang(['XAC_NHAN', 'DANG_GIAO']));
            if (TuongThich::dung(TuongThich::toan('>', TuongThich::lay($b_4, 'startDate'), TuongThich::lay($b_4, 'endDate')))) {
                ($fail)(422, 'SCHEDULE_INVALID', 'Ngày bắt đầu phải trước hoặc bằng ngày kết thúc.');
            }
            // Sửa kế hoạch: ngày bắt đầu mới phải từ hôm nay trở đi (giữ nguyên ngày đã lưu thì vẫn cho).
            if ((string) TuongThich::lay($b_4, 'startDate') < NguCanhNghiepVu::businessDate()
                && (string) TuongThich::lay($b_4, 'startDate') !== substr((string) TuongThich::lay($row_3, 'start_date'), 0, 10)) {
                ($fail)(422, 'SCHEDULE_IN_PAST', 'Ngày bắt đầu kế hoạch phải từ ngày hôm nay trở đi.');
            }
            $oldLines = TuongThich::goi($repo, 'find', [$c_6, 'ChiTietKeHoachSanXuat', (object) [
                'plan_id' => TuongThich::lay($row_3, 'id'),
            ], (object) [
                'lock' => true,
            ]]);
            foreach (TuongThich::lap($oldLines) as $_giaTri23) {
                $line_2 = $_giaTri23;
                ($workshop)(TuongThich::lay($req_5, 'principal'), TuongThich::lay($line_2, 'workshop_id'));
            }
            $before = ($result)($c_6, $row_3, TuongThich::lay($req_5, 'principal'));
            TuongThich::goi($repo, 'clearPendingLines', [$c_6, TuongThich::lay($row_3, 'id')]);
            ($saveLines)($c_6, $req_5, $b_4, TuongThich::lay($row_3, 'id'), TuongThich::lay($order_3, 'id'), new TapGiaTri(TuongThich::goi($oldLines, 'map', [function ($l_7 = GiaTri::Thieu) {
                return TuongThich::chuyen('String', [TuongThich::lay($l_7, 'bom_version_id')]);
            }])));
            TuongThich::goi($repo, 'update', [$c_6, 'KeHoachSanXuat', (object) [
                'id' => TuongThich::lay($row_3, 'id'),
            ], (object) [
                'start_date' => TuongThich::lay($b_4, 'startDate'),
                'end_date' => TuongThich::lay($b_4, 'endDate'),
                'version' => TuongThich::toan('+', TuongThich::chuyen('Number', [TuongThich::lay($row_3, 'version')]), 1),
                'updated_at' => ($now)(),
            ]]);
            $after_2 = ($result)($c_6, ($requireRow)(TuongThich::goi($repo, 'one', [$c_6, 'KeHoachSanXuat', (object) [
                'id' => TuongThich::lay($row_3, 'id'),
            ]])), TuongThich::lay($req_5, 'principal'));
            TuongThich::goi($repo, 'audit', [$c_6, TuongThich::lay($req_5, 'principal'), 'plans.update', 'KeHoachSanXuat', TuongThich::lay($row_3, 'id'), $before, $after_2, TuongThich::lay($req_5, 'correlationId')]);
            return $after_2;
        }]);
    };
    $cancel = static function ($request) use ($context, $repo, $requireRow, $expectVersion, $expectState, $canCancel, $fail, $now, $result) {
        return ($context->write)($request, 'plans.cancel', static function (PhienTruyVan $db)
            use ($request, $repo, $requireRow, $expectVersion, $expectState, $canCancel, $fail, $now, $result) {
            $key = (object) ['id' => $request->params->id];
            $initial = $requireRow(($repo->one)($db, 'KeHoachSanXuat', $key));
            $lock = (object) ['lock' => true];
            // Khóa đơn trước kế hoạch, cùng thứ tự với cập nhật phân công sản xuất.
            $requireRow(($repo->one)($db, 'DonHang', (object) ['id' => $initial->order_id], $lock));
            $plan = $requireRow(($repo->one)($db, 'KeHoachSanXuat', $key, $lock));
            $expectVersion($plan, $request->body->expectedVersion);
            $expectState($plan, TuongThich::mang(['CHO_DUYET', 'TU_CHOI']));
            if (!$canCancel($plan, $request->principal)) {
                $fail(403, 'PLAN_NOT_OWNER', 'Chỉ người lập mới được xóa kế hoạch.');
            }

            $changes = (object) ['status' => 'HUY', 'version' => (int) $plan->version + 1, 'updated_at' => $now()];
            ($repo->update)($db, 'KeHoachSanXuat', $key, $changes);
            $cancelled = $requireRow(($repo->one)($db, 'KeHoachSanXuat', $key));
            $response = $result($db, $cancelled, $request->principal);
            ($repo->audit)($db, $request->principal, 'plans.cancel', 'KeHoachSanXuat', $plan->id,
                $plan, $cancelled, $request->correlationId);
            return $response;
        });
    };
    $decide = function ($req_6 = GiaTri::Thieu) use (&$context, &$requireRow, &$repo, &$expectVersion, &$expectState, &$fail, &$workshop, &$d, &$policy, &$now, &$result) {
        return TuongThich::goi($context, 'write', [$req_6, 'plans.decide', function ($c_7 = GiaTri::Thieu) use (&$req_6, &$requireRow, &$repo, &$expectVersion, &$expectState, &$fail, &$workshop, &$d, &$policy, &$now, &$result) {
            if (TuongThich::dung((TuongThich::bang(TuongThich::lay(TuongThich::lay($req_6, 'body'), 'decision'), 'APPROVE')))) {
                TuongThich::goi(CacMoDun::lay('modules/production/forecast-repository'), 'warehouses', [$c_7, $req_6]);
            }
            $row_4 = ($requireRow)(TuongThich::goi($repo, 'one', [$c_7, 'KeHoachSanXuat', (object) [
                'id' => TuongThich::lay(TuongThich::lay($req_6, 'params'), 'id'),
            ], (object) [
                'lock' => true,
            ]]));
            ($expectVersion)($row_4, TuongThich::lay(TuongThich::lay($req_6, 'body'), 'expectedVersion'));
            ($expectState)($row_4, TuongThich::mang(['CHO_DUYET']));
            if (TuongThich::dung((TuongThich::bang(TuongThich::chuyen('String', [TuongThich::lay($row_4, 'created_by_id')]), TuongThich::lay(TuongThich::lay($req_6, 'principal'), 'accountId'))))) {
                ($fail)(403, 'MAKER_CHECKER', 'Người lập không được tự duyệt.');
            }
            if (TuongThich::dung((TuongThich::bang(TuongThich::chuyen('String', [TuongThich::goi($repo, 'lastEditor', [$c_7, TuongThich::lay($row_4, 'id')])]), TuongThich::lay(TuongThich::lay($req_6, 'principal'), 'accountId'))))) {
                ($fail)(403, 'MAKER_CHECKER', 'Người sửa cuối không được tự duyệt hoặc từ chối kế hoạch.');
            }
            $approve = (TuongThich::bang(TuongThich::lay(TuongThich::lay($req_6, 'body'), 'decision'), 'APPROVE'));
            if (TuongThich::dung((TuongThich::dung($_giaTri24 = !TuongThich::dung($approve)) ? !TuongThich::dung(TuongThich::goi(TuongThich::lay(TuongThich::lay($req_6, 'body'), 'reason'), 'trim', [], true)) : $_giaTri24))) {
                ($fail)(422, 'REASON_REQUIRED', 'Từ chối phải có lý do.');
            }
            if (TuongThich::dung((TuongThich::dung($_giaTri25 = !TuongThich::dung($approve)) ? TuongThich::toan('>', TuongThich::lay(TuongThich::goi(TuongThich::lay(TuongThich::lay($req_6, 'body'), 'reason'), 'trim', []), 'length'), 1000) : $_giaTri25))) {
                ($fail)(422, 'REASON_TOO_LONG', 'Lý do từ chối không được vượt 1000 ký tự.');
            }
            $lines_2 = TuongThich::goi($repo, 'find', [$c_7, 'ChiTietKeHoachSanXuat', (object) [
                'plan_id' => TuongThich::lay($row_4, 'id'),
            ], (object) [
                'lock' => true,
            ]]);
            foreach (TuongThich::lap($lines_2) as $_giaTri26) {
                $line_3 = $_giaTri26;
                ($workshop)(TuongThich::lay($req_6, 'principal'), TuongThich::lay($line_3, 'workshop_id'));
                if (TuongThich::dung(!TuongThich::dung($approve))) {
                    continue;
                }
                $bom_4 = ($requireRow)(TuongThich::goi($repo, 'one', [$c_7, 'DinhMuc', (object) [
                    'id' => TuongThich::lay($line_3, 'bom_version_id'),
                ]]));
                $bomLines = TuongThich::goi($repo, 'find', [$c_7, 'ChiTietDinhMuc', (object) [
                    'bom_id' => TuongThich::lay($bom_4, 'id'),
                ]]);
                if (TuongThich::dung(!TuongThich::dung(TuongThich::lay($bomLines, 'length')))) {
                    ($fail)(409, 'BOM_EMPTY', 'Định mức chưa có nguyên liệu.');
                }
                foreach (TuongThich::lap($bomLines) as $_giaTri27) {
                    $material_2 = $_giaTri27;
                    $item_2 = ($requireRow)(TuongThich::goi($repo, 'one', [$c_7, 'NguyenLieu', (object) [
                        'id' => TuongThich::lay($material_2, 'material_id'),
                    ]]));
                    ($expectState)($item_2, TuongThich::mang(['ACTIVE']));
                    if (TuongThich::dung((!TuongThich::bang(TuongThich::chuyen('String', [TuongThich::lay($item_2, 'base_unit_id')]), TuongThich::chuyen('String', [TuongThich::lay($material_2, 'unit_id')]))))) {
                        ($fail)(409, 'BOM_UNIT_INVALID', 'Định mức phải dùng đơn vị cơ sở của nguyên liệu.');
                    }
                    $unit_4 = ($requireRow)(TuongThich::goi($repo, 'one', [$c_7, 'DonViTinh', (object) [
                        'id' => TuongThich::lay($item_2, 'base_unit_id'),
                    ]]));
                    $need = TuongThich::goi($d, 'demand', [TuongThich::lay($line_3, 'qty_base'), TuongThich::lay($material_2, 'qty_per_output'), TuongThich::lay($bom_4, 'output_qty_base'), !TuongThich::dung(!TuongThich::dung(TuongThich::lay($unit_4, 'discrete')))]);
                    $required_2 = TuongThich::goi($d, 'parse', [$need]);
                    $demandId = TuongThich::goi($repo, 'insert', [$c_7, 'NhuCauNguyenLieuKHSX', (object) [
                        'plan_line_id' => TuongThich::lay($line_3, 'id'),
                        'bom_line_id' => TuongThich::lay($material_2, 'id'),
                        'material_id' => TuongThich::lay($item_2, 'id'),
                        'unit_id' => TuongThich::lay($unit_4, 'id'),
                        'qty_required' => $need,
                        'snapshot_available' => '0.000000',
                        'shortage' => $need,
                        'policy_revision' => TuongThich::lay($policy, 'revision'),
                    ]]);
                    $use = TuongThich::goi(CacMoDun::lay('modules/production/forecast-repository'), 'allocate', [$c_7, $demandId, TuongThich::lay($item_2, 'id'), $required_2, TuongThich::lay($req_6, 'principal')]);
                    TuongThich::goi($repo, 'update', [$c_7, 'NhuCauNguyenLieuKHSX', (object) [
                        'id' => $demandId,
                    ], (object) [
                        'snapshot_available' => TuongThich::goi($d, 'format', [$use]),
                        'shortage' => TuongThich::goi($d, 'format', [TuongThich::toan('-', $required_2, $use)]),
                    ]]);
                }
            }
            TuongThich::goi($repo, 'update', [$c_7, 'KeHoachSanXuat', (object) [
                'id' => TuongThich::lay($row_4, 'id'),
            ], (object) [
                'status' => (TuongThich::dung($approve) ? 'DA_DUYET' : 'TU_CHOI'),
                'approver_id' => TuongThich::lay(TuongThich::lay($req_6, 'principal'), 'accountId'),
                'decided_at' => ($now)(),
                'rejection_reason' => (TuongThich::dung($approve) ? null : TuongThich::goi(TuongThich::lay(TuongThich::lay($req_6, 'body'), 'reason'), 'trim', [])),
                'version' => TuongThich::toan('+', TuongThich::lay($row_4, 'version'), 1),
                'updated_at' => ($now)(),
            ]]);
            $after_3 = TuongThich::goi($repo, 'one', [$c_7, 'KeHoachSanXuat', (object) [
                'id' => TuongThich::lay($row_4, 'id'),
            ]]);
            $response = ($result)($c_7, $after_3, TuongThich::lay($req_6, 'principal'));
            TuongThich::goi($repo, 'audit', [$c_7, TuongThich::lay($req_6, 'principal'), 'plans.decide', 'KeHoachSanXuat', TuongThich::lay($row_4, 'id'), $row_4, $after_3, TuongThich::lay($req_6, 'correlationId')]);
            TuongThich::goi($repo, 'audit', [$c_7, TuongThich::lay($req_6, 'principal'), TuongThich::toan('+', 'plans.handoff.', TuongThich::goi(TuongThich::lay($response, 'handoffTarget'), 'toLowerCase', [])), 'KeHoachSanXuat', TuongThich::lay($row_4, 'id'), null, $response, TuongThich::lay($req_6, 'correlationId')]);
            return $response;
        }]);
    };
    $bomVersions = function ($req_7 = GiaTri::Thieu) use (&$context, &$repo) {
        return TuongThich::goi($context, 'read', [function ($c_8 = GiaTri::Thieu) use (&$repo, &$req_7) {
            $rows_2 = TuongThich::goi($repo, 'find', [$c_8, 'DinhMuc', (object) [
                'product_id' => TuongThich::lay(TuongThich::lay($req_7, 'params'), 'id'),
                'is_plan_override' => false,
            ]]);
            $data_2 = TuongThich::mang([]);
            foreach (TuongThich::lap($rows_2) as $_giaTri28) {
                $r_2 = $_giaTri28;
                $ls = TuongThich::goi($repo, 'find', [$c_8, 'ChiTietDinhMuc', (object) [
                    'bom_id' => TuongThich::lay($r_2, 'id'),
                ]]);
                TuongThich::goi($data_2, 'push', [(object) [
                    'id' => TuongThich::chuyen('String', [TuongThich::lay($r_2, 'id')]),
                    'productId' => TuongThich::chuyen('String', [TuongThich::lay($r_2, 'product_id')]),
                    'revision' => TuongThich::lay($r_2, 'revision'),
                    'effectiveFrom' => TuongThich::toan('+', TuongThich::lay($r_2, 'effective_from'), 'T00:00:00+07:00'),
                    'effectiveTo' => (TuongThich::dung(TuongThich::lay($r_2, 'effective_to')) ? TuongThich::toan('+', TuongThich::lay($r_2, 'effective_to'), 'T23:59:59+07:00') : null),
                    'outputQuantityBase' => TuongThich::lay($r_2, 'output_qty_base'),
                    'lines' => TuongThich::goi($ls, 'map', [function ($l_8 = GiaTri::Thieu) {
                        return (object) [
                            'id' => TuongThich::chuyen('String', [TuongThich::lay($l_8, 'id')]),
                            'materialId' => TuongThich::chuyen('String', [TuongThich::lay($l_8, 'material_id')]),
                            'unitId' => TuongThich::chuyen('String', [TuongThich::lay($l_8, 'unit_id')]),
                            'quantityPerOutputBase' => TuongThich::lay($l_8, 'qty_per_output'),
                        ];
                    }]),
                ]]);
            }
            return (object) [
                'data' => $data_2,
                'meta' => (object) [
                    'page' => 1,
                    'pageSize' => (TuongThich::dung($_giaTri29 = TuongThich::lay($data_2, 'length')) ? $_giaTri29 : 1),
                    'total' => TuongThich::lay($data_2, 'length'),
                ],
            ];
        }]);
    };
    $queue = function ($req_8 = GiaTri::Thieu) use (&$context, &$fail, &$repo, &$result) {
        return TuongThich::goi($context, 'read', [function ($c_9 = GiaTri::Thieu) use (&$req_8, &$fail, &$repo, &$result) {
            $audience = TuongThich::lay(TuongThich::lay($req_8, 'query'), 'audience');
            $permission = TuongThich::lay((object) [
                'PLANNING' => 'plans.create',
                'PURCHASING' => 'purchases.create',
                'WORKSHOP' => 'materialRequests.create',
            ], $audience);
            if (TuongThich::dung((TuongThich::dung($_giaTri30 = !TuongThich::dung($permission)) ? $_giaTri30 : !TuongThich::dung(TuongThich::goi(TuongThich::lay(TuongThich::lay($req_8, 'principal'), 'permissions'), 'includes', [$permission]))))) {
                ($fail)(403, 'FORBIDDEN', 'Không có quyền nhận danh sách xử lý này.');
            }
            $data_3 = TuongThich::mang([]);
            foreach (TuongThich::lap(TuongThich::goi($repo, 'queueCandidates', [$c_9, TuongThich::lay($req_8, 'principal'), $audience])) as $_giaTri31) {
                $row_5 = $_giaTri31;
                if (TuongThich::dung((TuongThich::bang($audience, 'PURCHASING')))) {
                    if (TuongThich::dung(TuongThich::lay(TuongThich::lay($req_8, 'principal'), 'customerId'))) {
                        ($fail)(403, 'FORBIDDEN', 'Chỉ tài khoản nội bộ có quyền mua hàng được nhận yêu cầu.');
                    }
                    $request = TuongThich::goi(CacMoDun::lay('modules/purchasing/request-source'), 'requestSource', [$c_9, $row_5, TuongThich::lay($req_8, 'principal')]);
                    foreach ($request->lines->lay(0)->materialDemands as $demand) {
                        if (bccomp($demand->purchaseRequiredBase, '0', 6) > 0) {
                            $data_3->push($request);
                            break;
                        }
                    }
                    continue;
                }
                $plan = ($result)($c_9, $row_5, TuongThich::lay($req_8, 'principal'));
                if (TuongThich::dung((!TuongThich::bang(TuongThich::lay($plan, 'handoffTarget'), $audience)))) {
                    continue;
                }
                TuongThich::goi($data_3, 'push', [$plan]);
            }
            $page_2 = (TuongThich::dung($_giaTri32 = TuongThich::lay(TuongThich::lay($req_8, 'query'), 'page')) ? $_giaTri32 : 1);
            $pageSize_2 = (TuongThich::dung($_giaTri33 = TuongThich::lay(TuongThich::lay($req_8, 'query'), 'pageSize')) ? $_giaTri33 : 20);
            return (object) [
                'data' => TuongThich::goi($data_3, 'slice', [TuongThich::toan('*', TuongThich::toan('-', $page_2, 1), $pageSize_2), TuongThich::toan('*', $page_2, $pageSize_2)]),
                'meta' => (object) [
                    'page' => $page_2,
                    'pageSize' => $pageSize_2,
                    'total' => TuongThich::lay($data_3, 'length'),
                ],
            ];
        }]);
    };
    $materialDemands = function ($req_9 = GiaTri::Thieu) use (&$read) {
        $r_3 = ($read)($req_9);
        return (object) [
            'data' => TuongThich::goi(TuongThich::lay($r_3, 'lines'), 'flatMap', [function ($l_9 = GiaTri::Thieu) {
                return TuongThich::lay($l_9, 'materialDemands');
            }]),
        ];
    };
    return (object) [
        'list' => $list,
        'read' => $read,
        'create' => $create,
        'update' => $update,
        'decide' => $decide,
        'cancel' => $cancel,
        'queue' => $queue,
        'bomVersions' => $bomVersions,
        'materialDemands' => $materialDemands,
        'planningContext' => function ($req_10 = GiaTri::Thieu) use (&$context) {
            return TuongThich::goi($context, 'read', [function ($c_10 = GiaTri::Thieu) use (&$req_10) {
                return TuongThich::goi(CacMoDun::lay('modules/production/planning-context'), 'planningContext', [$c_10, $req_10]);
            }]);
        },
    ];
};
$repo = CacMoDun::lay('modules/production/repository');
$d = CacMoDun::lay('shared/decimal');
$policy = CacMoDun::lay('shared/business-policy');
$_giaTri35 = CacMoDun::lay('shared/business-context');
$fail = TuongThich::lay($_giaTri35, 'fail');
$requireRow = TuongThich::lay($_giaTri35, 'requireRow');
$expectVersion = TuongThich::lay($_giaTri35, 'expectVersion');
$expectState = TuongThich::lay($_giaTri35, 'expectState');
$now = TuongThich::lay($_giaTri35, 'now');
return (object) [
    'createProductionService' => $createProductionService,
];
