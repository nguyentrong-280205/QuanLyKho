<?php
declare(strict_types=1);

namespace Kho;

// Chuyển từ backend/src/modules/production/handoff.js.
$recipients = function ($c = GiaTri::Thieu, $planId = GiaTri::Thieu, $permission = GiaTri::Thieu) {
    $scope = (TuongThich::dung((TuongThich::bang($permission, 'purchases.create'))) ? '1=1' : (TuongThich::dung((TuongThich::bang($permission, 'materialRequests.create'))) ? 'EXISTS(SELECT 1 FROM ChiTietKeHoachSanXuat l JOIN TaiKhoan_Xuong s ON s.workshop_id=l.workshop_id AND s.account_id=a.id WHERE l.plan_id=?)' : 'NOT EXISTS(SELECT 1 FROM ChiTietKeHoachSanXuat l WHERE l.plan_id=? AND NOT EXISTS(SELECT 1 FROM TaiKhoan_Xuong s WHERE s.account_id=a.id AND s.workshop_id=l.workshop_id))'));
    $_giaTri1 = TuongThich::goi($c, 'execute', [TuongThich::toan('+', 'SELECT COUNT(*) AS n FROM TaiKhoan a JOIN VaiTroQuyen r ON r.id=a.role_id WHERE a.status=\'ACTIVE\' AND r.status=\'ACTIVE\' AND a.customer_id IS NULL AND EXISTS(SELECT 1 FROM VaiTro_Quyen v JOIN Quyen q ON q.id=v.permission_id WHERE v.role_id=a.role_id AND q.code=?) AND ', $scope), TuongThich::mang([$permission, ...TuongThich::phanTu((TuongThich::dung((TuongThich::bang($permission, 'purchases.create'))) ? TuongThich::mang([]) : TuongThich::mang([$planId])))])]);
    $_giaTri2 = TuongThich::lay($_giaTri1, 0);
    $row = TuongThich::lay($_giaTri2, 0);
    return TuongThich::chuyen('Number', [TuongThich::lay($row, 'n')]);
};
$handoff = function ($c_2 = GiaTri::Thieu, $row_2 = GiaTri::Thieu, $supply = GiaTri::Thieu, $principal = GiaTri::Thieu) use (&$recipients) {
    $target = (TuongThich::dung((TuongThich::bang(TuongThich::lay($row_2, 'status'), 'TU_CHOI'))) ? 'PLANNING' : (TuongThich::dung(TuongThich::goi(TuongThich::mang(['DA_DUYET', 'DANG_THUC_HIEN']), 'includes', [TuongThich::lay($row_2, 'status')])) ? (TuongThich::dung(TuongThich::goi(CacMoDun::lay('modules/production/material-release-gate'), 'canRequestMaterials', [$c_2, $row_2, $principal])) ? 'WORKSHOP' : 'PURCHASING') : null));
    $count = (TuongThich::dung($target) ? ($recipients)($c_2, TuongThich::lay($row_2, 'id'), TuongThich::lay((object) [
        'PLANNING' => 'plans.create',
        'PURCHASING' => 'purchases.create',
        'WORKSHOP' => 'materialRequests.create',
    ], $target)) : 0);
    return (object) [
        'handoffTarget' => $target,
        'handoffRecipientCount' => $count,
        'handoffBlocked' => (TuongThich::dung($_giaTri3 = !TuongThich::dung(!TuongThich::dung($target))) ? !TuongThich::dung($count) : $_giaTri3),
        'rejectionReason' => (TuongThich::dung($_giaTri4 = TuongThich::lay($row_2, 'rejection_reason')) ? $_giaTri4 : null),
    ];
};
return (object) [
    'handoff' => $handoff,
];
