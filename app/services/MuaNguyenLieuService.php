<?php
declare(strict_types=1);

namespace Kho;

// Chuyển từ backend/src/modules/purchasing/service.js.
$createPurchasingService = function ($context = GiaTri::Thieu) use (&$fail, &$requireRow, &$repo, &$expectState, &$d, &$productionRepo, &$expectVersion, &$policy, &$now) {
    $planSource = function ($c = GiaTri::Thieu, $planId = GiaTri::Thieu, $principal = GiaTri::Thieu) use (&$fail, &$requireRow, &$repo) {
        if (TuongThich::dung(TuongThich::lay($principal, 'customerId'))) {
            ($fail)(403, 'FORBIDDEN', 'Chỉ tài khoản nội bộ có quyền mua hàng được xử lý yêu cầu.');
        }
        return ($requireRow)(TuongThich::goi($repo, 'one', [$c, 'KeHoachSanXuat', (object) [
            'id' => $planId,
        ]]));
    };
    $result = function ($c_2 = GiaTri::Thieu, $row = GiaTri::Thieu, $principal_2 = GiaTri::Thieu) use (&$planSource, &$requireRow, &$repo) {
        $plan = ($planSource)($c_2, TuongThich::lay($row, 'plan_id'), $principal_2);
        $supplier = ($requireRow)(TuongThich::goi($repo, 'one', [$c_2, 'NhaCungCap', (object) [
            'id' => TuongThich::lay($row, 'supplier_id'),
        ]]));
        return (object) [
            'notes' => (TuongThich::dung($_giaTri1 = TuongThich::lay($row, 'notes')) ? $_giaTri1 : null),
            'rejectionReason' => TuongThich::lay($row, 'rejection_reason'),
            'planCode' => TuongThich::lay($plan, 'code'),
            'supplierName' => TuongThich::lay($supplier, 'name'),
            'supplierCode' => TuongThich::lay($supplier, 'code'),
            'id' => TuongThich::chuyen('String', [TuongThich::lay($row, 'id')]),
            'code' => TuongThich::lay($row, 'code'),
            'version' => TuongThich::lay($row, 'version'),
            'status' => TuongThich::lay($row, 'status'),
            'planId' => TuongThich::chuyen('String', [TuongThich::lay($row, 'plan_id')]),
            'supplierId' => TuongThich::chuyen('String', [TuongThich::lay($row, 'supplier_id')]),
            'currency' => 'VND',
            ...TuongThich::thuocTinh((TuongThich::dung((TuongThich::bang(TuongThich::lay($row, 'total_amount'), null))) ? (object) [] : (object) [
                'totalAmount' => TuongThich::lay($row, 'total_amount'),
            ])),
            'lines' => TuongThich::goi(TuongThich::goi($repo, 'lines', [$c_2, TuongThich::lay($row, 'id')]), 'map', [function ($l = GiaTri::Thieu) use (&$repo, &$c_2, &$plan) {
                // Mô tả nhu cầu nguyên liệu của KHSX (thay ID nội bộ demand_id): lượng cần theo định mức và phần còn thiếu.
                $demand = TuongThich::goi($repo, 'one', [$c_2, 'NhuCauNguyenLieuKHSX', (object) ['id' => TuongThich::lay($l, 'demand_id')]]);
                $donVi = $demand ? TuongThich::goi($repo, 'one', [$c_2, 'DonViTinh', (object) ['id' => TuongThich::lay($demand, 'unit_id')]]) : null;
                $tenDv = $donVi ? mb_strtolower((string) TuongThich::lay($donVi, 'name'), 'UTF-8') : '';
                $demandName = $demand ? trim((string) TuongThich::lay($plan, 'code') . ' — cần ' . SoLuongHienThi::dinhDang((string) TuongThich::lay($demand, 'qty_required')) . ' ' . $tenDv
                    . (bccomp((string) TuongThich::lay($demand, 'shortage'), '0', 6) > 0 ? ', thiếu ' . SoLuongHienThi::dinhDang((string) TuongThich::lay($demand, 'shortage')) . ' ' . $tenDv : '')) : null;
                return (object) [
                    'id' => TuongThich::chuyen('String', [TuongThich::lay($l, 'id')]),
                    'materialId' => TuongThich::chuyen('String', [TuongThich::lay($l, 'material_id')]),
                    'demandId' => TuongThich::chuyen('String', [TuongThich::lay($l, 'demand_id')]),
                    'demandName' => $demandName,
                    'quantity' => TuongThich::lay($l, 'qty_base'),
                    'unitId' => TuongThich::chuyen('String', [TuongThich::lay($l, 'unit_id')]),
                    'unitPrice' => TuongThich::lay($l, 'unit_price'),
                    ...TuongThich::thuocTinh((TuongThich::dung((TuongThich::bang(TuongThich::lay($l, 'amount'), null))) ? (object) [] : (object) [
                        'amount' => TuongThich::lay($l, 'amount'),
                    ])),
                ];
            }]),
        ];
    };
    $list = function ($req = GiaTri::Thieu) use (&$context, &$repo, &$result) {
        return TuongThich::goi($context, 'read', [function ($c_3 = GiaTri::Thieu) use (&$req, &$repo, &$result) {
            $page = (TuongThich::dung($_giaTri2 = TuongThich::lay(TuongThich::lay($req, 'query'), 'page')) ? $_giaTri2 : 1);
            $pageSize = (TuongThich::dung($_giaTri3 = TuongThich::lay(TuongThich::lay($req, 'query'), 'pageSize')) ? $_giaTri3 : 20);
            $_giaTri4 = TuongThich::goi($repo, 'list', [$c_3, TuongThich::lay(TuongThich::lay($req, 'principal'), 'accountId'), (object) [
                ...TuongThich::thuocTinh(TuongThich::lay($req, 'query')),
                'page' => $page,
                'pageSize' => $pageSize,
            ]]);
            $rows = TuongThich::lay($_giaTri4, 'rows');
            $total = TuongThich::lay($_giaTri4, 'total');
            return (object) [
                'data' => TuongThich::goi(TuongThich::toanCuc('Promise'), 'all', [TuongThich::goi($rows, 'map', [function ($r = GiaTri::Thieu) use (&$result, &$c_3, &$req) {
                    return ($result)($c_3, $r, TuongThich::lay($req, 'principal'));
                }])]),
                'meta' => (object) [
                    'page' => $page,
                    'pageSize' => $pageSize,
                    'total' => $total,
                ],
            ];
        }]);
    };
    $read = function ($req_2 = GiaTri::Thieu) use (&$context, &$result, &$requireRow, &$repo) {
        return TuongThich::goi($context, 'read', [function ($c_4 = GiaTri::Thieu) use (&$result, &$requireRow, &$repo, &$req_2) {
            return ($result)($c_4, ($requireRow)(TuongThich::goi($repo, 'one', [$c_4, 'DonMuaNguyenLieu', (object) [
                'id' => TuongThich::lay(TuongThich::lay($req_2, 'params'), 'id'),
            ]])), TuongThich::lay($req_2, 'principal'));
        }]);
    };
    $validateDemand = function ($c_5 = GiaTri::Thieu, $line = GiaTri::Thieu, $planId_2 = GiaTri::Thieu, $principal_3 = GiaTri::Thieu, $claimed = GiaTri::Thieu, $req_3 = GiaTri::Thieu) use (&$requireRow, &$repo, &$fail, &$expectState, &$d, &$productionRepo) {
        $demand = ($requireRow)(TuongThich::goi($repo, 'one', [$c_5, 'NhuCauNguyenLieuKHSX', (object) [
            'id' => TuongThich::lay($line, 'demandId'),
        ], (object) [
            'lock' => true,
        ]]));
        $planLine = ($requireRow)(TuongThich::goi($repo, 'one', [$c_5, 'ChiTietKeHoachSanXuat', (object) [
            'id' => TuongThich::lay($demand, 'plan_line_id'),
            'plan_id' => $planId_2,
        ]]));
        if (TuongThich::dung((TuongThich::dung($_giaTri5 = (!TuongThich::bang(TuongThich::chuyen('String', [TuongThich::lay($demand, 'material_id')]), TuongThich::chuyen('String', [TuongThich::lay($line, 'materialId')])))) ? $_giaTri5 : (!TuongThich::bang(TuongThich::chuyen('String', [TuongThich::lay($demand, 'unit_id')]), TuongThich::chuyen('String', [TuongThich::lay($line, 'unitId')])))))) {
            ($fail)(422, 'DEMAND_MISMATCH', 'Vật tư/đơn vị không đúng nhu cầu nguồn.');
        }
        $item = ($requireRow)(TuongThich::goi($repo, 'one', [$c_5, 'NguyenLieu', (object) [
            'id' => TuongThich::lay($line, 'materialId'),
        ]]));
        ($expectState)($item, TuongThich::mang(['ACTIVE']));
        if (TuongThich::dung((!TuongThich::bang(TuongThich::chuyen('String', [TuongThich::lay($item, 'base_unit_id')]), TuongThich::chuyen('String', [TuongThich::lay($line, 'unitId')]))))) {
            ($fail)(422, 'MATERIAL_BASE_UNIT_REQUIRED', 'Đơn mua phải sử dụng đúng đơn vị cơ sở đã cấu hình cho nguyên liệu.');
        }
        $unit = ($requireRow)(TuongThich::goi($repo, 'one', [$c_5, 'DonViTinh', (object) [
            'id' => TuongThich::lay($line, 'unitId'),
        ]]));
        $quantity = TuongThich::goi($d, 'positive', [TuongThich::lay($line, 'quantity')]);
        TuongThich::goi($d, 'parse', [TuongThich::lay($line, 'unitPrice')]);
        if (TuongThich::dung((TuongThich::dung($_giaTri6 = TuongThich::lay($unit, 'discrete')) ? TuongThich::toan('%', $quantity, TuongThich::goi($d, 'ten', [6])) : $_giaTri6))) {
            ($fail)(422, 'DISCRETE_QUANTITY', 'Vật tư rời phải là số nguyên.');
        }
        $usage = TuongThich::goi($productionRepo, 'demandUsage', [$c_5, TuongThich::lay($demand, 'id')]);
        $gross = TuongThich::toan('-', TuongThich::toan('-', TuongThich::goi($d, 'parse', [TuongThich::lay($demand, 'qty_required')]), TuongThich::goi($d, 'parse', [TuongThich::lay($usage, 'issued')])), TuongThich::goi($d, 'parse', [TuongThich::lay($usage, 'held')]));
        $required = (TuongThich::dung(TuongThich::toan('>', $gross, SoNguyenLon::tao('0'))) ? $gross : SoNguyenLon::tao('0'));
        $free = TuongThich::goi(CacMoDun::lay('modules/production/forecast-repository'), 'refresh', [$c_5, $demand, $principal_3, $required, $req_3]);
        $future = TuongThich::goi($d, 'parse', [TuongThich::goi($repo, 'openApproved', [$c_5, TuongThich::lay($demand, 'id')])]);
        $used = (TuongThich::dung($_giaTri7 = TuongThich::goi($claimed, 'get', [TuongThich::chuyen('String', [TuongThich::lay($demand, 'id')])])) ? $_giaTri7 : SoNguyenLon::tao('0'));
        if (TuongThich::dung(TuongThich::toan('>', TuongThich::toan('+', $quantity, $used), (TuongThich::dung(TuongThich::toan('>', $required, TuongThich::toan('+', $free, $future))) ? TuongThich::toan('-', TuongThich::toan('-', $required, $free), $future) : SoNguyenLon::tao('0'))))) {
            ($fail)(409, 'PURCHASE_QUOTA_EXCEEDED', 'Lượng mua vượt nhu cầu còn thiếu sau tồn/PO được duyệt.');
        }
        TuongThich::goi($claimed, 'set', [TuongThich::chuyen('String', [TuongThich::lay($demand, 'id')]), TuongThich::toan('+', $used, $quantity)]);
        return $demand;
    };
    $create = function ($req_4 = GiaTri::Thieu) use (&$context, &$planSource, &$fail, &$expectState, &$requireRow, &$repo, &$validateDemand, &$result) {
        return TuongThich::goi($context, 'write', [$req_4, 'purchases.create', function ($c_6 = GiaTri::Thieu) use (&$req_4, &$planSource, &$fail, &$expectState, &$requireRow, &$repo, &$validateDemand, &$result) {
            TuongThich::goi(CacMoDun::lay('modules/production/forecast-repository'), 'warehouses', [$c_6, $req_4]);
            $b = TuongThich::lay($req_4, 'body');
            $notes = (TuongThich::dung($_giaTri8 = TuongThich::goi(TuongThich::lay($b, 'notes'), 'trim', [], true)) ? $_giaTri8 : null);
            $plan_2 = ($planSource)($c_6, TuongThich::lay($b, 'planId'), TuongThich::lay($req_4, 'principal'));
            if (TuongThich::dung((TuongThich::dung($_giaTri9 = $notes) ? TuongThich::toan('>', TuongThich::lay($notes, 'length'), 2000) : $_giaTri9))) {
                ($fail)(422, 'NOTES_TOO_LONG', 'Ghi chú không được vượt 2000 ký tự.');
            }
            ($expectState)($plan_2, TuongThich::mang(['DA_DUYET', 'DANG_THUC_HIEN']));
            $supplier_2 = ($requireRow)(TuongThich::goi($repo, 'one', [$c_6, 'NhaCungCap', (object) [
                'id' => TuongThich::lay($b, 'supplierId'),
            ], (object) [
                'lock' => true,
            ]]));
            ($expectState)($supplier_2, TuongThich::mang(['ACTIVE']));
            $id = TuongThich::goi($repo, 'insert', [$c_6, 'DonMuaNguyenLieu', (object) [
                'plan_id' => TuongThich::lay($plan_2, 'id'),
                'supplier_id' => TuongThich::lay($supplier_2, 'id'),
                'notes' => $notes,
                'created_by_id' => TuongThich::lay(TuongThich::lay($req_4, 'principal'), 'accountId'),
            ]]);
            $claims = new BangGiaTri();
            foreach (TuongThich::lap(TuongThich::goi(TuongThich::mang([...TuongThich::phanTu(TuongThich::lay($b, 'lines'))]), 'sort', [function ($a = GiaTri::Thieu, $b_2 = GiaTri::Thieu) {
                return (TuongThich::dung(TuongThich::toan('<', TuongThich::chuyen('BigInt', [TuongThich::lay($a, 'demandId')]), TuongThich::chuyen('BigInt', [TuongThich::lay($b_2, 'demandId')]))) ? TuongThich::am(1) : (TuongThich::dung(TuongThich::toan('>', TuongThich::chuyen('BigInt', [TuongThich::lay($a, 'demandId')]), TuongThich::chuyen('BigInt', [TuongThich::lay($b_2, 'demandId')]))) ? 1 : 0));
            }])) as $_giaTri10) {
                $line_2 = $_giaTri10;
                if (TuongThich::dung(!TuongThich::dung(TuongThich::goi(CacMoDun::lay('modules/purchasing/supplier-repository'), 'supports', [$c_6, TuongThich::lay($supplier_2, 'id'), TuongThich::lay($line_2, 'materialId'), TuongThich::lay($line_2, 'unitId')])))) {
                    ($fail)(422, 'SUPPLIER_MATERIAL_UNSUPPORTED', 'Nhà cung cấp chưa có báo giá hiệu lực cho nguyên liệu và đơn vị này.');
                }
                $demand_2 = ($validateDemand)($c_6, $line_2, TuongThich::lay($plan_2, 'id'), TuongThich::lay($req_4, 'principal'), $claims, $req_4);
                $lineId = TuongThich::goi($repo, 'insert', [$c_6, 'ChiTietDonMuaNguyenLieu', (object) [
                    'purchase_id' => $id,
                    'material_id' => TuongThich::lay($line_2, 'materialId'),
                    'unit_id' => TuongThich::lay($line_2, 'unitId'),
                    'qty_base' => TuongThich::lay($line_2, 'quantity'),
                    'unit_price' => TuongThich::lay($line_2, 'unitPrice'),
                ]]);
                TuongThich::goi($repo, 'insert', [$c_6, 'PhanBoMuaChoNhuCau', (object) [
                    'demand_id' => TuongThich::lay($demand_2, 'id'),
                    'purchase_line_id' => $lineId,
                    'qty_base' => TuongThich::lay($line_2, 'quantity'),
                ]]);
            }
            $after = TuongThich::goi($repo, 'one', [$c_6, 'DonMuaNguyenLieu', (object) [
                'id' => $id,
            ]]);
            TuongThich::goi($repo, 'audit', [$c_6, TuongThich::lay($req_4, 'principal'), 'purchases.create', 'DonMuaNguyenLieu', $id, null, $after, TuongThich::lay($req_4, 'correlationId')]);
            return ($result)($c_6, $after, TuongThich::lay($req_4, 'principal'));
        }, 201]);
    };
    $submit = function ($req_5 = GiaTri::Thieu) use (&$context, &$requireRow, &$repo, &$planSource, &$expectVersion, &$expectState, &$fail, &$d, &$policy, &$now, &$result) {
        return TuongThich::goi($context, 'write', [$req_5, 'purchases.submit', function ($c_7 = GiaTri::Thieu) use (&$requireRow, &$repo, &$req_5, &$planSource, &$expectVersion, &$expectState, &$fail, &$d, &$policy, &$now, &$result) {
            $row_2 = ($requireRow)(TuongThich::goi($repo, 'one', [$c_7, 'DonMuaNguyenLieu', (object) [
                'id' => TuongThich::lay(TuongThich::lay($req_5, 'params'), 'id'),
            ], (object) [
                'lock' => true,
            ]]));
            ($planSource)($c_7, TuongThich::lay($row_2, 'plan_id'), TuongThich::lay($req_5, 'principal'));
            ($expectVersion)($row_2, TuongThich::lay(TuongThich::lay($req_5, 'body'), 'expectedVersion'));
            ($expectState)($row_2, TuongThich::mang(['NHAP']));
            $lines = TuongThich::goi($repo, 'lines', [$c_7, TuongThich::lay($row_2, 'id')]);
            if (TuongThich::dung(!TuongThich::dung(TuongThich::lay($lines, 'length')))) {
                ($fail)(422, 'LINES_REQUIRED', 'Đơn mua chưa có chi tiết.');
            }
            $total_2 = SoNguyenLon::tao('0');
            foreach (TuongThich::lap($lines) as $_giaTri11) {
                $line_3 = $_giaTri11;
                $amount = TuongThich::goi($d, 'money', [TuongThich::lay($line_3, 'qty_base'), TuongThich::lay($line_3, 'unit_price')]);
                ($total_2 = TuongThich::toan('+', $total_2, TuongThich::chuyen('BigInt', [$amount])));
                TuongThich::goi($repo, 'update', [$c_7, 'ChiTietDonMuaNguyenLieu', (object) [
                    'id' => TuongThich::lay($line_3, 'id'),
                ], (object) [
                    'amount' => $amount,
                ]]);
            }
            TuongThich::goi($d, 'parse', [TuongThich::goi($total_2, 'toString', []), 0]);
            TuongThich::goi($repo, 'update', [$c_7, 'DonMuaNguyenLieu', (object) [
                'id' => TuongThich::lay($row_2, 'id'),
            ], (object) [
                'total_amount' => TuongThich::goi($total_2, 'toString', []),
                'rounding_revision' => TuongThich::lay($policy, 'revision'),
                'status' => 'CHO_DUYET',
                'version' => TuongThich::toan('+', TuongThich::lay($row_2, 'version'), 1),
                'updated_at' => ($now)(),
            ]]);
            $after_2 = TuongThich::goi($repo, 'one', [$c_7, 'DonMuaNguyenLieu', (object) [
                'id' => TuongThich::lay($row_2, 'id'),
            ]]);
            TuongThich::goi($repo, 'audit', [$c_7, TuongThich::lay($req_5, 'principal'), 'purchases.submit', 'DonMuaNguyenLieu', TuongThich::lay($row_2, 'id'), $row_2, $after_2, TuongThich::lay($req_5, 'correlationId')]);
            return ($result)($c_7, $after_2, TuongThich::lay($req_5, 'principal'));
        }]);
    };
    $decide = function ($req_6 = GiaTri::Thieu) use (&$context, &$requireRow, &$repo, &$planSource, &$expectState, &$expectVersion, &$fail, &$validateDemand, &$now, &$result) {
        return TuongThich::goi($context, 'write', [$req_6, 'purchases.decide', function ($c_8 = GiaTri::Thieu) use (&$req_6, &$requireRow, &$repo, &$planSource, &$expectState, &$expectVersion, &$fail, &$validateDemand, &$now, &$result) {
            TuongThich::goi(CacMoDun::lay('modules/production/forecast-repository'), 'warehouses', [$c_8, $req_6]);
            $row_3 = ($requireRow)(TuongThich::goi($repo, 'one', [$c_8, 'DonMuaNguyenLieu', (object) [
                'id' => TuongThich::lay(TuongThich::lay($req_6, 'params'), 'id'),
            ], (object) [
                'lock' => true,
            ]]));
            $plan_3 = ($planSource)($c_8, TuongThich::lay($row_3, 'plan_id'), TuongThich::lay($req_6, 'principal'));
            ($expectState)($plan_3, TuongThich::mang(['DA_DUYET', 'DANG_THUC_HIEN']));
            ($expectVersion)($row_3, TuongThich::lay(TuongThich::lay($req_6, 'body'), 'expectedVersion'));
            ($expectState)($row_3, TuongThich::mang(['CHO_DUYET']));
            if (TuongThich::dung((TuongThich::bang(TuongThich::chuyen('String', [TuongThich::lay($row_3, 'created_by_id')]), TuongThich::lay(TuongThich::lay($req_6, 'principal'), 'accountId'))))) {
                ($fail)(403, 'MAKER_CHECKER', 'Không tự duyệt đơn do mình lập.');
            }
            $approve = (TuongThich::bang(TuongThich::lay(TuongThich::lay($req_6, 'body'), 'decision'), 'APPROVE'));
            if (TuongThich::dung((TuongThich::dung($_giaTri12 = !TuongThich::dung($approve)) ? !TuongThich::dung(TuongThich::goi(TuongThich::lay(TuongThich::lay($req_6, 'body'), 'reason'), 'trim', [], true)) : $_giaTri12))) {
                ($fail)(422, 'REASON_REQUIRED', 'Từ chối phải có lý do.');
            }
            if (TuongThich::dung($approve)) {
                $claims_2 = new BangGiaTri();
                foreach (TuongThich::lap(TuongThich::goi(TuongThich::goi($repo, 'lines', [$c_8, TuongThich::lay($row_3, 'id')]), 'sort', [function ($a_2 = GiaTri::Thieu, $b_3 = GiaTri::Thieu) {
                    return (TuongThich::dung(TuongThich::toan('<', TuongThich::chuyen('BigInt', [TuongThich::lay($a_2, 'demand_id')]), TuongThich::chuyen('BigInt', [TuongThich::lay($b_3, 'demand_id')]))) ? TuongThich::am(1) : (TuongThich::dung(TuongThich::toan('>', TuongThich::chuyen('BigInt', [TuongThich::lay($a_2, 'demand_id')]), TuongThich::chuyen('BigInt', [TuongThich::lay($b_3, 'demand_id')]))) ? 1 : 0));
                }])) as $_giaTri13) {
                    $line_4 = $_giaTri13;
                    ($validateDemand)($c_8, (object) [
                        'demandId' => TuongThich::chuyen('String', [TuongThich::lay($line_4, 'demand_id')]),
                        'materialId' => TuongThich::chuyen('String', [TuongThich::lay($line_4, 'material_id')]),
                        'unitId' => TuongThich::chuyen('String', [TuongThich::lay($line_4, 'unit_id')]),
                        'quantity' => TuongThich::lay($line_4, 'qty_base'),
                        'unitPrice' => TuongThich::lay($line_4, 'unit_price'),
                    ], TuongThich::lay($row_3, 'plan_id'), TuongThich::lay($req_6, 'principal'), $claims_2, $req_6);
                }
            }
            TuongThich::goi($repo, 'update', [$c_8, 'DonMuaNguyenLieu', (object) [
                'id' => TuongThich::lay($row_3, 'id'),
            ], (object) [
                'status' => (TuongThich::dung($approve) ? 'DA_DUYET' : 'TU_CHOI'),
                'approver_id' => TuongThich::lay(TuongThich::lay($req_6, 'principal'), 'accountId'),
                'decided_at' => ($now)(),
                'rejection_reason' => (TuongThich::dung($approve) ? null : TuongThich::lay(TuongThich::lay($req_6, 'body'), 'reason')),
                'version' => TuongThich::toan('+', TuongThich::lay($row_3, 'version'), 1),
                'updated_at' => ($now)(),
            ]]);
            $after_3 = TuongThich::goi($repo, 'one', [$c_8, 'DonMuaNguyenLieu', (object) [
                'id' => TuongThich::lay($row_3, 'id'),
            ]]);
            TuongThich::goi($repo, 'audit', [$c_8, TuongThich::lay($req_6, 'principal'), 'purchases.decide', 'DonMuaNguyenLieu', TuongThich::lay($row_3, 'id'), $row_3, $after_3, TuongThich::lay($req_6, 'correlationId')]);
            return ($result)($c_8, $after_3, TuongThich::lay($req_6, 'principal'));
        }]);
    };
    return (object) [
        'list' => $list,
        'read' => $read,
        'create' => $create,
        'submit' => $submit,
        'decide' => $decide,
    ];
};
$repo = CacMoDun::lay('modules/purchasing/repository');
$productionRepo = CacMoDun::lay('modules/production/repository');
$d = CacMoDun::lay('shared/decimal');
$policy = CacMoDun::lay('shared/business-policy');
$_giaTri15 = CacMoDun::lay('shared/business-context');
$fail = TuongThich::lay($_giaTri15, 'fail');
$requireRow = TuongThich::lay($_giaTri15, 'requireRow');
$expectVersion = TuongThich::lay($_giaTri15, 'expectVersion');
$expectState = TuongThich::lay($_giaTri15, 'expectState');
$now = TuongThich::lay($_giaTri15, 'now');
return (object) [
    'createPurchasingService' => $createPurchasingService,
];
