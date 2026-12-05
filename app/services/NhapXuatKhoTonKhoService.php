<?php
declare(strict_types=1);

namespace Kho;

// Chuyển từ backend/src/modules/inventory/stock-service.js.
$gate = function ($c = GiaTri::Thieu, $req = GiaTri::Thieu, $warehouseId = GiaTri::Thieu) use (&$scope, &$requireRow, &$repo, &$expectState) {
    ($scope)(TuongThich::lay($req, 'principal'), $warehouseId);
    $row = ($requireRow)(TuongThich::goi($repo, 'one', [$c, 'Kho', (object) [
        'id' => $warehouseId,
    ], (object) [
        'lock' => true,
    ]]));
    ($expectState)($row, TuongThich::mang(['ACTIVE']));
    TuongThich::goi(CacMoDun::lay('modules/stocktake/lifecycle'), 'recover', [$c, $req, $warehouseId]);
    return $row;
};
$location = function ($c_2 = GiaTri::Thieu, $warehouse = GiaTri::Thieu, $id = GiaTri::Thieu) use (&$requireRow, &$repo, &$expectState, &$fail) {
    $row_2 = ($requireRow)(TuongThich::goi($repo, 'one', [$c_2, 'ViTriLuuKho', (object) [
        'id' => $id,
        'warehouse_id' => TuongThich::lay($warehouse, 'id'),
    ], (object) [
        'lock' => true,
    ]]));
    ($expectState)($row_2, TuongThich::mang(['ACTIVE']));
    $lock = TuongThich::goi($repo, 'one', [$c_2, 'KhoaViTriKiemKe', (object) [
        'location_id' => $id,
    ], (object) [
        'lock' => true,
    ]]);
    if (TuongThich::dung($lock)) {
        ($fail)(409, 'STOCKTAKE_LOCKED', 'Vị trí đang thuộc phiên kiểm kê; cần hoàn tất hoặc phục hồi phiên trước.');
    }
    return $row_2;
};
$unitQuantity = function ($c_3 = GiaTri::Thieu, $kind = GiaTri::Thieu, $lot = GiaTri::Thieu, $unitId = GiaTri::Thieu, $quantity = GiaTri::Thieu, $packagingId = GiaTri::Thieu) use (&$requireRow, &$repo, &$expectState, &$fail, &$d, &$businessDate) {
    // Client không gửi packagingVersionId → coi như chưa chọn quy cách (tránh truyền giá trị "thiếu" vào truy vấn gây lỗi 500).
    if ($packagingId === GiaTri::Thieu) {
        $packagingId = null;
    }
    if (TuongThich::dung((TuongThich::bang($kind, 'MATERIAL')))) {
        $item_2 = ($requireRow)(TuongThich::goi($repo, 'one', [$c_3, 'NguyenLieu', (object) [
            'id' => TuongThich::lay($lot, 'material_id'),
        ]]));
        ($expectState)($item_2, TuongThich::mang(['ACTIVE']));
        if (TuongThich::dung((TuongThich::dung($_giaTri1 = (!TuongThich::bang(TuongThich::chuyen('String', [TuongThich::lay($item_2, 'base_unit_id')]), TuongThich::chuyen('String', [$unitId])))) ? $_giaTri1 : $packagingId))) {
            ($fail)(422, 'UNIT_MISMATCH', 'Nguyên liệu dùng đơn vị cơ sở đã cấu hình.');
        }
        $unit = ($requireRow)(TuongThich::goi($repo, 'one', [$c_3, 'DonViTinh', (object) [
            'id' => $unitId,
        ]]));
        $qty = TuongThich::goi($d, 'positive', [$quantity]);
        if (TuongThich::dung((TuongThich::dung($_giaTri2 = TuongThich::lay($unit, 'discrete')) ? TuongThich::toan('%', $qty, TuongThich::goi($d, 'ten', [6])) : $_giaTri2))) {
            ($fail)(422, 'DISCRETE_QUANTITY', 'Đơn vị đếm phải nguyên.');
        }
        return (object) [
            'qty' => TuongThich::goi($d, 'format', [$qty]),
            'factor' => '1.000000000',
            'item' => $item_2,
        ];
    }
    $item = ($requireRow)(TuongThich::goi($repo, 'one', [$c_3, 'ThanhPham', (object) [
        'id' => TuongThich::lay($lot, 'product_id'),
    ]]));
    ($expectState)($item, TuongThich::mang(['ACTIVE']));
    if (TuongThich::dung((TuongThich::dung($_giaTri3 = (TuongThich::bang(TuongThich::chuyen('String', [$unitId]), TuongThich::chuyen('String', [TuongThich::lay($item, 'base_unit_id')])))) ? !TuongThich::dung($packagingId) : $_giaTri3))) {
        return (object) [
            'qty' => TuongThich::goi($d, 'convert', [$quantity, '1', true]),
            'factor' => '1.000000000',
            'item' => $item,
        ];
    }
    if (!TuongThich::dung($packagingId)) {
        ($fail)(422, 'PACKAGING_REQUIRED', 'Đơn vị này cần chọn quy cách đóng gói của thành phẩm.');
    }
    $pack = ($requireRow)(TuongThich::goi($repo, 'one', [$c_3, 'QuyCachDongGoi', (object) [
        'id' => $packagingId,
        'product_id' => TuongThich::lay($item, 'id'),
        'unit_id' => $unitId,
    ]]));
    if (TuongThich::dung(TuongThich::toan('>', TuongThich::lay($pack, 'effective_from'), ($businessDate)()))) {
        ($fail)(422, 'PACKAGING_NOT_EFFECTIVE', 'Quy cách chưa hiệu lực.');
    }
    return (object) [
        'qty' => TuongThich::goi($d, 'convert', [$quantity, TuongThich::lay($pack, 'units_per_pack'), true]),
        'factor' => TuongThich::lay($pack, 'units_per_pack'),
        'item' => $item,
    ];
};
$release = function ($c_4 = GiaTri::Thieu, $row_3 = GiaTri::Thieu, $status = GiaTri::Thieu) use (&$repo, &$requireRow, &$d, &$fail) {
    $status = (($_giaTri4 = $status) === GiaTri::Thieu ? 'RELEASED' : $_giaTri4);
    $holds = TuongThich::goi($repo, 'find', [$c_4, 'DatGiuTon', (object) [
        'issue_id' => TuongThich::lay($row_3, 'id'),
        'status' => 'ACTIVE',
    ], (object) [
        'lock' => true,
    ]]);
    foreach (TuongThich::lap(TuongThich::goi($holds, 'sort', [function ($a = GiaTri::Thieu, $b = GiaTri::Thieu) {
        return (TuongThich::dung(TuongThich::toan('<', TuongThich::chuyen('BigInt', [TuongThich::lay($a, 'balance_id')]), TuongThich::chuyen('BigInt', [TuongThich::lay($b, 'balance_id')]))) ? TuongThich::am(1) : 1);
    }])) as $_giaTri5) {
        $h = $_giaTri5;
        $balance_2 = ($requireRow)(TuongThich::goi($repo, 'one', [$c_4, 'TonKho', (object) [
            'id' => TuongThich::lay($h, 'balance_id'),
        ], (object) [
            'lock' => true,
        ]]));
        $remaining = TuongThich::toan('-', TuongThich::toan('-', TuongThich::goi($d, 'parse', [TuongThich::lay($h, 'qty_initial')]), TuongThich::goi($d, 'parse', [TuongThich::lay($h, 'qty_consumed')])), TuongThich::goi($d, 'parse', [TuongThich::lay($h, 'qty_released')]));
        $reserved = TuongThich::toan('-', TuongThich::goi($d, 'parse', [TuongThich::lay($balance_2, 'qty_reserved')]), $remaining);
        if (TuongThich::dung(TuongThich::toan('<', $reserved, SoNguyenLon::tao('0')))) {
            ($fail)(409, 'RESERVATION_INCONSISTENT', 'Reservation cần đối soát, không tự sửa số liệu.');
        }
        TuongThich::goi($repo, 'update', [$c_4, 'TonKho', (object) [
            'id' => TuongThich::lay($balance_2, 'id'),
        ], (object) [
            'qty_reserved' => TuongThich::goi($d, 'format', [$reserved]),
            'version' => TuongThich::chuyen('String', [TuongThich::toan('+', TuongThich::chuyen('BigInt', [TuongThich::lay($balance_2, 'version')]), SoNguyenLon::tao('1'))]),
        ]]);
        TuongThich::goi($repo, 'update', [$c_4, 'DatGiuTon', (object) [
            'id' => TuongThich::lay($h, 'id'),
        ], (object) [
            'qty_released' => TuongThich::goi($d, 'format', [TuongThich::toan('+', TuongThich::goi($d, 'parse', [TuongThich::lay($h, 'qty_released')]), $remaining)]),
            'status' => $status,
        ]]);
    }
};
$expire = function ($c_5 = GiaTri::Thieu, $req_2 = GiaTri::Thieu, $warehouseId_2 = GiaTri::Thieu) use (&$repo, &$release) {
    foreach (TuongThich::lap(TuongThich::goi($repo, 'expiredIssues', [$c_5, $warehouseId_2])) as $_giaTri6) {
        $row_4 = $_giaTri6;
        ($release)($c_5, $row_4, 'EXPIRED');
        TuongThich::goi($repo, 'update', [$c_5, 'PhieuXuatKho', (object) [
            'id' => TuongThich::lay($row_4, 'id'),
        ], (object) [
            'status' => 'HET_HAN',
            'version' => TuongThich::toan('+', TuongThich::lay($row_4, 'version'), 1),
            'allocation_generation' => TuongThich::toan('+', TuongThich::lay($row_4, 'allocation_generation'), 1),
        ]]);
        TuongThich::goi($repo, 'audit', [$c_5, TuongThich::lay($req_2, 'principal'), 'issues.expire', 'PhieuXuatKho', TuongThich::lay($row_4, 'id'), $row_4, (object) [
            'status' => 'HET_HAN',
        ], TuongThich::lay($req_2, 'correlationId')]);
    }
};
$balance = function ($c_6 = GiaTri::Thieu, $warehouse_2 = GiaTri::Thieu, $loc = GiaTri::Thieu, $kind_2 = GiaTri::Thieu, $lot_2 = GiaTri::Thieu, $bucket = GiaTri::Thieu, $sourceFactor = GiaTri::Thieu) use (&$storage, &$repo, &$fail, &$d) {
    ($storage)($c_6, $loc, $kind_2, $lot_2);
    $criteria = (object) [
        'location_id' => TuongThich::lay($loc, 'id'),
        'material_lot_id' => (TuongThich::dung((TuongThich::bang($kind_2, 'MATERIAL'))) ? TuongThich::lay($lot_2, 'id') : null),
        'product_lot_id' => (TuongThich::dung((TuongThich::bang($kind_2, 'MATERIAL'))) ? null : TuongThich::lay($lot_2, 'id')),
        'quality_bucket' => $bucket,
    ];
    $row_5 = TuongThich::goi($repo, 'one', [$c_6, 'TonKho', $criteria, (object) [
        'lock' => true,
    ]]);
    if (TuongThich::dung(!TuongThich::dung($row_5))) {
        $factor = (TuongThich::dung($sourceFactor) ? (object) [
            'id' => TuongThich::lay($sourceFactor, 'capacity_factor_id'),
            'factor_per_base' => TuongThich::lay($sourceFactor, 'capacity_factor_snapshot'),
        ] : TuongThich::goi($repo, 'capacityFactor', [$c_6, TuongThich::lay($warehouse_2, 'id'), (TuongThich::dung((TuongThich::bang($kind_2, 'MATERIAL'))) ? TuongThich::lay($lot_2, 'material_id') : null), (TuongThich::dung((TuongThich::bang($kind_2, 'MATERIAL'))) ? null : TuongThich::lay($lot_2, 'product_id'))]));
        if (TuongThich::dung(!TuongThich::dung($factor))) {
            ($fail)(409, 'CAPACITY_FACTOR_REQUIRED', 'SKU chưa có hệ số sức chứa hiệu lực theo đơn vị của kho.');
        }
        $id_2 = TuongThich::goi($repo, 'insert', [$c_6, 'TonKho', (object) [
            ...TuongThich::thuocTinh($criteria),
            'capacity_factor_id' => TuongThich::lay($factor, 'id'),
            'capacity_factor_snapshot' => TuongThich::lay($factor, 'factor_per_base'),
        ]]);
        ($row_5 = TuongThich::goi($repo, 'one', [$c_6, 'TonKho', (object) [
            'id' => $id_2,
        ], (object) [
            'lock' => true,
        ]]));
    }
    if (TuongThich::dung((TuongThich::dung($_giaTri7 = $sourceFactor) ? (!TuongThich::bang(TuongThich::goi($d, 'parse', [TuongThich::lay($sourceFactor, 'capacity_factor_snapshot'), 9]), TuongThich::goi($d, 'parse', [TuongThich::lay($row_5, 'capacity_factor_snapshot'), 9]))) : $_giaTri7))) {
        ($fail)(409, 'PHYSICAL_FACTOR_MISMATCH', 'Hệ số của tồn đích không trùng snapshot vật lý nguồn; cần đối soát trước khi chuyển bucket.');
    }
    return $row_5;
};
$move = function ($c_7 = GiaTri::Thieu, $_giaTri8 = GiaTri::Thieu) use (&$d, &$fail, &$repo) {
    $_giaTri9 = $_giaTri8;
    $postingId = TuongThich::lay($_giaTri9, 'postingId');
    $row_6 = TuongThich::lay($_giaTri9, 'balance');
    $delta = TuongThich::lay($_giaTri9, 'delta');
    $receiptLineId = TuongThich::lay($_giaTri9, 'receiptLineId');
    $issueLineId = TuongThich::lay($_giaTri9, 'issueLineId');
    $returnReceptionLineId = TuongThich::lay($_giaTri9, 'returnReceptionLineId');
    $reason = TuongThich::lay($_giaTri9, 'reason');
    $before = TuongThich::goi($d, 'parse', [TuongThich::lay($row_6, 'qty_on_hand')]);
    $after = TuongThich::toan('+', $before, $delta);
    if (TuongThich::dung((TuongThich::dung($_giaTri10 = TuongThich::toan('<', $after, SoNguyenLon::tao('0'))) ? $_giaTri10 : TuongThich::toan('<', $after, TuongThich::goi($d, 'parse', [TuongThich::lay($row_6, 'qty_reserved')]))))) {
        ($fail)(409, 'STOCK_UNAVAILABLE', 'Tồn sau ghi sổ thấp hơn lượng đang giữ.');
    }
    TuongThich::goi($d, 'parse', [TuongThich::goi($d, 'format', [$after])]);
    TuongThich::goi($repo, 'update', [$c_7, 'TonKho', (object) [
        'id' => TuongThich::lay($row_6, 'id'),
    ], (object) [
        'qty_on_hand' => TuongThich::goi($d, 'format', [$after]),
        'version' => TuongThich::chuyen('String', [TuongThich::toan('+', TuongThich::chuyen('BigInt', [TuongThich::lay($row_6, 'version')]), SoNguyenLon::tao('1'))]),
    ]]);
    TuongThich::goi($repo, 'insert', [$c_7, 'LichSuBienDongTon', (object) [
        'posting_id' => $postingId,
        'balance_id' => TuongThich::lay($row_6, 'id'),
        'quantity_delta' => TuongThich::goi($d, 'format', [$delta]),
        'qty_before' => TuongThich::goi($d, 'format', [$before]),
        'qty_after' => TuongThich::goi($d, 'format', [$after]),
        'receipt_line_id' => $receiptLineId,
        'issue_line_id' => $issueLineId,
        'return_reception_line_id' => $returnReceptionLineId,
        'reason' => $reason,
    ]]);
};
$capacity = function ($c_8 = GiaTri::Thieu, $warehouse_3 = GiaTri::Thieu, $locationIds = GiaTri::Thieu) use (&$repo, &$d, &$fail, &$requireRow) {
    if (TuongThich::dung(TuongThich::toan('>', TuongThich::goi($repo, 'occupied', [$c_8, TuongThich::lay($warehouse_3, 'id')]), TuongThich::toan('*', TuongThich::goi($d, 'parse', [TuongThich::lay($warehouse_3, 'capacity')]), TuongThich::goi($d, 'ten', [9]))))) {
        ($fail)(409, 'WAREHOUSE_CAPACITY_EXCEEDED', 'Không đủ sức chứa kho.');
    }
    foreach (TuongThich::lap(TuongThich::goi(TuongThich::mang([...TuongThich::phanTu(new TapGiaTri($locationIds))]), 'sort', [function ($a_2 = GiaTri::Thieu, $b_2 = GiaTri::Thieu) {
        return (TuongThich::dung(TuongThich::toan('<', TuongThich::chuyen('BigInt', [$a_2]), TuongThich::chuyen('BigInt', [$b_2]))) ? TuongThich::am(1) : 1);
    }])) as $_giaTri11) {
        $id_3 = $_giaTri11;
        $loc_2 = ($requireRow)(TuongThich::goi($repo, 'one', [$c_8, 'ViTriLuuKho', (object) [
            'id' => $id_3,
            'warehouse_id' => TuongThich::lay($warehouse_3, 'id'),
        ]]));
        if (TuongThich::dung(TuongThich::toan('>', TuongThich::goi($repo, 'occupied', [$c_8, TuongThich::lay($warehouse_3, 'id'), $id_3]), TuongThich::toan('*', TuongThich::goi($d, 'parse', [TuongThich::lay($loc_2, 'capacity')]), TuongThich::goi($d, 'ten', [9]))))) {
            ($fail)(409, 'LOCATION_CAPACITY_EXCEEDED', 'Không đủ sức chứa vị trí.');
        }
    }
};
$storage = function ($c_9 = GiaTri::Thieu, $loc_3 = GiaTri::Thieu, $kind_3 = GiaTri::Thieu, $lot_3 = GiaTri::Thieu, $_giaTri12 = GiaTri::Thieu) use (&$requireRow, &$repo, &$fail) {
    $_giaTri14 = (($_giaTri13 = $_giaTri12) === GiaTri::Thieu ? (object) [] : $_giaTri13);
    $placement = (($_giaTri15 = TuongThich::lay($_giaTri14, 'placement')) === GiaTri::Thieu ? false : $_giaTri15);
    if (TuongThich::dung((!TuongThich::bang($kind_3, 'MATERIAL')))) {
        return GiaTri::Thieu;
    }
    $item_3 = ($requireRow)(TuongThich::goi($repo, 'one', [$c_9, 'NguyenLieu', (object) [
        'id' => TuongThich::lay($lot_3, 'material_id'),
    ]]));
    if (TuongThich::dung((TuongThich::dung($_giaTri16 = TuongThich::goi(TuongThich::lay($item_3, 'storage_condition'), 'trim', [], true)) ? (!TuongThich::bang(TuongThich::goi(TuongThich::goi(TuongThich::lay($item_3, 'storage_condition'), 'trim', []), 'toUpperCase', []), TuongThich::goi(TuongThich::goi(TuongThich::lay($loc_3, 'storage_rule'), 'trim', [], true), 'toUpperCase', [], true))) : $_giaTri16))) {
        ($fail)(422, 'STORAGE_CONDITION_MISMATCH', 'Điều kiện bảo quản của vị trí không khớp điều kiện đã khai báo cho nguyên liệu.');
    }
    if (TuongThich::dung($placement)) {
        $_giaTri17 = TuongThich::goi($c_9, 'execute', ['SELECT CASE WHEN EXISTS(SELECT 1 FROM ViTriNguyenLieuDuocPhep p JOIN ViTriLuuKho v ON v.id=p.location_id WHERE v.warehouse_id=?) THEN 1 ELSE 0 END AS configured,CASE WHEN EXISTS(SELECT 1 FROM ViTriNguyenLieuDuocPhep WHERE location_id=? AND material_id=?) THEN 1 ELSE 0 END AS allowed', TuongThich::mang([TuongThich::lay($loc_3, 'warehouse_id'), TuongThich::lay($loc_3, 'id'), TuongThich::lay($item_3, 'id')])]);
        $_giaTri18 = TuongThich::lay($_giaTri17, 0);
        $rule = TuongThich::lay($_giaTri18, 0);
        if (TuongThich::dung((TuongThich::dung($_giaTri19 = TuongThich::lay($rule, 'configured')) ? !TuongThich::dung(TuongThich::lay($rule, 'allowed')) : $_giaTri19))) {
            ($fail)(422, 'MATERIAL_LOCATION_MISMATCH', 'Nguyên liệu không được phép nhập vào vị trí này. Hãy chọn vị trí thuộc nhóm nguyên liệu.');
        }
    }
};
$repo = CacMoDun::lay('modules/inventory/repository');
$d = CacMoDun::lay('shared/decimal');
$_giaTri20 = CacMoDun::lay('shared/business-context');
$fail = TuongThich::lay($_giaTri20, 'fail');
$requireRow = TuongThich::lay($_giaTri20, 'requireRow');
$expectState = TuongThich::lay($_giaTri20, 'expectState');
$scope = TuongThich::lay($_giaTri20, 'scope');
$businessDate = TuongThich::lay($_giaTri20, 'businessDate');
return (object) [
    'gate' => $gate,
    'location' => $location,
    'unitQuantity' => $unitQuantity,
    'release' => $release,
    'expire' => $expire,
    'balance' => $balance,
    'move' => $move,
    'capacity' => $capacity,
    'storage' => $storage,
];
