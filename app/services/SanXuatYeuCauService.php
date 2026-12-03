<?php
declare(strict_types=1);

namespace Kho;

use stdClass;

// Chuyển từ backend/src/modules/production/request-service.js.
$createRequestService = function ($context = GiaTri::Thieu) use (&$repo, &$fail, &$d, &$definitions, &$requireRow, &$expectState, &$expectVersion, &$now) {
    $exactMaterials = function ($c = GiaTri::Thieu, $lineId = GiaTri::Thieu, $inputs = GiaTri::Thieu) use (&$repo, &$fail, &$d) {
        $demands = TuongThich::goi($repo, 'find', [$c, 'NhuCauNguyenLieuKHSX', (object) [
            'plan_line_id' => $lineId,
        ], (object) [
            'lock' => true,
        ]]);
        $seen = new TapGiaTri();
        if (TuongThich::dung((TuongThich::dung($_giaTri1 = !TuongThich::dung(TuongThich::lay($demands, 'length'))) ? $_giaTri1 : (!TuongThich::bang(TuongThich::lay($inputs, 'length'), TuongThich::lay($demands, 'length')))))) {
            ($fail)(422, 'PLAN_MATERIALS_REQUIRED', 'Phiếu phải có đủ nguyên vật liệu và đúng số lượng trong kế hoạch đã duyệt.');
        }
        foreach (TuongThich::lap($inputs) as $_giaTri2) {
            $input = $_giaTri2;
            $id = TuongThich::chuyen('String', [(TuongThich::rong($_giaTri3 = TuongThich::lay($input, 'demandId')) ? TuongThich::lay($input, 'demand_id') : $_giaTri3)]);
            $material = TuongThich::chuyen('String', [(TuongThich::rong($_giaTri4 = TuongThich::lay($input, 'materialId')) ? TuongThich::lay($input, 'material_id') : $_giaTri4)]);
            $demand = TuongThich::goi($demands, 'find', [function ($r = GiaTri::Thieu) use (&$id) {
                return (TuongThich::bang(TuongThich::chuyen('String', [TuongThich::lay($r, 'id')]), $id));
            }]);
            if (TuongThich::dung((TuongThich::dung($_giaTri5 = (TuongThich::dung($_giaTri6 = (TuongThich::dung($_giaTri7 = TuongThich::goi($seen, 'has', [$id])) ? $_giaTri7 : !TuongThich::dung($demand))) ? $_giaTri6 : (!TuongThich::bang(TuongThich::chuyen('String', [TuongThich::lay($demand, 'material_id')]), $material)))) ? $_giaTri5 : (!TuongThich::bang(TuongThich::goi($d, 'positive', [(TuongThich::rong($_giaTri8 = TuongThich::lay($input, 'quantityBase')) ? TuongThich::lay($input, 'qty_base') : $_giaTri8)]), TuongThich::goi($d, 'parse', [TuongThich::lay($demand, 'qty_required')])))))) {
                ($fail)(422, 'PLAN_QUANTITY_MISMATCH', 'Không được thêm, bớt nguyên vật liệu hoặc thay đổi số lượng đã ghi trong kế hoạch.');
            }
            TuongThich::goi($seen, 'add', [$id]);
        }
    };
    $checkScope = function ($req = GiaTri::Thieu, $workshop = GiaTri::Thieu) use (&$fail) {
        if (TuongThich::dung(!TuongThich::dung(TuongThich::goi(TuongThich::lay(TuongThich::lay($req, 'principal'), 'workshopIds'), 'includes', [TuongThich::chuyen('String', [$workshop])])))) {
            ($fail)(403, 'WORKSHOP_SCOPE', 'Không được cấp phạm vi xưởng.');
        }
    };
    $result = function ($c_2 = GiaTri::Thieu, $kind = GiaTri::Thieu, $row = GiaTri::Thieu, $req_2 = GiaTri::Thieu, bool $detail = false) use (&$checkScope, &$repo, &$definitions) {
        ($checkScope)($req_2, TuongThich::lay($row, 'workshop_id'));
        $lines = TuongThich::goi($repo, 'find', [$c_2, TuongThich::lay(TuongThich::lay($definitions, $kind), 'lines'), (object) [
            'request_id' => TuongThich::lay($row, 'id'),
        ]]);
        $handoff = [];
        if ($kind === 'materialRequests') {
            $handoff['receiptStatus'] = property_exists($row, 'receipt_status')
                ? $row->receipt_status : ($repo->receiptStatus)($c_2, (string) $row->id);
            if ($detail) {
                $handoff['deliveries'] = ($repo->deliveries)($c_2, (string) $row->id);
            }
            // Lần xuất đầu tiên xưởng chưa xác nhận nhận: để danh sách hiện nút "Xác nhận đã nhận nguyên liệu" ngay ngoài hàng.
            if ($handoff['receiptStatus'] === 'CHO_XAC_NHAN_NGUYEN_LIEU') {
                foreach ($handoff['deliveries'] ?? ($repo->deliveries)($c_2, (string) $row->id) as $delivery) {
                    if ($delivery->receivedAt === null) {
                        $handoff['pendingReceiptIssueId'] = $delivery->id;
                        break;
                    }
                }
            }
        }
        return (object) [
            ...$handoff,
            'id' => TuongThich::chuyen('String', [TuongThich::lay($row, 'id')]),
            'code' => TuongThich::lay($row, 'code'),
            'status' => TuongThich::lay($row, 'status'),
            'version' => TuongThich::lay($row, 'version'),
            'planLineId' => TuongThich::chuyen('String', [TuongThich::lay($row, 'plan_line_id')]),
            'workshopId' => TuongThich::chuyen('String', [TuongThich::lay($row, 'workshop_id')]),
            ...TuongThich::thuocTinh((TuongThich::dung((TuongThich::bang($kind, 'materialRequests'))) ? (object) [
                'notes' => (TuongThich::rong($_giaTri9 = TuongThich::lay($row, 'notes')) ? null : $_giaTri9),
            ] : (object) [])),
            'lines' => TuongThich::goi($lines, 'map', [function ($l = GiaTri::Thieu) use (&$kind) {
                return (TuongThich::dung((TuongThich::bang($kind, 'materialRequests'))) ? (object) [
                    'id' => TuongThich::chuyen('String', [TuongThich::lay($l, 'id')]),
                    'demandId' => TuongThich::chuyen('String', [TuongThich::lay($l, 'demand_id')]),
                    'materialId' => TuongThich::chuyen('String', [TuongThich::lay($l, 'material_id')]),
                    'unitId' => TuongThich::chuyen('String', [TuongThich::lay($l, 'unit_id')]),
                    'quantityBase' => TuongThich::lay($l, 'qty_base'),
                ] : (object) [
                    'id' => TuongThich::chuyen('String', [TuongThich::lay($l, 'id')]),
                    'productLotId' => TuongThich::chuyen('String', [TuongThich::lay($l, 'product_lot_id')]),
                    'quantityCompletedBase' => TuongThich::lay($l, 'qty_completed'),
                ]);
            }]),
        ];
    };
    $list = function ($kind_2 = GiaTri::Thieu, $req_3 = GiaTri::Thieu) use (&$context, &$repo, &$definitions, &$result) {
        return TuongThich::goi($context, 'read', [function ($c_3 = GiaTri::Thieu) use (&$req_3, &$repo, &$definitions, &$kind_2, &$result) {
            $page = (TuongThich::dung($_giaTri10 = TuongThich::lay(TuongThich::lay($req_3, 'query'), 'page')) ? $_giaTri10 : 1);
            $pageSize = (TuongThich::dung($_giaTri11 = TuongThich::lay(TuongThich::lay($req_3, 'query'), 'pageSize')) ? $_giaTri11 : 20);
            $_giaTri12 = TuongThich::goi($repo, 'list', [$c_3, TuongThich::lay(TuongThich::lay($definitions, $kind_2), 'table'), TuongThich::lay($req_3, 'principal'), (object) [
                ...TuongThich::thuocTinh(TuongThich::lay($req_3, 'query')),
                'page' => $page,
                'pageSize' => $pageSize,
            ]]);
            $rows = TuongThich::lay($_giaTri12, 'rows');
            $total = TuongThich::lay($_giaTri12, 'total');
            return (object) [
                'data' => TuongThich::goi(TuongThich::toanCuc('Promise'), 'all', [TuongThich::goi($rows, 'map', [function ($r_2 = GiaTri::Thieu) use (&$result, &$c_3, &$kind_2, &$req_3) {
                    return ($result)($c_3, $kind_2, $r_2, $req_3);
                }])]),
                'meta' => (object) [
                    'page' => $page,
                    'pageSize' => $pageSize,
                    'total' => $total,
                ],
            ];
        }]);
    };
    $read = function ($kind_3 = GiaTri::Thieu, $req_4 = GiaTri::Thieu) use (&$context, &$result, &$requireRow, &$repo, &$definitions) {
        return TuongThich::goi($context, 'read', [function ($c_4 = GiaTri::Thieu) use (&$result, &$kind_3, &$requireRow, &$repo, &$definitions, &$req_4) {
            return ($result)($c_4, $kind_3, ($requireRow)(TuongThich::goi($repo, 'one', [$c_4, TuongThich::lay(TuongThich::lay($definitions, $kind_3), 'table'), (object) [
                'id' => TuongThich::lay(TuongThich::lay($req_4, 'params'), 'id'),
            ]])), $req_4, true);
        }]);
    };
    $create = function ($kind_4 = GiaTri::Thieu, $req_5 = GiaTri::Thieu) use (&$context, &$definitions, &$requireRow, &$repo, &$checkScope, &$expectState, &$exactMaterials, &$fail, &$d, &$result) {
        return TuongThich::goi($context, 'write', [$req_5, TuongThich::toan('+', $kind_4, '.create'), function ($c_5 = GiaTri::Thieu) use (&$req_5, &$definitions, &$kind_4, &$requireRow, &$repo, &$checkScope, &$expectState, &$exactMaterials, &$fail, &$d, &$result) {
            $b = TuongThich::lay($req_5, 'body');
            $config = TuongThich::lay($definitions, $kind_4);
            if (TuongThich::dung((TuongThich::bang($kind_4, 'materialRequests')))) {
                TuongThich::goi(CacMoDun::lay('modules/production/forecast-repository'), 'warehouses', [$c_5, $req_5]);
            }
            $initialLine = ($requireRow)(TuongThich::goi($repo, 'one', [$c_5, 'ChiTietKeHoachSanXuat', (object) [
                'id' => TuongThich::lay($b, 'planLineId'),
            ]]));
            ($checkScope)($req_5, TuongThich::lay($initialLine, 'workshop_id'));
            ($requireRow)(TuongThich::goi($repo, 'one', [$c_5, 'KeHoachSanXuat', (object) [
                'id' => TuongThich::lay($initialLine, 'plan_id'),
            ], (object) [
                'lock' => true,
            ]]));
            $line = ($requireRow)(TuongThich::goi($repo, 'one', [$c_5, 'ChiTietKeHoachSanXuat', (object) [
                'id' => TuongThich::lay($b, 'planLineId'),
            ], (object) [
                'lock' => true,
            ]]));
            $plan = ($requireRow)(TuongThich::goi($repo, 'one', [$c_5, 'KeHoachSanXuat', (object) [
                'id' => TuongThich::lay($line, 'plan_id'),
            ], (object) [
                'lock' => true,
            ]]));
            ($expectState)($plan, TuongThich::mang(['DA_DUYET', 'DANG_THUC_HIEN']));
            if (TuongThich::dung((TuongThich::bang($kind_4, 'materialRequests')))) {
                TuongThich::goi(CacMoDun::lay('modules/production/material-release-gate'), 'assertCanRequestMaterials', [$c_5, $plan, TuongThich::lay($req_5, 'principal')]);
            }
            if (TuongThich::dung((TuongThich::bang($kind_4, 'materialRequests')))) {
                ($exactMaterials)($c_5, TuongThich::lay($line, 'id'), TuongThich::lay($b, 'lines'));
            }
            if ($kind_4 === 'productRequests' && !NhanNguyenLieuXuong::daNhan($c_5, (string) TuongThich::lay($line, 'id'))) {
                ($fail)(409, 'MATERIALS_NOT_RECEIVED', 'Xưởng chưa xác nhận đã nhận nguyên liệu cho phân công này nên chưa được lập yêu cầu nhập thành phẩm.');
            }
            $notes = (TuongThich::dung((TuongThich::bang($kind_4, 'materialRequests'))) ? TuongThich::goi((TuongThich::rong($_giaTri13 = TuongThich::lay($b, 'notes')) ? '' : $_giaTri13), 'trim', []) : null);
            if (TuongThich::dung((TuongThich::dung($_giaTri14 = $notes) ? TuongThich::toan('>', TuongThich::lay($notes, 'length'), 2000) : $_giaTri14))) {
                ($fail)(422, 'NOTES_TOO_LONG', 'Ghi chú tối đa 2000 ký tự.');
            }
            $id_2 = TuongThich::goi($repo, 'insert', [$c_5, TuongThich::lay($config, 'table'), (object) [
                'plan_line_id' => TuongThich::lay($line, 'id'),
                'workshop_id' => TuongThich::lay($line, 'workshop_id'),
                'created_by_id' => TuongThich::lay(TuongThich::lay($req_5, 'principal'), 'accountId'),
                ...TuongThich::thuocTinh((TuongThich::dung((TuongThich::bang($kind_4, 'materialRequests'))) ? (object) [
                    'notes' => (TuongThich::dung($_giaTri15 = $notes) ? $_giaTri15 : null),
                ] : (object) [])),
            ]]);
            $inputs_2 = TuongThich::goi(TuongThich::mang([...TuongThich::phanTu(TuongThich::lay($b, 'lines'))]), 'sort', [function ($a = GiaTri::Thieu, $b_2 = GiaTri::Thieu) {
                return (TuongThich::dung(TuongThich::toan('<', TuongThich::chuyen('BigInt', [(TuongThich::dung($_giaTri16 = TuongThich::lay($a, 'demandId')) ? $_giaTri16 : TuongThich::lay($a, 'productLotId'))]), TuongThich::chuyen('BigInt', [(TuongThich::dung($_giaTri17 = TuongThich::lay($b_2, 'demandId')) ? $_giaTri17 : TuongThich::lay($b_2, 'productLotId'))]))) ? TuongThich::am(1) : 1);
            }]);
            $seen_2 = new TapGiaTri();
            foreach (TuongThich::lap($inputs_2) as $_giaTri18) {
                $input_2 = $_giaTri18;
                $key = (TuongThich::dung($_giaTri19 = TuongThich::lay($input_2, 'demandId')) ? $_giaTri19 : TuongThich::lay($input_2, 'productLotId'));
                if (TuongThich::dung(TuongThich::goi($seen_2, 'has', [$key]))) {
                    ($fail)(422, 'DUPLICATE_SOURCE', 'Dòng nguồn bị lặp.');
                }
                TuongThich::goi($seen_2, 'add', [$key]);
                if (TuongThich::dung((TuongThich::bang($kind_4, 'materialRequests')))) {
                    $demand_2 = ($requireRow)(TuongThich::goi($repo, 'one', [$c_5, 'NhuCauNguyenLieuKHSX', (object) [
                        'id' => TuongThich::lay($input_2, 'demandId'),
                        'plan_line_id' => TuongThich::lay($line, 'id'),
                    ], (object) [
                        'lock' => true,
                    ]]));
                    if (TuongThich::dung((!TuongThich::bang(TuongThich::chuyen('String', [TuongThich::lay($demand_2, 'material_id')]), TuongThich::lay($input_2, 'materialId'))))) {
                        ($fail)(422, 'MATERIAL_MISMATCH', 'Nguyên liệu không trùng nhu cầu.');
                    }
                    $qty = TuongThich::goi($d, 'positive', [TuongThich::lay($input_2, 'quantityBase')]);
                    $unit = ($requireRow)(TuongThich::goi($repo, 'one', [$c_5, 'DonViTinh', (object) [
                        'id' => TuongThich::lay($demand_2, 'unit_id'),
                    ]]));
                    if (TuongThich::dung((TuongThich::dung($_giaTri20 = TuongThich::lay($unit, 'discrete')) ? TuongThich::toan('%', $qty, TuongThich::goi($d, 'ten', [6])) : $_giaTri20))) {
                        ($fail)(422, 'DISCRETE_QUANTITY', 'Đơn vị đếm phải là số nguyên.');
                    }
                    if (TuongThich::dung(TuongThich::toan('>', TuongThich::toan('+', TuongThich::goi($d, 'parse', [TuongThich::goi($repo, 'requested', [$c_5, $kind_4, TuongThich::lay($demand_2, 'id')])]), $qty), TuongThich::goi($d, 'parse', [TuongThich::lay($demand_2, 'qty_required')])))) {
                        ($fail)(409, 'DEMAND_QUOTA_EXCEEDED', 'Tổng yêu cầu vượt nhu cầu định mức.');
                    }
                    TuongThich::goi($repo, 'insert', [$c_5, TuongThich::lay($config, 'lines'), (object) [
                        'request_id' => $id_2,
                        'demand_id' => TuongThich::lay($demand_2, 'id'),
                        'material_id' => TuongThich::lay($demand_2, 'material_id'),
                        'unit_id' => TuongThich::lay($demand_2, 'unit_id'),
                        'qty_base' => TuongThich::lay($input_2, 'quantityBase'),
                    ]]);
                } else {
                    $lot = ($requireRow)(TuongThich::goi($repo, 'one', [$c_5, 'LoThanhPham', (object) [
                        'id' => TuongThich::lay($input_2, 'productLotId'),
                    ], (object) [
                        'lock' => true,
                    ]]));
                    ($expectState)($lot, TuongThich::mang(['ACTIVE']));
                    if (TuongThich::dung((!TuongThich::bang(TuongThich::chuyen('String', [TuongThich::lay($lot, 'product_id')]), TuongThich::chuyen('String', [TuongThich::lay($line, 'product_id')]))))) {
                        ($fail)(422, 'PRODUCT_MISMATCH', 'Lô không thuộc SKU của kế hoạch.');
                    }
                    $qty_2 = TuongThich::goi($d, 'positive', [TuongThich::lay($input_2, 'quantityCompletedBase')]);
                    if (TuongThich::dung(TuongThich::toan('%', $qty_2, TuongThich::goi($d, 'ten', [6])))) {
                        ($fail)(422, 'DISCRETE_QUANTITY', 'Sản lượng chai/lon phải nguyên.');
                    }
                    if (TuongThich::dung(TuongThich::toan('>', TuongThich::toan('+', TuongThich::goi($d, 'parse', [TuongThich::goi($repo, 'requested', [$c_5, $kind_4, TuongThich::lay($line, 'id')])]), $qty_2), TuongThich::goi($d, 'parse', [TuongThich::lay($line, 'qty_base')])))) {
                        ($fail)(409, 'PRODUCTION_QUOTA_EXCEEDED', 'Lượng hoàn thành vượt sản lượng được duyệt.');
                    }
                    TuongThich::goi($repo, 'insert', [$c_5, TuongThich::lay($config, 'lines'), (object) [
                        'request_id' => $id_2,
                        'plan_line_id' => TuongThich::lay($line, 'id'),
                        'product_lot_id' => TuongThich::lay($lot, 'id'),
                        'qty_completed' => TuongThich::lay($input_2, 'quantityCompletedBase'),
                    ]]);
                }
            }
            $row_2 = TuongThich::goi($repo, 'one', [$c_5, TuongThich::lay($config, 'table'), (object) [
                'id' => $id_2,
            ]]);
            TuongThich::goi($repo, 'audit', [$c_5, TuongThich::lay($req_5, 'principal'), TuongThich::toan('+', $kind_4, '.create'), TuongThich::lay($config, 'table'), $id_2, null, $row_2, TuongThich::lay($req_5, 'correlationId')]);
            return ($result)($c_5, $kind_4, $row_2, $req_5);
        }, 201]);
    };
    $submit = function ($kind_5 = GiaTri::Thieu, $req_6 = GiaTri::Thieu) use (&$context, &$definitions, &$requireRow, &$repo, &$checkScope, &$expectVersion, &$expectState, &$fail, &$exactMaterials, &$now, &$result) {
        return TuongThich::goi($context, 'write', [$req_6, TuongThich::toan('+', $kind_5, '.submit'), function ($c_6 = GiaTri::Thieu) use (&$kind_5, &$req_6, &$definitions, &$requireRow, &$repo, &$checkScope, &$expectVersion, &$expectState, &$fail, &$exactMaterials, &$now, &$result) {
            if (TuongThich::dung((TuongThich::bang($kind_5, 'materialRequests')))) {
                TuongThich::goi(CacMoDun::lay('modules/production/forecast-repository'), 'warehouses', [$c_6, $req_6]);
            }
            $config_2 = TuongThich::lay($definitions, $kind_5);
            $initial = ($requireRow)(TuongThich::goi($repo, 'one', [$c_6, TuongThich::lay($config_2, 'table'), (object) [
                'id' => TuongThich::lay(TuongThich::lay($req_6, 'params'), 'id'),
            ]]));
            ($checkScope)($req_6, TuongThich::lay($initial, 'workshop_id'));
            $initialLine_2 = ($requireRow)(TuongThich::goi($repo, 'one', [$c_6, 'ChiTietKeHoachSanXuat', (object) [
                'id' => TuongThich::lay($initial, 'plan_line_id'),
            ]]));
            ($requireRow)(TuongThich::goi($repo, 'one', [$c_6, 'KeHoachSanXuat', (object) [
                'id' => TuongThich::lay($initialLine_2, 'plan_id'),
            ], (object) [
                'lock' => true,
            ]]));
            $row_3 = ($requireRow)(TuongThich::goi($repo, 'one', [$c_6, TuongThich::lay($config_2, 'table'), (object) [
                'id' => TuongThich::lay(TuongThich::lay($req_6, 'params'), 'id'),
            ], (object) [
                'lock' => true,
            ]]));
            ($expectVersion)($row_3, TuongThich::lay(TuongThich::lay($req_6, 'body'), 'expectedVersion'));
            ($expectState)($row_3, TuongThich::mang(['NHAP']));
            $line_2 = ($requireRow)(TuongThich::goi($repo, 'one', [$c_6, 'ChiTietKeHoachSanXuat', (object) [
                'id' => TuongThich::lay($row_3, 'plan_line_id'),
            ]]));
            $plan_2 = ($requireRow)(TuongThich::goi($repo, 'one', [$c_6, 'KeHoachSanXuat', (object) [
                'id' => TuongThich::lay($line_2, 'plan_id'),
            ], (object) [
                'lock' => true,
            ]]));
            ($expectState)($plan_2, TuongThich::mang(['DA_DUYET', 'DANG_THUC_HIEN']));
            if (TuongThich::dung((TuongThich::bang($kind_5, 'materialRequests')))) {
                TuongThich::goi(CacMoDun::lay('modules/production/material-release-gate'), 'assertCanRequestMaterials', [$c_6, $plan_2, TuongThich::lay($req_6, 'principal')]);
            }
            $lines_2 = TuongThich::goi($repo, 'find', [$c_6, TuongThich::lay($config_2, 'lines'), (object) [
                'request_id' => TuongThich::lay($row_3, 'id'),
            ]]);
            if (TuongThich::dung(!TuongThich::dung(TuongThich::lay($lines_2, 'length')))) {
                ($fail)(409, 'EMPTY_DOCUMENT', 'Chứng từ chưa có dòng.');
            }
            if (TuongThich::dung((TuongThich::bang($kind_5, 'materialRequests')))) {
                ($exactMaterials)($c_6, TuongThich::lay($line_2, 'id'), $lines_2);
            }
            TuongThich::goi($repo, 'update', [$c_6, TuongThich::lay($config_2, 'table'), (object) [
                'id' => TuongThich::lay($row_3, 'id'),
            ], (object) [
                'status' => TuongThich::lay($config_2, 'next'),
                'version' => TuongThich::toan('+', TuongThich::lay($row_3, 'version'), 1),
                'updated_at' => ($now)(),
            ]]);
            $after = TuongThich::goi($repo, 'one', [$c_6, TuongThich::lay($config_2, 'table'), (object) [
                'id' => TuongThich::lay($row_3, 'id'),
            ]]);
            if (TuongThich::dung((TuongThich::bang($kind_5, 'productRequests')))) {
                TuongThich::goi(CacMoDun::lay('modules/production/progress'), 'markStarted', [$c_6, TuongThich::lay($plan_2, 'id'), $req_6]);
            }
            TuongThich::goi($repo, 'audit', [$c_6, TuongThich::lay($req_6, 'principal'), TuongThich::toan('+', $kind_5, '.submit'), TuongThich::lay($config_2, 'table'), TuongThich::lay($row_3, 'id'), $row_3, $after, TuongThich::lay($req_6, 'correlationId')]);
            return ($result)($c_6, $kind_5, $after, $req_6);
        }]);
    };
    $confirmReceipt = static function (string $kind, stdClass $request) use ($context, $repo, $requireRow, $checkScope, $expectVersion, $expectState, $now, $result, $fail): stdClass {
        return ($context->write)($request, 'materialRequests.confirmReceipt', static function (PhienTruyVan $db) use ($kind, $request, $repo, $requireRow, $checkScope, $expectVersion, $expectState, $now, $result, $fail) {
            $id = $request->params->id;
            // Đọc phiếu xuất trước và khóa yêu cầu để tuần tự hóa các xác nhận cùng nguồn.
            $issue = $requireRow(($repo->one)($db, 'PhieuXuatKho', (object) [
                'id' => $request->body->issueId,
                'material_request_id' => $id,
                'kind' => 'MATERIAL',
            ]));
            $row = $requireRow(($repo->one)($db, 'PhieuXuatKhoNguyenLieu', (object) ['id' => $id], (object) ['lock' => true]));
            $checkScope($request, $row->workshop_id);
            if ($issue->status !== 'HOAN_THANH' || $issue->posted_at === null) {
                $fail(409, 'MATERIAL_ISSUE_NOT_POSTED', 'Kho chưa ghi sổ xuất cho phiếu này.');
            }
            if (($repo->received)($db, (string) $issue->id)) {
                $fail(409, 'MATERIAL_RECEIPT_ALREADY_CONFIRMED', 'Xưởng đã xác nhận nhận nguyên liệu cho phiếu xuất này.');
            }
            $expectVersion($row, $request->body->expectedVersion);
            $expectState($row, TuongThich::mang(['DANG_CAP', 'HOAN_THANH']));
            ($repo->audit)($db, $request->principal, 'materialRequests.confirmReceipt', 'PhieuXuatKho', $issue->id, null,
                (object) ['requestId' => $id, 'issueCode' => $issue->code], $request->correlationId);
            $row->version = (int) $row->version + 1;
            ($repo->update)($db, 'PhieuXuatKhoNguyenLieu', (object) ['id' => $id], (object) [
                'version' => $row->version, 'updated_at' => $now(),
            ]);
            return $result($db, $kind, $row, $request, true);
        });
    };
    return (object) [
        'list' => $list,
        'read' => $read,
        'create' => $create,
        'submit' => $submit,
        'confirmReceipt' => $confirmReceipt,
    ];
};
$repo = CacMoDun::lay('modules/production/request-repository');
$d = CacMoDun::lay('shared/decimal');
$_giaTri22 = CacMoDun::lay('shared/business-context');
$fail = TuongThich::lay($_giaTri22, 'fail');
$requireRow = TuongThich::lay($_giaTri22, 'requireRow');
$expectState = TuongThich::lay($_giaTri22, 'expectState');
$expectVersion = TuongThich::lay($_giaTri22, 'expectVersion');
$now = TuongThich::lay($_giaTri22, 'now');
$definitions = (object) [
    'materialRequests' => (object) [
        'table' => 'PhieuXuatKhoNguyenLieu',
        'lines' => 'ChiTietYeuCauXuatNL',
        'next' => 'DA_GUI',
    ],
    'productRequests' => (object) [
        'table' => 'PhieuNhapKhoThanhPham',
        'lines' => 'ChiTietYeuCauNhapTP',
        'next' => 'CHO_QC',
    ],
];
return (object) [
    'createRequestService' => $createRequestService,
];
