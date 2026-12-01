<?php
declare(strict_types=1);

namespace Kho;

// Chuyển từ backend/src/modules/production/progress.js.
$lockReceiptPlans = function ($c = GiaTri::Thieu, $qcLineIds = GiaTri::Thieu) use (&$requireRow, &$repo) {
    $ids = TuongThich::mang([...TuongThich::phanTu(new TapGiaTri(TuongThich::goi(TuongThich::goi($qcLineIds, 'filter', [TuongThich::toanCuc('Boolean')]), 'map', [TuongThich::toanCuc('String')])))]);
    if (TuongThich::dung(!TuongThich::dung(TuongThich::lay($ids, 'length')))) {
        return TuongThich::mang([]);
    }
    $_giaTri1 = TuongThich::goi($c, 'execute', [('WITH lineage AS(
 SELECT q.id,q.source_line_id,q.rework_batch_id FROM ChiTietQCThanhPham q WHERE q.id IN (' . TuongThich::chuoi(TuongThich::goi(TuongThich::goi($ids, 'map', [function () {
        return '?';
    }]), 'join', [','])) . ')
 UNION ALL
 SELECT parent.id,parent.source_line_id,parent.rework_batch_id FROM lineage l
 JOIN DotTaiXuLy b ON b.id=l.rework_batch_id
 JOIN XuLyHangLoiTraVe x ON x.id=b.disposition_id AND x.source_qc_type=\'PRODUCT\'
 JOIN ChiTietQCThanhPham parent ON parent.id=x.product_qc_line_id
 ) SELECT DISTINCT s.plan_id FROM lineage l JOIN ChiTietYeuCauNhapTP r ON r.id=l.source_line_id
 JOIN ChiTietKeHoachSanXuat p ON p.id=r.plan_line_id
 JOIN ChiTietKeHoachSanXuat s ON s.order_line_id=p.order_line_id'), $ids]);
    // Gồm cả KHSX khác cùng dòng đơn: khi đơn đã nhận đủ (lập dư theo hao hụt), các KHSX đó cũng được tính lại tiến độ.
    $rows = TuongThich::lay($_giaTri1, 0);
    $planIds = TuongThich::goi(TuongThich::goi($rows, 'map', [function ($r = GiaTri::Thieu) {
        return TuongThich::chuyen('String', [TuongThich::lay($r, 'plan_id')]);
    }]), 'sort', [function ($a = GiaTri::Thieu, $b = GiaTri::Thieu) {
        return (TuongThich::dung(TuongThich::toan('<', TuongThich::chuyen('BigInt', [$a]), TuongThich::chuyen('BigInt', [$b]))) ? TuongThich::am(1) : 1);
    }]);
    foreach (TuongThich::lap($planIds) as $_giaTri2) {
        $id = $_giaTri2;
        ($requireRow)(TuongThich::goi($repo, 'one', [$c, 'KeHoachSanXuat', (object) [
            'id' => $id,
        ], (object) [
            'lock' => true,
        ]]));
    }
    return $planIds;
};
$change = function ($c_2 = GiaTri::Thieu, $plan = GiaTri::Thieu, $status = GiaTri::Thieu, $req = GiaTri::Thieu) use (&$now, &$repo) {
    if (TuongThich::dung((TuongThich::dung($_giaTri3 = (TuongThich::bang(TuongThich::lay($plan, 'status'), $status))) ? $_giaTri3 : !TuongThich::dung(TuongThich::goi(TuongThich::mang(['DA_DUYET', 'DANG_THUC_HIEN']), 'includes', [TuongThich::lay($plan, 'status')]))))) {
        return GiaTri::Thieu;
    }
    $values = (object) [
        'status' => $status,
        'version' => TuongThich::toan('+', TuongThich::lay($plan, 'version'), 1),
        'updated_at' => ($now)(),
    ];
    TuongThich::goi($repo, 'update', [$c_2, 'KeHoachSanXuat', (object) [
        'id' => TuongThich::lay($plan, 'id'),
    ], $values]);
    TuongThich::goi($repo, 'audit', [$c_2, TuongThich::lay($req, 'principal'), 'plans.progress', 'KeHoachSanXuat', TuongThich::lay($plan, 'id'), $plan, (object) [
        ...TuongThich::thuocTinh($plan),
        ...TuongThich::thuocTinh($values),
    ], TuongThich::lay($req, 'correlationId')]);
};
$markStarted = function ($c_3 = GiaTri::Thieu, $planId = GiaTri::Thieu, $req_2 = GiaTri::Thieu) use (&$requireRow, &$repo, &$change) {
    $plan_2 = ($requireRow)(TuongThich::goi($repo, 'one', [$c_3, 'KeHoachSanXuat', (object) [
        'id' => $planId,
    ], (object) [
        'lock' => true,
    ]]));
    if (TuongThich::dung((TuongThich::bang(TuongThich::lay($plan_2, 'status'), 'DA_DUYET')))) {
        ($change)($c_3, $plan_2, 'DANG_THUC_HIEN', $req_2);
    }
};
$refresh = function ($c_4 = GiaTri::Thieu, $planIds_2 = GiaTri::Thieu, $req_3 = GiaTri::Thieu) use (&$requireRow, &$repo, &$decimal, &$change) {
    foreach (TuongThich::lap($planIds_2) as $_giaTri4) {
        $id_2 = $_giaTri4;
        $plan_3 = ($requireRow)(TuongThich::goi($repo, 'one', [$c_4, 'KeHoachSanXuat', (object) [
            'id' => $id_2,
        ], (object) [
            'lock' => true,
        ]]));
        if (TuongThich::dung(!TuongThich::dung(TuongThich::goi(TuongThich::mang(['DA_DUYET', 'DANG_THUC_HIEN']), 'includes', [TuongThich::lay($plan_3, 'status')])))) {
            continue;
        }
        $_giaTri5 = TuongThich::goi($c_4, 'execute', [('WITH lineage AS(
   SELECT q.id AS qc_line_id,r.plan_line_id FROM ChiTietQCThanhPham q
   JOIN ChiTietYeuCauNhapTP r ON r.id=q.source_line_id
   JOIN ChiTietKeHoachSanXuat p ON p.id=r.plan_line_id WHERE p.plan_id=?
   UNION ALL
   SELECT child.id,parent.plan_line_id FROM lineage parent
   JOIN XuLyHangLoiTraVe x ON x.product_qc_line_id=parent.qc_line_id AND x.source_qc_type=\'PRODUCT\'
   JOIN DotTaiXuLy b ON b.disposition_id=x.id
   JOIN ChiTietQCThanhPham child ON child.rework_batch_id=b.id
  ) SELECT origin.plan_line_id,SUM(l.qty_base) AS received_base FROM lineage origin
  JOIN ChiTietQCThanhPham q ON q.id=origin.qc_line_id
  JOIN BienBanQCThanhPham qc ON qc.id=q.qc_id AND qc.status=\'DA_XAC_NHAN\'
  JOIN ChiTietPhieuNhap l ON l.product_qc_line_id=q.id
  JOIN PhieuNhapKho h ON h.id=l.receipt_id AND l.generation=h.allocation_generation
   AND h.kind=\'FINISHED\' AND h.status=\'HOAN_THANH\'
  GROUP BY origin.plan_line_id'), TuongThich::mang([$id_2])]);
        $received = TuongThich::lay($_giaTri5, 0);
        $totals = new BangGiaTri(TuongThich::goi($received, 'map', [function ($r_2 = GiaTri::Thieu) use (&$decimal) {
            return TuongThich::mang([TuongThich::chuyen('String', [TuongThich::lay($r_2, 'plan_line_id')]), TuongThich::goi($decimal, 'parse', [TuongThich::lay($r_2, 'received_base')])]);
        }]));
        $lines = TuongThich::goi($repo, 'find', [$c_4, 'ChiTietKeHoachSanXuat', (object) [
            'plan_id' => $id_2,
        ]]);
        /*
         * KHSX được lập dư trong tỷ lệ hao hụt (HaoHutSanXuat) để bù hàng QC không đạt, nên một phân công cũng coi là xong khi
         * đã có hàng nhập kho và tổng nhập kho đạt QC của MỌI KHSX cho cùng dòng đơn đã đủ lượng đặt (gồm cả tái xử lý).
         * Phân công chưa nhập gì không tự hoàn thành chỉ vì phân công khác đã đủ đơn.
         */
        $_giaTriDon = TuongThich::goi($c_4, 'execute', [('WITH lineage AS(
   SELECT q.id AS qc_line_id,p.order_line_id FROM ChiTietQCThanhPham q
   JOIN ChiTietYeuCauNhapTP r ON r.id=q.source_line_id
   JOIN ChiTietKeHoachSanXuat p ON p.id=r.plan_line_id
   WHERE p.order_line_id IN (SELECT o.order_line_id FROM ChiTietKeHoachSanXuat o WHERE o.plan_id=?)
   UNION ALL
   SELECT child.id,parent.order_line_id FROM lineage parent
   JOIN XuLyHangLoiTraVe x ON x.product_qc_line_id=parent.qc_line_id AND x.source_qc_type=\'PRODUCT\'
   JOIN DotTaiXuLy b ON b.disposition_id=x.id
   JOIN ChiTietQCThanhPham child ON child.rework_batch_id=b.id
  ) SELECT origin.order_line_id,SUM(l.qty_base) AS received_base,MAX(d.qty_base) AS ordered_base FROM lineage origin
  JOIN ChiTietQCThanhPham q ON q.id=origin.qc_line_id
  JOIN BienBanQCThanhPham qc ON qc.id=q.qc_id AND qc.status=\'DA_XAC_NHAN\'
  JOIN ChiTietPhieuNhap l ON l.product_qc_line_id=q.id
  JOIN PhieuNhapKho h ON h.id=l.receipt_id AND l.generation=h.allocation_generation
   AND h.kind=\'FINISHED\' AND h.status=\'HOAN_THANH\'
  JOIN ChiTietDonHang d ON d.id=origin.order_line_id
  GROUP BY origin.order_line_id'), TuongThich::mang([$id_2])]);
        $orderDone = [];
        foreach (TuongThich::lap(TuongThich::lay($_giaTriDon, 0)) as $_dongDon) {
            $orderDone[(string) TuongThich::lay($_dongDon, 'order_line_id')] = TuongThich::toan('>=',
                TuongThich::goi($decimal, 'parse', [TuongThich::lay($_dongDon, 'received_base')]),
                TuongThich::goi($decimal, 'parse', [TuongThich::lay($_dongDon, 'ordered_base')]));
        }
        $complete = (TuongThich::dung($_giaTri6 = TuongThich::toan('>', TuongThich::lay($lines, 'length'), 0)) ? TuongThich::goi($lines, 'every', [function ($l = GiaTri::Thieu) use (&$totals, &$decimal, &$orderDone) {
            $lineReceived = TuongThich::goi($totals, 'get', [TuongThich::chuyen('String', [TuongThich::lay($l, 'id')])]);
            if (TuongThich::dung($lineReceived) && !empty($orderDone[(string) TuongThich::lay($l, 'order_line_id')])) {
                return true;
            }
            return TuongThich::toan('>=', (TuongThich::dung($_giaTri7 = $lineReceived) ? $_giaTri7 : SoNguyenLon::tao('0')), TuongThich::goi($decimal, 'parse', [TuongThich::lay($l, 'qty_base')]));
        }]) : $_giaTri6);
        if (TuongThich::dung($complete)) {
            ($change)($c_4, $plan_3, 'HOAN_THANH', $req_3);
        } else {
            if (TuongThich::dung(TuongThich::lay($received, 'length'))) {
                ($change)($c_4, $plan_3, 'DANG_THUC_HIEN', $req_3);
            }
        }
    }
};
$repo = CacMoDun::lay('shared/business-repository');
$decimal = CacMoDun::lay('shared/decimal');
$_giaTri8 = CacMoDun::lay('shared/business-context');
$requireRow = TuongThich::lay($_giaTri8, 'requireRow');
$now = TuongThich::lay($_giaTri8, 'now');
return (object) [
    'lockReceiptPlans' => $lockReceiptPlans,
    'markStarted' => $markStarted,
    'refresh' => $refresh,
];
