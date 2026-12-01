<?php
declare(strict_types=1);

namespace Kho;

// Chuyển từ backend/src/modules/production/assignment-controller.js.
$createAssignmentController = function ($service = GiaTri::Thieu) use (&$requestContext) {
    return TuongThich::goi(TuongThich::toanCuc('Object'), 'fromEntries', [TuongThich::goi(TuongThich::mang(['list', 'options', 'assign']), 'map', [function ($action = GiaTri::Thieu) use (&$service, &$requestContext) {
        return TuongThich::mang([TuongThich::toan('+', 'materialAssignments.', $action), function ($req = GiaTri::Thieu, $res = GiaTri::Thieu) use (&$service, &$action, &$requestContext) {
            $result = TuongThich::goi($service, $action, [($requestContext)($req, $res)]);
            if (TuongThich::dung((TuongThich::bang($action, 'assign')))) {
                TuongThich::goi(TuongThich::goi($res, 'status', [TuongThich::lay($result, 'status')]), 'json', [TuongThich::lay($result, 'body')]);
            } else {
                TuongThich::goi($res, 'json', [$result]);
            }
        }]);
    }])]);
};
$_giaTri1 = CacMoDun::lay('modules/warehouse/controller');
$requestContext = TuongThich::lay($_giaTri1, 'requestContext');
return (object) [
    'createAssignmentController' => $createAssignmentController,
];
