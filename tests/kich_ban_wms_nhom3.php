<?php
declare(strict_types=1);

$stockPayload = static fn (stdClass $doc): array => [
    'expectedVersion' => (int) $doc->version,
    'expectedAllocationVersion' => (int) $doc->allocationVersion,
];
$readStock = static function (string $lotId, string $locationId) use ($mot): string {
    $row = $mot("SELECT qty_on_hand FROM TonKho WHERE material_lot_id=? AND location_id=? AND quality_bucket='DAT'", [$lotId, $locationId]);
    return (string) ($row['qty_on_hand'] ?? '0');
};
$ledgerFor = static fn (string $column, string $id): array => $mot(
    "SELECT COUNT(*) AS n, SUM(quantity_delta) AS delta FROM LichSuBienDongTon
      WHERE $column IN (SELECT id FROM " . ($column === 'receipt_line_id' ? 'ChiTietPhieuNhap WHERE receipt_id=?' : 'ChiTietPhieuXuat WHERE issue_id=?') . ')',
    [$id],
);

$case('UC07-T01', 'API', function () use ($nguoi, $http, $dat, $mot) {
    $manager = $nguoi('manager');
    $loc = $mot("SELECT id FROM ViTriLuuKho WHERE warehouse_id=1 AND code='VITRi-A'");
    $dat($loc !== false, 'Thiếu vị trí kiểm kê mẫu.');
    $counter = $nguoi('counter');
    $payload = [
        'warehouseId' => '1', 'locationIds' => [(string) $loc['id']],
        'counterAccountIds' => [(string) $counter->me->accountId], 'mode' => 'FROZEN_SCOPE',
    ];
    $yesterday = new DateTimeImmutable('yesterday', new DateTimeZone('Asia/Ho_Chi_Minh'));
    $past = $http($manager->api('POST', '/stocktakes', $payload + ['plannedCutoff' => $yesterday->format(DATE_ATOM)]), 422);
    $dat(str_contains(json_encode($past, JSON_THROW_ON_ERROR), 'PLANNED_CUTOFF_IN_PAST'), 'Không trả lỗi ngày dự kiến chốt trong quá khứ.');
    $new = $http($manager->api('POST', '/stocktakes', $payload), 201);
    $draft = $new->data ?? $new;
    $base = '/stocktakes/' . $draft->id;
    $opened = $http($manager->api('POST', $base . '/cutoff', ['expectedVersion' => (int) $draft->version]), 200);
    $live = $opened->data ?? $opened;
    try {
        $dat($live->status === 'DANG_DEM' && $live->snapshots !== [] && $live->scopeGeneration > 0
            && $mot('SELECT id FROM KhoaViTriKiemKe WHERE stocktake_id=? AND location_id=?', [$live->id, $loc['id']]) !== false,
            'Chốt kiểm kê thiếu snapshot hoặc khóa vị trí.');
    } finally {
        $http($manager->api('POST', $base . '/cancel', [
            'expectedVersion' => (int) $live->version, 'scopeGeneration' => (int) $live->scopeGeneration, 'reason' => 'Kết thúc ca kiểm thử',
        ]), 200);
    }
    $dat($mot('SELECT id FROM KhoaViTriKiemKe WHERE stocktake_id=?', [$live->id]) === false, 'Hủy chưa mở khóa vị trí.');
    return 'Chặn ngày dự kiến chốt trong quá khứ; chốt snapshot, khóa đúng vị trí, hủy và xác minh vị trí đã được mở khóa.';
});

/* UC22: xưởng lập + gửi yêu cầu cấp NL từ KHSX đã duyệt, quản lý kho phân công nhân viên (dựng nguồn cho UC23). */
$case('UC22-T02', 'API', function () use ($nguoi, $http, $dat, $mot) {
    $w = $nguoi('workshop');
    $chosen = null;
    foreach ($http($w->api('GET', '/lookups/plan-lines'), 200)->data as $line) {
        $ok = $line->demands !== [];
        foreach ($line->demands as $d) $ok = $ok && bccomp((string) $d->remainingBase, '0', 6) > 0 && bccomp((string) $d->requestedBase, '0', 6) === 0;
        if ($ok) { $chosen = $line; break; }
    }
    if ($chosen === null) throw new ThieuDieuKien('Không có phân công KHSX đã duyệt còn đủ toàn bộ nhu cầu để lập yêu cầu.');
    $reserved = (string) $mot('SELECT COALESCE(SUM(qty_reserved),0) AS n FROM TonKho')['n'];
    $lines = array_map(static fn ($d) => ['demandId' => (string) $d->id, 'materialId' => (string) $d->materialId, 'quantityBase' => (string) $d->remainingBase], $chosen->demands);
    $r = $http($w->api('POST', '/material-requests', ['planLineId' => (string) $chosen->id, 'lines' => $lines, 'notes' => 'Kiểm thử sau chuyển MySQL']), 201);
    $req = $r->data ?? $r;
    $dat($req->status === 'NHAP' && count($req->lines) === count($lines), 'Yêu cầu nháp sai trạng thái/số dòng.');
    foreach ($req->lines as $i => $l) $dat(bccomp((string) $l->quantityBase, $lines[$i]['quantityBase'], 6) === 0, 'Lượng dòng yêu cầu lệch snapshot.');
    $s = $http($w->api('POST', '/material-requests/' . $req->id . '/submit', ['expectedVersion' => (int) $req->version]), 200);
    $sent = $s->data ?? $s;
    $dat($sent->status === 'DA_GUI', 'Gửi yêu cầu không sang DA_GUI.');
    $m = $nguoi('manager');
    $staff = $nguoi('staff');
    $http($m->api('POST', '/material-requests/' . $req->id . '/assign', ['expectedVersion' => (int) $sent->version, 'warehouseId' => '1', 'staffIds' => [(string) $staff->me->accountId]]), 200);
    $seen = false;
    foreach ($http($staff->api('GET', '/material-assignments'), 200)->data as $a) $seen = $seen || (string) ($a->requestId ?? $a->id) === (string) $req->id;
    $dat($seen, 'Nhân viên được giao không thấy phiếu trong hàng đợi.');
    $dat((string) $mot('SELECT COALESCE(SUM(qty_reserved),0) AS n FROM TonKho')['n'] === $reserved, 'Lập/gửi/phân công yêu cầu đã giữ tồn.');
    return 'Yêu cầu ' . $req->code . ' ' . count($lines) . ' dòng đúng snapshot: NHAP → DA_GUI; quản lý phân công nhanvienkho01 kho 1, nhân viên thấy trong hàng đợi; tổng giữ tồn không đổi.';
});

$case('UC23-T01', 'API + Form', function () use ($nguoi, $http, $dat, $mot, $stockPayload, $readStock, $ledgerFor, $fixture, $dangNhapFixture) {
    $manager = $nguoi('manager');
    $staff = $nguoi('staff');
    $row = $mot("SELECT TOP (1) r.id FROM PhieuXuatKhoNguyenLieu r
        JOIN PhanCongCapNguyenLieu a ON a.request_id=r.id
        WHERE r.status='DA_GUI' AND a.staff_id=? AND a.warehouse_id=1
        AND NOT EXISTS(SELECT 1 FROM PhieuXuatKho i WHERE i.material_request_id=r.id AND i.status='HOAN_THANH')
        ORDER BY r.id", [$staff->me->accountId]);
    if (!$row) throw new ThieuDieuKien('Thiếu yêu cầu xưởng DA_GUI đã phân công và có thể lập phiếu xuất.');
    $id = (string) $row['id'];
    $unfinished = $mot("SELECT TOP (1) id,version FROM PhieuXuatKho
        WHERE material_request_id=? AND status IN ('NHAP','DA_PHAN_BO','DA_XAC_NHAN') ORDER BY id DESC", [$id]);
    if ($unfinished) {
        $http($manager->api('POST', '/issues/' . $unfinished['id'] . '/cancel', [
            'expectedVersion' => (int) $unfinished['version'], 'reason' => 'Bắt đầu lại ca kiểm thử nhập xuất kho',
        ]), 200);
    }
    $source = $http($manager->api('GET', "/material-requests/$id/issue-suggestions?warehouseId=1"), 200)->data;
    if ($source->shortages !== [] || $source->lines === []) throw new ThieuDieuKien('Thiếu tồn khả dụng để xuất theo nguồn mẫu.');
    $lines = [];
    $before = [];
    foreach ($source->lines as $line) {
        $key = $line->lotId . ':' . $line->locationId;
        $before[$key] ??= ['id' => $line->balanceId, 'stock' => $readStock($line->lotId, $line->locationId), 'quantity' => '0'];
        $before[$key]['quantity'] = bcadd($before[$key]['quantity'], $line->quantity, 6);
        $lines[] = array_intersect_key((array) $line, array_flip(['sourceLineId', 'lotKind', 'lotId', 'locationId', 'unitId', 'quantity']));
    }
    $new = $http($manager->api('POST', '/issues', ['kind' => 'MATERIAL', 'sourceId' => $id, 'warehouseId' => '1', 'lines' => $lines]), 201);
    $live = $new->data ?? $new;
    $dat($live->status === 'DA_XAC_NHAN', 'Lập phiếu xuất nguyên liệu chưa gửi cho nhân viên.');
    $base = '/issues/' . $live->id;
    foreach ($before as $key => $entry) {
        [$lot, $loc] = explode(':', $key);
        $reserved = $mot('SELECT qty_reserved FROM TonKho WHERE id=?', [$entry['id']]);
        $dat(bccomp($readStock($lot, $loc), $entry['stock'], 6) === 0 && bccomp($reserved['qty_reserved'], $entry['quantity'], 6) >= 0,
            'Gửi phiếu đã trừ tồn vật lý hoặc giữ tồn không đủ.');
    }
    $workshop = $nguoi('workshop');
    $requestPath = '/material-requests/' . $id;
    $detailPath = '/material-requests?op=materialRequests.read&id=' . $id;
    $confirmPath = $requestPath . '/confirm-receipt';
    $waiting = 'CHO_XAC_NHAN_NGUYEN_LIEU';
    $queuePath = '/material-requests?status=' . $waiting;
    $countQueue = static function () use ($http, $workshop, $queuePath): int {
        return (int) $http($workshop->api('GET', $queuePath), 200)->meta->total;
    };
    $beforeQueue = $countQueue();
    $unposted = $http($workshop->api('GET', $requestPath), 200);
    $dat($unposted->receiptStatus === null && $unposted->deliveries === [], 'Yêu cầu xuất hiện ở xưởng trước khi kho ghi sổ.');
    $confirmBody = ['issueId' => $live->id, 'expectedVersion' => (int) $unposted->version];
    $http($workshop->api('POST', $confirmPath, $confirmBody), 409);
    $http($manager->api('POST', $confirmPath, $confirmBody), 403);
    $post = $http($staff->api('POST', $base . '/post-material', $stockPayload($live)), 200);
    $done = $post->data ?? $post;
    $dat($done->status === 'HOAN_THANH', 'Phiếu xuất chưa hoàn thành.');
    foreach ($before as $key => $entry) {
        [$lot, $loc] = explode(':', $key);
        $dat(bccomp($readStock($lot, $loc), bcsub($entry['stock'], $entry['quantity'], 6), 6) === 0, 'Tồn xuất sai.');
    }
    $entry = $ledgerFor('issue_line_id', $done->id);
    $dat((int) $entry['n'] === count($lines), 'Số bút toán xuất không khớp dòng phiếu.');
    $http($staff->api('POST', $base . '/post-material', $stockPayload($live)), 409);
    $dat($ledgerFor('issue_line_id', $done->id) === $entry, 'Ghi sổ phiếu xuất hai lần.');
    $pending = $http($workshop->api('GET', $requestPath), 200);
    $dat($pending->receiptStatus === $waiting && count($pending->deliveries) === 1
        && $pending->deliveries[0]->code === $done->code && $pending->deliveries[0]->receivedAt === null
        && $countQueue() === $beforeQueue + 1, 'Thiếu phiếu bàn giao hoặc số chờ xác nhận của xưởng.');
    [$badgeStatus, $badges] = $workshop->http('GET', '/work-queue-counts', null, true);
    $dat($badgeStatus === 200 && end($badges->counts->{'/material-requests'}) === $beforeQueue + 1,
        'Menu xưởng chưa đếm phiếu chờ xác nhận.');
    $detail = $http($workshop->mo($detailPath), 200);
    $dat($detail->co('Xác nhận đã nhận nguyên liệu') && $detail->co($done->code), 'Chi tiết phiếu thiếu thông tin bàn giao hoặc nút xác nhận.');
    $outside = $dangNhapFixture($fixture('ngoai-xuong-nhan-nl', ['materialRequests.read', 'materialRequests.submit']));
    $confirmBody['expectedVersion'] = (int) $pending->version;
    $http($outside->api('POST', $confirmPath, $confirmBody), 403);
    $confirmForm = '/material-requests?op=materialRequests.confirmReceipt&id=' . $id . '&issueId=' . $live->id;
    $saved = $http($workshop->guiForm($confirmForm, ['params' => ['id' => $id], 'body' => $confirmBody]), 303);
    $dat(str_contains($saved->viTri() ?? '', 'op=materialRequests.read'), 'Lưu xác nhận chưa quay về chi tiết.');
    $received = $http($workshop->api('GET', $requestPath), 200);
    $dat($received->receiptStatus === 'DA_NHAN_NGUYEN_LIEU' && $received->deliveries[0]->receivedAt !== null
        && $countQueue() === $beforeQueue
        && $http($workshop->mo($detailPath), 200)->co('Đã nhận nguyên liệu'), 'Trạng thái nhận và hàng chờ chưa cập nhật.');
    $http($workshop->api('POST', $confirmPath, $confirmBody), 409);
    foreach ($before as $key => $stock) {
        [$lot, $loc] = explode(':', $key);
        $dat(bccomp($readStock($lot, $loc), bcsub($stock['stock'], $stock['quantity'], 6), 6) === 0, 'Xưởng xác nhận làm đổi tồn.');
    }
    $dat($ledgerFor('issue_line_id', $done->id) === $entry, 'Xưởng xác nhận làm đổi bút toán xuất.');
    return 'Quản lý gửi và giữ tồn, nhân viên ghi sổ trừ đúng một lần. Xưởng thấy số chờ, xác nhận đúng phạm vi và chuyển sang Đã nhận nguyên liệu; lần xác nhận lặp bị chặn.';
});

$case('UC21-T01', 'API', function () use ($nguoi, $http, $dat, $mot, $day, $stockPayload, $readStock, $ledgerFor, $tagMa) {
    $purchase = $mot("SELECT TOP (1) p.id,l.id AS line_id,l.unit_id,l.material_id,v.location_id
        FROM DonMuaNguyenLieu p JOIN ChiTietDonMuaNguyenLieu l ON l.purchase_id=p.id
        JOIN ViTriNguyenLieuDuocPhep v ON v.material_id=l.material_id
        JOIN ViTriLuuKho d ON d.id=v.location_id AND d.warehouse_id=1 AND d.status='ACTIVE'
        WHERE p.status='DA_DUYET' AND l.qty_base>=1
        AND NOT EXISTS(SELECT 1 FROM ChiTietGiaoNL g WHERE g.purchase_line_id=l.id)
        ORDER BY p.id DESC,l.id,v.location_id");
    if (!$purchase) throw new ThieuDieuKien('Thiếu PO đã duyệt có dòng vật tư được phép nhập vào kho test.');
    $manager = $nguoi('manager');
    $staff = $nguoi('staff');
    $qcUser = $nguoi('qc');
    $lotResponse = $http($manager->api('POST', '/material-lots', [
        'code' => $tagMa . '-NL-' . bin2hex(random_bytes(3)),
        'itemId' => (string) $purchase['material_id'], 'manufacturedOn' => $day->format('Y-m-d'),
        'expiresOn' => $day->modify('+60 days')->format('Y-m-d'),
    ]), 201);
    $lot = $lotResponse->data ?? $lotResponse;
    $location = (string) $purchase['location_id'];
    $before = $readStock($lot->id, $location);
    $delivery = $http($staff->api('POST', '/purchases/' . $purchase['id'] . '/deliveries', [
        'warehouseId' => '1', 'lines' => [[
            'purchaseLineId' => (string) $purchase['line_id'], 'lotId' => $lot->id, 'quantityReceivedBase' => '1',
        ]],
    ]), 201);
    $delivery = $delivery->data ?? $delivery;
    $qc = $http($qcUser->api('POST', '/qc/materials', ['sourceId' => $delivery->id, 'lines' => [[
        'sourceLineId' => $delivery->lines[0]->id, 'lotId' => $lot->id, 'quantityInspectedBase' => '1',
        'acceptedBase' => '1', 'rejectedBase' => '0', 'batchSequence' => 1,
    ]]]), 201);
    $qc = $qc->data ?? $qc;
    $confirmed = $http($qcUser->api('POST', "/qc/materials/{$qc->id}/confirm", ['expectedVersion' => (int) $qc->version]), 200);
    $confirmed = $confirmed->data ?? $confirmed;
    // Từ 03/12/2026: phiếu nhập nguyên liệu phải chọn nhân viên; lập xong là gửi ngay cho nhân viên (DA_XAC_NHAN).
    $staffId = (string) $mot('SELECT id FROM TaiKhoan WHERE login=?', [VAI_TRO['staff']])['id'];
    $received = $http($manager->api('POST', '/receipts', ['kind' => 'MATERIAL', 'warehouseId' => '1', 'staffIds' => [$staffId], 'lines' => [[
        'qcLineId' => $confirmed->lines[0]->id, 'lotKind' => 'MATERIAL', 'lotId' => $lot->id, 'locationId' => $location,
        'unitId' => (string) $purchase['unit_id'], 'quantity' => '1',
    ]]]), 201);
    $confirmedReceipt = $received->data ?? $received;
    $base = '/receipts/' . $confirmedReceipt->id;
    $dat($confirmedReceipt->status === 'DA_XAC_NHAN' && in_array($staffId, $confirmedReceipt->staffIds ?? [], true), 'Phiếu nhập nguyên liệu chưa được gửi cho nhân viên được chọn.');
    $dat($readStock($lot->id, $location) === $before, 'Tồn thay đổi trước khi ghi sổ nhập.');
    $posted = $http($staff->api('POST', $base . '/post-material', $stockPayload($confirmedReceipt)), 200);
    $posted = $posted->data ?? $posted;
    $entry = $ledgerFor('receipt_line_id', $posted->id);
    $dat($posted->status === 'HOAN_THANH' && bccomp($readStock($lot->id, $location), bcadd($before, '1', 6), 6) === 0
        && (int) $entry['n'] === 1 && bccomp($entry['delta'], '1', 6) === 0, 'Tồn hoặc sổ nhập chưa khớp.');
    $http($staff->api('POST', $base . '/post-material', $stockPayload($confirmedReceipt)), 409);
    $dat($ledgerFor('receipt_line_id', $posted->id) === $entry, 'Ghi sổ phiếu nhập hai lần.');
    return 'Đăng ký hàng từ PO, xác nhận QC, điều phối và ghi sổ một lần; tồn và ledger tăng đúng 1 đơn vị.';
});

$case('UC05-T07', 'Form', function () use ($nguoi, $http, $dat) {
    $customer = $nguoi('customer');
    $page = $http($customer->mo('/'), 200);
    $dat(!$page->co('Tổng quan kho'), 'Khách hàng thấy menu báo cáo kho.');
    $http($customer->mo('/dashboard'), 403);
    $http($customer->api('GET', '/reports/inventory'), 403);
    return 'Menu kho ẩn với khách hàng; URL báo cáo và API từ chối HTTP 403.';
});

$case('MYSQL-REPORT', 'Form/API', function () use ($nguoi, $http, $dat, $day) {
    $manager = $nguoi('manager');
    $http($manager->mo('/reports'), 200);
    $inv = $http($manager->api('GET', '/inventory?warehouseId=1&page=1&pageSize=5'), 200);
    $dat($inv->data !== [], 'Tra cứu tồn không trả dữ liệu trong kho 1.');
    $date = $day->format('Y-m-d');
    $report = $http($manager->api('GET', '/reports/movements?warehouseId=1&from=' . $date . '&to=' . $date), 200);
    $dat(is_array($report->data), 'Báo cáo biến động không trả danh sách.');
    return 'Trang báo cáo, tra cứu tồn theo kho và lọc biến động theo ngày chạy qua truy vấn đã chuyển đổi.';
});
