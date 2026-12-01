<?php
declare(strict_types=1);

namespace Kho;

// Chuyển từ backend/src/modules/customers/source-repository.js.
$materialDeliveries = function ($c = GiaTri::Thieu, $actor = GiaTri::Thieu) {
    return TuongThich::lay(TuongThich::goi($c, 'execute', ['SELECT h.* FROM DotGiaoNguyenLieu h JOIN TaiKhoan_Kho s ON s.warehouse_id=h.warehouse_id WHERE s.account_id=? ORDER BY h.id DESC', TuongThich::mang([$actor])]), 0);
};
$productRequests = function ($c_2 = GiaTri::Thieu, $actor_2 = GiaTri::Thieu) {
    return TuongThich::lay(TuongThich::goi($c_2, 'execute', ['SELECT h.* FROM PhieuNhapKhoThanhPham h JOIN TaiKhoan_Xuong s ON s.workshop_id=h.workshop_id WHERE s.account_id=? AND h.status IN (\'CHO_QC\',\'QC_HOAN_TAT\',\'DANG_NHAP\') ORDER BY h.id DESC', TuongThich::mang([$actor_2])]), 0);
};
$returnReceptions = function ($c_3 = GiaTri::Thieu, $actor_3 = GiaTri::Thieu) {
    return TuongThich::lay(TuongThich::goi($c_3, 'execute', ['SELECT h.* FROM TiepNhanTra h JOIN TaiKhoan_Kho s ON s.warehouse_id=h.warehouse_id WHERE s.account_id=? AND h.status IN (\'CHO_QC\',\'QC_HOAN_TAT\') ORDER BY h.id DESC', TuongThich::mang([$actor_3])]), 0);
};
$reworks = function ($c_4 = GiaTri::Thieu, $actor_4 = GiaTri::Thieu) {
    return TuongThich::lay(TuongThich::goi($c_4, 'execute', ['SELECT h.* FROM DotTaiXuLy h JOIN TaiKhoan_Kho s ON s.warehouse_id=h.warehouse_id WHERE s.account_id=? ORDER BY h.id DESC', TuongThich::mang([$actor_4])]), 0);
};
$counters = function ($c_5 = GiaTri::Thieu, $actor_5 = GiaTri::Thieu) {
    return TuongThich::lay(TuongThich::goi($c_5, 'execute', ['SELECT DISTINCT a.id,a.login AS username,s.warehouse_id FROM TaiKhoan a JOIN VaiTroQuyen r ON r.id=a.role_id JOIN VaiTro_Quyen v ON v.role_id=r.id JOIN Quyen q ON q.id=v.permission_id JOIN TaiKhoan_Kho s ON s.account_id=a.id JOIN TaiKhoan_Kho own ON own.warehouse_id=s.warehouse_id AND own.account_id=? WHERE a.status=\'ACTIVE\' AND r.status=\'ACTIVE\' AND q.code=\'stocktakes.count\' ORDER BY s.warehouse_id,a.id', TuongThich::mang([$actor_5])]), 0);
};
$qcLines = function ($c_6 = GiaTri::Thieu, $actor_6 = GiaTri::Thieu, $kind = GiaTri::Thieu) {
    $t = TuongThich::lay(TuongThich::lay(CacMoDun::lay('modules/qc/repository'), 'definitions'), $kind);
    $warehouse = (TuongThich::bang(TuongThich::lay($t, 'scope'), 'warehouse'));
    $scope = (TuongThich::dung($warehouse) ? 'TaiKhoan_Kho' : 'TaiKhoan_Xuong');
    $column = (TuongThich::dung($warehouse) ? 'warehouse_id' : 'workshop_id');
    return TuongThich::lay(TuongThich::goi($c_6, 'execute', [TuongThich::toan('+', TuongThich::toan('+', TuongThich::toan('+', TuongThich::toan('+', TuongThich::toan('+', TuongThich::toan('+', TuongThich::toan('+', TuongThich::toan('+', TuongThich::toan('+', TuongThich::toan('+', TuongThich::toan('+', TuongThich::toan('+', 'SELECT l.*,h.source_id FROM ', TuongThich::lay($t, 'line')), ' l JOIN '), TuongThich::lay($t, 'header')), ' h ON h.id=l.qc_id LEFT JOIN '), TuongThich::lay($t, 'source')), ' s ON s.id=h.source_id LEFT JOIN DotTaiXuLy b ON b.id=h.rework_batch_id WHERE h.status=\'DA_XAC_NHAN\' AND (EXISTS(SELECT 1 AS present FROM '), $scope), ' a WHERE a.'), $column), '=s.'), $column), ' AND a.account_id=?) OR EXISTS(SELECT 1 AS present FROM TaiKhoan_Kho a WHERE a.warehouse_id=b.warehouse_id AND a.account_id=?)) ORDER BY l.id'), TuongThich::mang([$actor_6, $actor_6])]), 0);
};
$materialIssues = function ($c_7 = GiaTri::Thieu, $actor_7 = GiaTri::Thieu) {
    return TuongThich::lay(TuongThich::goi($c_7, 'execute', ['SELECT h.* FROM PhieuXuatKhoNguyenLieu h WHERE h.status IN (\'DA_GUI\',\'DANG_CAP\') AND EXISTS(SELECT 1 FROM PhanCongCapNguyenLieu a JOIN TaiKhoan_Kho s ON s.warehouse_id=a.warehouse_id WHERE a.request_id=h.id AND s.account_id=?) ORDER BY h.id DESC', TuongThich::mang([$actor_7])]), 0);
};
$approved = function ($c_8 = GiaTri::Thieu, $kind_2 = GiaTri::Thieu, $actor_8 = GiaTri::Thieu) {
    $purchase = (TuongThich::bang($kind_2, 'purchases'));
    if (TuongThich::dung((TuongThich::dung($_giaTri1 = !TuongThich::dung($purchase)) ? (!TuongThich::bang($kind_2, 'plans')) : $_giaTri1))) {
        throw new \RuntimeException('INVALID_SOURCE_KIND');
    }
    if (TuongThich::dung($purchase)) {
        return TuongThich::lay(TuongThich::goi($c_8, 'execute', ['SELECT h.* FROM DonMuaNguyenLieu h WHERE h.status IN (\'DA_DUYET\',\'NHAN_MOT_PHAN\') AND EXISTS(SELECT 1 FROM TaiKhoan_Kho s JOIN Kho k ON k.id=s.warehouse_id JOIN TaiKhoan a ON a.id=s.account_id WHERE s.account_id=? AND a.customer_id IS NULL AND a.status=\'ACTIVE\' AND k.status=\'ACTIVE\' AND k.type IN (\'MATERIAL\',\'CONTROLLED\')) ORDER BY h.id DESC', TuongThich::mang([$actor_8])]), 0);
    }
    $plan = (TuongThich::dung($purchase) ? 'h.plan_id' : 'h.id');
    $table = (TuongThich::dung($purchase) ? 'DonMuaNguyenLieu' : 'KeHoachSanXuat');
    $states = (TuongThich::dung($purchase) ? '(\'DA_DUYET\',\'NHAN_MOT_PHAN\')' : '(\'DA_DUYET\',\'DANG_THUC_HIEN\')');
    return TuongThich::lay(TuongThich::goi($c_8, 'execute', [TuongThich::toan('+', TuongThich::toan('+', TuongThich::toan('+', TuongThich::toan('+', TuongThich::toan('+', TuongThich::toan('+', TuongThich::toan('+', TuongThich::toan('+', 'SELECT h.* FROM ', $table), ' h WHERE h.status IN '), $states), ' AND EXISTS(SELECT 1 AS present FROM ChiTietKeHoachSanXuat l WHERE l.plan_id='), $plan), ') AND NOT EXISTS(SELECT 1 AS present FROM ChiTietKeHoachSanXuat l WHERE l.plan_id='), $plan), ' AND NOT EXISTS(SELECT 1 AS present FROM TaiKhoan_Xuong s WHERE s.workshop_id=l.workshop_id AND s.account_id=?)) ORDER BY h.id DESC'), TuongThich::mang([$actor_8])]), 0);
};
$base = CacMoDun::lay('shared/business-repository');
return (object) [
    ...TuongThich::thuocTinh($base),
    'materialDeliveries' => $materialDeliveries,
    'productRequests' => $productRequests,
    'returnReceptions' => $returnReceptions,
    'reworks' => $reworks,
    'counters' => $counters,
    'qcLines' => $qcLines,
    'materialIssues' => $materialIssues,
    'approved' => $approved,
];
