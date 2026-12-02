<?php
declare(strict_types=1);

namespace Kho;

// Chuyển từ backend/src/modules/inventory/sale-issue-suggestions.js.
$suggestions = function ($c = GiaTri::Thieu, $req = GiaTri::Thieu) use (&$scope, &$requireRow, &$repo, &$expectState, &$fail, &$d) {
    $warehouseId = TuongThich::lay(TuongThich::lay($req, 'query'), 'warehouseId');
    ($scope)(TuongThich::lay($req, 'principal'), $warehouseId);
    $warehouse = ($requireRow)(TuongThich::goi($repo, 'one', [$c, 'Kho', (object) [
        'id' => $warehouseId,
    ]]));
    ($expectState)($warehouse, TuongThich::mang(['ACTIVE']));
    if (TuongThich::dung(!TuongThich::dung(TuongThich::goi(TuongThich::mang(['FINISHED', 'CONTROLLED']), 'includes', [TuongThich::lay($warehouse, 'type')])))) {
        ($fail)(422, 'WAREHOUSE_TYPE', 'Chọn kho thành phẩm phù hợp.');
    }
    $order = ($requireRow)(TuongThich::goi($repo, 'one', [$c, 'DonHang', (object) [
        'id' => TuongThich::lay(TuongThich::lay($req, 'params'), 'id'),
    ]]));
    ($expectState)($order, TuongThich::mang(['XAC_NHAN', 'DANG_GIAO']));
    $stockByProduct = new BangGiaTri();
    $balances = TuongThich::mang([]);
    $lines = TuongThich::mang([]);
    $shortages = TuongThich::mang([]);
    foreach (TuongThich::lap(TuongThich::goi($repo, 'find', [$c, 'ChiTietDonHang', (object) [
        'order_id' => TuongThich::lay($order, 'id'),
    ]])) as $_giaTri1) {
        $source = $_giaTri1;
        $product = ($requireRow)(TuongThich::goi($repo, 'one', [$c, 'ThanhPham', (object) [
            'id' => TuongThich::lay($source, 'product_id'),
        ]]));
        $unit = ($requireRow)(TuongThich::goi($repo, 'one', [$c, 'DonViTinh', (object) [
            'id' => TuongThich::lay($product, 'base_unit_id'),
        ]]));
        $productId = TuongThich::chuyen('String', [TuongThich::lay($product, 'id')]);
        if (TuongThich::dung(!TuongThich::dung(TuongThich::goi($stockByProduct, 'has', [$productId])))) {
            $available = TuongThich::mang([]);
            foreach (TuongThich::lap(TuongThich::goi($repo, 'candidates', [$c, $warehouseId, 'PRODUCT', TuongThich::lay($product, 'id')])) as $_giaTri2) {
                $stock = $_giaTri2;
                $qty = TuongThich::toan('-', TuongThich::goi($d, 'parse', [TuongThich::lay($stock, 'qty_on_hand')]), TuongThich::goi($d, 'parse', [TuongThich::lay($stock, 'qty_reserved')]));
                if (TuongThich::dung(TuongThich::toan('<=', $qty, SoNguyenLon::tao('0')))) {
                    continue;
                }
                $lot = ($requireRow)(TuongThich::goi($repo, 'one', [$c, 'LoThanhPham', (object) [
                    'id' => TuongThich::lay($stock, 'product_lot_id'),
                ]]));
                TuongThich::goi($available, 'push', [(object) [
                    'stock' => $stock,
                    'remaining' => $qty,
                    'lot' => $lot,
                ]]);
                TuongThich::goi($balances, 'push', [(object) [
                    'id' => TuongThich::chuyen('String', [TuongThich::lay($stock, 'id')]),
                    'warehouseId' => TuongThich::chuyen('String', [$warehouseId]),
                    'locationId' => TuongThich::chuyen('String', [TuongThich::lay($stock, 'location_id')]),
                    'lotKind' => 'PRODUCT',
                    'qualityBucket' => 'DAT',
                    'lotId' => TuongThich::chuyen('String', [TuongThich::lay($lot, 'id')]),
                    'itemId' => $productId,
                    'itemCode' => TuongThich::lay($product, 'code'),
                    'itemName' => TuongThich::lay($product, 'name'),
                    'lotCode' => TuongThich::lay($lot, 'code'),
                    'unitId' => TuongThich::chuyen('String', [TuongThich::lay($unit, 'id')]),
                    'available' => TuongThich::goi($d, 'format', [$qty]),
                    'expiresOn' => TuongThich::lay($lot, 'expires_on'),
                    'defectNote' => MoTaHangLoi::cho($c, 'PRODUCT', (string) TuongThich::lay($lot, 'id'), (string) $warehouseId, 'DAT'),
                ]]);
            }
            TuongThich::goi($stockByProduct, 'set', [$productId, $available]);
        }
        $used = TuongThich::goi($d, 'parse', [TuongThich::goi($repo, 'issueUsed', [$c, 'order_line_id', TuongThich::lay($source, 'id'), '0'])]);
        $quantity = TuongThich::goi($d, 'parse', [TuongThich::lay($source, 'qty_base')]);
        $remaining = (TuongThich::dung(TuongThich::toan('>', $quantity, $used)) ? TuongThich::toan('-', $quantity, $used) : SoNguyenLon::tao('0'));
        $outstanding = $remaining;
        foreach (TuongThich::lap(TuongThich::goi($stockByProduct, 'get', [$productId])) as $_giaTri3) {
            $candidate = $_giaTri3;
            $take = (TuongThich::dung(TuongThich::toan('<', $outstanding, TuongThich::lay($candidate, 'remaining'))) ? $outstanding : TuongThich::lay($candidate, 'remaining'));
            if (TuongThich::dung(TuongThich::toan('<=', $take, SoNguyenLon::tao('0')))) {
                continue;
            }
            TuongThich::goi($lines, 'push', [(object) [
                'sourceLineId' => TuongThich::chuyen('String', [TuongThich::lay($source, 'id')]),
                'lotKind' => 'PRODUCT',
                'balanceId' => TuongThich::chuyen('String', [TuongThich::lay(TuongThich::lay($candidate, 'stock'), 'id')]),
                'lotId' => TuongThich::chuyen('String', [TuongThich::lay(TuongThich::lay($candidate, 'lot'), 'id')]),
                'locationId' => TuongThich::chuyen('String', [TuongThich::lay(TuongThich::lay($candidate, 'stock'), 'location_id')]),
                'unitId' => TuongThich::chuyen('String', [TuongThich::lay($unit, 'id')]),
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
                'productCode' => TuongThich::lay($product, 'code'),
                'productName' => TuongThich::lay($product, 'name'),
                'unitName' => TuongThich::lay($unit, 'name'),
                'remainingBase' => TuongThich::goi($d, 'format', [$outstanding]),
                'hasPartial' => TuongThich::toan('<', $outstanding, $remaining),
            ]]);
        }
    }
    return (object) [
        'data' => (object) [
            'orderId' => TuongThich::chuyen('String', [TuongThich::lay($order, 'id')]),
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
