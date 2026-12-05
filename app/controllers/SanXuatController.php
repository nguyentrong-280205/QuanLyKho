<?php
declare(strict_types=1);

namespace Kho;

// Chuyển từ backend/src/modules/production/controller.js.
$createProductionController = function ($service = GiaTri::Thieu) use (&$requestContext) {
    $result = (object) [];
    foreach (TuongThich::lap(TuongThich::mang([TuongThich::mang(['plans.queue', 'queue']), TuongThich::mang(['plans.list', 'list']), TuongThich::mang(['plans.read', 'read']), TuongThich::mang(['bomVersions.list', 'bomVersions']), TuongThich::mang(['plans.materialDemands', 'materialDemands']), TuongThich::mang(['plans.planningContext', 'planningContext'])])) as $_giaTri1) {
        $_giaTri2 = $_giaTri1;
        $id = TuongThich::lay($_giaTri2, 0);
        $action = TuongThich::lay($_giaTri2, 1);
        TuongThich::gan($result, $id, function ($req = GiaTri::Thieu, $res = GiaTri::Thieu) use (&$service, $action, &$requestContext) {
            return TuongThich::goi($res, 'json', [TuongThich::goi($service, $action, [($requestContext)($req, $res)])]);
        });
    }
    foreach (TuongThich::lap(TuongThich::mang(['create', 'update', 'decide', 'cancel'])) as $_giaTri3) {
        $action_2 = $_giaTri3;
        TuongThich::gan($result, TuongThich::toan('+', 'plans.', $action_2), function ($req_2 = GiaTri::Thieu, $res_2 = GiaTri::Thieu) use (&$service, $action_2, &$requestContext) {
            $r = TuongThich::goi($service, $action_2, [($requestContext)($req_2, $res_2)]);
            TuongThich::goi(TuongThich::goi($res_2, 'status', [TuongThich::lay($r, 'status')]), 'json', [TuongThich::lay($r, 'body')]);
        });
    }
    return $result;
};
$_giaTri4 = CacMoDun::lay('modules/warehouse/controller');
$requestContext = TuongThich::lay($_giaTri4, 'requestContext');
return (object) [
    'createProductionController' => $createProductionController,
];
