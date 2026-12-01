<?php
declare(strict_types=1);

namespace Kho;

// Chuyển từ backend/src/modules/warehouse/controller.js.
$requestContext = function ($req = GiaTri::Thieu, $res = GiaTri::Thieu) {
    return (object) [
        'body' => TuongThich::lay($req, 'body'),
        'params' => TuongThich::lay($req, 'params'),
        'query' => (TuongThich::dung($_giaTri1 = TuongThich::lay($req, 'validatedQuery')) ? $_giaTri1 : (object) []),
        'principal' => TuongThich::lay(TuongThich::lay($res, 'locals'), 'principal'),
        'permissions' => TuongThich::lay($req, 'operationPermissions'),
        'key' => TuongThich::goi($req, 'get', ['Idempotency-Key']),
        'correlationId' => TuongThich::lay(TuongThich::lay($res, 'locals'), 'correlationId'),
    ];
};
$createWarehouseController = function ($service = GiaTri::Thieu) use (&$requestContext) {
    $handlers = (object) [];
    foreach (TuongThich::lap(TuongThich::mang(['materials', 'products', 'warehouses', 'materialLots', 'productLots'])) as $_giaTri2) {
        $kind = $_giaTri2;
        TuongThich::gan($handlers, TuongThich::toan('+', $kind, '.list'), function ($req_2 = GiaTri::Thieu, $res_2 = GiaTri::Thieu) use (&$service, $kind, &$requestContext) {
            return TuongThich::goi($res_2, 'json', [TuongThich::goi($service, 'list', [$kind, ($requestContext)($req_2, $res_2)])]);
        });
        TuongThich::gan($handlers, TuongThich::toan('+', $kind, '.read'), function ($req_3 = GiaTri::Thieu, $res_3 = GiaTri::Thieu) use (&$service, $kind, &$requestContext) {
            return TuongThich::goi($res_3, 'json', [TuongThich::goi($service, 'read', [$kind, ($requestContext)($req_3, $res_3)])]);
        });
        foreach (TuongThich::lap(TuongThich::mang(['create', 'update', 'lock', 'unlock'])) as $_giaTri3) {
            $action = $_giaTri3;
            TuongThich::gan($handlers, TuongThich::toan('+', TuongThich::toan('+', $kind, '.'), $action), function ($req_4 = GiaTri::Thieu, $res_4 = GiaTri::Thieu) use (&$service, $kind, $action, &$requestContext) {
                $result = TuongThich::goi($service, 'mutate', [$kind, $action, ($requestContext)($req_4, $res_4)]);
                TuongThich::goi(TuongThich::goi($res_4, 'status', [TuongThich::lay($result, 'status')]), 'json', [TuongThich::lay($result, 'body')]);
            });
        }
    }
    TuongThich::gan($handlers, 'locations.list', function ($req_5 = GiaTri::Thieu, $res_5 = GiaTri::Thieu) use (&$service, &$requestContext) {
        return TuongThich::goi($res_5, 'json', [TuongThich::goi($service, 'locations', [($requestContext)($req_5, $res_5)])]);
    });
    TuongThich::gan($handlers, 'warehouses.createLocation', function ($req_6 = GiaTri::Thieu, $res_6 = GiaTri::Thieu) use (&$service, &$requestContext) {
        $r = TuongThich::goi($service, 'createLocation', [($requestContext)($req_6, $res_6)]);
        TuongThich::goi(TuongThich::goi($res_6, 'status', [TuongThich::lay($r, 'status')]), 'json', [TuongThich::lay($r, 'body')]);
    });
    TuongThich::gan($handlers, 'warehouses.updateLocation', function ($req_7 = GiaTri::Thieu, $res_7 = GiaTri::Thieu) use (&$service, &$requestContext) {
        $r_2 = TuongThich::goi($service, 'updateLocation', [($requestContext)($req_7, $res_7)]);
        TuongThich::goi(TuongThich::goi($res_7, 'status', [TuongThich::lay($r_2, 'status')]), 'json', [TuongThich::lay($r_2, 'body')]);
    });
    foreach (TuongThich::lap(TuongThich::mang(['lock', 'unlock'])) as $_giaTri4) {
        $action_2 = $_giaTri4;
        TuongThich::gan($handlers, TuongThich::toan('+', TuongThich::toan('+', 'warehouses.', $action_2), 'Location'), function ($req_8 = GiaTri::Thieu, $res_8 = GiaTri::Thieu) use (&$service, $action_2, &$requestContext) {
            $r_3 = TuongThich::goi($service, 'locationCommand', [$action_2, ($requestContext)($req_8, $res_8)]);
            TuongThich::goi(TuongThich::goi($res_8, 'status', [TuongThich::lay($r_3, 'status')]), 'json', [TuongThich::lay($r_3, 'body')]);
        });
    }
    return $handlers;
};
return (object) [
    'createWarehouseController' => $createWarehouseController,
    'requestContext' => $requestContext,
];
