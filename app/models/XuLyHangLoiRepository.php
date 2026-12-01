<?php
declare(strict_types=1);

namespace Kho;

// Chuyển từ backend/src/modules/dispositions/repository.js.
$claimed = function ($c = GiaTri::Thieu, $field = GiaTri::Thieu, $lineId = GiaTri::Thieu, $exclude = GiaTri::Thieu) use (&$types) {
    $exclude = (($_giaTri1 = $exclude) === GiaTri::Thieu ? '0' : $_giaTri1);
    if (TuongThich::dung(!TuongThich::dung(TuongThich::goi(TuongThich::goi(TuongThich::toanCuc('Object'), 'values', [$types]), 'some', [function ($t = GiaTri::Thieu) use (&$field) {
        return (TuongThich::bang(TuongThich::lay($t, 'field'), $field));
    }])))) {
        throw new \RuntimeException('INVALID_QC_FIELD');
    }
    return TuongThich::lay(TuongThich::lay(TuongThich::lay(TuongThich::goi($c, 'execute', [TuongThich::toan('+', TuongThich::toan('+', 'SELECT COALESCE(SUM(qty_base),0) AS n FROM XuLyHangLoiTraVe WHERE ', $field), '=? AND id<>? AND status IN (\'NHAP\',\'CHO_DUYET\',\'DA_DUYET\',\'DA_THUC_HIEN\')'), TuongThich::mang([$lineId, $exclude])]), 0), 0), 'n');
};
$all = function ($c_2 = GiaTri::Thieu, $_giaTri2 = GiaTri::Thieu) {
    $_giaTri4 = (($_giaTri3 = $_giaTri2) === GiaTri::Thieu ? (object) [] : $_giaTri3);
    $status = TuongThich::lay($_giaTri4, 'status');
    return TuongThich::lay(TuongThich::goi($c_2, 'execute', [TuongThich::toan('+', TuongThich::toan('+', 'SELECT * FROM XuLyHangLoiTraVe', (TuongThich::dung($status) ? ' WHERE status=?' : '')), ' ORDER BY id DESC'), (TuongThich::dung($status) ? TuongThich::mang([$status]) : TuongThich::mang([]))]), 0);
};
$page = function ($c_3 = GiaTri::Thieu, $principal = GiaTri::Thieu, $_giaTri5 = GiaTri::Thieu) {
    $_giaTri7 = (($_giaTri6 = $_giaTri5) === GiaTri::Thieu ? (object) [] : $_giaTri6);
    $page_2 = (($_giaTri8 = TuongThich::lay($_giaTri7, 'page')) === GiaTri::Thieu ? 1 : $_giaTri8);
    $pageSize = (($_giaTri9 = TuongThich::lay($_giaTri7, 'pageSize')) === GiaTri::Thieu ? 20 : $_giaTri9);
    $status_2 = TuongThich::lay($_giaTri7, 'status');
    $from = TuongThich::toan('+', (' FROM XuLyHangLoiTraVe h
 LEFT JOIN BienBanQCNguyenLieu qm ON qm.id=(SELECT qc_id FROM ChiTietQCNguyenLieu WHERE id=h.material_qc_line_id)
 LEFT JOIN BienBanQCThanhPham qp ON qp.id=(SELECT qc_id FROM ChiTietQCThanhPham WHERE id=h.product_qc_line_id)
 LEFT JOIN KetQuaKiemTraHangTra qr ON qr.id=(SELECT qc_id FROM ChiTietQCHangTra WHERE id=h.return_qc_line_id)
 LEFT JOIN DotGiaoNguyenLieu sm ON sm.id=qm.source_id
 LEFT JOIN PhieuNhapKhoThanhPham sp ON sp.id=qp.source_id
 LEFT JOIN TiepNhanTra sr ON sr.id=qr.source_id
 LEFT JOIN DotTaiXuLy b ON b.id=COALESCE(qm.rework_batch_id,qp.rework_batch_id,qr.rework_batch_id)
 WHERE (EXISTS(SELECT 1 FROM TaiKhoan_Kho a WHERE a.account_id=? AND a.warehouse_id=COALESCE(b.warehouse_id,sm.warehouse_id,sr.warehouse_id))
 OR (b.id IS NULL AND EXISTS(SELECT 1 FROM TaiKhoan_Xuong a WHERE a.account_id=? AND a.workshop_id=sp.workshop_id)))'), (TuongThich::dung($status_2) ? ' AND h.status=?' : ''));
    $params = TuongThich::mang([TuongThich::lay($principal, 'accountId'), TuongThich::lay($principal, 'accountId'), ...TuongThich::phanTu((TuongThich::dung($status_2) ? TuongThich::mang([$status_2]) : TuongThich::mang([])))]);
    $_giaTri10 = TuongThich::goi($c_3, 'execute', [TuongThich::toan('+', 'SELECT COUNT(*) AS n', $from), $params]);
    $_giaTri11 = TuongThich::lay($_giaTri10, 0);
    $count = TuongThich::lay($_giaTri11, 0);
    return (object) [
        'rows' => TuongThich::lay(TuongThich::goi($c_3, 'execute', [TuongThich::toan('+', TuongThich::toan('+', TuongThich::toan('+', TuongThich::toan('+', TuongThich::toan('+', TuongThich::toan('+', 'SELECT h.*', $from), ' ORDER BY h.id DESC OFFSET '), TuongThich::toan('*', TuongThich::toan('-', $page_2, 1), $pageSize)), ' ROWS FETCH NEXT '), $pageSize), ' ROWS ONLY'), $params]), 0),
        'total' => TuongThich::chuyen('Number', [TuongThich::lay($count, 'n')]),
    ];
};
$base = CacMoDun::lay('shared/business-repository');
$types = (object) [
    'MATERIAL' => (object) [
        'kind' => 'materialQc',
        'field' => 'material_qc_line_id',
    ],
    'PRODUCT' => (object) [
        'kind' => 'productQc',
        'field' => 'product_qc_line_id',
    ],
    'RETURN' => (object) [
        'kind' => 'returnQc',
        'field' => 'return_qc_line_id',
    ],
];
return (object) [
    ...TuongThich::thuocTinh($base),
    'types' => $types,
    'claimed' => $claimed,
    'all' => $all,
    'page' => $page,
];
