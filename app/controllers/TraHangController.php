<?php
declare(strict_types=1);

namespace Kho;

// Chuyển từ backend/src/modules/returns/controller.js.
$createReturnController = function ($service = GiaTri::Thieu) use (&$requestContext) {
    $h = (object) [];
    foreach (TuongThich::lap(TuongThich::mang(['deliveries', 'returnRequests', 'returnReceptions'])) as $_giaTri1) {
        $kind = $_giaTri1;
        foreach (TuongThich::lap(TuongThich::mang(['list', 'read'])) as $_giaTri2) {
            $action = $_giaTri2;
            TuongThich::gan($h, TuongThich::toan('+', TuongThich::toan('+', $kind, '.'), $action), function ($req = GiaTri::Thieu, $res = GiaTri::Thieu) use (&$service, $action, $kind, &$requestContext) {
                return TuongThich::goi($res, 'json', [TuongThich::goi($service, $action, [$kind, ($requestContext)($req, $res)])]);
            });
        }
    }
    foreach (TuongThich::lap(TuongThich::mang([TuongThich::mang(['deliveries.confirm', 'confirmDelivery']), TuongThich::mang(['returnRequests.create', 'createRequest']), TuongThich::mang(['returnReceptions.post', 'receive'])])) as $_giaTri3) {
        $_giaTri4 = $_giaTri3;
        $id = TuongThich::lay($_giaTri4, 0);
        $method = TuongThich::lay($_giaTri4, 1);
        TuongThich::gan($h, $id, function ($req_2 = GiaTri::Thieu, $res_2 = GiaTri::Thieu) use (&$service, $method, &$requestContext) {
            $r = TuongThich::goi($service, $method, [($requestContext)($req_2, $res_2)]);
            TuongThich::goi(TuongThich::goi($res_2, 'status', [TuongThich::lay($r, 'status')]), 'json', [TuongThich::lay($r, 'body')]);
        });
    }
    return $h;
};
$_giaTri5 = CacMoDun::lay('modules/warehouse/controller');
$requestContext = TuongThich::lay($_giaTri5, 'requestContext');
return (object) [
    'createReturnController' => $createReturnController,
];
