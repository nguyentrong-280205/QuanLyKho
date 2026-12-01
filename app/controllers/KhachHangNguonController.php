<?php
declare(strict_types=1);

namespace Kho;

// Chuyển từ backend/src/modules/customers/source-controller.js.
$createSourceLookupController = function ($service = GiaTri::Thieu) use (&$requestContext) {
    return TuongThich::goi(TuongThich::toanCuc('Object'), 'fromEntries', [TuongThich::goi(TuongThich::mang(['material-deliveries', 'qc-sources', 'allocation-sources', 'rework-batches', 'count-members', 'approved-plans', 'warehouses', 'product-lots', 'count-lots', 'material-lots', 'alert-items', 'approved-purchases']), 'map', [function ($k = GiaTri::Thieu) use (&$service, &$requestContext) {
        return TuongThich::mang([TuongThich::toan('+', 'lookups.', $k), function ($req = GiaTri::Thieu, $res = GiaTri::Thieu) use (&$service, &$k, &$requestContext) {
            return TuongThich::goi($res, 'json', [TuongThich::goi($service, 'lookup', [$k, ($requestContext)($req, $res)])]);
        }]);
    }])]);
};
$_giaTri1 = CacMoDun::lay('modules/warehouse/controller');
$requestContext = TuongThich::lay($_giaTri1, 'requestContext');
return (object) [
    'createSourceLookupController' => $createSourceLookupController,
];
