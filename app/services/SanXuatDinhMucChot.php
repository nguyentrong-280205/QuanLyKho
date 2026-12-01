<?php
declare(strict_types=1);

namespace Kho;

// Chuyển từ backend/src/modules/production/material-snapshot.js.
$snapshot = function ($c = GiaTri::Thieu, $source = GiaTri::Thieu, $productId = GiaTri::Thieu, $quantity = GiaTri::Thieu, $materials = GiaTri::Thieu, $actor = GiaTri::Thieu) use (&$fail, &$requireRow, &$repo, &$d) {
    if (TuongThich::dung(TuongThich::lay($source, 'is_plan_override'))) {
        ($fail)(422, 'BOM_PRIVATE', 'Không dùng định mức riêng của kế hoạch khác làm gợi ý.');
    }
    if (TuongThich::dung((TuongThich::bang($materials, GiaTri::Thieu)))) {
        return $source;
    }
    if (TuongThich::dung((TuongThich::dung($_giaTri1 = (TuongThich::dung($_giaTri2 = !TuongThich::dung(TuongThich::goi(TuongThich::toanCuc('Array'), 'isArray', [$materials]))) ? $_giaTri2 : TuongThich::toan('<', TuongThich::lay($materials, 'length'), 1))) ? $_giaTri1 : TuongThich::toan('>', TuongThich::lay($materials, 'length'), 100)))) {
        ($fail)(422, 'PLAN_MATERIALS_REQUIRED', 'Cần ít nhất một vật tư và không quá100dòng.');
    }
    $unique = new TapGiaTri();
    foreach (TuongThich::lap($materials) as $_giaTri3) {
        $m = $_giaTri3;
        if (TuongThich::dung(TuongThich::goi($unique, 'has', [TuongThich::lay($m, 'materialId')]))) {
            ($fail)(422, 'DUPLICATE_PLAN_MATERIAL', 'Mỗi vật tư chỉ được xuất hiện một lần trong một phân công.');
        }
        TuongThich::goi($unique, 'add', [TuongThich::lay($m, 'materialId')]);
        $item = ($requireRow)(TuongThich::goi($repo, 'one', [$c, 'NguyenLieu', (object) [
            'id' => TuongThich::lay($m, 'materialId'),
        ], (object) [
            'lock' => true,
        ]]));
        if (TuongThich::dung((TuongThich::dung($_giaTri4 = (!TuongThich::bang(TuongThich::lay($item, 'status'), 'ACTIVE'))) ? $_giaTri4 : (!TuongThich::bang(TuongThich::chuyen('String', [TuongThich::lay($item, 'base_unit_id')]), TuongThich::chuyen('String', [TuongThich::lay($m, 'unitId')])))))) {
            ($fail)(422, 'PLAN_MATERIAL_INVALID', 'Vật tư phải hoạt động và dùng đúng đơn vị cơ sở.');
        }
        $unit = ($requireRow)(TuongThich::goi($repo, 'one', [$c, 'DonViTinh', (object) [
            'id' => TuongThich::lay($m, 'unitId'),
        ]]));
        $qty = TuongThich::goi($d, 'positive', [TuongThich::lay($m, 'quantityBase')]);
        if (TuongThich::dung((TuongThich::dung($_giaTri5 = TuongThich::lay($unit, 'discrete')) ? TuongThich::toan('%', $qty, TuongThich::goi($d, 'ten', [6])) : $_giaTri5))) {
            ($fail)(422, 'DISCRETE_QUANTITY', 'Vật tư theo cái/chai/lon phải là số nguyên.');
        }
    }
    TuongThich::goi($repo, 'one', [$c, 'ThanhPham', (object) [
        'id' => $productId,
    ], (object) [
        'lock' => true,
    ]]);
    $_giaTri6 = TuongThich::goi($c, 'execute', ['SELECT COALESCE(MAX(revision),0)+1 AS next_revision FROM DinhMuc WITH(UPDLOCK,HOLDLOCK) WHERE product_id=?', TuongThich::mang([$productId])]);
    $_giaTri7 = TuongThich::lay($_giaTri6, 0);
    $revision = TuongThich::lay($_giaTri7, 0);
    $id = TuongThich::goi($repo, 'insert', [$c, 'DinhMuc', (object) [
        'product_id' => $productId,
        'revision' => TuongThich::lay($revision, 'next_revision'),
        'output_qty_base' => $quantity,
        'effective_from' => TuongThich::lay($source, 'effective_from'),
        'effective_to' => TuongThich::lay($source, 'effective_to'),
        'created_by_id' => $actor,
        'source_bom_id' => TuongThich::lay($source, 'id'),
        'is_plan_override' => true,
    ]]);
    foreach (TuongThich::lap($materials) as $_giaTri8) {
        $m_2 = $_giaTri8;
        TuongThich::goi($repo, 'insert', [$c, 'ChiTietDinhMuc', (object) [
            'bom_id' => $id,
            'material_id' => TuongThich::lay($m_2, 'materialId'),
            'unit_id' => TuongThich::lay($m_2, 'unitId'),
            'qty_per_output' => TuongThich::lay($m_2, 'quantityBase'),
        ]]);
    }
    return TuongThich::goi($repo, 'one', [$c, 'DinhMuc', (object) [
        'id' => $id,
    ]]);
};
$repo = CacMoDun::lay('modules/production/repository');
$d = CacMoDun::lay('shared/decimal');
$_giaTri9 = CacMoDun::lay('shared/business-context');
$fail = TuongThich::lay($_giaTri9, 'fail');
$requireRow = TuongThich::lay($_giaTri9, 'requireRow');
return (object) [
    'snapshot' => $snapshot,
];
