<?php
declare(strict_types=1);

namespace Kho;

// Chuyển từ backend/src/modules/inventory/material-issue-suggestions.js.
$suggestions = function ($c = GiaTri::Thieu, $req = GiaTri::Thieu) use (&$scope, &$requireRow, &$repo, &$expectState, &$fail, &$d) {
    $warehouseId = TuongThich::lay(TuongThich::lay($req, 'query'), 'warehouseId');
    ($scope)(TuongThich::lay($req, 'principal'), $warehouseId);
    $warehouse = ($requireRow)(TuongThich::goi($repo, 'one', [$c, 'Kho', (object) [
        'id' => $warehouseId,
    ]]));
    ($expectState)($warehouse, TuongThich::mang(['ACTIVE']));
    if (TuongThich::dung(!TuongThich::dung(TuongThich::goi(TuongThich::mang(['MATERIAL', 'CONTROLLED']), 'includes', [TuongThich::lay($warehouse, 'type')])))) {
        ($fail)(422, 'WAREHOUSE_TYPE', 'Chọn kho nguyên liệu phù hợp.');
    }
    $request = ($requireRow)(TuongThich::goi($repo, 'one', [$c, 'PhieuXuatKhoNguyenLieu', (object) [
        'id' => TuongThich::lay(TuongThich::lay($req, 'params'), 'id'),
    ]]));
    ($expectState)($request, TuongThich::mang(['DA_GUI', 'DANG_CAP']));
    $assignments = TuongThich::goi(CacMoDun::lay('modules/production/assignment-repository'), 'assignments', [$c, TuongThich::lay($request, 'id')]);
    if (TuongThich::dung(TuongThich::goi($assignments, 'some', [function ($a = GiaTri::Thieu) use (&$warehouseId) {
        return (!TuongThich::bang(TuongThich::chuyen('String', [TuongThich::lay($a, 'warehouse_id')]), TuongThich::chuyen('String', [$warehouseId])));
    }]))) {
        ($fail)(403, 'SCOPE_FORBIDDEN', 'Phiếu đã phân công tại kho khác.');
    }
    $line = ($requireRow)(TuongThich::goi($repo, 'one', [$c, 'ChiTietKeHoachSanXuat', (object) [
        'id' => TuongThich::lay($request, 'plan_line_id'),
    ]]));
    $plan = ($requireRow)(TuongThich::goi($repo, 'one', [$c, 'KeHoachSanXuat', (object) [
        'id' => TuongThich::lay($line, 'plan_id'),
    ]]));
    if (TuongThich::dung(!TuongThich::dung(TuongThich::goi(CacMoDun::lay('modules/production/material-release-gate'), 'canRequestMaterials', [$c, $plan, TuongThich::lay($req, 'principal')])))) {
        ($fail)(409, 'MATERIAL_PURCHASE_APPROVAL_REQUIRED', 'Kế hoạch chưa đủ điều kiện cấp nguyên liệu.');
    }
    $stockByMaterial = new BangGiaTri();
    $balances = TuongThich::mang([]);
    $lines = TuongThich::mang([]);
    $shortages = TuongThich::mang([]);
    foreach (TuongThich::lap(TuongThich::goi($repo, 'find', [$c, 'ChiTietYeuCauXuatNL', (object) [
        'request_id' => TuongThich::lay($request, 'id'),
    ]])) as $_giaTri1) {
        $source = $_giaTri1;
        $material = ($requireRow)(TuongThich::goi($repo, 'one', [$c, 'NguyenLieu', (object) [
            'id' => TuongThich::lay($source, 'material_id'),
        ]]));
        $unit = ($requireRow)(TuongThich::goi($repo, 'one', [$c, 'DonViTinh', (object) [
            'id' => TuongThich::lay($source, 'unit_id'),
        ]]));
        if (TuongThich::dung(!TuongThich::dung(TuongThich::goi($stockByMaterial, 'has', [TuongThich::chuyen('String', [TuongThich::lay($material, 'id')])])))) {
            $available = TuongThich::mang([]);
            foreach (TuongThich::lap(TuongThich::goi($repo, 'candidates', [$c, $warehouseId, 'MATERIAL', TuongThich::lay($material, 'id')])) as $_giaTri2) {
                $stock = $_giaTri2;
                $lot = ($requireRow)(TuongThich::goi($repo, 'one', [$c, 'LoNguyenLieu', (object) [
                    'id' => TuongThich::lay($stock, 'material_lot_id'),
                ]]));
                $qty = TuongThich::toan('-', TuongThich::goi($d, 'parse', [TuongThich::lay($stock, 'qty_on_hand')]), TuongThich::goi($d, 'parse', [TuongThich::lay($stock, 'qty_reserved')]));
                if (TuongThich::dung(TuongThich::toan('<=', $qty, SoNguyenLon::tao('0')))) {
                    continue;
                }
                TuongThich::goi($available, 'push', [(object) [
                    'stock' => $stock,
                    'remaining' => $qty,
                    'lot' => $lot,
                ]]);
                TuongThich::goi($balances, 'push', [(object) [
                    'id' => TuongThich::chuyen('String', [TuongThich::lay($stock, 'id')]),
                    'warehouseId' => TuongThich::chuyen('String', [$warehouseId]),
                    'locationId' => TuongThich::chuyen('String', [TuongThich::lay($stock, 'location_id')]),
                    'lotKind' => 'MATERIAL',
                    'qualityBucket' => 'DAT',
                    'lotId' => TuongThich::chuyen('String', [TuongThich::lay($lot, 'id')]),
                    'itemId' => TuongThich::chuyen('String', [TuongThich::lay($material, 'id')]),
                    'itemCode' => TuongThich::lay($material, 'code'),
                    'itemName' => TuongThich::lay($material, 'name'),
                    'lotCode' => TuongThich::lay($lot, 'code'),
                    'unitId' => TuongThich::chuyen('String', [TuongThich::lay($unit, 'id')]),
                    'available' => TuongThich::goi($d, 'format', [$qty]),
                    'expiresOn' => TuongThich::lay($lot, 'expires_on'),
                ]]);
            }
            TuongThich::goi($stockByMaterial, 'set', [TuongThich::chuyen('String', [TuongThich::lay($material, 'id')]), $available]);
        }
        $used = TuongThich::goi($d, 'parse', [TuongThich::goi($repo, 'issueUsed', [$c, 'material_request_line_id', TuongThich::lay($source, 'id'), '0'])]);
        $quantity = TuongThich::goi($d, 'parse', [TuongThich::lay($source, 'qty_base')]);
        $remaining = (TuongThich::dung(TuongThich::toan('>', $quantity, $used)) ? TuongThich::toan('-', $quantity, $used) : SoNguyenLon::tao('0'));
        $outstanding = $remaining;
        foreach (TuongThich::lap(TuongThich::goi($stockByMaterial, 'get', [TuongThich::chuyen('String', [TuongThich::lay($material, 'id')])])) as $_giaTri3) {
            $candidate = $_giaTri3;
            $take = (TuongThich::dung(TuongThich::toan('<', $outstanding, TuongThich::lay($candidate, 'remaining'))) ? $outstanding : TuongThich::lay($candidate, 'remaining'));
            if (TuongThich::dung(TuongThich::toan('<=', $take, SoNguyenLon::tao('0')))) {
                continue;
            }
            TuongThich::goi($lines, 'push', [(object) [
                'sourceLineId' => TuongThich::chuyen('String', [TuongThich::lay($source, 'id')]),
                'lotKind' => 'MATERIAL',
                'balanceId' => TuongThich::chuyen('String', [TuongThich::lay(TuongThich::lay($candidate, 'stock'), 'id')]),
                'lotId' => TuongThich::chuyen('String', [TuongThich::lay(TuongThich::lay($candidate, 'lot'), 'id')]),
                'locationId' => TuongThich::chuyen('String', [TuongThich::lay(TuongThich::lay($candidate, 'stock'), 'location_id')]),
                'unitId' => TuongThich::chuyen('String', [TuongThich::lay($source, 'unit_id')]),
                'quantity' => TuongThich::goi($d, 'format', [$take]),
            ]]);
            TuongThich::gan($candidate, 'remaining', TuongThich::toan('-', TuongThich::lay($candidate, 'remaining'), $take));
            ($outstanding = TuongThich::toan('-', $outstanding, $take));
            if (TuongThich::dung(!TuongThich::dung($outstanding))) {
                break;
            }
        }
        if (TuongThich::dung(TuongThich::toan('>', $outstanding, SoNguyenLon::tao('0')))) {
            TuongThich::goi($shortages, 'push', [(object) [
                'sourceLineId' => TuongThich::chuyen('String', [TuongThich::lay($source, 'id')]),
                'materialCode' => TuongThich::lay($material, 'code'),
                'materialName' => TuongThich::lay($material, 'name'),
                'unitName' => TuongThich::lay($unit, 'name'),
                'remainingBase' => TuongThich::goi($d, 'format', [$outstanding]),
                'hasPartial' => TuongThich::toan('<', $outstanding, $remaining),
            ]]);
        }
    }
    return (object) [
        'data' => (object) [
            'requestId' => TuongThich::chuyen('String', [TuongThich::lay($request, 'id')]),
            'warehouseId' => TuongThich::chuyen('String', [$warehouseId]),
            'lines' => $lines,
            'balances' => $balances,
            'shortages' => $shortages,
        ],
    ];
};
$repo = CacMoDun::lay('modules/inventory/repository');
$d = CacMoDun::lay('shared/decimal');
$_giaTri4 = CacMoDun::lay('shared/business-context');
$requireRow = TuongThich::lay($_giaTri4, 'requireRow');
$expectState = TuongThich::lay($_giaTri4, 'expectState');
$scope = TuongThich::lay($_giaTri4, 'scope');
$fail = TuongThich::lay($_giaTri4, 'fail');
return (object) [
    'suggestions' => $suggestions,
];
