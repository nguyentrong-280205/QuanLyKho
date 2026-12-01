<?php
declare(strict_types=1);

namespace Kho;

// Chuyển từ backend/src/modules/purchasing/controller.js.
$createPurchasingController = function ($service = GiaTri::Thieu) use (&$requestContext) {
    $h = (object) [];
    foreach (TuongThich::lap(TuongThich::mang(['list', 'read'])) as $_giaTri1) {
        $a = $_giaTri1;
        TuongThich::gan($h, TuongThich::toan('+', 'purchases.', $a), function ($req = GiaTri::Thieu, $res = GiaTri::Thieu) use (&$service, $a, &$requestContext) {
            return TuongThich::goi($res, 'json', [TuongThich::goi($service, $a, [($requestContext)($req, $res)])]);
        });
    }
    foreach (TuongThich::lap(TuongThich::mang(['create', 'submit', 'decide'])) as $_giaTri2) {
        $a_2 = $_giaTri2;
        TuongThich::gan($h, TuongThich::toan('+', 'purchases.', $a_2), function ($req_2 = GiaTri::Thieu, $res_2 = GiaTri::Thieu) use (&$service, $a_2, &$requestContext) {
            $r = TuongThich::goi($service, $a_2, [($requestContext)($req_2, $res_2)]);
            TuongThich::goi(TuongThich::goi($res_2, 'status', [TuongThich::lay($r, 'status')]), 'json', [TuongThich::lay($r, 'body')]);
        });
    }
    return $h;
};
$_giaTri3 = CacMoDun::lay('modules/warehouse/controller');
$requestContext = TuongThich::lay($_giaTri3, 'requestContext');
return (object) [
    'createPurchasingController' => $createPurchasingController,
];
