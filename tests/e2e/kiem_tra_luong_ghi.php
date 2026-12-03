<?php
declare(strict_types=1);

/*
 * Kiểm tra các luồng ghi chưa có kịch bản theo ca (thành phẩm, xuất bán, giao hàng, hàng trả, kiểm kê có chênh lệch)
 * trên database test MySQL/MariaDB đã xác minh. Chạy qua chay_kiem_thu.ps1 với WMS_TEST_REPORT riêng.
 * Mỗi bước đối chiếu trạng thái chứng từ, tồn thực/giữ và số bút toán sổ biến động trong database.
 */
require __DIR__ . '/khung.php';

$d = static fn (stdClass $r): stdClass => is_object($r->data ?? null) ? $r->data : $r;
$tonLo = static function (string $col, string $lot) use ($mot): array {
    $r = $mot("SELECT COALESCE(SUM(qty_on_hand),0) AS h, COALESCE(SUM(qty_reserved),0) AS r, COUNT(*) AS n FROM TonKho WHERE $col=? AND quality_bucket='DAT'", [$lot]);
    return [(string) $r['h'], (string) $r['r']];
};
$soBut = static fn (string $col, string $lot): int => (int) $mot("SELECT COUNT(*) AS n FROM LichSuBienDongTon h JOIN TonKho t ON t.id=h.balance_id WHERE t.$col=?", [$lot])['n'];
$b = $ketQua['bien'] ?? [];
$nhoB = static function (string $k, string $v) use ($nho, &$b): void { $b[$k] = $v; $nho($k, $v); };

/* Hủy (qua API hủy chính thức) các phiên kiểm kê dở dang ở kho 2 do lượt kiểm tra trước để lại, để mở khóa vị trí. */
$huyKiemKeDo = static function () use ($nguoi, $nhieu, $d): int {
    $m = $nguoi('manager');
    $n = 0;
    foreach ($nhieu("SELECT id FROM BienBanKiemKe WHERE warehouse_id=2 AND status IN ('NHAP','DANG_DEM','CHO_XAC_NHAN','DA_XAC_NHAN')") as $r) {
        [$s, $body] = $m->api('GET', '/stocktakes/' . $r['id']);
        if ($s !== 200) continue;
        $st = $d($body);
        [$c] = $m->api('POST', '/stocktakes/' . $st->id . '/cancel', ['expectedVersion' => (int) $st->version, 'scopeGeneration' => (int) ($st->scopeGeneration ?? 0), 'reason' => 'Dọn phiên kiểm tra luồng ghi']);
        if ($c === 200) $n++;
    }
    return $n;
};
$huyKiemKeDo();

/* 1. Thành phẩm: lô → yêu cầu nhập → QC → điều phối → ghi sổ nhập */
$case('LUONG-TP', 'API', function () use ($nguoi, $http, $dat, $d, $mot, $day, $tonLo, $soBut, $nhoB, $tagMa) {
    $m = $nguoi('manager'); $w = $nguoi('workshop'); $q = $nguoi('qc'); $s = $nguoi('staff');
    $line = null;
    foreach ($http($w->api('GET', '/lookups/plan-lines?purpose=PRODUCT'), 200)->data as $x) {
        if ($line !== null) continue;
        // Từ 03/12/2026: chỉ phân công xưởng đã xác nhận nhận nguyên liệu mới lập yêu cầu nhập thành phẩm.
        if (($x->materialsReceived ?? false) !== true) continue;
        $used = (string) $mot('SELECT COALESCE(SUM(qty_completed),0) AS n FROM ChiTietYeuCauNhapTP WHERE plan_line_id=?', [$x->id])['n'];
        if (bccomp(bcsub((string) $x->qtyBase, $used, 6), '24', 6) >= 0) $line = $x;
    }
    if ($line === null) throw new ThieuDieuKien('Không có phân công KHSX đã duyệt còn ≥ 24 đơn vị hạn mức nhập thành phẩm.');
    $nhoB('sanPhamTP', (string) $line->productId);
    $pk = $mot('SELECT id FROM QuyCachDongGoi WHERE product_id=? ORDER BY id LIMIT 1', [$line->productId])['id'];
    $lot = $d($http($m->api('POST', '/product-lots', ['code' => $tagMa . 'TP', 'itemId' => (string) $line->productId, 'manufacturedOn' => $day->format('Y-m-d'), 'packagingVersionId' => (string) $pk]), 201));
    $req = $d($http($w->api('POST', '/product-requests', ['planLineId' => (string) $line->id, 'lines' => [['productLotId' => (string) $lot->id, 'quantityCompletedBase' => '24']]]), 201));
    $req = $d($http($w->api('POST', '/product-requests/' . $req->id . '/submit', ['expectedVersion' => (int) $req->version]), 200));
    $dat($req->status === 'CHO_QC', 'Yêu cầu nhập TP không sang CHO_QC (' . $req->status . ').');
    $qc = $d($http($q->api('POST', '/qc/products', ['sourceId' => (string) $req->id, 'lines' => [['sourceLineId' => (string) $req->lines[0]->id, 'lotId' => (string) $lot->id,
        'quantityInspectedBase' => '24', 'acceptedBase' => '20', 'rejectedBase' => '4', 'batchSequence' => 1, 'rejectionReason' => 'Móp lon']]]), 201));
    $qc = $d($http($q->api('POST', '/qc/products/' . $qc->id . '/confirm', ['expectedVersion' => (int) $qc->version]), 200));
    $dat($qc->status === 'DA_XAC_NHAN', 'QC TP chưa xác nhận.');
    $qcLine = $mot('SELECT id FROM ChiTietQCThanhPham WHERE qc_id=?', [$qc->id])['id'];
    $loc = $mot("SELECT id FROM ViTriLuuKho WHERE warehouse_id=2 AND status='ACTIVE' ORDER BY id LIMIT 1")['id'];
    $unit = $mot("SELECT u.id FROM DonViTinh u JOIN ThanhPham p ON p.base_unit_id=u.id WHERE p.id=?", [$line->productId])['id'];
    [$h0] = $tonLo('product_lot_id', (string) $lot->id);
    $rc = $d($http($m->api('POST', '/receipts', ['kind' => 'FINISHED', 'warehouseId' => '2', 'sourceQcType' => 'PRODUCT', 'lines' => [[
        'qcLineId' => (string) $qcLine, 'lotKind' => 'PRODUCT', 'lotId' => (string) $lot->id, 'locationId' => (string) $loc, 'unitId' => (string) $unit, 'quantity' => '20']],
        'staffIds' => [(string) $mot('SELECT id FROM TaiKhoan WHERE login=?', [VAI_TRO['staff']])['id']]]), 201)); // phân công nhân viên nhập kho
    if ($rc->status !== 'DA_XAC_NHAN') $rc = $d($http($m->api('POST', '/receipts/' . $rc->id . '/confirm-allocation', ['expectedVersion' => (int) $rc->version]), 200));
    $dat($tonLo('product_lot_id', (string) $lot->id)[0] === $h0, 'Điều phối nhập đã làm tăng tồn.');
    $done = $d($http($s->api('POST', '/receipts/' . $rc->id . '/post-product', ['expectedVersion' => (int) $rc->version, 'expectedAllocationVersion' => (int) $rc->allocationVersion]), 200));
    [$h1] = $tonLo('product_lot_id', (string) $lot->id);
    $dat($done->status === 'HOAN_THANH' && bccomp($h1, '20', 6) === 0 && $soBut('product_lot_id', (string) $lot->id) === 1, "Ghi sổ nhập TP sai: trạng thái {$done->status}, tồn $h1.");
    [$st] = $s->api('POST', '/receipts/' . $rc->id . '/post-product', ['expectedVersion' => (int) $rc->version, 'expectedAllocationVersion' => (int) $rc->allocationVersion]);
    $dat($st >= 400 && $soBut('product_lot_id', (string) $lot->id) === 1, 'Ghi sổ nhập TP lần hai không bị chặn.');
    $nhoB('loTP', (string) $lot->id);
    $nhoB('viTriTP', (string) $loc);
    return "Lô {$lot->code}; yêu cầu nhập 24 → CHO_QC; QC đạt 20/lỗi 4 → DA_XAC_NHAN; điều phối không đổi tồn; ghi sổ → HOAN_THANH, tồn lô 20, 1 bút toán; ghi sổ lại → HTTP $st.";
});

/* 2. Xuất bán: điều phối (giữ tồn) → gia hạn → ghi sổ xuất → xác nhận giao */
$case('LUONG-XUATBAN', 'API', function () use ($nguoi, $http, $dat, $d, $mot, $tonLo, $soBut, $nhoB, &$b) {
    if (!isset($b['loTP'])) throw new ThieuDieuKien('Phụ thuộc LUONG-TP.');
    $m = $nguoi('manager'); $s = $nguoi('staff'); $c = $nguoi('customer');
    $sp = $b['sanPhamTP'] ?? '';
    $tim = static function () use ($m, $http, $sp): ?stdClass {
        $o = null;
        foreach ($http($m->api('GET', '/lookups/allocation-sources'), 200)->data as $x) {
            if (($x->kind ?? '') === 'SALE' && bccomp((string) $x->lines[0]->quantityBase, '20', 6) >= 0 && (string) ($x->lines[0]->productId ?? '') === $sp) $o = $x;
        }
        return $o;
    };
    $order = $tim();
    if ($order === null) {
        // Khách lập và xác nhận một đơn 1 thùng cho đúng SKU vừa nhập kho (qua API như thao tác thật).
        $pk = $mot("SELECT q.id, q.unit_id FROM QuyCachDongGoi q JOIN DonViTinh u ON u.id=q.unit_id WHERE q.product_id=? AND u.code='CARTON' ORDER BY q.id DESC LIMIT 1", [$sp]);
        if ($pk === false) throw new ThieuDieuKien('SKU không có quy cách thùng để lập đơn.');
        $def = $http($c->api('GET', '/orders/delivery-defaults'), 200);
        $def = $def->data ?? $def;
        $o = $d($http($c->api('POST', '/orders', ['dueDate' => (new DateTimeImmutable('today', new DateTimeZone('Asia/Ho_Chi_Minh')))->modify('+8 days')->format('Y-m-d'),
            'deliveryAddress' => $def->deliveryAddress ?: 'Địa chỉ kiểm thử', 'recipient' => $def->recipient ?: 'Người nhận', 'recipientPhone' => $def->recipientPhone ?: '0900000001',
            'lines' => [['productId' => $sp, 'unitId' => (string) $pk['unit_id'], 'packagingVersionId' => (string) $pk['id'], 'quantity' => '1']]]), 201));
        $o = $d($http($c->api('POST', '/orders/' . $o->id . '/submit', ['expectedVersion' => (int) $o->version]), 200));
        // Từ commit 85e0046: đặt hàng → CHO_XAC_NHAN, giám đốc xác nhận → XAC_NHAN mới vào nguồn xuất kho.
        $http($nguoi('board')->api('POST', '/orders/' . $o->id . '/confirm', ['expectedVersion' => (int) $o->version]), 200);
        $order = $tim() ?? throw new KhongDat('Đơn vừa xác nhận không xuất hiện trong nguồn điều phối xuất.');
    }
    $lot = $b['loTP']; $loc = $b['viTriTP'];
    // Theo FEFO: lấy lô/vị trí từ gợi ý xuất của hệ thống (DB test có thể còn lô cùng SKU hết hạn sớm hơn lô vừa nhập).
    $goiY = $d($http($m->api('GET', '/orders/' . $order->id . '/issue-suggestions?warehouseId=2'), 200));
    $dauFefo = $goiY->lines[0] ?? null;
    if ($dauFefo !== null && (string) $dauFefo->lotId !== (string) $lot) {
        if (bccomp((string) ($dauFefo->quantityBase ?? $dauFefo->quantity ?? '0'), '10', 6) < 0) {
            throw new ThieuDieuKien('Lô FEFO đầu tiên còn dưới 10 lon; cần dọn tồn kiểm thử cũ.');
        }
        $lot = (string) $dauFefo->lotId; $loc = (string) $dauFefo->locationId;
    }
    $unit = (string) $order->lines[0]->unitId;
    [$h0, $r0] = $tonLo('product_lot_id', $lot);
    $is = $d($http($m->api('POST', '/issues', ['kind' => 'SALE', 'sourceId' => (string) $order->id, 'warehouseId' => '2', 'lines' => [[
        'sourceLineId' => (string) $order->lines[0]->id, 'lotKind' => 'PRODUCT', 'lotId' => $lot, 'locationId' => $loc, 'unitId' => $unit, 'quantity' => '10']]]), 201));
    if ($is->status !== 'DA_XAC_NHAN') $is = $d($http($m->api('POST', '/issues/' . $is->id . '/confirm-allocation', ['expectedVersion' => (int) $is->version,
        'staffIds' => [(string) $mot('SELECT id FROM TaiKhoan WHERE login=?', [VAI_TRO['staff']])['id']]]), 200)); // nhân viên giao hàng
    [$h1, $r1] = $tonLo('product_lot_id', $lot);
    $dat($is->status === 'DA_XAC_NHAN' && $h1 === $h0 && bccomp(bcsub($r1, $r0, 6), '10', 6) === 0, "Giữ tồn sai: thực {$h0}→$h1, giữ {$r0}→$r1.");
    $exp = new DateTimeImmutable($is->expiresAt);
    [$s1, $ren] = $m->api('POST', '/issues/' . $is->id . '/renew-reservations', ['expectedVersion' => (int) $is->version, 'requestedExpiresAt' => $exp->modify('+60 minutes')->format(DATE_ATOM), 'reason' => 'Xe đến muộn']);
    $is = $d($http($m->api('GET', '/issues/' . $is->id), 200));
    [$s2] = $m->api('POST', '/issues/' . $is->id . '/renew-reservations', ['expectedVersion' => (int) $is->version, 'requestedExpiresAt' => (new DateTimeImmutable($is->expiresAt))->modify('+30 minutes')->format(DATE_ATOM), 'reason' => 'Lần hai']);
    $dat($s1 === 200 && $s2 >= 400, "Gia hạn giữ tồn: lần 1 HTTP $s1, lần 2 HTTP $s2.");
    $is = $d($http($m->api('GET', '/issues/' . $is->id), 200));
    $done = $d($http($s->api('POST', '/issues/' . $is->id . '/post-sale', ['expectedVersion' => (int) $is->version, 'expectedAllocationVersion' => (int) $is->allocationVersion]), 200));
    [$h2, $r2] = $tonLo('product_lot_id', $lot);
    $dat($done->status === 'HOAN_THANH' && bccomp(bcsub($h0, $h2, 6), '10', 6) === 0 && $r2 === $r0, "Ghi sổ xuất bán sai: thực {$h0}→$h2, giữ {$r1}→$r2.");
    $dv = $mot('SELECT id, version FROM DotGiaoHang WHERE issue_id=?', [$is->id]);
    $dat($dv !== false, 'Ghi sổ xuất bán không tạo đợt giao.');
    $issueLine = $mot('SELECT id FROM ChiTietPhieuXuat WHERE issue_id=? ORDER BY id DESC LIMIT 1', [$is->id])['id'];
    usleep(1_200_000); // thời điểm giao phải sau posted_at (độ chính xác mili-giây)
    $del = $d($http($s->api('POST', '/deliveries/' . $dv['id'] . '/confirm', ['expectedVersion' => (int) $dv['version'],
        'deliveredAt' => (new DateTimeImmutable('now', new DateTimeZone('UTC')))->format('Y-m-d\TH:i:s.v\Z'),
        'lines' => [['issueLineId' => (string) $issueLine, 'quantityDeliveredBase' => '8']]]), 200));
    $o = $http($c->api('GET', '/orders/' . $order->id), 200);
    $nhoB('donTra', (string) $order->id);
    return "Phiếu xuất bán 10 lon: giữ +10, thực không đổi; gia hạn lần 1 HTTP $s1, lần 2 HTTP $s2; ghi sổ → HOAN_THANH, thực −10, giữ trở lại $r2; giao thành công 8 → đợt giao {$del->status}, đơn {$o->status}.";
});

/* 3. Hàng trả: yêu cầu → tiếp nhận cách ly → QC hàng trả → nhập lại phần đạt */
$case('LUONG-HANGTRA', 'API', function () use ($nguoi, $http, $dat, $d, $mot, $tonLo, &$b) {
    if (!isset($b['donTra'])) throw new ThieuDieuKien('Phụ thuộc LUONG-XUATBAN.');
    $c = $nguoi('customer'); $s = $nguoi('staff'); $q = $nguoi('qc'); $m = $nguoi('manager');
    $dl = $mot('SELECT g.id AS dline, g.issue_line_id, l.product_lot_id, l.unit_id FROM ChiTietGiaoHang g JOIN ChiTietPhieuXuat l ON l.id=g.issue_line_id JOIN PhieuXuatKho i ON i.id=l.issue_id WHERE i.order_id=? ORDER BY g.id DESC LIMIT 1', [$b['donTra']]);
    if ($dl === false) throw new ThieuDieuKien('Không có dòng giao thành công để trả.');
    $line = ['originalDeliveryLineId' => (string) $dl['dline'], 'originalIssueLineId' => (string) $dl['issue_line_id'], 'productLotId' => (string) $dl['product_lot_id']];
    [$sVuot] = $c->api('POST', '/return-requests', ['orderId' => $b['donTra'], 'reason' => 'Trả vượt', 'lines' => [$line + ['quantityBase' => '9']]]);
    $rr = $d($http($c->api('POST', '/return-requests', ['orderId' => $b['donTra'], 'reason' => 'Lon móp khi nhận', 'lines' => [$line + ['quantityBase' => '4']]]), 201));
    if ($rr->status === 'NHAP') $rr = $d($http($c->api('POST', '/return-requests/' . $rr->id . '/submit', ['expectedVersion' => (int) $rr->version]), 200));
    $loc = $mot("SELECT id FROM ViTriLuuKho WHERE warehouse_id=3 AND status='ACTIVE' ORDER BY id LIMIT 1")['id'];
    [$h0] = $tonLo('product_lot_id', (string) $dl['product_lot_id']);
    $rcp = $d($http($s->api('POST', '/return-receptions', ['returnRequestId' => (string) $rr->id, 'warehouseId' => '3', 'expectedVersion' => (int) $rr->version, 'lines' => [[
        'returnLineId' => (string) $rr->lines[0]->id, 'locationId' => (string) $loc, 'productLotId' => (string) $dl['product_lot_id'], 'quantityBase' => '4', 'unitId' => (string) $dl['unit_id']]]]), 201));
    $quar = (string) $mot("SELECT COALESCE(SUM(qty_on_hand),0) AS n FROM TonKho WHERE product_lot_id=? AND quality_bucket='QUARANTINE'", [$dl['product_lot_id']])['n'];
    $dat($tonLo('product_lot_id', (string) $dl['product_lot_id'])[0] === $h0 && bccomp($quar, '4', 6) >= 0, "Tiếp nhận trả: tồn đạt thay đổi hoặc cách ly $quar.");
    $src = (string) $mot('SELECT id FROM ChiTietTiepNhanTra WHERE reception_id=? ORDER BY id LIMIT 1', [$rcp->id])['id'];
    $qc = $d($http($q->api('POST', '/qc/returns', ['sourceId' => (string) $rcp->id, 'lines' => [['sourceLineId' => $src, 'lotId' => (string) $dl['product_lot_id'],
        'quantityInspectedBase' => '4', 'acceptedBase' => '3', 'rejectedBase' => '1', 'batchSequence' => 1, 'rejectionReason' => 'Móp nặng']]]), 201));
    $qc = $d($http($q->api('POST', '/qc/returns/' . $qc->id . '/confirm', ['expectedVersion' => (int) $qc->version]), 200));
    $qcLine = (string) $mot('SELECT id FROM ChiTietQCHangTra WHERE qc_id=?', [$qc->id])['id'];
    // Hàng trả đạt QC (RETURN) nhập về Kho thành phẩm (kho 2); phần cách ly ở kho kiểm soát (kho 3) bị trừ tương ứng.
    $locTP = (string) $mot("SELECT id FROM ViTriLuuKho WHERE warehouse_id=2 AND status='ACTIVE' ORDER BY id LIMIT 1")['id'];
    $rc = $d($http($m->api('POST', '/receipts', ['kind' => 'RETURN', 'warehouseId' => '2', 'sourceQcType' => 'RETURN', 'lines' => [[
        'qcLineId' => $qcLine, 'lotKind' => 'PRODUCT', 'lotId' => (string) $dl['product_lot_id'], 'locationId' => $locTP, 'unitId' => (string) $dl['unit_id'], 'quantity' => '3']],
        'staffIds' => [(string) $mot('SELECT id FROM TaiKhoan WHERE login=?', [VAI_TRO['staff']])['id']]]), 201)); // phân công nhân viên nhập hàng trả
    if ($rc->status !== 'DA_XAC_NHAN') $rc = $d($http($m->api('POST', '/receipts/' . $rc->id . '/confirm-allocation', ['expectedVersion' => (int) $rc->version]), 200));
    $done = $d($http($s->api('POST', '/receipts/' . $rc->id . '/post-return', ['expectedVersion' => (int) $rc->version, 'expectedAllocationVersion' => (int) $rc->allocationVersion]), 200));
    [$h1] = $tonLo('product_lot_id', (string) $dl['product_lot_id']);
    $quar1 = (string) $mot("SELECT COALESCE(SUM(qty_on_hand),0) AS n FROM TonKho WHERE product_lot_id=? AND quality_bucket='QUARANTINE'", [$dl['product_lot_id']])['n'];
    $dat($done->status === 'HOAN_THANH' && bccomp(bcsub($h1, $h0, 6), '3', 6) === 0 && bccomp(bcsub($quar, $quar1, 6), '3', 6) === 0,
        "Nhập lại hàng trả sai: tồn đạt {$h0}→$h1, cách ly {$quar}→$quar1.");
    return "Trả 9 > 8 đã giao → HTTP $sVuot; yêu cầu 4 lon {$rr->status}; tiếp nhận vào cách ly (QUARANTINE $quar), tồn đạt không đổi; QC đạt 3/lỗi 1; nhập lại về Kho thành phẩm → HOAN_THANH, tồn đạt +3, cách ly −3.";
});

/* 4. Kiểm kê: lập → hai lượt đếm độc lập → xác nhận → xác minh chênh lệch → duyệt điều chỉnh */
$case('LUONG-KIEMKE', 'API', function () use ($nguoi, $http, $dat, $d, $mot, $tonLo, $soBut, &$b) {
    if (!isset($b['loTP'])) throw new ThieuDieuKien('Phụ thuộc LUONG-TP.');
    $buoc = 0;
    $http = static function (array $r, int ...$ok) use (&$buoc): mixed {   // như $http của khung nhưng kèm bước và fieldErrors
        $buoc++;
        if (!in_array($r[0], $ok, true)) throw new KhongDat("Bước $buoc HTTP {$r[0]}: " . json_encode($r[1]->error ?? $r[1], JSON_UNESCAPED_UNICODE));
        return $r[1];
    };
    $m = $nguoi('manager'); $k1 = $nguoi('counter'); $k2 = $nguoi('council'); $g = $nguoi('board');
    $lot = $b['loTP']; $loc = $b['viTriTP'];
    $others = (int) $mot("SELECT COUNT(*) AS n FROM TonKho WHERE location_id=? AND qty_on_hand>0 AND NOT (product_lot_id<=>?)", [$loc, $lot])['n'];
    $st = $d($http($m->api('POST', '/stocktakes', ['warehouseId' => '2', 'locationIds' => [$loc], 'counterAccountIds' => [(string) $k1->me->accountId, (string) $k2->me->accountId], 'mode' => 'FROZEN_SCOPE']), 201));
    $st = $d($http($m->api('POST', '/stocktakes/' . $st->id . '/cutoff', ['expectedVersion' => (int) $st->version]), 200));
    $dat($st->status === 'DANG_DEM', 'Chốt kiểm kê không sang DANG_DEM.');
    [$h0] = $tonLo('product_lot_id', $lot);
    $balances = $mot("SELECT COUNT(*) AS n FROM TonKho WHERE location_id=? AND qty_on_hand>0", [$loc])['n'];
    $rows = [];
    $q = Kho\KetNoi::pdo()->prepare("SELECT t.product_lot_id, t.material_lot_id, t.lot_kind, t.quality_bucket, t.qty_on_hand FROM TonKho t WHERE t.location_id=? AND t.qty_on_hand>0");
    $q->execute([$loc]);
    foreach ($q->fetchAll() as $t) {
        $qty = (string) $t['product_lot_id'] === $lot ? bcsub((string) $t['qty_on_hand'], '1', 6) : (string) $t['qty_on_hand']; // đếm thiếu 1 tại đúng vị trí
        $kind = ['P' => 'PRODUCT', 'M' => 'MATERIAL'][$t['lot_kind']] ?? $t['lot_kind'];
        $rows[] = ['locationId' => $loc, 'lotKind' => $kind, 'lotId' => (string) ($t['product_lot_id'] ?? $t['material_lot_id']), 'qualityBucket' => $t['quality_bucket'],
            'condition' => 'Bình thường'] + ($kind === 'PRODUCT' ? ['looseUnits' => $qty, 'packagingVersionId' => (string) $mot(
                'SELECT q.id FROM QuyCachDongGoi q JOIN LoThanhPham l ON l.product_id=q.product_id WHERE l.id=? ORDER BY q.id LIMIT 1', [$t['product_lot_id']])['id']]
                : ['materialQuantityBase' => $qty]);
    }
    foreach ([[1, $k1], [2, $k2]] as [$round, $u]) {
        $st = $d($http($u->api('GET', '/stocktakes/' . $st->id), 200));
        if ($rows === []) throw new ThieuDieuKien('Vị trí kiểm kê không còn tồn để tạo chênh lệch.');
        $res = $u->api('POST', '/stocktakes/' . $st->id . '/counts', ['round' => $round, 'expectedVersion' => (int) $st->version, 'scopeGeneration' => (int) ($st->scopeGeneration ?? 0), 'lines' => $rows]);
        if (!in_array($res[0], [200, 201], true)) throw new KhongDat("Ghi lượt đếm $round HTTP {$res[0]}: " . json_encode($res[1]->error ?? $res[1], JSON_UNESCAPED_UNICODE));
        $cnt = $d($res[1]);
        $st = $d($http($u->api('GET', '/stocktakes/' . $st->id), 200));
        $http($u->api('POST', '/stocktakes/' . $st->id . '/counts/' . $cnt->id . '/submit', ['expectedVersion' => (int) ($cnt->version ?? $st->version)]), 200);
    }
    $st = $d($http($m->api('GET', '/stocktakes/' . $st->id), 200));
    $st = $d($http($k2->api('POST', '/stocktakes/' . $st->id . '/confirm', ['expectedVersion' => (int) $st->version]), 200));
    $v = $mot('SELECT id, version, delta FROM ChiTietKiemKe WHERE stocktake_id=? AND delta<>0 ORDER BY id LIMIT 1', [$st->id]);
    if ($v === false) throw new KhongDat('Xác nhận kiểm kê lệch 1 lon nhưng không sinh dòng chênh lệch (trạng thái ' . $st->status . ').');
    $png = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==';
    $ev = $d($http($m->api('POST', '/evidence', ['warehouseId' => '2', 'stocktakeId' => (string) $st->id, 'fileName' => 'bien-ban-dem-lai.png', 'mediaType' => 'image/png', 'contentBase64' => $png]), 201));
    $http($m->api('POST', '/stocktake-variances/' . $v['id'] . '/verify', ['expectedVersion' => (int) $v['version'], 'reason' => 'Đếm lại xác nhận thiếu 1 lon', 'evidenceIds' => [(string) $ev->id], 'acceptedCountRound' => 2, 'proposeAdjustment' => true]), 200);
    $adj = $mot('SELECT id, version FROM DeNghiDieuChinhTon WHERE stocktake_line_id=? ORDER BY id DESC LIMIT 1', [$v['id']]);
    if ($adj === false) throw new KhongDat('Xác minh có đề nghị điều chỉnh nhưng không tạo đề nghị.');
    $st = $d($http($g->api('GET', '/stocktakes/' . $st->id), 200));
    $http($g->api('POST', '/adjustments/' . $adj['id'] . '/decision', ['expectedVersion' => (int) $adj['version'], 'decision' => 'APPROVE', 'scopeGeneration' => (int) ($st->scopeGeneration ?? 0), 'reason' => 'Đồng ý']), 200);
    [$h1] = $tonLo('product_lot_id', $lot);
    $dat(bccomp(bcsub($h0, $h1, 6), '1', 6) === 0, "Duyệt điều chỉnh: tồn $h0 → $h1 (mong muốn giảm 1).");
    return "Biên bản kiểm kê FROZEN_SCOPE ($balances dòng tồn); 2 lượt đếm độc lập lệch −1 lon; xác nhận sinh chênh lệch; quản lý xác minh + đề nghị; BGĐ duyệt → tồn $h0 → $h1.";
});

$dem = array_count_values(array_column(array_filter($ketQua['ca'], static fn ($k) => str_starts_with($k, 'LUONG-'), ARRAY_FILTER_USE_KEY), 'trangThai'));
echo 'Luồng ghi: ', json_encode($dem, JSON_UNESCAPED_UNICODE), "\n";
