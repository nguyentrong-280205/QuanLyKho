<?php
declare(strict_types=1);

namespace Kho;

// Chuyển từ backend/src/modules/inventory/controller.js.
$createInventoryController = function ($service = GiaTri::Thieu) use (&$requestContext) {
    $h = (object) [];
    foreach (TuongThich::lap(TuongThich::mang(['material', 'sale'])) as $_giaTri1) {
        $kind = $_giaTri1;
        TuongThich::gan($h, TuongThich::toan('+', TuongThich::toan('+', 'issues.', $kind), 'Suggestions'), function ($req = GiaTri::Thieu, $res = GiaTri::Thieu) use (&$service, $kind, &$requestContext) {
            return TuongThich::goi($res, 'json', [TuongThich::goi($service, TuongThich::toan('+', $kind, 'Suggestions'), [($requestContext)($req, $res)])]);
        });
    }
    foreach (TuongThich::lap(TuongThich::mang(['receipts', 'issues'])) as $_giaTri2) {
        $family = $_giaTri2;
        foreach (TuongThich::lap(TuongThich::mang(['list', 'read'])) as $_giaTri3) {
            $action = $_giaTri3;
            TuongThich::gan($h, TuongThich::toan('+', TuongThich::toan('+', $family, '.'), $action), function ($req_2 = GiaTri::Thieu, $res_2 = GiaTri::Thieu) use (&$service, $action, $family, &$requestContext) {
                return TuongThich::goi($res_2, 'json', [TuongThich::goi($service, $action, [$family, ($requestContext)($req_2, $res_2)])]);
            });
        }
        foreach (TuongThich::lap(TuongThich::mang(['allocate', 'updateAllocation'])) as $_giaTri4) {
            $action_2 = $_giaTri4;
            TuongThich::gan($h, TuongThich::toan('+', TuongThich::toan('+', $family, '.'), $action_2), function ($req_3 = GiaTri::Thieu, $res_3 = GiaTri::Thieu) use (&$service, $family, &$requestContext, $action_2) {
                $r = TuongThich::goi($service, 'allocate', [$family, ($requestContext)($req_3, $res_3), (TuongThich::bang($action_2, 'updateAllocation'))]);
                TuongThich::goi(TuongThich::goi($res_3, 'status', [TuongThich::lay($r, 'status')]), 'json', [TuongThich::lay($r, 'body')]);
            });
        }
        foreach (TuongThich::lap(TuongThich::mang(['confirmAllocation', 'reopen', 'cancel', ...TuongThich::phanTu((TuongThich::dung((TuongThich::bang($family, 'issues'))) ? TuongThich::mang(['renewReservation']) : TuongThich::mang([])))])) as $_giaTri5) {
            $action_3 = $_giaTri5;
            TuongThich::gan($h, TuongThich::toan('+', TuongThich::toan('+', $family, '.'), $action_3), function ($req_4 = GiaTri::Thieu, $res_4 = GiaTri::Thieu) use (&$service, $family, $action_3, &$requestContext) {
                $r_2 = TuongThich::goi($service, 'command', [$family, $action_3, ($requestContext)($req_4, $res_4)]);
                TuongThich::goi(TuongThich::goi($res_4, 'status', [TuongThich::lay($r_2, 'status')]), 'json', [TuongThich::lay($r_2, 'body')]);
            });
        }
        foreach (TuongThich::lap((TuongThich::dung((TuongThich::bang($family, 'issues'))) ? TuongThich::mang(['postMaterial', 'postSale']) : TuongThich::mang(['postMaterial', 'postProduct', 'postReturn', 'postRejected']))) as $_giaTri6) {
            $action_4 = $_giaTri6;
            TuongThich::gan($h, TuongThich::toan('+', TuongThich::toan('+', $family, '.'), $action_4), function ($req_5 = GiaTri::Thieu, $res_5 = GiaTri::Thieu) use (&$service, $family, $action_4, &$requestContext) {
                $r_3 = TuongThich::goi($service, 'post', [$family, $action_4, ($requestContext)($req_5, $res_5)]);
                TuongThich::goi(TuongThich::goi($res_5, 'status', [TuongThich::lay($r_3, 'status')]), 'json', [TuongThich::lay($r_3, 'body')]);
            });
        }
    }
    TuongThich::gan($h, 'reservations.read', function ($req_6 = GiaTri::Thieu, $res_6 = GiaTri::Thieu) use (&$service, &$requestContext) {
        return TuongThich::goi($res_6, 'json', [TuongThich::goi($service, 'reservations', [($requestContext)($req_6, $res_6)])]);
    });
    TuongThich::gan($h, 'reservations.release', function ($req_7 = GiaTri::Thieu, $res_7 = GiaTri::Thieu) use (&$service, &$requestContext) {
        $r_4 = TuongThich::goi($service, 'command', ['issues', 'reopen', ($requestContext)($req_7, $res_7)]);
        TuongThich::goi(TuongThich::goi($res_7, 'status', [TuongThich::lay($r_4, 'status')]), 'json', [TuongThich::lay($r_4, 'body')]);
    });
    TuongThich::gan($h, 'reservations.renew', function ($req_8 = GiaTri::Thieu, $res_8 = GiaTri::Thieu) use (&$service, &$requestContext) {
        $r_5 = TuongThich::goi($service, 'command', ['issues', 'renewReservation', ($requestContext)($req_8, $res_8)]);
        TuongThich::goi(TuongThich::goi($res_8, 'status', [TuongThich::lay($r_5, 'status')]), 'json', [TuongThich::lay($r_5, 'body')]);
    });
    TuongThich::gan($h, 'issueAssignments.options', function ($req_i = GiaTri::Thieu, $res_i = GiaTri::Thieu) use (&$service, &$requestContext) {
        return TuongThich::goi($res_i, 'json', [TuongThich::goi($service, 'issueStaffOptions', [($requestContext)($req_i, $res_i)])]);
    });
    TuongThich::gan($h, 'receiptAssignments.options', function ($req_r = GiaTri::Thieu, $res_r = GiaTri::Thieu) use (&$service, &$requestContext) {
        return TuongThich::goi($res_r, 'json', [TuongThich::goi($service, 'receiptStaffOptions', [($requestContext)($req_r, $res_r)])]);
    });
    TuongThich::gan($h, 'inventory.search', function ($req_9 = GiaTri::Thieu, $res_9 = GiaTri::Thieu) use (&$service, &$requestContext) {
        return TuongThich::goi($res_9, 'json', [TuongThich::goi($service, 'search', [($requestContext)($req_9, $res_9)])]);
    });
    return $h;
};
$_giaTri7 = CacMoDun::lay('modules/warehouse/controller');
$requestContext = TuongThich::lay($_giaTri7, 'requestContext');
return (object) [
    'createInventoryController' => $createInventoryController,
];
