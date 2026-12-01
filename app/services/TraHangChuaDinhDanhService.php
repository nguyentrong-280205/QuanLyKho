<?php
declare(strict_types=1);

namespace Kho;

// Chuyển từ backend/src/modules/returns/unknown-service.js.
$createUnknownReturnService = function ($context = GiaTri::Thieu) use (&$scope, &$repo, &$requireRow, &$stock, &$fail, &$d, &$expectVersion, &$expectState, &$returns, &$now) {
    $result = function ($row = GiaTri::Thieu, $req = GiaTri::Thieu) use (&$scope) {
        ($scope)(TuongThich::lay($req, 'principal'), TuongThich::lay($row, 'warehouse_id'));
        return (object) [
            'id' => TuongThich::chuyen('String', [TuongThich::lay($row, 'id')]),
            'code' => MaChungTu::theoId('TiepNhanChuaDinhDanh', $row->id),
            'warehouseId' => TuongThich::chuyen('String', [TuongThich::lay($row, 'warehouse_id')]),
            'locationId' => TuongThich::chuyen('String', [TuongThich::lay($row, 'location_id')]),
            'reportedLotCode' => TuongThich::lay($row, 'reported_lot_code'),
            'productId' => (TuongThich::dung(TuongThich::lay($row, 'product_id')) ? TuongThich::chuyen('String', [TuongThich::lay($row, 'product_id')]) : GiaTri::Thieu),
            'quantity' => TuongThich::lay($row, 'quantity'),
            'unitId' => TuongThich::chuyen('String', [TuongThich::lay($row, 'unit_id')]),
            'occupiedCapacity' => TuongThich::lay($row, 'occupied_capacity'),
            'reason' => TuongThich::lay($row, 'reason'),
            'status' => TuongThich::lay($row, 'status'),
            'version' => TuongThich::lay($row, 'version'),
            'resolvedReceptionLineId' => (TuongThich::dung(TuongThich::lay($row, 'resolved_return_reception_line_id')) ? TuongThich::chuyen('String', [TuongThich::lay($row, 'resolved_return_reception_line_id')]) : GiaTri::Thieu),
        ];
    };
    $list = function ($req_2 = GiaTri::Thieu) use (&$context, &$repo, &$result) {
        return TuongThich::goi($context, 'read', [function ($c = GiaTri::Thieu) use (&$req_2, &$repo, &$result) {
            $page = (TuongThich::dung($_giaTri1 = TuongThich::lay(TuongThich::lay($req_2, 'query'), 'page')) ? $_giaTri1 : 1);
            $pageSize = (TuongThich::dung($_giaTri2 = TuongThich::lay(TuongThich::lay($req_2, 'query'), 'pageSize')) ? $_giaTri2 : 20);
            $_giaTri3 = TuongThich::goi($repo, 'list', [$c, TuongThich::lay(TuongThich::lay($req_2, 'principal'), 'accountId'), (object) [
                ...TuongThich::thuocTinh(TuongThich::lay($req_2, 'query')),
                'page' => $page,
                'pageSize' => $pageSize,
            ]]);
            $rows = TuongThich::lay($_giaTri3, 'rows');
            $total = TuongThich::lay($_giaTri3, 'total');
            return (object) [
                'data' => TuongThich::goi($rows, 'map', [function ($r = GiaTri::Thieu) use (&$result, &$req_2) {
                    return ($result)($r, $req_2);
                }]),
                'meta' => (object) [
                    'page' => $page,
                    'pageSize' => $pageSize,
                    'total' => $total,
                ],
            ];
        }]);
    };
    $read = function ($req_3 = GiaTri::Thieu) use (&$context, &$result, &$requireRow, &$repo) {
        return TuongThich::goi($context, 'read', [function ($c_2 = GiaTri::Thieu) use (&$result, &$requireRow, &$repo, &$req_3) {
            return ($result)(($requireRow)(TuongThich::goi($repo, 'one', [$c_2, 'TiepNhanChuaDinhDanh', (object) [
                'id' => TuongThich::lay(TuongThich::lay($req_3, 'params'), 'id'),
            ]])), $req_3);
        }]);
    };
    $create = function ($req_4 = GiaTri::Thieu) use (&$context, &$stock, &$fail, &$requireRow, &$repo, &$d, &$result) {
        return TuongThich::goi($context, 'write', [$req_4, 'unknownReturns.create', function ($c_3 = GiaTri::Thieu) use (&$req_4, &$stock, &$fail, &$requireRow, &$repo, &$d, &$result) {
            $b = TuongThich::lay($req_4, 'body');
            $warehouse = TuongThich::goi($stock, 'gate', [$c_3, $req_4, TuongThich::lay($b, 'warehouseId')]);
            if (TuongThich::dung((!TuongThich::bang(TuongThich::lay($warehouse, 'type'), 'CONTROLLED')))) {
                ($fail)(422, 'CONTROLLED_WAREHOUSE_REQUIRED', 'Hàng chưa định danh phải ở kho kiểm soát.');
            }
            TuongThich::goi($stock, 'location', [$c_3, $warehouse, TuongThich::lay($b, 'locationId')]);
            if (TuongThich::dung((TuongThich::dung($_giaTri4 = !TuongThich::dung(TuongThich::goi(TuongThich::lay($b, 'reason'), 'trim', []))) ? $_giaTri4 : !TuongThich::dung(TuongThich::goi(TuongThich::lay($b, 'reportedLotCode'), 'trim', []))))) {
                ($fail)(422, 'UNKNOWN_DETAILS_REQUIRED', 'Cần mã lô khai báo và lý do cách ly.');
            }
            if (TuongThich::dung(TuongThich::lay($b, 'productId'))) {
                ($requireRow)(TuongThich::goi($repo, 'one', [$c_3, 'ThanhPham', (object) [
                    'id' => TuongThich::lay($b, 'productId'),
                ]]));
            }
            $unit = ($requireRow)(TuongThich::goi($repo, 'one', [$c_3, 'DonViTinh', (object) [
                'id' => TuongThich::lay($b, 'unitId'),
            ]]));
            if (TuongThich::dung((TuongThich::dung($_giaTri5 = (!TuongThich::bang(TuongThich::lay($unit, 'dimension'), 'COUNT'))) ? $_giaTri5 : TuongThich::toan('%', TuongThich::goi($d, 'positive', [TuongThich::lay($b, 'quantity')]), TuongThich::goi($d, 'ten', [6]))))) {
                ($fail)(422, 'DISCRETE_QUANTITY', 'Hàng trả dùng đơn vị đếm và số nguyên.');
            }
            if (TuongThich::dung(TuongThich::toan('<=', TuongThich::goi($d, 'parse', [TuongThich::lay($b, 'occupiedCapacity'), 15, 35]), SoNguyenLon::tao('0')))) {
                ($fail)(422, 'OCCUPANCY_REQUIRED', 'Phải ghi lượng chiếm chỗ thực tế dương.');
            }
            $id = TuongThich::goi($repo, 'insert', [$c_3, 'TiepNhanChuaDinhDanh', (object) [
                'warehouse_id' => TuongThich::lay($warehouse, 'id'),
                'location_id' => TuongThich::lay($b, 'locationId'),
                'reported_lot_code' => TuongThich::lay($b, 'reportedLotCode'),
                'product_id' => TuongThich::lay($b, 'productId'),
                'quantity' => TuongThich::lay($b, 'quantity'),
                'unit_id' => TuongThich::lay($b, 'unitId'),
                'occupied_capacity' => TuongThich::lay($b, 'occupiedCapacity'),
                'reason' => TuongThich::lay($b, 'reason'),
                'created_by_id' => TuongThich::lay(TuongThich::lay($req_4, 'principal'), 'accountId'),
            ]]);
            TuongThich::goi($stock, 'capacity', [$c_3, $warehouse, TuongThich::mang([TuongThich::lay($b, 'locationId')])]);
            $row_2 = TuongThich::goi($repo, 'one', [$c_3, 'TiepNhanChuaDinhDanh', (object) [
                'id' => $id,
            ]]);
            TuongThich::goi($repo, 'audit', [$c_3, TuongThich::lay($req_4, 'principal'), 'unknownReturns.create', 'TiepNhanChuaDinhDanh', $id, null, $row_2, TuongThich::lay($req_4, 'correlationId')]);
            return ($result)($row_2, $req_4);
        }, 201]);
    };
    $resolve = function ($req_5 = GiaTri::Thieu) use (&$context, &$requireRow, &$repo, &$stock, &$expectVersion, &$expectState, &$scope, &$fail, &$d, &$returns, &$now, &$result) {
        return TuongThich::goi($context, 'write', [$req_5, 'unknownReturns.resolve', function ($c_4 = GiaTri::Thieu) use (&$requireRow, &$repo, &$req_5, &$stock, &$expectVersion, &$expectState, &$scope, &$fail, &$d, &$returns, &$now, &$result) {
            $initial = ($requireRow)(TuongThich::goi($repo, 'one', [$c_4, 'TiepNhanChuaDinhDanh', (object) [
                'id' => TuongThich::lay(TuongThich::lay($req_5, 'params'), 'id'),
            ]]));
            $warehouse_2 = TuongThich::goi($stock, 'gate', [$c_4, $req_5, TuongThich::lay($initial, 'warehouse_id')]);
            $row_3 = ($requireRow)(TuongThich::goi($repo, 'one', [$c_4, 'TiepNhanChuaDinhDanh', (object) [
                'id' => TuongThich::lay($initial, 'id'),
            ], (object) [
                'lock' => true,
            ]]));
            $b_2 = TuongThich::lay($req_5, 'body');
            ($expectVersion)($row_3, TuongThich::lay($b_2, 'expectedVersion'));
            ($expectState)($row_3, TuongThich::mang(['CACH_LY']));
            $loc = TuongThich::goi($stock, 'location', [$c_4, $warehouse_2, TuongThich::lay($row_3, 'location_id')]);
            $returnLine = ($requireRow)(TuongThich::goi($repo, 'one', [$c_4, 'ChiTietTraHang', (object) [
                'id' => TuongThich::lay($b_2, 'returnLineId'),
                'product_lot_id' => TuongThich::lay($b_2, 'productLotId'),
            ], (object) [
                'lock' => true,
            ]]));
            $request = ($requireRow)(TuongThich::goi($repo, 'one', [$c_4, 'YeuCauTraHang', (object) [
                'id' => TuongThich::lay($returnLine, 'request_id'),
            ], (object) [
                'lock' => true,
            ]]));
            ($expectVersion)($request, TuongThich::lay($b_2, 'expectedReturnRequestVersion'));
            ($expectState)($request, TuongThich::mang(['DA_GUI', 'TIEP_NHAN_MOT_PHAN']));
            $deliveryLine = ($requireRow)(TuongThich::goi($repo, 'one', [$c_4, 'ChiTietGiaoHang', (object) [
                'id' => TuongThich::lay($returnLine, 'delivery_line_id'),
                'issue_line_id' => TuongThich::lay($returnLine, 'issue_line_id'),
            ], (object) [
                'lock' => true,
            ]]));
            $issueLine = ($requireRow)(TuongThich::goi($repo, 'one', [$c_4, 'ChiTietPhieuXuat', (object) [
                'id' => TuongThich::lay($returnLine, 'issue_line_id'),
                'product_lot_id' => TuongThich::lay($b_2, 'productLotId'),
            ]]));
            $issue = ($requireRow)(TuongThich::goi($repo, 'one', [$c_4, 'PhieuXuatKho', (object) [
                'id' => TuongThich::lay($issueLine, 'issue_id'),
                'order_id' => TuongThich::lay($request, 'order_id'),
            ]]));
            ($scope)(TuongThich::lay($req_5, 'principal'), TuongThich::lay($issue, 'warehouse_id'));
            $lot = ($requireRow)(TuongThich::goi($repo, 'one', [$c_4, 'LoThanhPham', (object) [
                'id' => TuongThich::lay($b_2, 'productLotId'),
            ]]));
            if (TuongThich::dung((TuongThich::dung($_giaTri6 = TuongThich::lay($row_3, 'product_id')) ? (!TuongThich::bang(TuongThich::chuyen('String', [TuongThich::lay($row_3, 'product_id')]), TuongThich::chuyen('String', [TuongThich::lay($lot, 'product_id')]))) : $_giaTri6))) {
                ($fail)(422, 'PRODUCT_MISMATCH', 'SKU đã biết không trùng lô xác minh.');
            }
            $converted = TuongThich::goi($stock, 'unitQuantity', [$c_4, 'PRODUCT', $lot, TuongThich::lay($row_3, 'unit_id'), TuongThich::lay($row_3, 'quantity'), TuongThich::lay($b_2, 'packagingVersionId')]);
            $qty = TuongThich::goi($d, 'parse', [TuongThich::lay($converted, 'qty')]);
            if (TuongThich::dung((TuongThich::dung($_giaTri7 = TuongThich::toan('>', TuongThich::toan('+', $qty, TuongThich::goi($d, 'parse', [TuongThich::goi($returns, 'received', [$c_4, TuongThich::lay($returnLine, 'id')])])), TuongThich::goi($d, 'parse', [TuongThich::lay($returnLine, 'qty_base')]))) ? $_giaTri7 : TuongThich::toan('>', TuongThich::goi($d, 'parse', [TuongThich::lay($returnLine, 'qty_base')]), TuongThich::goi($d, 'parse', [TuongThich::lay($deliveryLine, 'qty_delivered')]))))) {
                ($fail)(409, 'RETURN_SOURCE_QUOTA', 'Nguồn giao/thông tin yêu cầu không đủ lượng chưa tiếp nhận.');
            }
            if (TuongThich::dung(!TuongThich::dung(TuongThich::lay(TuongThich::lay($b_2, 'evidenceIds'), 'length')))) {
                ($fail)(422, 'EVIDENCE_REQUIRED', 'Xác minh cần bằng chứng đối chiếu nguồn giao.');
            }
            foreach (TuongThich::lap(TuongThich::lay($b_2, 'evidenceIds')) as $_giaTri8) {
                $id_2 = $_giaTri8;
                ($requireRow)(TuongThich::goi($repo, 'one', [$c_4, 'BangChung', (object) [
                    'id' => $id_2,
                    'issue_id' => TuongThich::lay($issue, 'id'),
                    'warehouse_id' => TuongThich::lay($issue, 'warehouse_id'),
                ]]));
            }
            $receptionId = TuongThich::goi($repo, 'insert', [$c_4, 'TiepNhanTra', (object) [
                'request_id' => TuongThich::lay($request, 'id'),
                'warehouse_id' => TuongThich::lay($warehouse_2, 'id'),
                'created_by_id' => TuongThich::lay(TuongThich::lay($req_5, 'principal'), 'accountId'),
            ]]);
            $product = ($requireRow)(TuongThich::goi($repo, 'one', [$c_4, 'ThanhPham', (object) [
                'id' => TuongThich::lay($lot, 'product_id'),
            ]]));
            $lineId = TuongThich::goi($repo, 'insert', [$c_4, 'ChiTietTiepNhanTra', (object) [
                'reception_id' => $receptionId,
                'return_line_id' => TuongThich::lay($returnLine, 'id'),
                'product_lot_id' => TuongThich::lay($lot, 'id'),
                'location_id' => TuongThich::lay($loc, 'id'),
                'unit_id' => TuongThich::lay($product, 'base_unit_id'),
                'qty_base' => TuongThich::lay($converted, 'qty'),
            ]]);
            $postingId = TuongThich::goi($repo, 'insert', [$c_4, 'StockPosting', (object) [
                'return_reception_id' => $receptionId,
                'created_by_id' => TuongThich::lay(TuongThich::lay($req_5, 'principal'), 'accountId'),
            ]]);
            TuongThich::goi($repo, 'update', [$c_4, 'TiepNhanChuaDinhDanh', (object) [
                'id' => TuongThich::lay($row_3, 'id'),
            ], (object) [
                'status' => 'DA_DINH_DANH',
                'version' => TuongThich::toan('+', TuongThich::lay($row_3, 'version'), 1),
                'resolved_return_reception_line_id' => $lineId,
                'resolved_by_id' => TuongThich::lay(TuongThich::lay($req_5, 'principal'), 'accountId'),
                'resolved_at' => ($now)(),
            ]]);
            $balance = TuongThich::goi($stock, 'balance', [$c_4, $warehouse_2, $loc, 'PRODUCT', $lot, 'QUARANTINE']);
            TuongThich::goi($stock, 'move', [$c_4, (object) [
                'postingId' => $postingId,
                'balance' => $balance,
                'delta' => $qty,
                'returnReceptionLineId' => $lineId,
                'reason' => TuongThich::toan('+', TuongThich::toan('+', 'Xác minh cách ly chưa định danh ', TuongThich::lay($row_3, 'id')), '; thay sổ vật lý, không cộng hai lần'),
            ]]);
            TuongThich::goi($stock, 'capacity', [$c_4, $warehouse_2, TuongThich::mang([TuongThich::chuyen('String', [TuongThich::lay($loc, 'id')])])]);
            $complete = true;
            foreach (TuongThich::lap(TuongThich::goi($repo, 'find', [$c_4, 'ChiTietTraHang', (object) [
                'request_id' => TuongThich::lay($request, 'id'),
            ]])) as $_giaTri9) {
                $l = $_giaTri9;
                if (TuongThich::dung((!TuongThich::bang(TuongThich::goi($d, 'parse', [TuongThich::goi($returns, 'received', [$c_4, TuongThich::lay($l, 'id')])]), TuongThich::goi($d, 'parse', [TuongThich::lay($l, 'qty_base')]))))) {
                    ($complete = false);
                }
            }
            TuongThich::goi($repo, 'update', [$c_4, 'YeuCauTraHang', (object) [
                'id' => TuongThich::lay($request, 'id'),
            ], (object) [
                'status' => (TuongThich::dung($complete) ? 'DA_TIEP_NHAN' : 'TIEP_NHAN_MOT_PHAN'),
                'version' => TuongThich::toan('+', TuongThich::lay($request, 'version'), 1),
            ]]);
            $after = TuongThich::goi($repo, 'one', [$c_4, 'TiepNhanChuaDinhDanh', (object) [
                'id' => TuongThich::lay($row_3, 'id'),
            ]]);
            TuongThich::goi($repo, 'audit', [$c_4, TuongThich::lay($req_5, 'principal'), 'unknownReturns.resolve', 'TiepNhanChuaDinhDanh', TuongThich::lay($row_3, 'id'), $row_3, (object) [
                ...TuongThich::thuocTinh($after),
                'evidenceIds' => TuongThich::lay($b_2, 'evidenceIds'),
            ], TuongThich::lay($req_5, 'correlationId')]);
            return ($result)($after, $req_5);
        }]);
    };
    return (object) [
        'list' => $list,
        'read' => $read,
        'create' => $create,
        'resolve' => $resolve,
    ];
};
$repo = CacMoDun::lay('modules/returns/unknown-repository');
$returns = CacMoDun::lay('modules/returns/repository');
$stock = CacMoDun::lay('modules/inventory/stock-service');
$d = CacMoDun::lay('shared/decimal');
$_giaTri10 = CacMoDun::lay('shared/business-context');
$fail = TuongThich::lay($_giaTri10, 'fail');
$requireRow = TuongThich::lay($_giaTri10, 'requireRow');
$expectState = TuongThich::lay($_giaTri10, 'expectState');
$expectVersion = TuongThich::lay($_giaTri10, 'expectVersion');
$scope = TuongThich::lay($_giaTri10, 'scope');
$now = TuongThich::lay($_giaTri10, 'now');
return (object) [
    'createUnknownReturnService' => $createUnknownReturnService,
];
