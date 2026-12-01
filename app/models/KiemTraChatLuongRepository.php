<?php
declare(strict_types=1);

namespace Kho;

// Chuyển từ backend/src/modules/qc/repository.js.
$inspected = function ($c = GiaTri::Thieu, $kind = GiaTri::Thieu, $sourceLineId = GiaTri::Thieu, $rework = GiaTri::Thieu) use (&$definitions) {
    $rework = (($_giaTri1 = $rework) === GiaTri::Thieu ? false : $_giaTri1);
    $t = TuongThich::lay($definitions, $kind);
    return TuongThich::lay(TuongThich::lay(TuongThich::lay(TuongThich::goi($c, 'execute', [TuongThich::toan('+', TuongThich::toan('+', TuongThich::toan('+', TuongThich::toan('+', TuongThich::toan('+', TuongThich::toan('+', 'SELECT COALESCE(SUM(l.qty_inspected),0) AS n FROM ', TuongThich::lay($t, 'line')), ' l JOIN '), TuongThich::lay($t, 'header')), ' h ON h.id=l.qc_id WHERE l.'), (TuongThich::dung($rework) ? 'rework_batch_id' : 'source_line_id')), '=? AND h.status=\'DA_XAC_NHAN\''), TuongThich::mang([$sourceLineId])]), 0), 0), 'n');
};
$list = function ($c_2 = GiaTri::Thieu, $kind_2 = GiaTri::Thieu, $principal = GiaTri::Thieu, $_giaTri2 = GiaTri::Thieu) use (&$definitions) {
    $_giaTri4 = (($_giaTri3 = $_giaTri2) === GiaTri::Thieu ? (object) [] : $_giaTri3);
    $page = (($_giaTri5 = TuongThich::lay($_giaTri4, 'page')) === GiaTri::Thieu ? 1 : $_giaTri5);
    $pageSize = (($_giaTri6 = TuongThich::lay($_giaTri4, 'pageSize')) === GiaTri::Thieu ? 20 : $_giaTri6);
    $status = TuongThich::lay($_giaTri4, 'status');
    $t_2 = TuongThich::lay($definitions, $kind_2);
    $warehouse = (TuongThich::bang(TuongThich::lay($t_2, 'scope'), 'warehouse'));
    $scopeTable = (TuongThich::dung($warehouse) ? 'TaiKhoan_Kho' : 'TaiKhoan_Xuong');
    $scopeColumn = (TuongThich::dung($warehouse) ? 'warehouse_id' : 'workshop_id');
    $where = TuongThich::toan('+', TuongThich::toan('+', TuongThich::toan('+', TuongThich::toan('+', TuongThich::toan('+', TuongThich::toan('+', TuongThich::toan('+', '(EXISTS(SELECT 1 AS present FROM ', $scopeTable), ' a WHERE a.'), $scopeColumn), '=s.'), $scopeColumn), ' AND a.account_id=?) OR EXISTS(SELECT 1 AS present FROM TaiKhoan_Kho a WHERE a.warehouse_id=b.warehouse_id AND a.account_id=?))'), (TuongThich::dung($status) ? ' AND h.status=?' : ''));
    $params = TuongThich::mang([TuongThich::lay($principal, 'accountId'), TuongThich::lay($principal, 'accountId'), ...TuongThich::phanTu((TuongThich::dung($status) ? TuongThich::mang([$status]) : TuongThich::mang([])))]);
    $from = TuongThich::toan('+', TuongThich::toan('+', TuongThich::toan('+', TuongThich::toan('+', TuongThich::toan('+', ' FROM ', TuongThich::lay($t_2, 'header')), ' h LEFT JOIN '), TuongThich::lay($t_2, 'source')), ' s ON s.id=h.source_id LEFT JOIN DotTaiXuLy b ON b.id=h.rework_batch_id WHERE '), $where);
    $_giaTri7 = TuongThich::goi($c_2, 'execute', [TuongThich::toan('+', 'SELECT COUNT(*) AS n', $from), $params]);
    $_giaTri8 = TuongThich::lay($_giaTri7, 0);
    $count = TuongThich::lay($_giaTri8, 0);
    $_giaTri9 = TuongThich::goi($c_2, 'execute', [TuongThich::toan('+', TuongThich::toan('+', TuongThich::toan('+', TuongThich::toan('+', TuongThich::toan('+', TuongThich::toan('+', 'SELECT h.*', $from), ' ORDER BY h.id DESC OFFSET '), TuongThich::toan('*', TuongThich::toan('-', $page, 1), $pageSize)), ' ROWS FETCH NEXT '), TuongThich::chuyen('Number', [$pageSize])), ' ROWS ONLY'), $params]);
    $rows = TuongThich::lay($_giaTri9, 0);
    return (object) [
        'rows' => $rows,
        'total' => TuongThich::chuyen('Number', [TuongThich::lay($count, 'n')]),
    ];
};
$delivered = function ($c_3 = GiaTri::Thieu, $purchaseLineId = GiaTri::Thieu) {
    // Lượng nhận thực tế = tổng giao − phần QC nguyên liệu không đạt (đã trả NCC ngay khi giao, 01/12/2026) → NCC được giao bù.
    return TuongThich::lay(TuongThich::lay(TuongThich::lay(TuongThich::goi($c_3, 'execute', ['SELECT COALESCE(SUM(g.qty_received),0)'
        . ' - COALESCE((SELECT SUM(q.qty_rejected) FROM ChiTietQCNguyenLieu q JOIN BienBanQCNguyenLieu b ON b.id=q.qc_id AND b.status=\'DA_XAC_NHAN\''
        . ' JOIN ChiTietGiaoNL g2 ON g2.id=q.source_line_id WHERE g2.purchase_line_id=?),0) AS n FROM ChiTietGiaoNL g WHERE g.purchase_line_id=?',
        TuongThich::mang([$purchaseLineId, $purchaseLineId])]), 0), 0), 'n');
};
$origin = function ($c_4 = GiaTri::Thieu, $kind_3 = GiaTri::Thieu, $header = GiaTri::Thieu, $_giaTri10 = GiaTri::Thieu) use (&$definitions, &$base) {
    $_giaTri12 = (($_giaTri11 = $_giaTri10) === GiaTri::Thieu ? (object) [] : $_giaTri11);
    $lock = (($_giaTri13 = TuongThich::lay($_giaTri12, 'lock')) === GiaTri::Thieu ? false : $_giaTri13);
    $t_3 = TuongThich::lay($definitions, $kind_3);
    if (TuongThich::dung(TuongThich::lay($header, 'rework_batch_id'))) {
        $row = TuongThich::goi($base, 'one', [$c_4, 'DotTaiXuLy', (object) [
            'id' => TuongThich::lay($header, 'rework_batch_id'),
        ], (object) [
            'lock' => $lock,
        ]]);
        return (TuongThich::dung($_giaTri14 = $row) ? (object) [
            ...TuongThich::thuocTinh($row),
            '_rework' => true,
        ] : $_giaTri14);
    }
    return TuongThich::goi($base, 'one', [$c_4, TuongThich::lay($t_3, 'source'), (object) [
        'id' => TuongThich::lay($header, 'source_id'),
    ], (object) [
        'lock' => $lock,
    ]]);
};
$originalLine = function ($c_5 = GiaTri::Thieu, $t_4 = GiaTri::Thieu, $origin_2 = GiaTri::Thieu, $id = GiaTri::Thieu, $_giaTri15 = GiaTri::Thieu) use (&$base) {
    $_giaTri17 = (($_giaTri16 = $_giaTri15) === GiaTri::Thieu ? (object) [] : $_giaTri16);
    $lock_2 = (($_giaTri18 = TuongThich::lay($_giaTri17, 'lock')) === GiaTri::Thieu ? false : $_giaTri18);
    if (TuongThich::dung(TuongThich::lay($origin_2, '_rework'))) {
        if (TuongThich::dung((!TuongThich::bang(TuongThich::chuyen('String', [TuongThich::lay($origin_2, 'id')]), TuongThich::chuyen('String', [$id]))))) {
            return GiaTri::Thieu;
        }
        return (object) [
            ...TuongThich::thuocTinh($origin_2),
            TuongThich::lay($t_4, 'quantity') => TuongThich::lay($origin_2, 'qty_processed'),
            'unit_id' => GiaTri::Thieu,
        ];
    }
    return TuongThich::goi($base, 'one', [$c_5, TuongThich::lay($t_4, 'sourceLine'), (object) [
        'id' => $id,
        TuongThich::lay($t_4, 'sourceKey') => TuongThich::lay($origin_2, 'id'),
    ], (object) [
        'lock' => $lock_2,
    ]]);
};
$receivedGood = function ($c_6 = GiaTri::Thieu, $kind_4 = GiaTri::Thieu, $qcLineId = GiaTri::Thieu) {
    $field = TuongThich::lay((object) [
        'materialQc' => 'material_qc_line_id',
        'productQc' => 'product_qc_line_id',
        'returnQc' => 'return_qc_line_id',
    ], $kind_4);
    return TuongThich::lay(TuongThich::lay(TuongThich::lay(TuongThich::goi($c_6, 'execute', [TuongThich::toan('+', TuongThich::toan('+', 'SELECT COALESCE(SUM(l.qty_base),0) AS n FROM ChiTietPhieuNhap l JOIN PhieuNhapKho h ON h.id=l.receipt_id WHERE l.', $field), '=? AND h.status=\'HOAN_THANH\' AND h.kind<>\'REJECTED\' AND l.generation=h.allocation_generation'), TuongThich::mang([$qcLineId])]), 0), 0), 'n');
};
$deliveryPage = function ($c_7 = GiaTri::Thieu, $principal_2 = GiaTri::Thieu, $_giaTri19 = GiaTri::Thieu) {
    $_giaTri21 = (($_giaTri20 = $_giaTri19) === GiaTri::Thieu ? (object) [] : $_giaTri20);
    $page_2 = (($_giaTri22 = TuongThich::lay($_giaTri21, 'page')) === GiaTri::Thieu ? 1 : $_giaTri22);
    $pageSize_2 = (($_giaTri23 = TuongThich::lay($_giaTri21, 'pageSize')) === GiaTri::Thieu ? 20 : $_giaTri23);
    $status_2 = TuongThich::lay($_giaTri21, 'status');
    $from_2 = TuongThich::toan('+', ' FROM DotGiaoNguyenLieu h WHERE EXISTS(SELECT 1 FROM TaiKhoan_Kho a WHERE a.warehouse_id=h.warehouse_id AND a.account_id=?)', (TuongThich::dung($status_2) ? ' AND h.status=?' : ''));
    $params_2 = TuongThich::mang([TuongThich::lay($principal_2, 'accountId'), ...TuongThich::phanTu((TuongThich::dung($status_2) ? TuongThich::mang([$status_2]) : TuongThich::mang([])))]);
    $_giaTri24 = TuongThich::goi($c_7, 'execute', [TuongThich::toan('+', 'SELECT COUNT(*) AS n', $from_2), $params_2]);
    $_giaTri25 = TuongThich::lay($_giaTri24, 0);
    $count_2 = TuongThich::lay($_giaTri25, 0);
    return (object) [
        'rows' => TuongThich::lay(TuongThich::goi($c_7, 'execute', [TuongThich::toan('+', TuongThich::toan('+', TuongThich::toan('+', TuongThich::toan('+', TuongThich::toan('+', TuongThich::toan('+', 'SELECT h.*', $from_2), ' ORDER BY h.id DESC OFFSET '), TuongThich::toan('*', TuongThich::toan('-', $page_2, 1), $pageSize_2)), ' ROWS FETCH NEXT '), $pageSize_2), ' ROWS ONLY'), $params_2]), 0),
        'total' => TuongThich::chuyen('Number', [TuongThich::lay($count_2, 'n')]),
    ];
};
$base = CacMoDun::lay('shared/business-repository');
$definitions = TuongThich::goi(TuongThich::toanCuc('Object'), 'freeze', [(object) [
    'materialQc' => (object) [
        'header' => 'BienBanQCNguyenLieu',
        'line' => 'ChiTietQCNguyenLieu',
        'source' => 'DotGiaoNguyenLieu',
        'sourceLine' => 'ChiTietGiaoNL',
        'sourceKey' => 'delivery_id',
        'lot' => 'material_lot_id',
        'quantity' => 'qty_received',
        'scope' => 'warehouse',
    ],
    'productQc' => (object) [
        'header' => 'BienBanQCThanhPham',
        'line' => 'ChiTietQCThanhPham',
        'source' => 'PhieuNhapKhoThanhPham',
        'sourceLine' => 'ChiTietYeuCauNhapTP',
        'sourceKey' => 'request_id',
        'lot' => 'product_lot_id',
        'quantity' => 'qty_completed',
        'scope' => 'workshop',
    ],
    'returnQc' => (object) [
        'header' => 'KetQuaKiemTraHangTra',
        'line' => 'ChiTietQCHangTra',
        'source' => 'TiepNhanTra',
        'sourceLine' => 'ChiTietTiepNhanTra',
        'sourceKey' => 'reception_id',
        'lot' => 'product_lot_id',
        'quantity' => 'qty_base',
        'scope' => 'warehouse',
    ],
]]);
return (object) [
    ...TuongThich::thuocTinh($base),
    'definitions' => $definitions,
    'inspected' => $inspected,
    'list' => $list,
    'delivered' => $delivered,
    'origin' => $origin,
    'originalLine' => $originalLine,
    'receivedGood' => $receivedGood,
    'deliveryPage' => $deliveryPage,
];
