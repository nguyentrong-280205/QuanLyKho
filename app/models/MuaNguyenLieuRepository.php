<?php
declare(strict_types=1);

namespace Kho;

// Chuyển từ backend/src/modules/purchasing/repository.js.
$list = function ($c = GiaTri::Thieu, $actor = GiaTri::Thieu, $_giaTri1 = GiaTri::Thieu) {
    $_giaTri3 = (($_giaTri2 = $_giaTri1) === GiaTri::Thieu ? (object) [] : $_giaTri2);
    $page = (($_giaTri4 = TuongThich::lay($_giaTri3, 'page')) === GiaTri::Thieu ? 1 : $_giaTri4);
    $pageSize = (($_giaTri5 = TuongThich::lay($_giaTri3, 'pageSize')) === GiaTri::Thieu ? 20 : $_giaTri5);
    $status = TuongThich::lay($_giaTri3, 'status');
    $predicate = TuongThich::toan('+', 'EXISTS(SELECT 1 FROM ChiTietKeHoachSanXuat l WHERE l.plan_id=p.plan_id)', (TuongThich::dung($status) ? ' AND p.status=?' : ''));
    $params = (TuongThich::dung($status) ? TuongThich::mang([$status]) : TuongThich::mang([]));
    $_giaTri6 = TuongThich::goi($c, 'execute', [TuongThich::toan('+', 'SELECT COUNT(*) AS n FROM DonMuaNguyenLieu p WHERE ', $predicate), $params]);
    $_giaTri7 = TuongThich::lay($_giaTri6, 0);
    $count = TuongThich::lay($_giaTri7, 0);
    $_giaTri8 = TuongThich::goi($c, 'execute', [TuongThich::toan('+', TuongThich::toan('+', TuongThich::toan('+', TuongThich::toan('+', TuongThich::toan('+', TuongThich::toan('+', 'SELECT p.* FROM DonMuaNguyenLieu p WHERE ', $predicate), ' ORDER BY p.id DESC OFFSET '), TuongThich::toan('*', TuongThich::toan('-', $page, 1), $pageSize)), ' ROWS FETCH NEXT '), TuongThich::chuyen('Number', [$pageSize])), ' ROWS ONLY'), $params]);
    $rows = TuongThich::lay($_giaTri8, 0);
    return (object) [
        'rows' => $rows,
        'total' => TuongThich::chuyen('Number', [TuongThich::lay($count, 'n')]),
    ];
};
$lines = function ($c_2 = GiaTri::Thieu, $purchaseId = GiaTri::Thieu) {
    return TuongThich::lay(TuongThich::goi($c_2, 'execute', ['SELECT l.*,a.demand_id FROM ChiTietDonMuaNguyenLieu l JOIN PhanBoMuaChoNhuCau a ON a.purchase_line_id=l.id WHERE l.purchase_id=? ORDER BY l.id', TuongThich::mang([$purchaseId])]), 0);
};
$openApproved = function ($c_3 = GiaTri::Thieu, $demandId = GiaTri::Thieu) {
    $_giaTri9 = TuongThich::goi($c_3, 'execute', ['SELECT COUNT(*) AS n FROM information_schema.TABLES WHERE TABLE_CATALOG=DB_NAME() AND TABLE_SCHEMA=\'dbo\' AND TABLE_NAME=\'ChiTietGiaoNL\'']);
    $_giaTri10 = TuongThich::lay($_giaTri9, 0);
    $exists = TuongThich::lay($_giaTri10, 0);
    $join = (TuongThich::dung(TuongThich::chuyen('Number', [TuongThich::lay($exists, 'n')])) ? ' LEFT JOIN (SELECT purchase_line_id,CONVERT(decimal(20,6),SUM(qty_received)) AS received FROM ChiTietGiaoNL GROUP BY purchase_line_id) g ON g.purchase_line_id=l.id' : '');
    $received = (TuongThich::dung(TuongThich::chuyen('Number', [TuongThich::lay($exists, 'n')])) ? 'COALESCE(g.received,CONVERT(decimal(20,6),0))' : 'CONVERT(decimal(20,6),0)');
    return TuongThich::lay(TuongThich::lay(TuongThich::lay(TuongThich::goi($c_3, 'execute', [TuongThich::toan('+', TuongThich::toan('+', TuongThich::toan('+', TuongThich::toan('+', 'SELECT COALESCE(SUM(GREATEST(0,a.qty_base-', $received), ')),0) AS n FROM PhanBoMuaChoNhuCau a JOIN ChiTietDonMuaNguyenLieu l ON l.id=a.purchase_line_id JOIN DonMuaNguyenLieu p ON p.id=l.purchase_id'), $join), ' WHERE a.demand_id=? AND p.status IN (\'DA_DUYET\',\'NHAN_MOT_PHAN\')'), TuongThich::mang([$demandId])]), 0), 0), 'n');
};
$releasePurchases = static function (PhienTruyVan $session, string $planId, bool $lock): MangGiaTri {
    $hint = $lock ? ' WITH(HOLDLOCK)' : '';
    // Truy ngược đơn mua cho cả nguyên liệu đạt QC sau tái xử lý.
    $sql = <<<SQL
        WITH lineage AS (
            SELECT q.id AS qc_line_id, g.purchase_line_id
            FROM DonMuaNguyenLieu p
            JOIN ChiTietDonMuaNguyenLieu l ON l.purchase_id=p.id
            JOIN ChiTietGiaoNL g ON g.purchase_line_id=l.id
            JOIN ChiTietQCNguyenLieu q ON q.source_line_id=g.id
            WHERE p.plan_id=? AND p.approver_id IS NOT NULL
                AND p.status IN ('DA_DUYET','NHAN_MOT_PHAN','HOAN_THANH')
            UNION ALL
            SELECT q.id, root.purchase_line_id
            FROM lineage root
            JOIN XuLyHangLoiTraVe x ON x.material_qc_line_id=root.qc_line_id AND x.source_qc_type='MATERIAL'
            JOIN DotTaiXuLy b ON b.disposition_id=x.id
            JOIN ChiTietQCNguyenLieu q ON q.rework_batch_id=b.id
        ), posted AS (
            SELECT src.purchase_line_id, SUM(m.quantity_delta) AS qty_posted
            FROM lineage src
            JOIN ChiTietPhieuNhap d ON d.material_qc_line_id=src.qc_line_id
            JOIN PhieuNhapKho r ON r.id=d.receipt_id AND r.allocation_generation=d.generation
            JOIN StockPosting s ON s.receipt_id=r.id
            JOIN LichSuBienDongTon m ON m.posting_id=s.id AND m.receipt_line_id=d.id
            WHERE r.kind='MATERIAL' AND r.status='HOAN_THANH' AND r.posted_at IS NOT NULL
                AND m.quantity_delta>0
            GROUP BY src.purchase_line_id
        )
        SELECT a.demand_id, a.qty_base AS qty_allocated, COALESCE(received.qty_posted,0) AS qty_posted
        FROM DonMuaNguyenLieu p{$hint}
        JOIN ChiTietDonMuaNguyenLieu l{$hint} ON l.purchase_id=p.id
        JOIN PhanBoMuaChoNhuCau a{$hint} ON a.purchase_line_id=l.id
        JOIN NhuCauNguyenLieuKHSX n ON n.id=a.demand_id AND n.material_id=l.material_id AND n.unit_id=l.unit_id
        JOIN ChiTietKeHoachSanXuat k ON k.id=n.plan_line_id AND k.plan_id=p.plan_id
        LEFT JOIN posted received ON received.purchase_line_id=l.id
        WHERE p.plan_id=? AND p.status IN ('NHAP','CHO_DUYET','DA_DUYET','NHAN_MOT_PHAN','HOAN_THANH')
        SQL;
    return $session->execute($sql, [$planId, $planId])->lay(0);
};

$base = CacMoDun::lay('shared/business-repository');
return (object) [
    ...TuongThich::thuocTinh($base),
    'list' => $list,
    'lines' => $lines,
    'openApproved' => $openApproved,
    'releasePurchases' => $releasePurchases,
];
