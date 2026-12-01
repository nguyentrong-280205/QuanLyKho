<?php
declare(strict_types=1);

namespace Kho;

// Chuyển từ backend/src/modules/customers/controller.js.
$createLookupController = function ($service = GiaTri::Thieu) use (&$requestContext) {
    return TuongThich::goi(TuongThich::toanCuc('Object'), 'fromEntries', [TuongThich::goi(TuongThich::mang(['units', 'products', 'materials', 'workshops', 'suppliers', 'orders', 'planLines']), 'map', [function ($kind = GiaTri::Thieu) use (&$service, &$requestContext) {
        return TuongThich::mang([TuongThich::toan('+', 'lookups.', $kind), function ($req = GiaTri::Thieu, $res = GiaTri::Thieu) use (&$service, &$kind, &$requestContext) {
            return TuongThich::goi($res, 'json', [TuongThich::goi($service, 'lookup', [$kind, ($requestContext)($req, $res)])]);
        }]);
    }])]);
};
$_giaTri1 = CacMoDun::lay('modules/warehouse/controller');
$requestContext = TuongThich::lay($_giaTri1, 'requestContext');
return (object) [
    'createLookupController' => $createLookupController,
];
