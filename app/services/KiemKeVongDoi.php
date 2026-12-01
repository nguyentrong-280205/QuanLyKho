<?php
declare(strict_types=1);

namespace Kho;

// Chuyển từ backend/src/modules/stocktake/lifecycle.js.
$terminate = function ($c = GiaTri::Thieu, $req = GiaTri::Thieu, $row = GiaTri::Thieu, $status = GiaTri::Thieu) use (&$repo, &$now) {
    TuongThich::goi($repo, 'invalidate', [$c, TuongThich::lay($row, 'id')]);
    TuongThich::goi($repo, 'unlock', [$c, TuongThich::lay($row, 'id')]);
    TuongThich::goi($repo, 'update', [$c, 'BienBanKiemKe', (object) [
        'id' => TuongThich::lay($row, 'id'),
    ], (object) [
        'status' => $status,
        'scope_generation' => TuongThich::toan('+', TuongThich::lay($row, 'scope_generation'), 1),
        'version' => TuongThich::toan('+', TuongThich::lay($row, 'version'), 1),
    ]]);
    TuongThich::goi($repo, 'audit', [$c, TuongThich::lay($req, 'principal'), TuongThich::toan('+', 'stocktakes.', (TuongThich::dung((TuongThich::bang($status, 'HET_HAN'))) ? 'expire' : 'cancel')), 'BienBanKiemKe', TuongThich::lay($row, 'id'), $row, (object) [
        'status' => $status,
        'reason' => TuongThich::lay(TuongThich::lay($req, 'body'), 'reason'),
        'at' => ($now)(),
    ], TuongThich::lay($req, 'correlationId')]);
};
$recover = function ($c_2 = GiaTri::Thieu, $req_2 = GiaTri::Thieu, $warehouseId = GiaTri::Thieu) use (&$repo, &$terminate) {
    foreach (TuongThich::lap(TuongThich::goi($repo, 'expired', [$c_2, $warehouseId])) as $_giaTri1) {
        $row_2 = $_giaTri1;
        ($terminate)($c_2, $req_2, $row_2, 'HET_HAN');
    }
};
$active = function ($c_3 = GiaTri::Thieu, $row_3 = GiaTri::Thieu) use (&$repo, &$fail) {
    $locks = TuongThich::goi($repo, 'find', [$c_3, 'KhoaViTriKiemKe', (object) [
        'stocktake_id' => TuongThich::lay($row_3, 'id'),
    ], (object) [
        'lock' => true,
    ]]);
    $scope = TuongThich::goi($repo, 'find', [$c_3, 'PhamViKiemKe', (object) [
        'stocktake_id' => TuongThich::lay($row_3, 'id'),
    ]]);
    if (TuongThich::dung((TuongThich::dung($_giaTri2 = (TuongThich::dung($_giaTri3 = (!TuongThich::bang(TuongThich::lay($locks, 'length'), TuongThich::lay($scope, 'length')))) ? $_giaTri3 : !TuongThich::dung(TuongThich::lay($locks, 'length')))) ? $_giaTri2 : TuongThich::goi($locks, 'some', [function ($l = GiaTri::Thieu) use (&$row_3) {
        return (TuongThich::dung($_giaTri4 = (!TuongThich::bang(TuongThich::lay($l, 'scope_generation'), TuongThich::lay($row_3, 'scope_generation')))) ? $_giaTri4 : TuongThich::toan('<=', TuongThich::goi(TuongThich::toanCuc('Date'), 'parse', [TuongThich::toan('+', TuongThich::goi(TuongThich::chuyen('String', [TuongThich::lay($l, 'expires_at')]), 'replace', [' ', 'T']), 'Z')]), TuongThich::goi(TuongThich::toanCuc('Date'), 'now', [])));
    }])))) {
        ($fail)(409, 'STOCKTAKE_LEASE_INVALID', 'Phiên đã hết hạn hoặc không còn đủ khóa phạm vi.');
    }
    return $locks;
};
$generation = function ($c_4 = GiaTri::Thieu, $row_4 = GiaTri::Thieu, $value = GiaTri::Thieu) use (&$requireRow, &$fail, &$active) {
    ($requireRow)($row_4);
    if (TuongThich::dung((!TuongThich::bang(TuongThich::lay($row_4, 'scope_generation'), $value)))) {
        ($fail)(409, 'STALE_SCOPE', 'Phạm vi kiểm kê đã thay đổi.');
    }
    return ($active)($c_4, $row_4);
};
$repo = CacMoDun::lay('modules/stocktake/repository');
$_giaTri5 = CacMoDun::lay('shared/business-context');
$fail = TuongThich::lay($_giaTri5, 'fail');
$requireRow = TuongThich::lay($_giaTri5, 'requireRow');
$now = TuongThich::lay($_giaTri5, 'now');
return (object) [
    'terminate' => $terminate,
    'recover' => $recover,
    'active' => $active,
    'generation' => $generation,
];
