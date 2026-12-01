<?php
declare(strict_types=1);

namespace Kho;

// Chuyển từ backend/src/modules/stocktake/controller.js.
$createStocktakeController = function ($service = GiaTri::Thieu) use (&$requestContext) {
    $h = (object) [];
    foreach (TuongThich::lap(TuongThich::mang(['list', 'read'])) as $_giaTri1) {
        $action = $_giaTri1;
        TuongThich::gan($h, TuongThich::toan('+', 'stocktakes.', $action), function ($req = GiaTri::Thieu, $res = GiaTri::Thieu) use (&$service, $action, &$requestContext) {
            return TuongThich::goi($res, 'json', [TuongThich::goi($service, $action, [($requestContext)($req, $res)])]);
        });
    }
    foreach (TuongThich::lap(TuongThich::mang(['create', 'count', 'submitCount'])) as $_giaTri2) {
        $action_2 = $_giaTri2;
        TuongThich::gan($h, TuongThich::toan('+', 'stocktakes.', $action_2), function ($req_2 = GiaTri::Thieu, $res_2 = GiaTri::Thieu) use (&$service, $action_2, &$requestContext) {
            $r = TuongThich::goi($service, $action_2, [($requestContext)($req_2, $res_2)]);
            TuongThich::goi(TuongThich::goi($res_2, 'status', [TuongThich::lay($r, 'status')]), 'json', [TuongThich::lay($r, 'body')]);
        });
    }
    foreach (TuongThich::lap(TuongThich::mang(['cutoff', 'confirm', 'cancel', 'renewLocks'])) as $_giaTri3) {
        $action_3 = $_giaTri3;
        TuongThich::gan($h, TuongThich::toan('+', 'stocktakes.', $action_3), function ($req_3 = GiaTri::Thieu, $res_3 = GiaTri::Thieu) use (&$service, $action_3, &$requestContext) {
            $r_2 = TuongThich::goi($service, 'command', [$action_3, ($requestContext)($req_3, $res_3)]);
            TuongThich::goi(TuongThich::goi($res_3, 'status', [TuongThich::lay($r_2, 'status')]), 'json', [TuongThich::lay($r_2, 'body')]);
        });
    }
    foreach (TuongThich::lap(TuongThich::mang([TuongThich::mang(['variances.verify', 'verify']), TuongThich::mang(['adjustments.decide', 'decide'])])) as $_giaTri4) {
        $_giaTri5 = $_giaTri4;
        $id = TuongThich::lay($_giaTri5, 0);
        $method = TuongThich::lay($_giaTri5, 1);
        TuongThich::gan($h, $id, function ($req_4 = GiaTri::Thieu, $res_4 = GiaTri::Thieu) use (&$service, $method, &$requestContext) {
            $r_3 = TuongThich::goi($service, $method, [($requestContext)($req_4, $res_4)]);
            TuongThich::goi(TuongThich::goi($res_4, 'status', [TuongThich::lay($r_3, 'status')]), 'json', [TuongThich::lay($r_3, 'body')]);
        });
    }
    return $h;
};
$_giaTri6 = CacMoDun::lay('modules/warehouse/controller');
$requestContext = TuongThich::lay($_giaTri6, 'requestContext');
return (object) [
    'createStocktakeController' => $createStocktakeController,
];
