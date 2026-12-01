<?php
declare(strict_types=1);

namespace Kho;

// Chuyển từ backend/src/modules/purchasing/supplier-repository.js.
$currentQuotes = function ($c = GiaTri::Thieu, $supplierId = GiaTri::Thieu) {
    return TuongThich::lay(TuongThich::goi($c, 'execute', [('SELECT q.id,q.material_id,q.unit_id,q.unit_price,q.revision,q.effective_at FROM
 (SELECT b.*,ROW_NUMBER() OVER(PARTITION BY supplier_id,material_id,unit_id ORDER BY revision DESC) AS rn
 FROM BaoGiaNguyenLieu b JOIN NguyenLieu m ON m.id=b.material_id AND m.status=\'ACTIVE\'
 WHERE b.supplier_id=? AND b.effective_at<=SYSUTCDATETIME()) q WHERE q.rn=1 ORDER BY q.material_id,q.unit_id'), TuongThich::mang([$supplierId])]), 0);
};
$supports = function ($c_2 = GiaTri::Thieu, $supplierId_2 = GiaTri::Thieu, $materialId = GiaTri::Thieu, $unitId = GiaTri::Thieu) use (&$currentQuotes) {
    return TuongThich::goi(($currentQuotes)($c_2, $supplierId_2), 'some', [function ($q = GiaTri::Thieu) use (&$materialId, &$unitId) {
        return (TuongThich::dung($_giaTri1 = (TuongThich::bang(TuongThich::chuyen('String', [TuongThich::lay($q, 'material_id')]), TuongThich::chuyen('String', [$materialId])))) ? (TuongThich::bang(TuongThich::chuyen('String', [TuongThich::lay($q, 'unit_id')]), TuongThich::chuyen('String', [$unitId]))) : $_giaTri1);
    }]);
};
return (object) [
    'currentQuotes' => $currentQuotes,
    'supports' => $supports,
];
