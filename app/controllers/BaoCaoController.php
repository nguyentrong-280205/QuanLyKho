<?php
declare(strict_types=1);

namespace Kho;

// Chuyển từ backend/src/modules/reports/controller.js.
$createReportController = function ($service = GiaTri::Thieu) use (&$requestContext) {
    $h = (object) [];
    foreach (TuongThich::lap(TuongThich::mang([TuongThich::mang(['inventory.ledger', 'ledger']), TuongThich::mang(['reports.inventory', 'inventory']), TuongThich::mang(['reports.movements', 'ledger']), TuongThich::mang(['reports.expiry', 'expiry']), TuongThich::mang(['reports.alerts', 'alerts']), TuongThich::mang(['reports.stocktake-variances', 'variances']), TuongThich::mang(['reports.alertRules', 'alertRules'])])) as $_giaTri1) {
        $_giaTri2 = $_giaTri1;
        $id = TuongThich::lay($_giaTri2, 0);
        $method = TuongThich::lay($_giaTri2, 1);
        TuongThich::gan($h, $id, function ($req = GiaTri::Thieu, $res = GiaTri::Thieu) use (&$service, $method, &$requestContext) {
            return TuongThich::goi($res, 'json', [TuongThich::goi($service, $method, [($requestContext)($req, $res)])]);
        });
    }
    TuongThich::gan($h, 'reports.configureAlert', function ($req_2 = GiaTri::Thieu, $res_2 = GiaTri::Thieu) use (&$service, &$requestContext) {
        $r = TuongThich::goi($service, 'configureAlert', [($requestContext)($req_2, $res_2)]);
        TuongThich::goi(TuongThich::goi($res_2, 'status', [TuongThich::lay($r, 'status')]), 'json', [TuongThich::lay($r, 'body')]);
    });
    return $h;
};
$_giaTri3 = CacMoDun::lay('modules/warehouse/controller');
$requestContext = TuongThich::lay($_giaTri3, 'requestContext');
return (object) [
    'createReportController' => $createReportController,
];
