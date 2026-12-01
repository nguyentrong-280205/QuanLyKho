<?php
declare(strict_types=1);

namespace Kho;

// Chuyển từ backend/src/modules/returns/unknown-repository.js.
$list = function ($c = GiaTri::Thieu, $actor = GiaTri::Thieu, $_giaTri1 = GiaTri::Thieu) {
    $_giaTri3 = (($_giaTri2 = $_giaTri1) === GiaTri::Thieu ? (object) [] : $_giaTri2);
    $page = (($_giaTri4 = TuongThich::lay($_giaTri3, 'page')) === GiaTri::Thieu ? 1 : $_giaTri4);
    $pageSize = (($_giaTri5 = TuongThich::lay($_giaTri3, 'pageSize')) === GiaTri::Thieu ? 20 : $_giaTri5);
    $status = TuongThich::lay($_giaTri3, 'status');
    $params = TuongThich::mang([$actor, ...TuongThich::phanTu((TuongThich::dung($status) ? TuongThich::mang([$status]) : TuongThich::mang([])))]);
    $from = TuongThich::toan('+', ' FROM TiepNhanChuaDinhDanh u WHERE EXISTS(SELECT 1 AS present FROM TaiKhoan_Kho s WHERE s.warehouse_id=u.warehouse_id AND s.account_id=?)', (TuongThich::dung($status) ? ' AND u.status=?' : ''));
    $_giaTri6 = TuongThich::goi($c, 'execute', [TuongThich::toan('+', 'SELECT COUNT(*) AS n', $from), $params]);
    $_giaTri7 = TuongThich::lay($_giaTri6, 0);
    $count = TuongThich::lay($_giaTri7, 0);
    return (object) [
        'rows' => TuongThich::lay(TuongThich::goi($c, 'execute', [TuongThich::toan('+', TuongThich::toan('+', TuongThich::toan('+', TuongThich::toan('+', TuongThich::toan('+', TuongThich::toan('+', 'SELECT u.*', $from), ' ORDER BY u.id DESC OFFSET '), TuongThich::toan('*', TuongThich::toan('-', $page, 1), $pageSize)), ' ROWS FETCH NEXT '), TuongThich::chuyen('Number', [$pageSize])), ' ROWS ONLY'), $params]), 0),
        'total' => TuongThich::chuyen('Number', [TuongThich::lay($count, 'n')]),
    ];
};
$base = CacMoDun::lay('shared/business-repository');
return (object) [
    ...TuongThich::thuocTinh($base),
    'list' => $list,
];
