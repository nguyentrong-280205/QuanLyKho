<?php
declare(strict_types=1);

namespace Kho;

// Chuyển từ backend/src/modules/orders/controller.js.
$createOrderController = function ($service = GiaTri::Thieu) use (&$requestContext) {
    $handlers = (object) [];
    foreach (TuongThich::lap(TuongThich::mang(['list', 'read'])) as $_giaTri1) {
        $action = $_giaTri1;
        TuongThich::gan($handlers, TuongThich::toan('+', 'orders.', $action), function ($req = GiaTri::Thieu, $res = GiaTri::Thieu) use (&$service, $action, &$requestContext) {
            return TuongThich::goi($res, 'json', [TuongThich::goi($service, $action, [($requestContext)($req, $res)])]);
        });
    }
    TuongThich::gan($handlers, 'orders.deliveryDefaults', function ($req_2 = GiaTri::Thieu, $res_2 = GiaTri::Thieu) use (&$service, &$requestContext) {
        TuongThich::goi($res_2, 'set', ['Cache-Control', 'no-store']);
        TuongThich::goi($res_2, 'json', [TuongThich::goi($service, 'deliveryDefaults', [($requestContext)($req_2, $res_2)])]);
    });
    foreach (TuongThich::lap(TuongThich::mang(['create', 'update', 'submit', 'confirm', 'reject'])) as $_giaTri2) {
        $action_2 = $_giaTri2;
        TuongThich::gan($handlers, TuongThich::toan('+', 'orders.', $action_2), function ($req_3 = GiaTri::Thieu, $res_3 = GiaTri::Thieu) use (&$service, $action_2, &$requestContext) {
            $r = TuongThich::goi($service, $action_2, [($requestContext)($req_3, $res_3)]);
            TuongThich::goi(TuongThich::goi($res_3, 'status', [TuongThich::lay($r, 'status')]), 'json', [TuongThich::lay($r, 'body')]);
        });
    }
    return $handlers;
};
$_giaTri3 = CacMoDun::lay('modules/warehouse/controller');
$requestContext = TuongThich::lay($_giaTri3, 'requestContext');
return (object) [
    'createOrderController' => $createOrderController,
];
