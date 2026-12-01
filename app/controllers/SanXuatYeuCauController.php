<?php
declare(strict_types=1);

namespace Kho;

// Chuyển từ backend/src/modules/production/request-controller.js.
$createRequestController = function ($service = GiaTri::Thieu) use (&$requestContext) {
    $handlers = (object) [];
    foreach (TuongThich::lap(TuongThich::mang(['materialRequests', 'productRequests'])) as $_giaTri1) {
        $kind = $_giaTri1;
        $actions = $kind === 'materialRequests' ? ['list', 'read', 'create', 'submit', 'confirmReceipt'] : ['list', 'read', 'create', 'submit'];
        foreach ($actions as $_giaTri2) {
            $action = $_giaTri2;
            TuongThich::gan($handlers, TuongThich::toan('+', TuongThich::toan('+', $kind, '.'), $action), function ($req = GiaTri::Thieu, $res = GiaTri::Thieu) use (&$service, $action, $kind, &$requestContext) {
                $result = TuongThich::goi($service, $action, [$kind, ($requestContext)($req, $res)]);
                if (TuongThich::dung((TuongThich::dung($_giaTri3 = (TuongThich::bang($action, 'list'))) ? $_giaTri3 : (TuongThich::bang($action, 'read'))))) {
                    TuongThich::goi($res, 'json', [$result]);
                } else {
                    TuongThich::goi(TuongThich::goi($res, 'status', [TuongThich::lay($result, 'status')]), 'json', [TuongThich::lay($result, 'body')]);
                }
            });
        }
    }
    return $handlers;
};
$_giaTri4 = CacMoDun::lay('modules/warehouse/controller');
$requestContext = TuongThich::lay($_giaTri4, 'requestContext');
return (object) [
    'createRequestController' => $createRequestController,
];
