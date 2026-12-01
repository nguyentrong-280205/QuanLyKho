<?php
declare(strict_types=1);

namespace Kho;

// Chuyển từ backend/src/modules/stocktake/repository.js.
$list = function ($c = GiaTri::Thieu, $principal = GiaTri::Thieu, $_giaTri1 = GiaTri::Thieu) {
    $_giaTri3 = (($_giaTri2 = $_giaTri1) === GiaTri::Thieu ? (object) [] : $_giaTri2);
    $page = (($_giaTri4 = TuongThich::lay($_giaTri3, 'page')) === GiaTri::Thieu ? 1 : $_giaTri4);
    $pageSize = (($_giaTri5 = TuongThich::lay($_giaTri3, 'pageSize')) === GiaTri::Thieu ? 20 : $_giaTri5);
    $status = TuongThich::lay($_giaTri3, 'status');
    $params = TuongThich::mang([TuongThich::lay($principal, 'accountId'), ...TuongThich::phanTu((TuongThich::dung($status) ? TuongThich::mang([$status]) : TuongThich::mang([])))]);
    $from = TuongThich::toan('+', ' FROM BienBanKiemKe h WHERE EXISTS(SELECT 1 AS present FROM TaiKhoan_Kho s WHERE s.account_id=? AND s.warehouse_id=h.warehouse_id)', (TuongThich::dung($status) ? ' AND h.status=?' : ''));
    $_giaTri6 = TuongThich::goi($c, 'execute', [TuongThich::toan('+', 'SELECT COUNT(*) AS n', $from), $params]);
    $_giaTri7 = TuongThich::lay($_giaTri6, 0);
    $count = TuongThich::lay($_giaTri7, 0);
    return (object) [
        'rows' => TuongThich::lay(TuongThich::goi($c, 'execute', [TuongThich::toan('+', TuongThich::toan('+', TuongThich::toan('+', TuongThich::toan('+', TuongThich::toan('+', TuongThich::toan('+', 'SELECT h.*', $from), ' ORDER BY h.id DESC OFFSET '), TuongThich::toan('*', TuongThich::toan('-', $page, 1), $pageSize)), ' ROWS FETCH NEXT '), TuongThich::chuyen('Number', [$pageSize])), ' ROWS ONLY'), $params]), 0),
        'total' => TuongThich::chuyen('Number', [TuongThich::lay($count, 'n')]),
    ];
};
$expired = function ($c_2 = GiaTri::Thieu, $warehouseId = GiaTri::Thieu) {
    return TuongThich::lay(TuongThich::goi($c_2, 'execute', ['SELECT h.* FROM BienBanKiemKe h WITH (UPDLOCK,HOLDLOCK,ROWLOCK) WHERE h.warehouse_id=? AND h.status IN (\'DANG_DEM\',\'CHO_XAC_NHAN\',\'DA_XAC_NHAN\') AND EXISTS(SELECT 1 AS present FROM KhoaViTriKiemKe l WHERE l.stocktake_id=h.id AND l.expires_at<=SYSUTCDATETIME()) ORDER BY h.id', TuongThich::mang([$warehouseId])]), 0);
};
$invalidate = function ($c_3 = GiaTri::Thieu, $id = GiaTri::Thieu) {
    TuongThich::goi($c_3, 'execute', ['UPDATE DeNghiDieuChinhTon SET status=\'VO_HIEU\',version=version+1 WHERE stocktake_id=? AND status=\'CHO_DUYET\'', TuongThich::mang([$id])]);
    TuongThich::goi($c_3, 'execute', ['UPDATE ChiTietKiemKe SET status=\'VO_HIEU\',version=version+1 WHERE stocktake_id=? AND status IN (\'CHO_XAC_MINH\',\'DA_XAC_MINH\',\'CHO_DUYET\')', TuongThich::mang([$id])]);
};
$unlock = function ($c_4 = GiaTri::Thieu, $id_2 = GiaTri::Thieu) {
    TuongThich::goi($c_4, 'execute', ['DELETE FROM KhoaViTriKiemKe WHERE stocktake_id=?', TuongThich::mang([$id_2])]);
};
$balances = function ($c_5 = GiaTri::Thieu, $warehouseId_2 = GiaTri::Thieu, $locationIds = GiaTri::Thieu) {
    if (TuongThich::dung(!TuongThich::dung(TuongThich::lay($locationIds, 'length')))) {
        return TuongThich::mang([]);
    }
    return TuongThich::lay(TuongThich::goi($c_5, 'execute', [TuongThich::toan('+', TuongThich::toan('+', 'SELECT t.* FROM TonKho t WITH (UPDLOCK,HOLDLOCK,ROWLOCK) JOIN ViTriLuuKho v ON v.id=t.location_id WHERE v.warehouse_id=? AND v.id IN (', TuongThich::goi(TuongThich::goi($locationIds, 'map', [function () {
        return '?';
    }]), 'join', [','])), ') ORDER BY v.id,t.id'), TuongThich::mang([$warehouseId_2, ...TuongThich::phanTu($locationIds)])]), 0);
};
$countScope = function ($c_6 = GiaTri::Thieu, $stocktakeId = GiaTri::Thieu, $actorId = GiaTri::Thieu) {
    return TuongThich::lay(TuongThich::lay(TuongThich::goi($c_6, 'execute', ['SELECT TOP (1) t.id FROM ThanhVienKiemKe t JOIN TaiKhoan a ON a.id=t.account_id JOIN VaiTroQuyen r ON r.id=a.role_id JOIN VaiTro_Quyen g ON g.role_id=r.id JOIN Quyen p ON p.id=g.permission_id JOIN TaiKhoan_Kho s ON s.account_id=a.id JOIN BienBanKiemKe k ON k.id=t.stocktake_id AND k.warehouse_id=s.warehouse_id WHERE t.stocktake_id=? AND t.account_id=? AND a.status=\'ACTIVE\' AND r.status=\'ACTIVE\' AND p.code=\'stocktakes.count\'', TuongThich::mang([$stocktakeId, $actorId])]), 0), 0);
};
$base = CacMoDun::lay('shared/business-repository');
return (object) [
    ...TuongThich::thuocTinh($base),
    'list' => $list,
    'expired' => $expired,
    'invalidate' => $invalidate,
    'unlock' => $unlock,
    'balances' => $balances,
    'countScope' => $countScope,
];
