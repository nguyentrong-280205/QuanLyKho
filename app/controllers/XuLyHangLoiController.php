<?php
declare(strict_types=1);

namespace Kho;

// Chuyển từ backend/src/modules/dispositions/controller.js.
$createDispositionController = function ($service = GiaTri::Thieu) use (&$requestContext) {
    $h = (object) [];
    foreach (TuongThich::lap(TuongThich::mang(['list', 'read'])) as $_giaTri1) {
        $a = $_giaTri1;
        TuongThich::gan($h, TuongThich::toan('+', 'dispositions.', $a), function ($req = GiaTri::Thieu, $res = GiaTri::Thieu) use (&$service, $a, &$requestContext) {
            return TuongThich::goi($res, 'json', [TuongThich::goi($service, $a, [($requestContext)($req, $res)])]);
        });
    }
    TuongThich::gan($h, 'dispositions.create', function ($req_2 = GiaTri::Thieu, $res_2 = GiaTri::Thieu) use (&$service, &$requestContext) {
        $r = TuongThich::goi($service, 'create', [($requestContext)($req_2, $res_2)]);
        TuongThich::goi(TuongThich::goi($res_2, 'status', [TuongThich::lay($r, 'status')]), 'json', [TuongThich::lay($r, 'body')]);
    });
    foreach (TuongThich::lap(TuongThich::mang(['submit', 'decide', 'execute'])) as $_giaTri2) {
        $a_2 = $_giaTri2;
        TuongThich::gan($h, TuongThich::toan('+', 'dispositions.', $a_2), function ($req_3 = GiaTri::Thieu, $res_3 = GiaTri::Thieu) use (&$service, $a_2, &$requestContext) {
            $r_2 = TuongThich::goi($service, 'command', [$a_2, ($requestContext)($req_3, $res_3)]);
            TuongThich::goi(TuongThich::goi($res_3, 'status', [TuongThich::lay($r_2, 'status')]), 'json', [TuongThich::lay($r_2, 'body')]);
        });
    }
    return $h;
};
$_giaTri3 = CacMoDun::lay('modules/warehouse/controller');
$requestContext = TuongThich::lay($_giaTri3, 'requestContext');
return (object) [
    'createDispositionController' => $createDispositionController,
];
