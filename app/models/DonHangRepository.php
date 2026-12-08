<?php
declare(strict_types=1);

namespace Kho;

// Chuyển từ backend/src/modules/orders/repository.js.
$customerOrders = function ($c = GiaTri::Thieu, $customerId = GiaTri::Thieu, $_giaTri1 = GiaTri::Thieu) {
    $_giaTri3 = (($_giaTri2 = $_giaTri1) === GiaTri::Thieu ? (object) [] : $_giaTri2);
    $page = (($_giaTri4 = TuongThich::lay($_giaTri3, 'page')) === GiaTri::Thieu ? 1 : $_giaTri4);
    $pageSize = (($_giaTri5 = TuongThich::lay($_giaTri3, 'pageSize')) === GiaTri::Thieu ? 20 : $_giaTri5);
    $q = (($_giaTri6 = TuongThich::lay($_giaTri3, 'q')) === GiaTri::Thieu ? '' : $_giaTri6);
    $status = TuongThich::lay($_giaTri3, 'status');
    // customerId rỗng = giám đốc xem toàn bộ đơn để xác nhận.
    $params = TuongThich::mang([]);
    $clauses = TuongThich::mang(['1=1']);
    if (TuongThich::dung($customerId)) {
        TuongThich::goi($clauses, 'push', ['customer_id=?']);
        TuongThich::goi($params, 'push', [$customerId]);
    } else {
        // Giám đốc không xem bản nháp khách chưa đặt.
        TuongThich::goi($clauses, 'push', ["status<>'NHAP'"]);
    }
    if (TuongThich::dung($q)) {
        TuongThich::goi($clauses, 'push', ['UPPER(code) LIKE ? ESCAPE N\'~\'']);
        TuongThich::goi($params, 'push', [TuongThich::goi(CacMoDun::lay('shared/sql-pattern'), 'contains', [TuongThich::goi($q, 'toUpperCase', [])])]);
    }
    if (TuongThich::dung($status)) {
        TuongThich::goi($clauses, 'push', ['status=?']);
        TuongThich::goi($params, 'push', [$status]);
    }
    $sql = TuongThich::goi($clauses, 'join', [' AND ']);
    $_giaTri7 = TuongThich::goi($c, 'execute', [TuongThich::toan('+', 'SELECT COUNT(*) AS n FROM DonHang WHERE ', $sql), $params]);
    $_giaTri8 = TuongThich::lay($_giaTri7, 0);
    $count = TuongThich::lay($_giaTri8, 0);
    $_giaTri9 = TuongThich::goi($c, 'execute', [TuongThich::toan('+', TuongThich::toan('+', TuongThich::toan('+', TuongThich::toan('+', TuongThich::toan('+', TuongThich::toan('+', 'SELECT * FROM DonHang WHERE ', $sql), ' ORDER BY id DESC OFFSET '), TuongThich::toan('*', TuongThich::toan('-', $page, 1), $pageSize)), ' ROWS FETCH NEXT '), TuongThich::chuyen('Number', [$pageSize])), ' ROWS ONLY'), $params]);
    $rows = TuongThich::lay($_giaTri9, 0);
    return (object) [
        'rows' => $rows,
        'total' => TuongThich::chuyen('Number', [TuongThich::lay($count, 'n')]),
    ];
};
$currentPrice = function ($c_2 = GiaTri::Thieu, $productId = GiaTri::Thieu, $unitId = GiaTri::Thieu) {
    return TuongThich::lay(TuongThich::lay(TuongThich::goi($c_2, 'execute', ['SELECT * FROM GiaBanThanhPham WITH (HOLDLOCK,ROWLOCK) WHERE product_id=? AND unit_id=? AND effective_at<=SYSUTCDATETIME() ORDER BY revision DESC OFFSET 0 ROWS FETCH NEXT 1 ROWS ONLY', TuongThich::mang([$productId, $unitId])]), 0), 0);
};
$displayLines = function ($c_3 = GiaTri::Thieu, $orderId = GiaTri::Thieu, $estimate = GiaTri::Thieu) {
    $_giaTri10 = TuongThich::goi($c_3, 'execute', [TuongThich::toan('+', TuongThich::toan('+', TuongThich::toan('+', 'SELECT l.*,p.code AS product_code,p.name AS product_name,u.name AS unit_name,bu.name AS base_unit_name', (TuongThich::dung($estimate) ? ',(SELECT g.unit_price FROM GiaBanThanhPham g WHERE g.product_id=l.product_id AND g.unit_id=l.unit_id AND g.effective_at<=SYSUTCDATETIME() ORDER BY g.revision DESC OFFSET 0 ROWS FETCH NEXT 1 ROWS ONLY) AS estimated_unit_price' : '')), ' FROM ChiTietDonHang l JOIN ThanhPham p ON p.id=l.product_id JOIN DonViTinh u ON u.id=l.unit_id JOIN DonViTinh bu ON bu.id=p.base_unit_id '), 'WHERE l.order_id=? ORDER BY l.line_no,l.id'), TuongThich::mang([$orderId])]);
    $rows_2 = TuongThich::lay($_giaTri10, 0);
    return $rows_2;
};
$base = CacMoDun::lay('shared/business-repository');
return (object) [
    ...TuongThich::thuocTinh($base),
    'customerOrders' => $customerOrders,
    'currentPrice' => $currentPrice,
    'displayLines' => $displayLines,
];
