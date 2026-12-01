<?php
declare(strict_types=1);

namespace Kho;

// Chuyển từ backend/src/modules/returns/repository.js.
$requested = function ($c = GiaTri::Thieu, $deliveryLineId = GiaTri::Thieu) {
    return TuongThich::lay(TuongThich::lay(TuongThich::lay(TuongThich::goi($c, 'execute', ['SELECT COALESCE(SUM(l.qty_base),0) AS n FROM ChiTietTraHang l JOIN YeuCauTraHang h ON h.id=l.request_id WHERE l.delivery_line_id=? AND h.status<>\'HUY\'', TuongThich::mang([$deliveryLineId])]), 0), 0), 'n');
};
$received = function ($c_2 = GiaTri::Thieu, $returnLineId = GiaTri::Thieu) {
    return TuongThich::lay(TuongThich::lay(TuongThich::lay(TuongThich::goi($c_2, 'execute', ['SELECT COALESCE(SUM(qty_base),0) AS n FROM ChiTietTiepNhanTra WHERE return_line_id=?', TuongThich::mang([$returnLineId])]), 0), 0), 'n');
};
$list = function ($c_3 = GiaTri::Thieu, $kind = GiaTri::Thieu, $principal = GiaTri::Thieu, $_giaTri1 = GiaTri::Thieu) {
    $_giaTri3 = (($_giaTri2 = $_giaTri1) === GiaTri::Thieu ? (object) [] : $_giaTri2);
    $page = (($_giaTri4 = TuongThich::lay($_giaTri3, 'page')) === GiaTri::Thieu ? 1 : $_giaTri4);
    $pageSize = (($_giaTri5 = TuongThich::lay($_giaTri3, 'pageSize')) === GiaTri::Thieu ? 20 : $_giaTri5);
    $status = TuongThich::lay($_giaTri3, 'status');
    $customer = TuongThich::lay($principal, 'customerId');
    $table = (TuongThich::dung((TuongThich::bang($kind, 'deliveries'))) ? 'DotGiaoHang' : (TuongThich::dung((TuongThich::bang($kind, 'returnRequests'))) ? 'YeuCauTraHang' : 'TiepNhanTra'));
    $filter = GiaTri::Thieu;
    $params = TuongThich::mang([(TuongThich::dung($_giaTri6 = $customer) ? $_giaTri6 : TuongThich::lay($principal, 'accountId'))]);
    if (TuongThich::dung((TuongThich::bang($kind, 'deliveries')))) {
        ($filter = (TuongThich::dung($customer) ? 'EXISTS(SELECT 1 AS present FROM DonHang o WHERE o.id=h.order_id AND o.customer_id=?)' : 'EXISTS(SELECT 1 AS present FROM PhieuXuatKho i JOIN TaiKhoan_Kho s ON s.warehouse_id=i.warehouse_id WHERE i.id=h.issue_id AND s.account_id=?)'));
    } else {
        if (TuongThich::dung((TuongThich::bang($kind, 'returnRequests')))) {
            ($filter = (TuongThich::dung($customer) ? 'h.customer_id=?' : 'EXISTS(SELECT 1 AS present FROM ChiTietTraHang r WHERE r.request_id=h.id) AND NOT EXISTS(SELECT 1 AS present FROM ChiTietTraHang r JOIN ChiTietPhieuXuat l ON l.id=r.issue_line_id JOIN PhieuXuatKho i ON i.id=l.issue_id WHERE r.request_id=h.id AND NOT EXISTS(SELECT 1 AS present FROM TaiKhoan_Kho s WHERE s.warehouse_id=i.warehouse_id AND s.account_id=?))'));
        } else {
            ($filter = 'EXISTS(SELECT 1 AS present FROM TaiKhoan_Kho s WHERE s.warehouse_id=h.warehouse_id AND s.account_id=?)');
        }
    }
    if (TuongThich::dung((TuongThich::dung($_giaTri7 = $status) ? (!TuongThich::bang($kind, 'deliveries')) : $_giaTri7))) {
        ($filter = TuongThich::toan('+', $filter, ' AND h.status=?'));
        TuongThich::goi($params, 'push', [$status]);
    }
    $from = TuongThich::toan('+', TuongThich::toan('+', TuongThich::toan('+', ' FROM ', $table), ' h WHERE '), $filter);
    $_giaTri8 = TuongThich::goi($c_3, 'execute', [TuongThich::toan('+', 'SELECT COUNT(*) AS n', $from), $params]);
    $_giaTri9 = TuongThich::lay($_giaTri8, 0);
    $count = TuongThich::lay($_giaTri9, 0);
    return (object) [
        'rows' => TuongThich::lay(TuongThich::goi($c_3, 'execute', [TuongThich::toan('+', TuongThich::toan('+', TuongThich::toan('+', TuongThich::toan('+', TuongThich::toan('+', TuongThich::toan('+', 'SELECT h.*', $from), ' ORDER BY h.id DESC OFFSET '), TuongThich::toan('*', TuongThich::toan('-', $page, 1), $pageSize)), ' ROWS FETCH NEXT '), TuongThich::chuyen('Number', [$pageSize])), ' ROWS ONLY'), $params]), 0),
        'total' => TuongThich::chuyen('Number', [TuongThich::lay($count, 'n')]),
    ];
};
$orderDelivered = function ($c_4 = GiaTri::Thieu, $orderLineId = GiaTri::Thieu) {
    return TuongThich::lay(TuongThich::lay(TuongThich::lay(TuongThich::goi($c_4, 'execute', ['SELECT COALESCE(SUM(d.qty_delivered),0) AS n FROM ChiTietGiaoHang d JOIN ChiTietPhieuXuat i ON i.id=d.issue_line_id WHERE i.order_line_id=?', TuongThich::mang([$orderLineId])]), 0), 0), 'n');
};
$base = CacMoDun::lay('shared/business-repository');
return (object) [
    ...TuongThich::thuocTinh($base),
    'requested' => $requested,
    'received' => $received,
    'list' => $list,
    'orderDelivered' => $orderDelivered,
];
