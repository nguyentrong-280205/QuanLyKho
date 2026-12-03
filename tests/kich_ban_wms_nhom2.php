<?php
declare(strict_types=1);

/* Nhóm 2: UC11, UC02, UC03, UC26, UC27 — đơn hàng, kế hoạch, mua hàng. Thao tác chính qua HTML Form. */

$skuThung = static function (NguoiDungThu $customer) use ($http): array {
    foreach ($http($customer->api('GET', '/lookups/products'), 200)->data as $p) {
        if ($p->code !== 'TP001') continue;
        foreach ($p->packaging as $pk) if ($pk->unitCode === 'CARTON' && bccomp($pk->unitsPerPack, '24', 6) === 0) return [$p, $pk];
    }
    throw new ThieuDieuKien('Không có TP001 bán theo thùng 24.');
};
$taoDon = static function (NguoiDungThu $c, int $thung, int $ngay, array $over = []) use ($http, $day, $skuThung): stdClass {
    [$p, $pk] = $skuThung($c);
    $form = $http($c->mo('/orders?op=orders.create'), 200);
    preg_match('/name="body\[deliveryAddress\]"[^>]*>([^<]*)</', $form->html, $addr);
    preg_match('/name="body\[recipient\]"[^>]*value="([^"]*)"/', $form->html, $rec);
    preg_match('/name="body\[recipientPhone\]"[^>]*value="([^"]*)"/', $form->html, $tel);
    [$csrf, $key] = $form->bieuMau();
    $body = array_replace(['dueDate' => $day->modify("+$ngay days")->format('Y-m-d'),
        'deliveryAddress' => html_entity_decode($addr[1] ?? '') ?: 'Địa chỉ kiểm thử', 'recipient' => html_entity_decode($rec[1] ?? '') ?: 'Người nhận',
        'recipientPhone' => ($tel[1] ?? '') ?: '0900000001',
        'lines' => [['productId' => $p->id, 'unitId' => $pk->unitId, 'packagingVersionId' => $pk->id, 'quantity' => (string) $thung]]], $over);
    $r = $c->gui('/orders?op=orders.create', ['_csrf' => $csrf, '_key' => $key, 'body' => $body]);
    if ($r->status !== 303) throw new KhongDat('Tạo đơn qua form HTTP ' . $r->status . ' ' . $r->canhBao());
    $row = $http($c->api('GET', '/orders?page=1&pageSize=1&status=NHAP'), 200)->data[0] ?? throw new KhongDat('Không thấy đơn nháp.');
    return $http($c->api('GET', '/orders/' . $row->id), 200);
};
$xacNhanDon = static fn (NguoiDungThu $c, stdClass $order): Trang => $c->guiForm('/orders?op=orders.submit&id=' . $order->id, ['body' => ['expectedVersion' => (string) $order->version]]);
// Từ commit 85e0046: khách đặt hàng → CHO_XAC_NHAN; giám đốc xác nhận → XAC_NHAN.
$giamDocXacNhan = static function (stdClass $order) use ($nguoi, $http): stdClass {
    $b = $nguoi('board');
    $o = $http($b->api('GET', '/orders/' . $order->id), 200);
    $http($b->api('POST', '/orders/' . $order->id . '/confirm', ['expectedVersion' => (int) $o->version]), 200);
    return $http($b->api('GET', '/orders/' . $order->id), 200);
};
$donXacNhanMoi = static function (int $thung, int $ngay) use ($nguoi, $taoDon, $xacNhanDon, $giamDocXacNhan, $http): stdClass {
    $c = $nguoi('customer');
    $o = $taoDon($c, $thung, $ngay);
    $http($xacNhanDon($c, $o), 303);
    $giamDocXacNhan($http($c->api('GET', '/orders/' . $o->id), 200));
    return $http($c->api('GET', '/orders/' . $o->id), 200);
};
$lapKeHoach = static function (NguoiDungThu $p, string $orderId, string $qty, array $dates, ?callable $sua = null, string $op = 'plans.create', array $params = []) use ($http, $with): array {
    $ctx = $http($p->api('GET', $with('/production-plans/order-context/' . $orderId, $dates + ($params ? ['editPlanId' => $params['id']] : []))), 200);
    $ctx = $ctx->data ?? $ctx;
    $line = $ctx->order->lines[0] ?? null;
    if ($line === null || $line->workshops === [] || $line->boms === []) throw new ThieuDieuKien('Đơn thiếu xưởng sẵn sàng hoặc định mức cho ngày thử.');
    $bom = $line->boms[array_key_last($line->boms)];
    $materials = [];
    foreach ($bom->materials as $m) {
        if ($m->status === 'ACTIVE' && $m->unitValid) {
            $materials[] = ['materialId' => (string) $m->materialId, 'unitId' => (string) $m->unitId,
                'quantityBase' => Kho\SoThapPhan::demand($qty, $m->quantityPerOutputBase, $bom->outputQuantityBase, $m->discrete)];
        }
    }
    $body = $dates + ['orderId' => $orderId, 'lines' => [['orderLineId' => (string) $line->id, 'productId' => (string) $line->productId,
        'workshopId' => (string) $line->workshops[0]->id, 'bomVersionId' => (string) $bom->id, 'quantityBase' => $qty, 'materials' => $materials] + $dates]];
    if ($sua) $body = $sua($body, $line);
    $form = $http($p->mo($with('/production-plans', ['op' => $op, 'orderId' => $orderId] + $dates + $params)), 200);
    [$csrf, $key] = $form->bieuMau();
    $r = $p->gui($with('/production-plans', ['op' => $op] + $params), ['_csrf' => $csrf, '_key' => $key, 'body' => $body] + ($params ? ['params' => ['id' => $params['id']]] : []));
    return [$r, $body, $line, $form];
};
$keHoachMoiNhat = static function (NguoiDungThu $p, string $orderId) use ($http): ?stdClass {
    foreach ($http($p->api('GET', '/production-plans?page=1&pageSize=50'), 200)->data as $row) {
        if ((string) $row->orderId === $orderId) return $http($p->api('GET', '/production-plans/' . $row->id), 200);
    }
    return null;
};
$quyetDinh = static function (NguoiDungThu $u, string $page, string $op, stdClass $doc, string $decision, string $reason = '') use ($with): Trang {
    $path = $with('/' . $page, ['op' => $op, 'id' => $doc->id, 'version' => $doc->version, 'decision' => $decision]);
    return $u->guiForm($path, ['params' => ['id' => $doc->id], 'body' => ['expectedVersion' => (string) $doc->version, 'decision' => $decision]
        + ($reason !== '' || $decision === 'REJECT' ? ['reason' => $reason] : [])]);
};
$guiDuyetPo = static fn (NguoiDungThu $b, stdClass $p): Trang => $b->guiForm('/purchases?op=purchases.submit&id=' . $p->id . '&version=' . $p->version,
    ['params' => ['id' => $p->id], 'body' => ['expectedVersion' => (string) $p->version]]);
$planDates = ['startDate' => $day->modify('+1 day')->format('Y-m-d'), 'endDate' => $day->modify('+1 day')->format('Y-m-d')];
$demNhuCau = static fn (string $planId): int => (int) $mot('SELECT COUNT(*) n FROM NhuCauNguyenLieuKHSX n JOIN ChiTietKeHoachSanXuat l ON l.id=n.plan_line_id WHERE l.plan_id=?', [$planId])['n'];
$khoiPhuc = static fn (string $role, string $path, ?string $id) => $id === null ? null : $http($nguoi($role)->api('GET', $path . $id), 200);

/* ---------------- UC11 ---------------- */
$donNhap = $khoiPhuc('customer', '/orders/', $nhoLai('donNhap'));
$donXacNhan = $khoiPhuc('customer', '/orders/', $nhoLai('donXacNhan'));
$case('UC11-T01', 'Form', function () use ($nho, $nguoi, $taoDon, $mot, $dat, &$donNhap, $ghiDuLieuThu) {
    $c = $nguoi('customer');
    $form = $c->mo('/orders?op=orders.create');
    $dat(preg_match('/name="body\[recipientPhone\]"[^>]*value="[^"]+"/', $form->html) === 1, 'Form không tự điền điện thoại hồ sơ.');
    $donNhap = $taoDon($c, 2, 7);
    $nho('donNhap', (string) $donNhap->id);
    $ghiDuLieuThu('Đơn hàng ' . $donNhap->code . ' (khách khach01)');
    $base = $mot('SELECT qty_base FROM ChiTietDonHang WHERE id=?', [$donNhap->lines[0]->id])['qty_base'];
    $dat($donNhap->status === 'NHAP' && bccomp((string) $base, '48', 6) === 0 && (string) $donNhap->customerId === (string) $c->me->customerId, 'Đơn nháp sai trạng thái/khách/lượng cơ sở (' . $base . ').');
    return 'Form tự điền hồ sơ giao; lưu → đơn ' . $donNhap->code . ' NHAP, đúng khách, 2 thùng = 48 lon cơ sở, giao ' . $donNhap->dueDate . '.';
});
$case('UC11-T02', 'Form', function () use ($nguoi, $taoDon, $mot, $db, $dat, $http) {
    $c = $nguoi('customer');
    $id = $c->me->customerId;
    $old = $mot('SELECT phone FROM KhachHang WHERE id=?', [$id]);
    $db->prepare('UPDATE KhachHang SET phone=NULL WHERE id=?')->execute([$id]);
    try {
        $form = $http($c->mo('/orders?op=orders.create'), 200);
        $dat(preg_match('/name="body\[recipientPhone\]"[^>]*value=""/', $form->html) === 1 && preg_match('/name="body\[recipient\]"[^>]*value="[^"]+"/', $form->html) === 1, 'Tự điền hồ sơ thiếu SĐT không đúng.');
        $order = $taoDon($c, 1, 7, ['recipientPhone' => '0900000001']);
        $dat($order->recipientPhone === '0900000001', 'Không lưu SĐT bổ sung.');
        return 'Hồ sơ thiếu SĐT: người nhận/địa chỉ tự điền, ô SĐT trống; bổ sung 0900000001 và lưu → đơn ' . $order->code . '.';
    } finally {
        $db->prepare('UPDATE KhachHang SET phone=? WHERE id=?')->execute([$old['phone'], $id]);
    }
}, 'Tạm đặt KhachHang.phone=NULL cho khách test rồi trả lại giá trị cũ sau ca.');
$case('UC11-T03', 'Form', function () use ($nguoi, $taoDon, $http, $dat, $tagMa) {
    $c = $nguoi('customer');
    $addr = 'Địa chỉ riêng của đơn ' . $tagMa;
    $order = $taoDon($c, 1, 7, ['deliveryAddress' => $addr]);
    $def = $http($c->api('GET', '/orders/delivery-defaults'), 200);
    $def = $def->data ?? $def;
    $dat($order->deliveryAddress === $addr && $def->deliveryAddress !== $addr, 'Địa chỉ đơn/hồ sơ không tách riêng.');
    return 'Đơn ' . $order->code . ' lưu địa chỉ B; hồ sơ vẫn "' . $def->deliveryAddress . '".';
});
$case('UC11-T04', 'Form', function () use ($nguoi, $taoDon, $http, $dat, $day) {
    $c = $nguoi('customer');
    $before = $http($c->api('GET', '/orders?page=1&pageSize=1'), 200)->meta->total;
    $msg = '';
    try {
        $taoDon($c, 1, 6);
        throw new KhongDat('Đơn giao D+6 vẫn được tạo.');
    } catch (KhongDat $e) {
        if (str_contains($e->getMessage(), 'vẫn được tạo')) throw $e;
        $msg = $e->getMessage();
    }
    $after = $http($c->api('GET', '/orders?page=1&pageSize=1'), 200)->meta->total;
    $form = $http($c->mo('/orders?op=orders.create'), 200)->html;
    $dat($after === $before && str_contains($form, 'min="' . $day->modify('+7 days')->format('Y-m-d') . '"'), 'Không chặn hoặc không hiện ngày sớm nhất.');
    return 'Gửi D+6: ' . $msg . '; số đơn không đổi; ô ngày có min = D+7.';
});
$case('UC11-T05', 'Form', function () use ($nho, $nguoi, $http, $dat, $xacNhanDon, $giamDocXacNhan, &$donNhap, &$donXacNhan) {
    if ($donNhap === null) throw new ThieuDieuKien('Phụ thuộc UC11-T01.');
    $c = $nguoi('customer');
    $est = $donNhap->estimatedTotalAmount ?? null;
    $http($xacNhanDon($c, $donNhap), 303);
    $daDat = $http($c->api('GET', '/orders/' . $donNhap->id), 200);
    $line = $daDat->lines[0];
    $dat($daDat->status === 'CHO_XAC_NHAN' && $line->unitPrice !== null && bccomp($daDat->totalAmount, (string) $est, 0) === 0, 'Đặt hàng không chốt tiền theo giá hiệu lực hoặc sai trạng thái chờ xác nhận.');
    $giamDocXacNhan($daDat);
    $donXacNhan = $http($c->api('GET', '/orders/' . $donNhap->id), 200);
    $nho('donXacNhan', (string) $donXacNhan->id);
    $dat($donXacNhan->status === 'XAC_NHAN', 'Giám đốc xác nhận nhưng đơn không sang XAC_NHAN.');
    return 'Khách đặt hàng qua form → CHO_XAC_NHAN, đơn giá ' . $line->unitPrice . ', tổng ' . $daDat->totalAmount . ' VND (bằng tạm tính); giám đốc xác nhận → XAC_NHAN.';
});
$case('UC11-T06', 'Form', function () use ($nguoi, $taoDon, $http, $db, $dat, $xacNhanDon, $day) {
    $c = $nguoi('customer');
    $order = $taoDon($c, 1, 7);
    $db->prepare('UPDATE DonHang SET due_date=? WHERE id=?')->execute([$day->modify('+6 days')->format('Y-m-d'), $order->id]);
    $order = $http($c->api('GET', '/orders/' . $order->id), 200);
    $r = $xacNhanDon($c, $order);
    $after = $http($c->api('GET', '/orders/' . $order->id), 200);
    $dat($r->status !== 303 && $after->status === 'NHAP', 'Xác nhận đơn giao còn 6 ngày không bị chặn (HTTP ' . $r->status . ').');
    return 'Đơn nháp giao còn 6 ngày: xác nhận → HTTP ' . $r->status . ' "' . $r->canhBao() . '"; vẫn NHAP.';
}, 'Mô phỏng "sang D+1" bằng UPDATE DonHang SET due_date = D+6 cho chính đơn nháp của ca.');
$case('UC11-T07', 'Form', function () use ($fixture, $dangNhapFixture, $http, $dat, &$donNhap) {
    if ($donNhap === null) throw new ThieuDieuKien('Phụ thuộc UC11-T01.');
    $b = $dangNhapFixture($fixture('khachb', 'UC01_DEMO_customer', [], [], 'moi'));
    $list = $http($b->mo('/orders?q=' . urlencode($donNhap->code)), 200)->html;
    $open = $b->mo('/orders?op=orders.read&id=' . $donNhap->id)->status;
    $dat(!preg_match('~<td[^>]*>\s*' . preg_quote($donNhap->code, '~') . '~', $list) && in_array($open, [403, 404], true), "Khách B thấy hoặc mở được đơn A (HTTP $open).");
    return "Khách B: tìm mã {$donNhap->code} không có dòng; mở thẳng chi tiết → HTTP $open.";
}, 'Fixture khách B (khách hàng mới + tài khoản) tạo trong quan_ly_kho_test.');
$case('UC11-T08', 'Trình duyệt', fn () => $trinhDuyet('UC11-T08'));

/* ---------------- UC02 ---------------- */
$plan = $khoiPhuc('planner', '/production-plans/', $nhoLai('plan'));
$case('UC02-T02', 'Form', function () use ($nguoi, $taoDon, $http, $dat, &$donXacNhan) {
    if ($donXacNhan === null) throw new ThieuDieuKien('Phụ thuộc UC11-T05.');
    $draft = $taoDon($nguoi('customer'), 1, 8);
    $opts = $http($nguoi('planner')->mo('/production-plans?op=plans.create'), 200)->luaChon('orderId');
    $dat(isset($opts[$donXacNhan->id]) && !isset($opts[$draft->id]), 'Ô chọn đơn chứa đơn nháp hoặc thiếu đơn đã xác nhận.');
    return 'Ô chọn đơn có ' . $donXacNhan->code . ' (XAC_NHAN), không có đơn nháp ' . $draft->code . '.';
});
$case('UC02-T03', 'Form', function () use ($nguoi, $http, $dat, $with, $mot, $planDates, &$donXacNhan) {
    if ($donXacNhan === null) throw new ThieuDieuKien('Phụ thuộc UC11-T05.');
    $sql = 'SELECT SUM(qty_on_hand) a, SUM(qty_reserved) b, (SELECT COUNT(*) FROM DatGiuTon) c FROM TonKho';
    $before = $mot($sql);
    $html = $http($nguoi('planner')->mo($with('/production-plans', ['op' => 'plans.create', 'orderId' => $donXacNhan->id] + $planDates)), 200)->html;
    $after = $mot($sql);
    $dat(str_contains($html, $donXacNhan->code) && str_contains($html, 'TP001') && str_contains($html, 'Nguyên vật liệu và tồn kho'), 'Ngữ cảnh đơn/SKU/vật tư không hiện.');
    $dat($before == $after, 'Xem trước làm đổi tồn hoặc giữ tồn.');
    return 'Form hiện đơn, SKU TP001, lượng và bảng nhu cầu vật tư; tổng tồn/giữ/đặt giữ không đổi.';
});
$case('UC02-T01', 'Form', function () use ($nho, $nguoi, $lapKeHoach, $keHoachMoiNhat, $http, $dat, $planDates, &$donXacNhan, &$plan, $ghiDuLieuThu) {
    if ($donXacNhan === null) throw new ThieuDieuKien('Phụ thuộc UC11-T05.');
    $p = $nguoi('planner');
    [$r, $body] = $lapKeHoach($p, (string) $donXacNhan->id, '24', $planDates);
    $http($r, 303);
    $plan = $keHoachMoiNhat($p, (string) $donXacNhan->id);
    $nho('plan', $plan ? (string) $plan->id : null);
    $dat($plan !== null && $plan->status === 'CHO_DUYET', 'Không thấy KHSX Chờ duyệt.');
    $l = $plan->lines[0];
    $dat((string) $l->workshopId === $body['lines'][0]['workshopId'] && bccomp($l->quantityBase, '24', 6) === 0 && $l->startDate === $planDates['startDate'], 'Dòng KHSX lưu sai.');
    $ghiDuLieuThu('Kế hoạch ' . $plan->code);
    return 'Form lập KHSX → 303; ' . $plan->code . ' CHO_DUYET, dòng đơn ' . $l->orderLineId . ', xưởng ' . $l->workshopName . ', 24 lon, lịch ' . $l->startDate . '.';
}, 'Đơn 2 thùng (48 lon) phân công 24 lon thay cho 2.000/1.200 lon của dữ liệu mẫu.');
$case('UC02-T05', 'Form', function () use ($nguoi, $lapKeHoach, $dat, $planDates, &$donXacNhan, $nhieu) {
    if ($donXacNhan === null) throw new ThieuDieuKien('Phụ thuộc UC11-T05.');
    $before = count($nhieu('SELECT id FROM KeHoachSanXuat WHERE order_id=?', [$donXacNhan->id]));
    // Đơn 48 lon, hao hụt cho phép 5% (HaoHutSanXuat) → trần 50; đã lập 24 nên tối đa còn 26, gửi 27 phải bị chặn.
    [$r] = $lapKeHoach($nguoi('planner'), (string) $donXacNhan->id, '27', $planDates);
    $dat($r->status !== 303 && count($nhieu('SELECT id FROM KeHoachSanXuat WHERE order_id=?', [$donXacNhan->id])) === $before, 'Vượt quota đơn không bị chặn (HTTP ' . $r->status . ').');
    return 'Còn 24 lon chưa lập (+2 lon hao hụt 5%), gửi 27 → HTTP ' . $r->status . ' "' . $r->canhBao() . '"; không tạo kế hoạch.';
});
$case('UC02-T04', 'Form', function () use ($nguoi, $donXacNhanMoi, $lapKeHoach, $dat, $planDates, $nhieu) {
    $big = $donXacNhanMoi(401, 9);
    [$r, , $line] = $lapKeHoach($nguoi('planner'), (string) $big->id, '9624', $planDates);
    $cap = $line->workshops[0]->freeCapacityBase ?? '?';
    $dat($r->status !== 303 && $nhieu('SELECT id FROM KeHoachSanXuat WHERE order_id=?', [$big->id]) === [], 'Phân công vượt năng lực không bị chặn (HTTP ' . $r->status . ').');
    return "Đơn 9.624 lon, xưởng còn $cap trong một ngày: gửi 9.624 → HTTP {$r->status} \"{$r->canhBao()}\"; không tạo phân công.";
});
$case('UC02-T06', 'Form', function () use ($nguoi, $donXacNhanMoi, $lapKeHoach, $keHoachMoiNhat, $http, $dat, $planDates, $mot) {
    $o = $donXacNhanMoi(1, 10);
    $p = $nguoi('planner');
    $changed = null;
    [$r] = $lapKeHoach($p, (string) $o->id, '24', $planDates, static function (array $b) use (&$changed): array {
        $m = &$b['lines'][0]['materials'][0];
        $changed = [$m['materialId'], $m['quantityBase'], bcadd($m['quantityBase'], '1', 6)];
        $m['quantityBase'] = $changed[2];
        return $b;
    });
    $http($r, 303);
    $pl = $keHoachMoiNhat($p, (string) $o->id);
    $mat = array_values(array_filter($pl->lines[0]->materials, static fn ($x) => (string) $x->materialId === $changed[0]))[0];
    $override = $mot('SELECT is_plan_override FROM DinhMuc WHERE id=?', [$pl->lines[0]->bomVersionId]);
    $src = $mot('SELECT qty_per_output FROM ChiTietDinhMuc WHERE bom_id=? AND material_id=?', [$pl->lines[0]->sourceBomVersionId, $changed[0]]);
    $dat(bccomp($mat->quantityBase, $changed[2], 6) === 0 && (int) $override['is_plan_override'] === 1, 'KHSX không lưu định mức riêng.');
    return "Sửa vật tư {$changed[0]}: {$changed[1]} → {$changed[2]}; KHSX {$pl->code} lưu định mức riêng (override), định mức chung giữ hệ số {$src['qty_per_output']}.";
});
$case('UC02-T07', 'Form', function () use ($nguoi, $lapKeHoach, $http, $dat, $day, &$plan, &$donXacNhan) {
    if ($plan === null) throw new ThieuDieuKien('Phụ thuộc UC02-T01.');
    $p = $nguoi('planner');
    $cur = $http($p->api('GET', '/production-plans/' . $plan->id), 200);
    if ($cur->status !== 'CHO_DUYET') throw new ThieuDieuKien('KHSX của UC02-T01 không còn CHO_DUYET.');
    $dates = ['startDate' => $day->modify('+2 days')->format('Y-m-d'), 'endDate' => $day->modify('+2 days')->format('Y-m-d')];
    [$r] = $lapKeHoach($p, (string) $donXacNhan->id, '24', $dates, static fn (array $b) => $b + ['expectedVersion' => (string) $cur->version], 'plans.update', ['id' => $plan->id, 'version' => $cur->version]);
    $http($r, 303);
    $after = $http($p->api('GET', '/production-plans/' . $plan->id), 200);
    $dat($after->status === 'CHO_DUYET' && $after->lines[0]->startDate === $dates['startDate'], 'Lịch không cập nhật hoặc đổi trạng thái.');
    $plan = $after;
    $approved = $http($p->api('GET', '/production-plans?status=DA_DUYET&page=1&pageSize=1'), 200)->data[0] ?? null;
    $note = 'không có KHSX Đã duyệt để đối chiếu';
    if ($approved) {
        $list = $http($p->mo('/production-plans?status=DA_DUYET'), 200)->html;
        $dat(!preg_match('~op=plans\.update&(amp;)?id=' . $approved->id . '\b~', $list), 'KHSX Đã duyệt vẫn có nút Sửa.');
        $note = 'KHSX Đã duyệt ' . $approved->code . ' không có nút Sửa (mở thẳng HTTP ' . $p->mo('/production-plans?op=plans.update&id=' . $approved->id)->status . ')';
    }
    return 'Sửa lịch qua form sửa → 303, vẫn CHO_DUYET, lịch ' . $dates['startDate'] . '; ' . $note . '.';
});
$case('UC02-T08', 'Form', function () use ($fixture, $dangNhapFixture, $http, $dat, $with, $planDates, &$donXacNhan) {
    if ($donXacNhan === null) throw new ThieuDieuKien('Phụ thuộc UC11-T05.');
    $u = $dangNhapFixture($fixture('khxuonga', 'UC01_DEMO_planner', ['1', '2', '3'], ['3']));
    $ctx = $http($u->api('GET', $with('/production-plans/order-context/' . $donXacNhan->id, $planDates)), 200);
    $ws = array_map(static fn ($w) => (string) $w->id, ($ctx->data ?? $ctx)->order->lines[0]->workshops);
    $html = $http($u->mo($with('/production-plans', ['op' => 'plans.create', 'orderId' => $donXacNhan->id] + $planDates)), 200)->html;
    preg_match_all('~name="body\[lines\]\[[^\]]+\]\[workshopId\]".*?</select>~s', $html, $sel);
    $dat(array_diff($ws, ['3']) === [] && !str_contains(implode('', $sel[0]), 'value="4"') && !str_contains(implode('', $sel[0]), 'value="5"'), 'Xưởng ngoài scope xuất hiện: ' . implode(',', $ws));
    return 'Người lập chỉ scope Xưởng 3: danh sách xưởng sẵn sàng chỉ gồm [' . implode(',', $ws) . ']; ô chọn không có xưởng 4/5.';
}, 'Fixture người lập kế hoạch chỉ scope xưởng 3 tạo trong quan_ly_kho_test.');

/* ---------------- UC03 ---------------- */
$planThieu = $khoiPhuc('planner', '/production-plans/', $nhoLai('planThieu'));
$case('UC03-T04', 'Form', function () use ($nguoi, $quyetDinh, $http, $dat, &$plan) {
    if ($plan === null) throw new ThieuDieuKien('Phụ thuộc UC02-T01.');
    $b = $nguoi('board');
    $cur = $http($b->api('GET', '/production-plans/' . $plan->id), 200);
    $r = $quyetDinh($b, 'production-plans', 'plans.decide', $cur, 'REJECT', '   ');
    $dat($r->status === 422 && $http($b->api('GET', '/production-plans/' . $plan->id), 200)->status === 'CHO_DUYET', 'Từ chối ba dấu cách không bị chặn (HTTP ' . $r->status . ').');
    return 'Từ chối với "   " → HTTP 422 "' . $r->canhBao() . '"; KHSX vẫn CHO_DUYET.';
});
$case('UC03-T07', 'Form', function () use ($nguoi, $quyetDinh, $http, $dat, $demNhuCau, &$plan) {
    if ($plan === null) throw new ThieuDieuKien('Phụ thuộc UC02-T01.');
    $b = $nguoi('board');
    $tab2 = $http($b->api('GET', '/production-plans/' . $plan->id), 200);
    if ($tab2->status === 'DA_DUYET') {
        $tab2 = clone $tab2;
        $tab2->version = (string) ((int) $tab2->version - 1);
    } else {
        $http($quyetDinh($b, 'production-plans', 'plans.decide', $tab2, 'APPROVE'), 303);
    }
    $before = $demNhuCau((string) $plan->id);
    $r = $quyetDinh($nguoi('board2'), 'production-plans', 'plans.decide', $tab2, 'APPROVE');
    $plan = $http($b->api('GET', '/production-plans/' . $plan->id), 200);
    $dat(in_array($r->status, [409, 422], true) && $before === $demNhuCau((string) $plan->id), 'Duyệt lại bằng phiên bản cũ không bị chặn (HTTP ' . $r->status . ').');
    return "Tab 1 duyệt → DA_DUYET; tab 2 (phiên bản cũ) duyệt → HTTP {$r->status} \"{$r->canhBao()}\"; số nhu cầu vật tư giữ $before.";
});
$case('UC03-T01', 'Form', function () use (&$plan, $http, $nguoi, $dat) {
    if ($plan === null || $plan->status !== 'DA_DUYET') throw new ThieuDieuKien('Phụ thuộc UC03-T07 (KHSX đã duyệt).');
    $queue = $http($nguoi('workshop')->api('GET', '/production-plans/receiving-queue?audience=WORKSHOP&page=1&pageSize=50'), 200)->data;
    $found = array_filter($queue, static fn ($x) => (string) ($x->planId ?? $x->id) === (string) $plan->id);
    $dat($found !== [] || ($plan->materialStatus ?? '') === 'THIEU_NGUYEN_VAT_LIEU', 'KHSX đủ vật tư không vào hàng đợi xưởng.');
    return 'KHSX ' . $plan->code . ' DA_DUYET (tình trạng vật tư ' . ($plan->materialStatus ?? '?') . '); ' . ($found ? 'xuất hiện trong hàng đợi tiếp nhận của xưởng.' : 'thiếu vật tư nên chuyển hàng đợi mua.');
}, 'Duyệt thực hiện ở UC03-T07 (tab 1).');
$case('UC03-T03', 'Form', function () use ($nguoi, $donXacNhanMoi, $lapKeHoach, $keHoachMoiNhat, $quyetDinh, $http, $dat, $planDates) {
    $o = $donXacNhanMoi(1, 11);
    $p = $nguoi('planner');
    $http($lapKeHoach($p, (string) $o->id, '24', $planDates)[0], 303);
    $pl = $keHoachMoiNhat($p, (string) $o->id);
    $http($quyetDinh($nguoi('board'), 'production-plans', 'plans.decide', $pl, 'REJECT', 'Cần điều chỉnh lịch xưởng'), 303);
    $seen = $http($p->mo('/production-plans?op=plans.read&id=' . $pl->id), 200)->html;
    $dat($http($p->api('GET', '/production-plans/' . $pl->id), 200)->status === 'TU_CHOI' && str_contains($seen, 'Cần điều chỉnh lịch xưởng'), 'Lý do từ chối không hiện cho người lập.');
    return 'Từ chối qua form → TU_CHOI; người lập mở chi tiết thấy lý do "Cần điều chỉnh lịch xưởng".';
});
$case('UC03-T05', 'Form', function () use ($fixture, $dangNhapFixture, $donXacNhanMoi, $lapKeHoach, $keHoachMoiNhat, $quyetDinh, $http, $dat, $planDates) {
    $u = $dangNhapFixture($fixture('lapduyet', ['plans.create', 'plans.read', 'plans.decide'], ['1', '2', '3'], ['3', '4', '5']));
    $o = $donXacNhanMoi(1, 12);
    $http($lapKeHoach($u, (string) $o->id, '24', $planDates)[0], 303);
    $pl = $keHoachMoiNhat($u, (string) $o->id);
    $r = $quyetDinh($u, 'production-plans', 'plans.decide', $pl, 'APPROVE');
    $dat($r->status !== 303 && $http($u->api('GET', '/production-plans/' . $pl->id), 200)->status === 'CHO_DUYET', 'Người lập tự duyệt được (HTTP ' . $r->status . ').');
    return 'Tài khoản có cả quyền lập và duyệt tự duyệt KHSX của mình → HTTP ' . $r->status . ' "' . $r->canhBao() . '"; vẫn CHO_DUYET.';
}, 'Fixture vai trò riêng (plans.create + plans.decide) tạo trong quan_ly_kho_test.');
$case('UC03-T06', 'Form', function () use ($nguoi, $fixture, $dangNhapFixture, $donXacNhanMoi, $lapKeHoach, $keHoachMoiNhat, $http, $dat, $planDates) {
    $o = $donXacNhanMoi(1, 13);
    $p = $nguoi('planner');
    [$r] = $lapKeHoach($p, (string) $o->id, '24', $planDates, static function (array $b, $line) {
        foreach ($line->workshops as $w) if ((string) $w->id !== '3') { $b['lines'][0]['workshopId'] = (string) $w->id; break; }
        return $b;
    });
    $http($r, 303);
    $pl = $keHoachMoiNhat($p, (string) $o->id);
    if ((string) $pl->lines[0]->workshopId === '3') throw new ThieuDieuKien('TP001 chỉ có Xưởng 3 sẵn sàng; không tạo được KHSX ở xưởng ngoài scope.');
    $u = $dangNhapFixture($fixture('bgdxuonga', 'UC01_DEMO_board', ['1', '2', '3'], ['3']));
    $open = $u->mo('/production-plans?op=plans.read&id=' . $pl->id)->status;
    $r2 = $u->mo('/production-plans?op=plans.decide&id=' . $pl->id . '&decision=APPROVE')->status;
    $dat($http($p->api('GET', '/production-plans/' . $pl->id), 200)->status === 'CHO_DUYET' && in_array($r2, [403, 404], true), "BGĐ ngoài scope mở thao tác duyệt HTTP $r2.");
    return "KHSX ở xưởng {$pl->lines[0]->workshopId}; BGĐ chỉ scope xưởng 3: mở chi tiết HTTP $open, mở thao tác duyệt HTTP $r2; KHSX vẫn CHO_DUYET.";
}, 'Fixture BGĐ chỉ scope xưởng 3 tạo trong quan_ly_kho_test.');
$case('UC03-T02', 'Form', function () use ($nho, $nguoi, $donXacNhanMoi, $lapKeHoach, $keHoachMoiNhat, $quyetDinh, $http, $dat, $day, &$planThieu) {
    $p = $nguoi('planner');
    if ($planThieu === null) {
        $o = $donXacNhanMoi(400, 14);
        $n = max(1, (int) (getenv('WMS_NGAY_THIEU') ?: 5)); // ngày thử có thể đổi khi năng lực ngày mặc định đã dùng hết ở lượt trước
        $ngay5 = ['startDate' => $day->modify("+$n days")->format('Y-m-d'), 'endDate' => $day->modify("+$n days")->format('Y-m-d')];
        $http($lapKeHoach($p, (string) $o->id, '9600', $ngay5)[0], 303);
        $pl = $keHoachMoiNhat($p, (string) $o->id);
        if (($pl->materialStatus ?? '') !== 'THIEU_NGUYEN_VAT_LIEU') throw new ThieuDieuKien('KHSX 9.600 lon vẫn đủ vật tư; không dựng được tình huống thiếu.');
        $http($quyetDinh($nguoi('board'), 'production-plans', 'plans.decide', $pl, 'APPROVE'), 303);
        $nho('planThieu', (string) $pl->id);
        $planThieu = $http($p->api('GET', '/production-plans/' . $pl->id), 200);
    }
    $dat($planThieu->status === 'DA_DUYET', 'KHSX thiếu chưa ở DA_DUYET.');
    $queue = $http($nguoi('buyer')->api('GET', '/production-plans/receiving-queue?audience=PURCHASING&page=1&pageSize=50'), 200)->data;
    $dat(array_filter($queue, static fn ($x) => (string) ($x->planId ?? $x->id) === (string) $planThieu->id) !== [], 'Hàng đợi mua không thấy KHSX thiếu.');
    return 'KHSX ' . $planThieu->code . ' thiếu vật tư → duyệt → DA_DUYET; hàng đợi mua của muahang01 có KHSX này.';
}, 'Ngày phân công D+5 để không trùng năng lực đã dùng ở D+1.');
$case('UC03-T08', 'Form', fn () => throw new ThieuDieuKien('Cần khóa mọi tài khoản mua hàng ACTIVE (muahang01, uc01.purchasing) — thay đổi fixture dùng chung ngoài phạm vi ca; chưa thực hiện.'));

/* ---------------- UC26 / UC27 ---------------- */
$po = $khoiPhuc('buyer', '/purchases/', $nhoLai('po'));
$taoPo = static function (NguoiDungThu $b, stdClass $planThieu, ?callable $sua = null, ?callable $chon = null) use ($http, $with): array {
    $page = $http($b->mo($with('/purchases', ['op' => 'purchases.create', 'planId' => $planThieu->id])), 200);
    $src = null;
    foreach ($http($b->api('GET', '/lookups/approved-plans'), 200)->data as $x) if ((string) $x->id === (string) $planThieu->id) $src = $x;
    if ($src === null) throw new ThieuDieuKien('KHSX thiếu không còn trong nguồn mua.');
    $d = $src->demands[0];
    foreach ($src->demands as $x) if ($chon && $chon($x)) { $d = $x; break; }
    $suppliers = $http($b->api('GET', '/lookups/suppliers'), 200)->data;
    $price = null;
    foreach ($suppliers as $s) foreach ($s->quotes ?? [] as $q) if (!$price && $q->materialId === $d->materialId) $price = [$s->id, $q->unitPrice];
    $price ??= [$suppliers[0]->id, '30000'];
    $body = ['planId' => (string) $planThieu->id, 'supplierId' => (string) $price[0], 'currency' => 'VND', 'notes' => 'Giao buổi sáng',
        'lines' => [['demandId' => (string) $d->id, 'materialId' => (string) $d->materialId, 'unitId' => (string) $d->unitId, 'quantity' => '1', 'unitPrice' => (string) $price[1]]]];
    if ($sua) $body = $sua($body, $d);
    [$csrf, $key] = $page->bieuMau();
    $r = $b->gui($with('/purchases', ['op' => 'purchases.create']), ['_csrf' => $csrf, '_key' => $key, 'body' => $body]);
    $id = preg_match('/[?&]id=(\d+)/', (string) $r->viTri(), $m) ? $m[1] : null;
    return [$r, $id ? $http($b->api('GET', '/purchases/' . $id), 200) : null, $body, $d];
};
$case('UC26-T01', 'Form', function () use ($nguoi, $http, $dat, &$planThieu) {
    if ($planThieu === null) throw new ThieuDieuKien('Phụ thuộc UC03-T02 (KHSX thiếu đã duyệt).');
    $src = null;
    foreach ($http($nguoi('buyer')->api('GET', '/lookups/approved-plans'), 200)->data as $x) if ((string) $x->id === (string) $planThieu->id) $src = $x;
    $dat($src !== null && $src->demands !== [], 'Người mua không thấy nguồn thiếu.');
    $json = json_encode($src);
    $dat(!str_contains($json, 'bomVersionId') && !str_contains($json, 'workshopId'), 'Dữ liệu nguồn mua lộ BOM/xưởng.');
    $d = $src->demands[0];
    return 'Người mua (không scope xưởng) thấy nguồn ' . $planThieu->code . ': ' . count($src->demands) . ' vật tư thiếu, ví dụ ' . ($d->materialName ?? $d->materialId) . ' cần mua ' . ($d->purchaseRequiredBase ?? $d->shortageBase) . '; không có BOM/phân công.';
});
$case('UC26-T02', 'Form', function () use ($nho, $nguoi, $taoPo, $guiDuyetPo, $http, $dat, $mot, &$planThieu, &$po, $ghiDuLieuThu) {
    if ($planThieu === null) throw new ThieuDieuKien('Phụ thuộc UC03-T02.');
    $b = $nguoi('buyer');
    $stock = $mot('SELECT SUM(qty_on_hand) n FROM TonKho')['n'];
    [$r, $po] = $taoPo($b, $planThieu, static function (array $body) { $body['lines'][0]['quantity'] = '2'; $body['lines'][0]['unitPrice'] = '30000'; return $body; });
    $http($r, 303);
    $dat($po->status === 'NHAP', 'PO không ở NHAP sau khi lưu.');
    $http($guiDuyetPo($b, $po), 303);
    $po = $http($b->api('GET', '/purchases/' . $po->id), 200);
    $nho('po', (string) $po->id);
    $board = $http($nguoi('board')->mo('/purchases?status=CHO_DUYET'), 200)->html;
    $dat($po->status === 'CHO_DUYET' && bccomp($po->totalAmount, '60000', 0) === 0 && str_contains($board, $po->code) && $mot('SELECT SUM(qty_on_hand) n FROM TonKho')['n'] == $stock, 'PO sai trạng thái/tổng hoặc tồn thay đổi.');
    $ghiDuLieuThu('Đơn mua ' . $po->code);
    return 'Lưu nháp → NHAP; gửi duyệt → CHO_DUYET; tổng ' . $po->totalAmount . ' VND (2 × 30.000); BGĐ thấy phiếu; tổng tồn không đổi.';
}, 'Lượng 2 đơn vị thay 20 kg của dữ liệu mẫu để không vượt nhu cầu còn mua.');
$case('UC26-T03', 'Form', function () use ($nguoi, $taoPo, $http, $dat, &$planThieu) {
    if ($planThieu === null) throw new ThieuDieuKien('Phụ thuộc UC03-T02.');
    $b = $nguoi('buyer');
    $suggested = null;
    [$r, $p] = $taoPo($b, $planThieu, static function (array $body) use (&$suggested) { $suggested = $body['lines'][0]['unitPrice']; $body['lines'][0]['unitPrice'] = bcadd($suggested, '1000', 0); return $body; });
    $http($r, 303);
    $quote = null;
    foreach ($http($b->api('GET', '/lookups/suppliers'), 200)->data as $s) foreach ($s->quotes ?? [] as $q) if ((string) $s->id === (string) $p->supplierId && $q->materialId === $p->lines[0]->materialId) $quote = $q->unitPrice;
    $dat(bccomp($p->lines[0]->unitPrice, bcadd($suggested, '1000', 0), 0) === 0 && ($quote === null || bccomp($quote, $suggested, 0) === 0), 'Giá sửa không được lưu hoặc báo giá gốc bị đổi.');
    return "Giá gợi ý $suggested; sửa thành " . bcadd($suggested, '1000', 0) . " → PO lưu giá sửa; báo giá gốc vẫn $quote.";
});
$case('UC26-T04', 'Form', function () use ($nguoi, $taoPo, $dat, &$planThieu, $mot) {
    if ($planThieu === null) throw new ThieuDieuKien('Phụ thuộc UC03-T02.');
    $b = $nguoi('buyer');
    $before = (int) $mot('SELECT COUNT(*) n FROM DonMuaNguyenLieu')['n'];
    $out = [];
    foreach (['NCC trống' => fn ($x) => array_replace($x, ['supplierId' => '']), '0 dòng' => fn ($x) => array_replace($x, ['lines' => []]),
        '−2' => function ($x) { $x['lines'][0]['quantity'] = '-2'; return $x; }, 'giá −1' => function ($x) { $x['lines'][0]['unitPrice'] = '-1'; return $x; }] as $k => $fn) {
        [$r] = $taoPo($b, $planThieu, $fn);
        $dat($r->status !== 303, "$k không bị chặn.");
        $out[] = "$k → HTTP {$r->status}";
    }
    $dat((int) $mot('SELECT COUNT(*) n FROM DonMuaNguyenLieu')['n'] === $before, 'Đã tạo PO lỗi.');
    return implode('; ', $out) . '; không tạo PO.';
});
$case('UC26-T06', 'Form', function () use ($nguoi, $taoPo, $guiDuyetPo, $http, $dat, &$planThieu) {
    if ($planThieu === null) throw new ThieuDieuKien('Phụ thuộc UC03-T02.');
    $b = $nguoi('buyer');
    [$r, $p, , $d] = $taoPo($b, $planThieu, function ($x) { $x['lines'][0]['quantity'] = '1,5'; $x['lines'][0]['unitPrice'] = '10001'; return $x; }, static fn ($d) => (string) $d->unitId === '7');
    if ((string) $d->unitId !== '7') throw new ThieuDieuKien('Nguồn thiếu không có vật tư đo theo kg để thử lượng lẻ.');
    $http($r, 303);
    $http($guiDuyetPo($b, $p), 303);
    $p = $http($b->api('GET', '/purchases/' . $p->id), 200);
    $dat(bccomp($p->totalAmount, '15002', 0) === 0, 'Tổng ' . $p->totalAmount . ' thay vì 15.002.');
    return 'Nhập "1,5" kg × 10.001 → tổng ' . $p->totalAmount . ' VND (HALF_UP), tổng cộng từ dòng đã chốt.';
});
$case('UC26-T08', 'Form', function () use ($nguoi, $taoPo, $http, $dat, $mot, &$planThieu, &$po) {
    if ($planThieu === null || $po === null) throw new ThieuDieuKien('Phụ thuộc UC26-T02.');
    $b = $nguoi('buyer');
    [$r, $draft] = $taoPo($b, $planThieu);
    $http($r, 303);
    $confirm = $http($b->mo('/purchases?op=purchases.deleteDraft&id=' . $draft->id . '&version=' . $draft->version), 200);
    $dat($mot('SELECT id FROM DonMuaNguyenLieu WHERE id=?', [$draft->id]) !== false, 'Mở hộp xác nhận đã xóa nháp.');
    [$csrf, $key] = $confirm->bieuMau();
    $http($b->gui('/purchases?op=purchases.deleteDraft&id=' . $draft->id, ['_csrf' => $csrf, '_key' => $key, 'params' => ['id' => $draft->id], 'body' => ['expectedVersion' => (string) $draft->version]]), 303);
    $dat($mot('SELECT id FROM DonMuaNguyenLieu WHERE id=?', [$draft->id]) === false, 'Xác nhận không xóa nháp.');
    $dat($b->mo('/purchases?op=purchases.read&id=' . $po->id)->status === 200 && $mot('SELECT id FROM DonMuaNguyenLieu WHERE id=?', [$po->id]) !== false, 'PO đã gửi bị mất.');
    return 'Mở xác nhận xóa (chưa gửi) → nháp còn; xác nhận → nháp bị xóa; PO đã gửi ' . $po->code . ' vẫn đọc được.';
});
$case('UC27-T03', 'Form', function () use ($nguoi, $quyetDinh, $http, $dat, &$po) {
    if ($po === null) throw new ThieuDieuKien('Phụ thuộc UC26-T02.');
    $b = $nguoi('board');
    $cur = $http($b->api('GET', '/purchases/' . $po->id), 200);
    if ($cur->status !== 'CHO_DUYET') throw new ThieuDieuKien('PO của UC26-T02 không ở CHO_DUYET (' . $cur->status . ').');
    $r = $quyetDinh($b, 'purchases', 'purchases.decide', $cur, 'REJECT', '   ');
    $dat($r->status === 422 && $http($b->api('GET', '/purchases/' . $po->id), 200)->status === 'CHO_DUYET', 'Từ chối thiếu lý do không bị chặn (HTTP ' . $r->status . ').');
    return 'Từ chối với "   " → HTTP 422 "' . $r->canhBao() . '"; PO vẫn CHO_DUYET.';
});
$case('UC27-T06', 'Form', function () use ($nguoi, $quyetDinh, $http, $dat, &$po) {
    if ($po === null) throw new ThieuDieuKien('Phụ thuộc UC26-T02.');
    $old = $http($nguoi('board')->api('GET', '/purchases/' . $po->id), 200);
    if ($old->status !== 'CHO_DUYET') throw new ThieuDieuKien('PO của UC26-T02 không ở CHO_DUYET (' . $old->status . ').');
    $http($quyetDinh($nguoi('board'), 'purchases', 'purchases.decide', $old, 'APPROVE'), 303);
    $r = $quyetDinh($nguoi('board2'), 'purchases', 'purchases.decide', $old, 'REJECT', 'Tab cũ');
    $po = $http($nguoi('board')->api('GET', '/purchases/' . $po->id), 200);
    $dat(in_array($r->status, [409, 422], true) && $po->status === 'DA_DUYET', 'Quyết định bằng phiên bản cũ không bị chặn.');
    return "Người A duyệt → DA_DUYET; người B từ chối bằng tab cũ → HTTP {$r->status} \"{$r->canhBao()}\"; PO giữ DA_DUYET.";
});
$case('UC27-T01', 'Form', function () use ($nguoi, $http, $dat, &$po) {
    if ($po === null || $po->status !== 'DA_DUYET') throw new ThieuDieuKien('Phụ thuộc UC27-T06.');
    $html = $http($nguoi('board')->mo('/purchases?op=purchases.read&id=' . $po->id), 200)->html;
    $dat(bccomp($po->totalAmount, '60000', 0) === 0 && str_contains($html, '60.000'), 'Snapshot tổng tiền không đúng.');
    return 'PO ' . $po->code . ' DA_DUYET, giữ snapshot ' . $po->totalAmount . ' VND, chi tiết hiện 60.000; tồn chưa tăng (chưa có giao nhận).';
}, 'Duyệt thực hiện ở UC27-T06 (người A).');
$case('UC27-T02', 'Form', function () use ($nguoi, $taoPo, $guiDuyetPo, $quyetDinh, $http, $dat, &$planThieu) {
    if ($planThieu === null) throw new ThieuDieuKien('Phụ thuộc UC03-T02.');
    $b = $nguoi('buyer');
    [$r, $p] = $taoPo($b, $planThieu);
    $http($r, 303);
    $http($guiDuyetPo($b, $p), 303);
    $p = $http($b->api('GET', '/purchases/' . $p->id), 200);
    $http($quyetDinh($nguoi('board'), 'purchases', 'purchases.decide', $p, 'REJECT', 'Giá vượt ngân sách'), 303);
    $seen = $http($b->mo('/purchases?op=purchases.read&id=' . $p->id), 200)->html;
    $after = $http($b->api('GET', '/purchases/' . $p->id), 200);
    $dat($after->status === 'TU_CHOI' && str_contains($seen, 'Giá vượt ngân sách'), 'PO trạng thái ' . $after->status . '; chi tiết của người mua ' . (str_contains($seen, 'Giá vượt ngân sách') ? 'có' : 'không có') . ' lý do.');
    $ap = $nguoi('staff')->api('GET', '/lookups/approved-purchases');
    $ids = $ap[0] === 200 ? array_map(static fn ($x) => (string) $x->id, $ap[1]->data ?? []) : [];
    $dat(!in_array((string) $p->id, $ids, true), 'PO bị từ chối vẫn là nguồn giao nhận.');
    return 'Từ chối với lý do → TU_CHOI; người mua thấy "Giá vượt ngân sách"; PO không có trong nguồn giao nhận.';
});
$case('UC27-T04', 'Form', function () use ($fixture, $dangNhapFixture, $taoPo, $guiDuyetPo, $quyetDinh, $http, $dat, &$planThieu) {
    if ($planThieu === null) throw new ThieuDieuKien('Phụ thuộc UC03-T02.');
    $u = $dangNhapFixture($fixture('muaduyet', ['purchases.create', 'purchases.read', 'purchases.submit', 'purchases.decide'], ['1', '2', '3']));
    [$r, $p] = $taoPo($u, $planThieu);
    $http($r, 303);
    $http($guiDuyetPo($u, $p), 303);
    $p = $http($u->api('GET', '/purchases/' . $p->id), 200);
    $r2 = $quyetDinh($u, 'purchases', 'purchases.decide', $p, 'APPROVE');
    $dat($r2->status !== 303 && $http($u->api('GET', '/purchases/' . $p->id), 200)->status === 'CHO_DUYET', 'Người lập tự duyệt PO được.');
    return 'Tài khoản có cả quyền lập/duyệt PO tự duyệt phiếu của mình → HTTP ' . $r2->status . ' "' . $r2->canhBao() . '"; PO vẫn CHO_DUYET.';
}, 'Fixture vai trò riêng (lập + duyệt PO) tạo trong quan_ly_kho_test.');
$case('UC27-T05', 'Form', function () use ($nguoi, $http, $dat, &$po) {
    if ($po === null) throw new ThieuDieuKien('Phụ thuộc UC26-T02.');
    $b = $nguoi('buyer');
    $list = $http($b->mo('/purchases'), 200)->html;
    $s = $b->mo('/purchases?op=purchases.decide&id=' . $po->id . '&decision=APPROVE')->status;
    $dat(!str_contains($list, 'decision=APPROVE') && in_array($s, [403, 404], true), "Người lập thấy/mở thao tác duyệt (HTTP $s).");
    throw new CanXacNhan("Phần 1 đạt: người lập không thấy thao tác duyệt, mở thẳng → HTTP $s. Phần 2 (người duyệt không có scope kho A) cần xác nhận: theo AGENTS.md 26/10 luồng mua độc lập phạm vi xưởng, chưa có căn cứ PO gắn với một kho.");
});
$case('UC26-T05', 'Form', fn () => throw new ThieuDieuKien('Cần dựng PO đã duyệt sát hạn mức một nhu cầu (20/12/8 kg); chưa dựng trong lượt này.'));
$case('UC26-T07', 'Form', fn () => throw new ThieuDieuKien('Cần KHSX đủ vật tư, KHSX CHO_DUYET và nguồn kho ngoài scope cho người mua; chưa dựng trong lượt này.'));
$case('UC27-T07', 'Form', fn () => throw new ThieuDieuKien('Cần hai PO chờ duyệt cạnh tranh đúng phần còn lại của một nhu cầu; chưa dựng trong lượt này.'));
$case('UC27-T08', 'Form', fn () => throw new ThieuDieuKien('Cần KHSX thiếu nhiều dòng vật tư và PO duyệt lần lượt; chưa dựng trong lượt này.'));
