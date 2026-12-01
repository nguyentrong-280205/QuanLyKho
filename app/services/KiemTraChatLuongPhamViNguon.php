<?php
declare(strict_types=1);

namespace Kho;

// Chuyển từ backend/src/modules/qc/source-access.js.
$assertSourceScope = function ($principal = GiaTri::Thieu, $definition = GiaTri::Thieu, $origin = GiaTri::Thieu) use (&$scope, &$fail) {
    if (TuongThich::dung((TuongThich::dung($_giaTri1 = TuongThich::lay($origin, '_rework')) ? $_giaTri1 : (TuongThich::bang(TuongThich::lay($definition, 'scope'), 'warehouse'))))) {
        return ($scope)($principal, TuongThich::lay($origin, 'warehouse_id'));
    }
    if (TuongThich::dung(!TuongThich::dung(TuongThich::goi(TuongThich::lay($principal, 'workshopIds'), 'includes', [TuongThich::chuyen('String', [TuongThich::lay($origin, 'workshop_id')])])))) {
        ($fail)(403, 'WORKSHOP_SCOPE', 'Không được cấp phạm vi xưởng nguồn QC.');
    }
};
$_giaTri2 = CacMoDun::lay('shared/business-context');
$fail = TuongThich::lay($_giaTri2, 'fail');
$scope = TuongThich::lay($_giaTri2, 'scope');
return (object) [
    'assertSourceScope' => $assertSourceScope,
];
