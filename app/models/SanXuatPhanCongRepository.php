<?php
declare(strict_types=1);

namespace Kho;

// Chuyển từ backend/src/modules/production/assignment-repository.js.
$requests = function ($c = GiaTri::Thieu, $p_2 = GiaTri::Thieu, $_giaTri1 = GiaTri::Thieu) use (&$manager) {
    $_giaTri3 = (($_giaTri2 = $_giaTri1) === GiaTri::Thieu ? (object) [] : $_giaTri2);
    $page = (($_giaTri4 = TuongThich::lay($_giaTri3, 'page')) === GiaTri::Thieu ? 1 : $_giaTri4);
    $pageSize = (($_giaTri5 = TuongThich::lay($_giaTri3, 'pageSize')) === GiaTri::Thieu ? 20 : $_giaTri5);
    $pending = TuongThich::lay($_giaTri3, 'pending');
    $filter = (TuongThich::dung(($manager)($p_2)) ? 'EXISTS(SELECT 1 FROM TaiKhoan_Kho s JOIN Kho k ON k.id=s.warehouse_id WHERE s.account_id=? AND k.status=\'ACTIVE\' AND k.type IN (\'MATERIAL\',\'CONTROLLED\') AND (NOT EXISTS(SELECT 1 FROM PhanCongCapNguyenLieu a WHERE a.request_id=h.id) OR EXISTS(SELECT 1 FROM PhanCongCapNguyenLieu a WHERE a.request_id=h.id AND a.warehouse_id=s.warehouse_id)))' : 'EXISTS(SELECT 1 FROM PhanCongCapNguyenLieu a JOIN TaiKhoan_Kho s ON s.warehouse_id=a.warehouse_id AND s.account_id=a.staff_id WHERE a.request_id=h.id AND a.staff_id=?)');
    $pendingFilter = (TuongThich::dung((TuongThich::bang($pending, 'true'))) ? (TuongThich::dung(($manager)($p_2)) ? ' AND h.status=\'DA_GUI\' AND NOT EXISTS(SELECT 1 FROM PhieuXuatKho x WHERE x.material_request_id=h.id AND x.status NOT IN (\'HUY\',\'HET_HAN\'))' : ' AND h.status IN (\'DA_GUI\',\'DANG_CAP\')') : '');
    $from = TuongThich::toan('+', TuongThich::toan('+', ' FROM PhieuXuatKhoNguyenLieu h WHERE h.status IN (\'DA_GUI\',\'DANG_CAP\',\'HOAN_THANH\') AND ', $filter), $pendingFilter);
    $_giaTri6 = TuongThich::goi($c, 'execute', [TuongThich::toan('+', 'SELECT COUNT(*) AS n', $from), TuongThich::mang([TuongThich::lay($p_2, 'accountId')])]);
    $_giaTri7 = TuongThich::lay($_giaTri6, 0);
    $count = TuongThich::lay($_giaTri7, 0);
    return (object) [
        'rows' => TuongThich::lay(TuongThich::goi($c, 'execute', [TuongThich::toan('+', TuongThich::toan('+', TuongThich::toan('+', TuongThich::toan('+', TuongThich::toan('+', TuongThich::toan('+', 'SELECT h.*', $from), ' ORDER BY h.id DESC OFFSET '), TuongThich::toan('*', TuongThich::toan('-', $page, 1), $pageSize)), ' ROWS FETCH NEXT '), $pageSize), ' ROWS ONLY'), TuongThich::mang([TuongThich::lay($p_2, 'accountId')])]), 0),
        'total' => TuongThich::chuyen('Number', [TuongThich::lay($count, 'n')]),
    ];
};
$assignments = function ($c_2 = GiaTri::Thieu, $id = GiaTri::Thieu) {
    return TuongThich::lay(TuongThich::goi($c_2, 'execute', ['SELECT p.*,a.display_name AS staff_name FROM PhanCongCapNguyenLieu p JOIN TaiKhoan a ON a.id=p.staff_id WHERE p.request_id=? ORDER BY p.staff_id', TuongThich::mang([$id])]), 0);
};
$employees = function ($c_3 = GiaTri::Thieu, $actor = GiaTri::Thieu) {
    return TuongThich::lay(TuongThich::goi($c_3, 'execute', ['SELECT a.id,a.display_name,s.warehouse_id FROM TaiKhoan a JOIN VaiTroQuyen r ON r.id=a.role_id JOIN TaiKhoan_Kho s ON s.account_id=a.id JOIN TaiKhoan_Kho own ON own.warehouse_id=s.warehouse_id AND own.account_id=? WHERE a.status=\'ACTIVE\' AND r.status=\'ACTIVE\' AND a.customer_id IS NULL AND EXISTS(SELECT 1 FROM VaiTro_Quyen v JOIN Quyen q ON q.id=v.permission_id WHERE v.role_id=a.role_id AND q.code=\'issues.postMaterial\') ORDER BY a.id,s.warehouse_id', TuongThich::mang([$actor])]), 0);
};
$assertAssignment = function ($c_4 = GiaTri::Thieu, $requestId = GiaTri::Thieu, $warehouseId = GiaTri::Thieu, $staffId = GiaTri::Thieu) {
    $params = TuongThich::mang([$requestId, $warehouseId, ...TuongThich::phanTu((TuongThich::dung($staffId) ? TuongThich::mang([$staffId]) : TuongThich::mang([])))]);
    $_giaTri8 = TuongThich::goi($c_4, 'execute', [TuongThich::toan('+', TuongThich::toan('+', 'SELECT p.staff_id FROM PhanCongCapNguyenLieu p WITH(HOLDLOCK) JOIN TaiKhoan a ON a.id=p.staff_id JOIN VaiTroQuyen r ON r.id=a.role_id JOIN TaiKhoan_Kho s ON s.account_id=a.id AND s.warehouse_id=p.warehouse_id WHERE p.request_id=? AND p.warehouse_id=?', (TuongThich::dung($staffId) ? ' AND p.staff_id=?' : '')), ' AND a.status=\'ACTIVE\' AND r.status=\'ACTIVE\' AND a.customer_id IS NULL AND EXISTS(SELECT 1 FROM VaiTro_Quyen v JOIN Quyen q ON q.id=v.permission_id WHERE v.role_id=a.role_id AND q.code=\'issues.postMaterial\')'), $params]);
    $rows = TuongThich::lay($_giaTri8, 0);
    if (TuongThich::dung(!TuongThich::dung(TuongThich::lay($rows, 'length')))) {
        TuongThich::goi(CacMoDun::lay('shared/business-context'), 'fail', [403, 'MATERIAL_STAFF_ASSIGNMENT_REQUIRED', 'Phiếu chưa được phân công cho nhân viên đang hoạt động tại kho này, hoặc bạn không phải nhân viên được giao.']);
    }
};
$base = CacMoDun::lay('shared/business-repository');
$manager = function ($p = GiaTri::Thieu) {
    return TuongThich::goi(TuongThich::lay($p, 'permissions'), 'includes', ['issues.allocate']);
};
return (object) [
    ...TuongThich::thuocTinh($base),
    'manager' => $manager,
    'requests' => $requests,
    'assignments' => $assignments,
    'employees' => $employees,
    'assertAssignment' => $assertAssignment,
];
