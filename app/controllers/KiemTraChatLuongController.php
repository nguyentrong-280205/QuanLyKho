<?php
declare(strict_types=1);

namespace Kho;

// Chuyển từ backend/src/modules/qc/controller.js.
$createQcController = function ($service = GiaTri::Thieu) use (&$requestContext) {
    $h = (object) [];
    foreach (TuongThich::lap(TuongThich::mang(['materialQc', 'productQc', 'returnQc'])) as $_giaTri1) {
        $kind = $_giaTri1;
        foreach (TuongThich::lap(TuongThich::mang(['list', 'read', 'create', 'confirm'])) as $_giaTri2) {
            $action = $_giaTri2;
            TuongThich::gan($h, TuongThich::toan('+', TuongThich::toan('+', $kind, '.'), $action), function ($req = GiaTri::Thieu, $res = GiaTri::Thieu) use (&$service, $action, $kind, &$requestContext) {
                $r = TuongThich::goi($service, $action, [$kind, ($requestContext)($req, $res)]);
                if (TuongThich::dung((TuongThich::dung($_giaTri3 = (TuongThich::bang($action, 'list'))) ? $_giaTri3 : (TuongThich::bang($action, 'read'))))) {
                    TuongThich::goi($res, 'json', [$r]);
                } else {
                    TuongThich::goi(TuongThich::goi($res, 'status', [TuongThich::lay($r, 'status')]), 'json', [TuongThich::lay($r, 'body')]);
                }
            });
        }
    }
    TuongThich::gan($h, 'materialDeliveries.create', function ($req_2 = GiaTri::Thieu, $res_2 = GiaTri::Thieu) use (&$service, &$requestContext) {
        $r_2 = TuongThich::goi($service, 'createDelivery', [($requestContext)($req_2, $res_2)]);
        TuongThich::goi(TuongThich::goi($res_2, 'status', [TuongThich::lay($r_2, 'status')]), 'json', [TuongThich::lay($r_2, 'body')]);
    });
    return $h;
};
$createCompleteQcController = function ($service_2 = GiaTri::Thieu) use (&$baseCreate, &$requestContext) {
    $h_2 = ($baseCreate)($service_2);
    TuongThich::gan($h_2, 'materialDeliveries.list', function ($req_3 = GiaTri::Thieu, $res_3 = GiaTri::Thieu) use (&$service_2, &$requestContext) {
        return TuongThich::goi($res_3, 'json', [TuongThich::goi($service_2, 'deliveries', [($requestContext)($req_3, $res_3)])]);
    });
    TuongThich::gan($h_2, 'materialDeliveries.read', function ($req_4 = GiaTri::Thieu, $res_4 = GiaTri::Thieu) use (&$service_2, &$requestContext) {
        return TuongThich::goi($res_4, 'json', [TuongThich::goi($service_2, 'delivery', [($requestContext)($req_4, $res_4)])]);
    });
    TuongThich::gan($h_2, 'materialDeliveries.register', function ($req_5 = GiaTri::Thieu, $res_5 = GiaTri::Thieu) use (&$requestContext, &$service_2) {
        $ctx = ($requestContext)($req_5, $res_5);
        $_giaTri4 = TuongThich::lay($ctx, 'body');
        $purchaseId = TuongThich::lay($_giaTri4, 'purchaseId');
        $body = (object) array_diff_key(TuongThich::thuocTinh($_giaTri4), array_flip(['purchaseId']));
        $r_3 = TuongThich::goi($service_2, 'createDelivery', [(object) [
            ...TuongThich::thuocTinh($ctx),
            'params' => (object) [
                'id' => $purchaseId,
            ],
            'body' => $body,
        ]]);
        TuongThich::goi(TuongThich::goi($res_5, 'status', [TuongThich::lay($r_3, 'status')]), 'json', [TuongThich::lay($r_3, 'body')]);
    });
    return $h_2;
};
$_giaTri5 = CacMoDun::lay('modules/warehouse/controller');
$requestContext = TuongThich::lay($_giaTri5, 'requestContext');
$baseCreate = $createQcController;
return (object) [
    'createQcController' => $createCompleteQcController,
];
