<?php
declare(strict_types=1);

namespace Kho;

// Chuyển từ backend/src/modules/production/material-release-gate.js.
$canRequestMaterials = function ($c = GiaTri::Thieu, $plan = GiaTri::Thieu, $principal = GiaTri::Thieu, $_giaTri1 = GiaTri::Thieu) use (&$d, &$repo) {
    $_giaTri3 = (($_giaTri2 = $_giaTri1) === GiaTri::Thieu ? (object) [] : $_giaTri2);
    $lock = (($_giaTri4 = TuongThich::lay($_giaTri3, 'lock')) === GiaTri::Thieu ? false : $_giaTri4);
    if (TuongThich::dung(!TuongThich::dung(TuongThich::goi(TuongThich::mang(['DA_DUYET', 'DANG_THUC_HIEN']), 'includes', [TuongThich::lay($plan, 'status')])))) {
        return false;
    }
    $source = TuongThich::goi(CacMoDun::lay('modules/purchasing/request-source'), 'requestSource', [$c, $plan, $principal]);
    $missing = new BangGiaTri(TuongThich::goi(TuongThich::lay(TuongThich::lay(TuongThich::lay($source, 'lines'), 0), 'materialDemands'), 'map', [function ($n = GiaTri::Thieu) use (&$d) {
        return TuongThich::mang([TuongThich::chuyen('String', [TuongThich::lay($n, 'id')]), TuongThich::goi($d, 'parse', [TuongThich::lay($n, 'shortageBase')])]);
    }]));
    foreach (TuongThich::lap(TuongThich::goi($repo, 'find', [$c, 'ChiTietKeHoachSanXuat', (object) [
        'plan_id' => TuongThich::lay($plan, 'id'),
    ]])) as $_giaTri5) {
        $line = $_giaTri5;
        foreach (TuongThich::lap(TuongThich::goi($repo, 'find', [$c, 'NhuCauNguyenLieuKHSX', (object) [
            'plan_line_id' => TuongThich::lay($line, 'id'),
        ]])) as $_giaTri6) {
            $n_2 = $_giaTri6;
            $snapshot = TuongThich::goi($d, 'parse', [TuongThich::lay($n_2, 'shortage')]);
            $current = (TuongThich::dung($_giaTri7 = TuongThich::goi($missing, 'get', [TuongThich::chuyen('String', [TuongThich::lay($n_2, 'id')])])) ? $_giaTri7 : SoNguyenLon::tao('0'));
            if (TuongThich::dung((TuongThich::dung($_giaTri8 = (TuongThich::bang($snapshot, SoNguyenLon::tao('0')))) ? (TuongThich::bang($current, SoNguyenLon::tao('0'))) : $_giaTri8))) {
                continue;
            }
            $_giaTri9 = TuongThich::goi($c, 'execute', [TuongThich::toan('+', TuongThich::toan('+', TuongThich::toan('+', TuongThich::toan('+', TuongThich::toan('+', TuongThich::toan('+', 'SELECT a.qty_base,p.status FROM PhanBoMuaChoNhuCau a', (TuongThich::dung($lock) ? ' WITH(HOLDLOCK)' : '')), ' JOIN ChiTietDonMuaNguyenLieu l'), (TuongThich::dung($lock) ? ' WITH(HOLDLOCK)' : '')), ' ON l.id=a.purchase_line_id JOIN DonMuaNguyenLieu p'), (TuongThich::dung($lock) ? ' WITH(HOLDLOCK)' : '')), ' ON p.id=l.purchase_id WHERE a.demand_id=? AND p.plan_id=? AND l.material_id=? AND l.unit_id=? AND p.approver_id IS NOT NULL AND p.status IN (\'DA_DUYET\',\'NHAN_MOT_PHAN\',\'HOAN_THANH\')'), TuongThich::mang([TuongThich::lay($n_2, 'id'), TuongThich::lay($plan, 'id'), TuongThich::lay($n_2, 'material_id'), TuongThich::lay($n_2, 'unit_id')])]);
            $allocations = TuongThich::lay($_giaTri9, 0);
            $approved = TuongThich::goi($allocations, 'reduce', [function ($sum = GiaTri::Thieu, $a = GiaTri::Thieu) use (&$d) {
                return TuongThich::toan('+', $sum, TuongThich::goi($d, 'parse', [TuongThich::lay($a, 'qty_base')]));
            }, SoNguyenLon::tao('0')]);
            if (TuongThich::dung(TuongThich::toan('<', $approved, $snapshot))) {
                return false;
            }
            if (TuongThich::dung((TuongThich::dung($_giaTri10 = TuongThich::toan('>', $current, SoNguyenLon::tao('0'))) ? TuongThich::toan('<', TuongThich::goi($d, 'parse', [TuongThich::goi(CacMoDun::lay('modules/purchasing/repository'), 'openApproved', [$c, TuongThich::lay($n_2, 'id')])]), $current) : $_giaTri10))) {
                return false;
            }
        }
    }
    return true;
};
$assertCanRequestMaterials = function ($c_2 = GiaTri::Thieu, $plan_2 = GiaTri::Thieu, $principal_2 = GiaTri::Thieu) use (&$canRequestMaterials) {
    if (TuongThich::dung(!TuongThich::dung(($canRequestMaterials)($c_2, $plan_2, $principal_2, (object) [
        'lock' => true,
    ])))) {
        TuongThich::goi(CacMoDun::lay('shared/business-context'), 'fail', [409, 'MATERIAL_PURCHASE_APPROVAL_REQUIRED', 'Chưa được lập hoặc gửi phiếu cấp nguyên liệu: kế hoạch phải được duyệt và phần nguyên liệu thiếu phải có đơn mua tương ứng đã duyệt đủ số lượng.']);
    }
};
$repo = CacMoDun::lay('modules/production/repository');
$d = CacMoDun::lay('shared/decimal');
return (object) [
    'canRequestMaterials' => $canRequestMaterials,
    'assertCanRequestMaterials' => $assertCanRequestMaterials,
];
