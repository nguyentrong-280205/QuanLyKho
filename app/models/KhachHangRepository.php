<?php
declare(strict_types=1);

namespace Kho;

// Chuyển từ backend/src/modules/customers/repository.js.
$units = function ($c = GiaTri::Thieu) {
    return TuongThich::lay(TuongThich::goi($c, 'execute', ['SELECT id,code,name,dimension,discrete,scale FROM DonViTinh ORDER BY id']), 0);
};
$catalog = function ($c_2 = GiaTri::Thieu, $kind = GiaTri::Thieu) {
    $sql = TuongThich::lay((object) [
        'products' => 'SELECT id,code,name,base_unit_id,container_type,volume_ml,shelf_life_days,description FROM ThanhPham WHERE status=? ORDER BY code',
        'materials' => 'SELECT id,code,name,base_unit_id FROM NguyenLieu WHERE status=? ORDER BY code',
        'suppliers' => 'SELECT id,code,name FROM NhaCungCap WHERE status=? ORDER BY code',
    ], $kind);
    if (TuongThich::dung(!TuongThich::dung($sql))) {
        throw new \RuntimeException('INVALID_LOOKUP');
    }
    return TuongThich::lay(TuongThich::goi($c_2, 'execute', [$sql, TuongThich::mang(['ACTIVE'])]), 0);
};
$workshops = function ($c_3 = GiaTri::Thieu, $actor = GiaTri::Thieu) {
    return TuongThich::lay(TuongThich::goi($c_3, 'execute', ['SELECT x.id,x.code,x.name FROM XuongSanXuat x JOIN TaiKhoan_Xuong s ON s.workshop_id=x.id WHERE s.account_id=? AND x.status=\'ACTIVE\' ORDER BY x.id', TuongThich::mang([$actor])]), 0);
};
$orders = function ($c_4 = GiaTri::Thieu) {
    $_giaTri1 = TuongThich::goi($c_4, 'execute', ['SELECT id,code,due_date FROM DonHang WHERE status IN (\'XAC_NHAN\',\'DANG_GIAO\') ORDER BY id DESC']);
    $rows = TuongThich::lay($_giaTri1, 0);
    foreach (TuongThich::lap($rows) as $_giaTri2) {
        $r = $_giaTri2;
        TuongThich::gan($r, 'lines', TuongThich::lay(TuongThich::goi($c_4, 'execute', ['SELECT id,product_id,qty_base FROM ChiTietDonHang WHERE order_id=?', TuongThich::mang([TuongThich::lay($r, 'id')])]), 0));
    }
    return $rows;
};
$planLines = function ($c_5 = GiaTri::Thieu, $actor_2 = GiaTri::Thieu) {
    return TuongThich::lay(TuongThich::goi($c_5, 'execute', ['SELECT l.id,l.plan_id,l.product_id,l.workshop_id,l.qty_base,l.start_date,l.end_date,p.code AS plan_code,t.code AS product_code,t.name AS product_name,x.name AS workshop_name,u.name AS unit_name FROM ChiTietKeHoachSanXuat l JOIN KeHoachSanXuat p ON p.id=l.plan_id JOIN ThanhPham t ON t.id=l.product_id JOIN XuongSanXuat x ON x.id=l.workshop_id JOIN DonViTinh u ON u.id=t.base_unit_id JOIN TaiKhoan_Xuong s ON s.workshop_id=l.workshop_id AND s.account_id=? WHERE p.status IN (\'DA_DUYET\',\'DANG_THUC_HIEN\') ORDER BY l.id DESC', TuongThich::mang([$actor_2])]), 0);
};
return (object) [
    'units' => $units,
    'catalog' => $catalog,
    'workshops' => $workshops,
    'orders' => $orders,
    'planLines' => $planLines,
];
