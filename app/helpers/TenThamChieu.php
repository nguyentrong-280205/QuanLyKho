<?php
declare(strict_types=1);

namespace Kho;

// Chuyển từ backend/src/shared/reference-names.js.
$describeRows = function ($c = GiaTri::Thieu, $rows = GiaTri::Thieu, $_giaTri1 = GiaTri::Thieu) use (&$repo) {
    $_giaTri3 = (($_giaTri2 = $_giaTri1) === GiaTri::Thieu ? (object) [] : $_giaTri2);
    $itemCode = (($_giaTri4 = TuongThich::lay($_giaTri3, 'itemCode')) === GiaTri::Thieu ? false : $_giaTri4);
    $cache = new BangGiaTri();
    $find = function ($table = GiaTri::Thieu, $id = GiaTri::Thieu) use (&$cache, &$repo, &$c) {
        if (TuongThich::dung((TuongThich::dung($_giaTri5 = (TuongThich::bang($id, null))) ? $_giaTri5 : (TuongThich::bang($id, GiaTri::Thieu))))) {
            return GiaTri::Thieu;
        }
        $key = TuongThich::toan('+', TuongThich::toan('+', $table, ':'), $id);
        if (TuongThich::dung(!TuongThich::dung(TuongThich::goi($cache, 'has', [$key])))) {
            TuongThich::goi($cache, 'set', [$key, TuongThich::goi($repo, 'one', [$c, $table, (object) [
                'id' => $id,
            ]])]);
        }
        return TuongThich::goi($cache, 'get', [$key]);
    };
    $output = TuongThich::mang([]);
    foreach (TuongThich::lap($rows) as $_giaTri6) {
        $source = $_giaTri6;
        $row = (object) [
            ...TuongThich::thuocTinh($source),
        ];
        if (TuongThich::dung(TuongThich::lay($row, 'warehouseId'))) {
            TuongThich::gan($row, 'warehouseName', TuongThich::lay(($find)('Kho', TuongThich::lay($row, 'warehouseId')), 'name'));
        }
        if (TuongThich::dung(TuongThich::lay($row, 'locationId'))) {
            TuongThich::gan($row, 'locationName', TuongThich::lay(($find)('ViTriLuuKho', TuongThich::lay($row, 'locationId')), 'name'));
        }
        if (TuongThich::dung(TuongThich::lay($row, 'unitId'))) {
            TuongThich::gan($row, 'unitName', TuongThich::lay(($find)('DonViTinh', TuongThich::lay($row, 'unitId')), 'name'));
        }
        $product = (TuongThich::dung($_giaTri7 = (TuongThich::dung($_giaTri8 = (TuongThich::dung($_giaTri9 = (TuongThich::dung($_giaTri10 = (TuongThich::bang(TuongThich::lay($row, 'lotKind'), 'PRODUCT'))) ? $_giaTri10 : (TuongThich::bang(TuongThich::lay($row, 'itemKind'), 'PRODUCT')))) ? $_giaTri9 : (TuongThich::bang(TuongThich::lay($row, 'lotKind'), 'P')))) ? $_giaTri8 : (TuongThich::bang(TuongThich::lay($row, 'itemKind'), 'P')))) ? $_giaTri7 : !TuongThich::dung(!TuongThich::dung(TuongThich::lay($row, 'productLotId'))));
        $lotId = (TuongThich::dung($_giaTri11 = (TuongThich::dung($_giaTri12 = TuongThich::lay($row, 'materialLotId')) ? $_giaTri12 : TuongThich::lay($row, 'productLotId'))) ? $_giaTri11 : TuongThich::lay($row, 'lotId'));
        $lot = (TuongThich::dung($lotId) ? ($find)((TuongThich::dung($product) ? 'LoThanhPham' : 'LoNguyenLieu'), $lotId) : GiaTri::Thieu);
        if (TuongThich::dung($lot)) {
            TuongThich::gan($row, 'lotCode', TuongThich::lay($lot, 'code'));
        }
        $itemId = (TuongThich::dung($_giaTri13 = (TuongThich::dung($_giaTri14 = (TuongThich::dung($_giaTri15 = (TuongThich::dung($_giaTri16 = TuongThich::lay($row, 'itemId')) ? $_giaTri16 : TuongThich::lay($row, 'materialId'))) ? $_giaTri15 : TuongThich::lay($row, 'productId'))) ? $_giaTri14 : TuongThich::lay($lot, 'material_id'))) ? $_giaTri13 : TuongThich::lay($lot, 'product_id'));
        if (TuongThich::dung($itemId)) {
            $item = ($find)((TuongThich::dung((TuongThich::dung($_giaTri17 = $product) ? $_giaTri17 : TuongThich::lay($row, 'productId'))) ? 'ThanhPham' : 'NguyenLieu'), $itemId);
            TuongThich::gan($row, 'itemName', TuongThich::lay($item, 'name'));
            if (TuongThich::dung($itemCode)) {
                TuongThich::gan($row, 'itemCode', TuongThich::lay($item, 'code'));
            }
        }
        foreach (TuongThich::lap(TuongThich::mang(['actorId', 'counterId', 'verifierId'])) as $_giaTri18) {
            $key_2 = $_giaTri18;
            if (TuongThich::dung(TuongThich::lay($row, $key_2))) {
                $cacheKey = TuongThich::toan('+', 'account:', TuongThich::lay($row, $key_2));
                if (TuongThich::dung(!TuongThich::dung(TuongThich::goi($cache, 'has', [$cacheKey])))) {
                    $_giaTri19 = TuongThich::goi($c, 'execute', ['SELECT display_name FROM TaiKhoan WHERE id=?', TuongThich::mang([TuongThich::lay($row, $key_2)])]);
                    $_giaTri20 = TuongThich::lay($_giaTri19, 0);
                    $account = TuongThich::lay($_giaTri20, 0);
                    TuongThich::goi($cache, 'set', [$cacheKey, $account]);
                }
                TuongThich::gan($row, TuongThich::goi($key_2, 'replace', [TuongThich::mau('Id$', ''), 'Name']), TuongThich::lay(TuongThich::goi($cache, 'get', [$cacheKey]), 'display_name'));
            }
        }
        TuongThich::goi($output, 'push', [$row]);
    }
    return $output;
};
$repo = CacMoDun::lay('shared/business-repository');
return (object) [
    'describeRows' => $describeRows,
];
