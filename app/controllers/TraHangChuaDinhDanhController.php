<?php
declare(strict_types=1);

namespace Kho;

// Chuyển từ backend/src/modules/returns/unknown-controller.js.
$createUnknownReturnController = function ($service = GiaTri::Thieu) use (&$requestContext) {
    $h = (object) [];
    foreach (TuongThich::lap(TuongThich::mang(['list', 'read', 'create', 'resolve'])) as $_giaTri1) {
        $a = $_giaTri1;
        TuongThich::gan($h, TuongThich::toan('+', 'unknownReturns.', $a), function ($req = GiaTri::Thieu, $res = GiaTri::Thieu) use (&$service, $a, &$requestContext) {
            $r = TuongThich::goi($service, $a, [($requestContext)($req, $res)]);
            if (TuongThich::dung((TuongThich::dung($_giaTri2 = (TuongThich::bang($a, 'list'))) ? $_giaTri2 : (TuongThich::bang($a, 'read'))))) {
                TuongThich::goi($res, 'json', [$r]);
            } else {
                TuongThich::goi(TuongThich::goi($res, 'status', [TuongThich::lay($r, 'status')]), 'json', [TuongThich::lay($r, 'body')]);
            }
        });
    }
    return $h;
};
$_giaTri3 = CacMoDun::lay('modules/warehouse/controller');
$requestContext = TuongThich::lay($_giaTri3, 'requestContext');
return (object) [
    'createUnknownReturnController' => $createUnknownReturnController,
];
