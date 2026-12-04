<?php
declare(strict_types=1);

/* Nhóm 1: UC01, UC10, UC19, UC20, UC25, UC30 — đăng nhập, danh mục, kho, lô. Thao tác chính qua HTML Form. */

use Kho\BaoMatPhien;

$idTuViTri = static function (Trang $r): ?string {
    return preg_match('/[?&]id=([0-9]+)/', (string) $r->viTri(), $m) ? $m[1] : null;
};
$opForm = static function (NguoiDungThu $u, string $page, string $op, array $body, array $params = [], array $query = []) use ($with): Trang {
    $path = $with('/' . $page, ['op' => $op] + $params + $query);
    return $u->guiForm($path, ['body' => $body] + ($params === [] ? [] : ['params' => $params]));
};

/* ---------------- UC01 ---------------- */
$case('UC01-T01', 'Form', function () use ($client, $password, $http, $dat) {
    $u = $client();
    $r = $http($u->dangNhap('giamdoc01', $password), 303);
    $home = $http($u->mo('/'), 200);
    $dat($home->co('href="/kho/dashboard"') && $home->co('Tổng quan kho'), 'Trang chủ thiếu menu Tổng quan kho.');
    return 'Đăng nhập 303 → ' . $r->viTri() . '; trang chủ 200 có menu Tổng quan kho.';
});
$case('UC01-T02', 'Form', function () use ($client, $http, $dat) {
    $r = $http($client()->dangNhap('giamdoc01', 'MatKhauSaiKiemThu2026!'), 401);
    $dat(str_contains($r->html, 'không hợp lệ'), 'Không báo thông tin không hợp lệ.');
    $dat(!str_contains($r->html, 'MatKhauSaiKiemThu2026!') && !preg_match('/name="password"[^>]*value="[^"]+"/', $r->html), 'Ô mật khẩu còn giá trị.');
    $dat(str_contains($r->html, 'Đăng nhập'), 'Không ở lại trang Đăng nhập.');
    return 'HTTP 401, thông báo "không hợp lệ", ô mật khẩu trống, vẫn ở trang Đăng nhập.';
});
$case('UC01-T03', 'Form', function () use ($client, $http, $dat) {
    $u = $client();
    $r = $http($u->mo('/dashboard'), 303);
    $dat($r->viTri() === '/kho/login', 'Chuyển hướng tới ' . $r->viTri());
    $dat($http($u->mo('/login'), 200)->co('Đăng nhập hệ thống'), 'Thiếu biểu mẫu Đăng nhập hệ thống.');
    return '/dashboard 303 → /kho/login, trang hiện "Đăng nhập hệ thống".';
});
$case('UC01-T04', 'Form', function () use ($client, $password, $http, $mot, $dat) {
    $before = $mot("SELECT status FROM TaiKhoan WHERE login='uc01.workshop'");
    if (($before['status'] ?? '') !== 'LOCKED') throw new ThieuDieuKien('Fixture uc01.workshop không ở trạng thái LOCKED.');
    $r = $http($client()->dangNhap('uc01.workshop', $password), 401);
    $after = $mot("SELECT status FROM TaiKhoan WHERE login='uc01.workshop'");
    $dat($after['status'] === 'LOCKED', 'Trạng thái tài khoản bị đổi.');
    return 'Tài khoản LOCKED (uc01.workshop, mật khẩu đúng) → HTTP 401; trạng thái vẫn LOCKED.';
}, 'Bộ fixture không có tài khoản QC bị khóa; dùng tài khoản xưởng bị khóa uc01.workshop cho cùng hành vi.');
$case('UC01-T05', 'Trình duyệt', fn () => $trinhDuyet('UC01-T05'));
$case('UC01-T06', 'Form', function () use ($client, $password, $http, $dat) {
    $u = $client();
    $http($u->dangNhap('giamdoc01', $password), 303);
    $old = $u->cookies['warehouse_session'] ?? '';
    $home = $u->mo('/');
    preg_match('~<form method="post" action="/kho/logout".*?name="_csrf" value="([^"]+)".*?name="_key" value="([^"]+)"~s', $home->html, $m)
        || throw new KhongDat('Không thấy biểu mẫu Đăng xuất trong menu tài khoản.');
    $r = $http($u->gui('/logout', ['_csrf' => $m[1], '_key' => $m[2]]), 303);
    $dat(str_contains((string) $r->viTri(), '/login'), 'Đăng xuất không về trang Đăng nhập.');
    $u->cookies['warehouse_session'] = $old;
    $http($u->api('GET', '/auth/me'), 401);
    return 'Đăng xuất qua menu tài khoản → 303 ' . $r->viTri() . '; dùng lại cookie cũ gọi /auth/me → 401.';
});
$case('UC01-T07', 'Form', function () use ($client, $password, $db, $dat) {
    $u = $client();
    $codes = [];
    try {
        for ($i = 1; $i <= 5; $i++) $codes[] = $u->dangNhap('uc01.board', 'MatKhauSaiKiemThu2026!')->status;
        $r = $u->dangNhap('uc01.board', $password);
        $dat(in_array($r->status, [401, 429], true) && str_contains($r->html, 'tạm khóa'), 'Mật khẩu đúng không bị chặn trong thời gian khóa (HTTP ' . $r->status . ').');
        return '5 lần sai: HTTP ' . implode(',', $codes) . '; lần đúng ngay sau đó HTTP ' . $r->status . ' "tạm khóa".';
    } finally {
        datLaiMatKhau($db, $password, ['uc01.board']);
    }
}, 'Sau ca đã đặt lại bộ đếm khóa của uc01.board (quyết định 1.2).');
$case('UC01-T08', 'Form', function () use ($client, $password, $http, $db, $dat) {
    $u = $client();
    $http($u->dangNhap('giamdoc01', $password), 303);
    $q = Kho\PhienTruyVan::chuanBi($db, 'UPDATE PhienDangNhap SET created_at=DATEADD(minute,-31,created_at), last_seen_at=DATEADD(minute,-31,last_seen_at), idle_expires_at=DATEADD(minute,-31,idle_expires_at) WHERE token_hash=?');
    $q->execute([BaoMatPhien::bam($u->cookies['warehouse_session'])]);
    $dat($q->rowCount() === 1, 'Không đặt được mốc hết hạn.');
    $r = $http($u->mo('/dashboard'), 303);
    $dat($r->viTri() === '/kho/login' && !str_contains($r->html, 'wms-app'), 'Phiên hết hạn vẫn vào được nghiệp vụ.');
    return 'Lùi idle 31 phút → /dashboard 303 → /kho/login, không hiện màn nghiệp vụ.';
}, 'UPDATE PhienDangNhap SET created_at/last_seen_at/idle_expires_at = DATEADD(minute,-31,…) WHERE token_hash = <phiên của ca>');
$case('UC01-T09', 'Trình duyệt', function () use ($client, $password, $http, $db, $dat, $trinhDuyet) {
    $u = $client();
    $http($u->dangNhap('giamdoc01', $password), 303);
    $q = Kho\PhienTruyVan::chuanBi($db, 'UPDATE PhienDangNhap SET idle_expires_at=DATEADD(second,12,SYSUTCDATETIME()), absolute_expires_at=DATEADD(second,12,SYSUTCDATETIME()) WHERE token_hash=?');
    $q->execute([BaoMatPhien::bam($u->cookies['warehouse_session'])]);
    $dat($q->rowCount() === 1, 'Không đặt được mốc hết hạn tuyệt đối cho phiên test.');
    return $trinhDuyet('UC01-T09', ['cookie' => $u->cookies['warehouse_session'], 'conLai' => 12]);
}, 'UPDATE PhienDangNhap SET idle_expires_at = absolute_expires_at = DATEADD(second,12,SYSUTCDATETIME()) WHERE token_hash = <phiên của ca> (đặt cả mốc tuyệt đối để tải trang không gia hạn được; ràng buộc idle <= absolute).');
$case('UC01-T10', 'Form', function () use ($nguoi, $http, $dat) {
    $m = $nguoi('manager');
    $home = $http($m->mo('/'), 200);
    $dat(str_contains($home->html, 'name="timPhamVi"') && str_contains($home->html, 'value="/inventory"'), 'Header không có ô tìm kiếm với phạm vi Tồn kho.');
    $r = $http($m->mo('/?timPhamVi=%2Finventory&q=LO-'), 303);
    $dat($r->viTri() === '/kho/inventory?q=LO-', 'Tìm kiếm chuyển tới ' . $r->viTri());
    $c = $nguoi('customer');
    $ch = $http($c->mo('/'), 200);
    $dat(!str_contains($ch->html, 'value="/inventory"'), 'Khách hàng thấy phạm vi Tồn kho.');
    $cr = $http($c->mo('/?timPhamVi=%2Finventory&q=X'), 303);
    $dat($cr->viTri() === '/kho/', 'Phạm vi ngoài quyền vẫn chuyển tới ' . $cr->viTri());
    $http($c->mo('/inventory?q=X'), 403);
    return 'Quản lý: ô tìm có phạm vi /inventory, gửi → 303 /kho/inventory?q=LO-. Khách: không có phạm vi /inventory, gửi thẳng → về trang chủ; mở /inventory → 403.';
});
$case('UC01-T11', 'Form', function () use ($nguoi, $http, $dat) {
    $out = [];
    foreach (['manager', 'staff'] as $role) {
        $u = $nguoi($role);
        $home = $http($u->mo('/'), 200);
        preg_match('/data-work-count-url="([^"]+)"/', $home->html, $url) || throw new KhongDat("$role: trang không có data-work-count-url.");
        preg_match_all('~data-work-menu="([^"]+)"\s+data-work-queues="([^"]+)"~', $home->html, $menus, PREG_SET_ORDER);
        if ($menus === []) throw new ThieuDieuKien("$role: không có huy hiệu nào để kiểm.");
        [$s, $body] = $u->http('GET', substr(html_entity_decode($url[1]), 4), null, true);
        $dat($s === 200 && isset($body->counts), "$role: endpoint đếm trả HTTP $s.");
        $total = 0;
        foreach ($menus as [, $menu, $queues]) {
            $queues = json_decode(html_entity_decode($queues), true);
            $counts = $body->counts->{$menu} ?? null;
            $dat(is_array($counts) && count($counts) === count($queues), "$role: menu $menu có " . count($queues) . ' hàng đợi nhưng endpoint trả ' . json_encode($counts));
            foreach ($counts as $n) $dat(is_int($n) && $n >= 0, "$role: số đếm $menu không hợp lệ.");
            $total += array_sum($counts);
        }
        $out[] = "$role: " . count($menus) . ' menu có huy hiệu, endpoint 200, tổng ' . $total;
    }
    return 'Mỗi huy hiệu khớp số hàng đợi trong /work-queue-counts, số nguyên không âm. ' . implode('; ', $out);
});

/* ---------------- UC10 ---------------- */
$material = null;
$materialCode = $tagMa . 'NL';
$materialForm = ['code' => $materialCode, 'name' => 'Đường thử ' . $tagMa, 'baseUnitId' => '7', 'requiresExpiry' => '1', 'storageCondition' => 'Khô'];
$case('UC10-T01', 'Form', function () use ($nguoi, $http, $dat, $mot, &$material, $materialForm, $ghiDuLieuThu) {
    $m = $nguoi('manager');
    $r = $http($m->guiForm('/materials/catalog/them', $materialForm), 303);
    $row = $mot('SELECT id,code,name,base_unit_id,requires_expiry FROM NguyenLieu WHERE code=?', [$materialForm['code']]);
    $dat($row !== false, 'Không thấy nguyên liệu mới.');
    $ghiDuLieuThu('Nguyên liệu ' . $materialForm['code']);
    $material = $http($m->api('GET', '/materials/' . $row['id']), 200);
    $dat($material->name === $materialForm['name'] && $material->baseUnitId === '7' && $material->requiresExpiry === true, 'Dữ liệu nguyên liệu không khớp.');
    $list = $http($m->mo('/materials/catalog?q=' . urlencode($materialForm['code'])), 200);
    $dat(substr_count($list->html, $materialForm['code']) >= 1, 'Danh mục không hiện dòng mới.');
    return 'Form 303 → ' . $r->viTri() . '; DB/API: mã, tên, đơn vị kg (7), yêu cầu HSD đúng; danh sách có dòng.';
});
$case('UC10-T02', 'Form', function () use ($nguoi, $http, $dat, $nhieu, $materialForm) {
    $r = $nguoi('manager')->guiForm('/materials/catalog/them', array_replace($materialForm, ['name' => 'Bản trùng']));
    $dat(in_array($r->status, [409, 422], true), 'Gửi mã trùng trả HTTP ' . $r->status);
    $names = array_column($nhieu('SELECT name FROM NguyenLieu WHERE code=?', [$materialForm['code']]), 'name');
    $dat($names === [$materialForm['name']], 'Mã trùng làm thay đổi hoặc nhân bản bản gốc.');
    return 'HTTP ' . $r->status . ' "' . $r->canhBao() . '"; vẫn đúng 1 bản ghi, tên gốc giữ nguyên.';
});
$case('UC10-T03', 'Form', function () use ($nguoi, $dat, $mot, $materialForm, $tagMa) {
    $code = $tagMa . 'BAD';
    $r = $nguoi('manager')->guiForm('/materials/catalog/them', array_replace($materialForm, ['code' => $code, 'baseUnitId' => '']));
    $dat($r->status === 422 && $r->co('role="alert"'), 'Thiếu đơn vị trả HTTP ' . $r->status . ' không có thông báo lỗi.');
    $dat((int) $mot('SELECT COUNT(*) n FROM NguyenLieu WHERE code=?', [$code])['n'] === 0, 'Đã tạo bản ghi thiếu đơn vị.');
    return 'HTTP 422 "' . $r->canhBao() . '"; không có bản ghi ' . $code . '.';
});
$case('UC10-T04', 'Form', function () use ($nguoi, $http, $dat, &$material, $materialForm) {
    if ($material === null) throw new ThieuDieuKien('Phụ thuộc UC10-T01.');
    $m = $nguoi('manager');
    $r = $http($m->guiForm('/materials/catalog/' . $material->id . '/sua', array_replace($materialForm, [
        'storageCondition' => 'Khô ráo', 'expectedVersion' => (string) $material->version])), 303);
    $after = $http($m->api('GET', '/materials/' . $material->id), 200);
    $dat($after->id === $material->id && $after->storageCondition === 'Khô ráo' && $after->code === $material->code, 'Cập nhật mô tả không đúng.');
    $detail = $http($m->mo('/materials/catalog/' . $material->id), 200);
    $dat($detail->co('Khô ráo'), 'Chi tiết không hiện giá trị mới.');
    $material = $after;
    return 'Sửa bảo quản → 303; ID và mã giữ nguyên, chi tiết hiện "Khô ráo".';
});
$case('UC10-T06', 'Form', function () use ($nguoi, $http, $dat, &$material) {
    if ($material === null) throw new ThieuDieuKien('Phụ thuộc UC10-T01.');
    $m = $nguoi('manager');
    $path = '/materials/catalog/' . $material->id;
    $http($m->guiForm($path . '/khoa', ['expectedVersion' => (string) $material->version, 'reason' => 'Kiểm thử khóa']), 303);
    $locked = $http($m->api('GET', '/materials/' . $material->id), 200);
    $dat($locked->status === 'LOCKED', 'Không khóa được.');
    $http($m->guiForm($path . '/mo_khoa', ['expectedVersion' => (string) $locked->version, 'reason' => 'Kiểm thử mở khóa']), 303);
    $material = $http($m->api('GET', '/materials/' . $material->id), 200);
    $dat($material->status === 'ACTIVE', 'Không mở khóa được.');
    return 'Khóa qua form → LOCKED; mở khóa qua form → ACTIVE (cùng ID ' . $material->id . ').';
});
$materialLot = null;
$lotDates = ['manufacturedOn' => $day->modify('-1 day')->format('Y-m-d'), 'expiresOn' => $day->modify('+90 days')->format('Y-m-d')];
$case('UC30-T01', 'Form', function () use ($nguoi, $http, $dat, $with, &$material, &$materialLot, $lotDates, $opForm, $idTuViTri, $ghiDuLieuThu) {
    if ($material === null) throw new ThieuDieuKien('Phụ thuộc UC10-T01.');
    $m = $nguoi('manager');
    $form = $http($m->mo($with('/lots', ['type' => 'material', 'op' => 'materialLots.create'])), 200);
    $dat(!preg_match('/<input(?=[^>]*name="body\[code\]")(?![^>]*(?:readonly|type="hidden"))[^>]*>/', $form->html), 'Ô mã lô vẫn cho nhập.');
    $r = $http($opForm($m, 'lots', 'materialLots.create', ['code' => 'AUTO', 'itemId' => $material->id] + $lotDates, [], ['type' => 'material']), 303);
    $id = $idTuViTri($r) ?? throw new KhongDat('Thiếu liên kết tới lô vừa tạo.');
    $materialLot = $http($m->api('GET', '/material-lots/' . $id), 200);
    $dat(str_starts_with($materialLot->code, 'LO-') && $materialLot->itemId === $material->id, 'Mã lô không được sinh theo vật tư.');
    $ghiDuLieuThu('Lô nguyên liệu ' . $materialLot->code);
    return 'Ô mã chỉ đọc; lưu → 303, mã sinh ' . $materialLot->code . ' thuộc nguyên liệu ' . $material->code . '.';
});
$case('UC30-T02', 'Form', function () use ($nguoi, $http, $dat, $with, &$materialLot, $opForm) {
    if ($materialLot === null) throw new ThieuDieuKien('Phụ thuộc UC30-T01.');
    $m = $nguoi('manager');
    $html = $http($m->mo($with('/lots', ['type' => 'material', 'op' => 'materialLots.update', 'id' => $materialLot->id])), 200)->html;
    $dat(!str_contains($html, 'name="body[itemId]"') && !str_contains($html, 'name="body[code]"'), 'Form sửa vẫn cho đổi mã/vật tư.');
    $newExpiry = (new DateTimeImmutable($materialLot->expiresOn))->modify('+1 day')->format('Y-m-d');
    $r = $opForm($m, 'lots', 'materialLots.update', ['expiresOn' => $newExpiry, 'itemId' => '1', 'expectedVersion' => (string) $materialLot->version],
        ['id' => $materialLot->id], ['type' => 'material']);
    $after = $http($m->api('GET', '/material-lots/' . $materialLot->id), 200);
    $dat($after->code === $materialLot->code && $after->itemId === $materialLot->itemId, 'Định danh lô bị đổi.');
    $note = $r->status === 303 ? ($after->expiresOn === $newExpiry ? 'trường cho phép (HSD) đã đổi' : 'HSD chưa đổi') : 'HTTP ' . $r->status . ' ' . $r->canhBao();
    $dat($r->status !== 303 || $after->expiresOn === $newExpiry, 'Trường được phép không thay đổi.');
    $materialLot = $after;
    return 'Form sửa không có ô mã/vật tư; gửi kèm itemId giả: ' . $note . '; mã và vật tư giữ nguyên.';
});
$case('UC30-T03', 'Form', function () use ($nguoi, $dat, &$material, $lotDates, $opForm, $mot) {
    if ($material === null) throw new ThieuDieuKien('Phụ thuộc UC10-T01.');
    $before = (int) $mot('SELECT COUNT(*) n FROM LoNguyenLieu WHERE material_id=?', [$material->id])['n'];
    $r = $opForm($nguoi('manager'), 'lots', 'materialLots.create', ['code' => 'AUTO', 'itemId' => $material->id, 'manufacturedOn' => $lotDates['manufacturedOn']], [], ['type' => 'material']);
    $after = (int) $mot('SELECT COUNT(*) n FROM LoNguyenLieu WHERE material_id=?', [$material->id])['n'];
    $dat($r->status === 422 && $after === $before, 'Lô thiếu HSD không bị chặn (HTTP ' . $r->status . ').');
    $dat(str_contains(mb_strtolower($r->canhBao()), 'hạn sử dụng'), 'Thông báo không nêu hạn sử dụng: ' . $r->canhBao());
    return 'HTTP 422 "' . $r->canhBao() . '"; số lô không đổi.';
});
$case('UC10-T05', 'Form', function () use ($nguoi, $http, $dat, &$material, &$materialLot, $materialForm) {
    if ($materialLot === null) throw new ThieuDieuKien('Phụ thuộc UC30-T01.');
    $m = $nguoi('manager');
    $r = $m->guiForm('/materials/catalog/' . $material->id . '/sua', array_replace($materialForm, [
        'storageCondition' => 'Khô ráo', 'baseUnitId' => '8', 'expectedVersion' => (string) $material->version]));
    $after = $http($m->api('GET', '/materials/' . $material->id), 200);
    $dat(in_array($r->status, [409, 422], true) && $after->baseUnitId === '7', 'Đổi đơn vị nguyên liệu đã có lô không bị chặn (HTTP ' . $r->status . ').');
    $material = $after;
    return 'Đổi kg→lít: HTTP ' . $r->status . ' "' . $r->canhBao() . '"; đơn vị vẫn kg.';
});
$case('UC10-T07', 'Form', function () use ($nguoi, $http, $dat, $mot) {
    $row = $mot("SELECT TOP 1 m.id, m.code FROM NguyenLieu m WHERE EXISTS (SELECT 1 FROM LoNguyenLieu l JOIN TonKho t ON t.material_lot_id=l.id WHERE l.material_id=m.id) ORDER BY m.id");
    if ($row === false) throw new ThieuDieuKien('Không có nguyên liệu đã có tồn/chứng từ.');
    $m = $nguoi('manager');
    $html = $http($m->mo('/materials/catalog/' . $row['id']), 200)->html;
    $dat(!preg_match('~/materials/catalog/' . $row['id'] . '/(xoa|delete)~', $html) && !preg_match('/>\s*Xóa\s*</u', $html), 'Chi tiết có thao tác xóa.');
    [$s] = $m->api('DELETE', '/materials/' . $row['id']);
    $dat(in_array($s, [404, 405], true), 'API có đường xóa cứng (HTTP ' . $s . ').');
    $dat($mot('SELECT id FROM NguyenLieu WHERE id=?', [$row['id']]) !== false, 'Bản ghi bị xóa.');
    return 'Chi tiết ' . $row['code'] . ' không có thao tác Xóa; DELETE API HTTP ' . $s . '; bản ghi còn nguyên.';
});
$readOnly = static fn () => $fixture('chidoc', ['materials.read', 'products.read', 'warehouses.read', 'materialLots.read', 'productLots.read', 'inventory.search'], ['1']);
$case('UC10-T08', 'Form', function () use ($readOnly, $dangNhapFixture, $http, $dat, $mot) {
    $u = $dangNhapFixture($readOnly());
    $list = $http($u->mo('/materials/catalog'), 200);
    $id = $mot('SELECT TOP 1 id FROM NguyenLieu ORDER BY id')['id'];
    $http($u->mo('/materials/catalog/' . $id), 200);
    $dat(!str_contains($list->html, '/materials/catalog/them'), 'Người chỉ đọc thấy nút Thêm.');
    $codes = [$u->mo('/materials/catalog/them')->status, $u->mo('/materials/catalog/' . $id . '/sua')->status, $u->mo('/materials/catalog/' . $id . '/khoa')->status];
    $dat(array_diff($codes, [403]) === [], 'Mở thẳng form ghi trả HTTP ' . implode(',', $codes));
    return 'Danh sách và chi tiết 200, không có nút Thêm; mở thẳng Thêm/Sửa/Khóa → ' . implode(',', $codes) . '.';
}, 'Fixture tài khoản chỉ đọc tạo trong quan_ly_kho_test (xem danh sách dữ liệu thử).');
$case('UC10-T09', 'Form', function () use ($nguoi, $http, $dat, $materialForm) {
    $m = $nguoi('manager');
    $list = $http($m->mo('/materials/catalog?q=' . urlencode($materialForm['code'])), 200)->html;
    $dat(preg_match('~' . preg_quote($materialForm['code'], '~') . '.*?Kilogram~s', $list) === 1, 'Danh sách không hiện tên đơn vị Kilogram.');
    $form = $http($m->mo('/materials/catalog/them'), 200)->html;
    $dat(preg_match('/<select[^>]*name="baseUnitId"/', $form) === 1, 'Ô đơn vị cơ sở không phải danh sách chọn.');
    return 'Danh sách hiện "Kilogram"; ô đơn vị cơ sở là <select>.';
});

/* ---------------- UC19 ---------------- */
$warehouse = null;
$location = null;
$case('UC19-T01', 'Form', function () use ($nguoi, $http, $dat, $tagMa, &$warehouse, $opForm, $idTuViTri, $ghiDuLieuThu) {
    $m = $nguoi('manager');
    $body = ['code' => $tagMa . 'KHO', 'name' => 'Kho kiểm thử ' . $tagMa, 'type' => 'MATERIAL', 'capacity' => '6.000', 'capacityUnitId' => '7'];
    $r = $http($opForm($m, 'storage-locations', 'warehouses.create', $body), 303);
    $id = $idTuViTri($r) ?? throw new KhongDat('Không có liên kết tới kho mới.');
    $warehouse = $http($m->api('GET', '/warehouses/' . $id), 200);
    $ghiDuLieuThu('Kho ' . $body['code']);
    $dat($warehouse->type === 'MATERIAL' && bccomp($warehouse->capacity, '6000', 6) === 0 && $warehouse->capacityUnitId === '7', 'Sai loại/sức chứa/đơn vị: ' . $warehouse->capacity);
    [, $me] = $m->api('GET', '/auth/me');
    $dat(in_array($warehouse->id, $me->warehouseIds, true), 'Người tạo không được cấp scope kho mới.');
    return 'Form (sức chứa "6.000") → 303; kho MATERIAL, 6000 kg, người tạo có scope kho ' . $warehouse->id . '.';
});
$case('UC19-T02', 'Form', function () use ($nguoi, $http, $dat, $tagMa, &$warehouse, &$location, $ghiDuLieuThu) {
    if ($warehouse === null) throw new ThieuDieuKien('Phụ thuộc UC19-T01.');
    $m = $nguoi('manager');
    $code = $tagMa . 'VT';
    $locations = '/storage-locations?op=locations.list&id=' . $warehouse->id;
    $page = $http($m->mo($locations), 200);
    $dat($page->co('op=warehouses.createLocation&amp;id=' . $warehouse->id), 'Trang Vị trí thiếu đường dẫn Thêm vị trí.');
    $form = '/storage-locations?op=warehouses.createLocation&id=' . $warehouse->id;
    $dat($http($m->mo($form), 200)->co('type="hidden" name="params[id]"'), 'Biểu mẫu không giữ kho đã chọn.');
    $saved = $http($m->guiForm($form, ['params' => ['id' => $warehouse->id], 'body' => [
        'code' => $code, 'name' => 'Vị trí thử', 'capacity' => '2.000', 'capacityUnitId' => '7', 'area' => 'Khô',
    ]]), 303);
    $dat(str_ends_with($saved->viTri() ?? '', $locations), 'Lưu xong chưa quay về danh sách vị trí của kho.');
    $list = $http($m->api('GET', '/warehouses/' . $warehouse->id . '/locations'), 200);
    foreach ($list->data ?? $list as $row) if ($row->code === $code) $location = $row;
    $dat($location !== null && bccomp($location->capacity, '2000', 6) === 0, 'Vị trí chưa có dưới kho với sức chứa 2000.');
    $ghiDuLieuThu('Vị trí ' . $code);
    return 'Vị trí ' . $code . ' xuất hiện dưới kho ' . $warehouse->code . ', sức chứa 2000 kg.';
});
$case('UC19-T03', 'Form', function () use ($nguoi, $dat, $tagMa, $opForm, $mot) {
    $code = $tagMa . 'COUNT';
    $r = $opForm($nguoi('manager'), 'storage-locations', 'warehouses.create', ['code' => $code, 'name' => 'Kho sai đơn vị', 'type' => 'MATERIAL', 'capacity' => '100', 'capacityUnitId' => '2']);
    $dat(in_array($r->status, [409, 422], true), 'Đơn vị lon không bị chặn (HTTP ' . $r->status . ').');
    $dat((int) $mot('SELECT COUNT(*) n FROM Kho WHERE code=?', [$code])['n'] === 0, 'Đã tạo kho sai đơn vị.');
    $form = $nguoi('manager')->mo('/storage-locations?op=warehouses.create')->html;
    $lonTrongChon = preg_match('~name="body\[capacityUnitId\]".*?</select>~s', $form, $sel) && str_contains($sel[0], '>Lon<');
    return 'Gửi đơn vị Lon: HTTP ' . $r->status . ' "' . $r->canhBao() . '"; không tạo kho' . ($lonTrongChon ? '' : '; ô chọn không có đơn vị đếm') . '.';
});
$case('UC19-T04', 'Form', function () use ($nguoi, $http, $dat, $opForm) {
    $m = $nguoi('manager');
    $target = null;
    foreach ([1, 2, 3] as $w) {
        foreach ($http($m->api('GET', "/warehouses/$w/locations"), 200)->data ?? [] as $row) {
            if ($target === null && bccomp((string) ($row->occupiedCapacity ?? '0'), '1', 6) >= 0 && $row->status === 'ACTIVE') $target = [$w, $row];
        }
    }
    if ($target === null) throw new ThieuDieuKien('Không có vị trí ACTIVE đang chiếm sức chứa.');
    [$w, $row] = $target;
    $below = bcsub($row->occupiedCapacity, '1', 6);
    $r = $opForm($m, 'storage-locations', 'warehouses.updateLocation', ['capacity' => $below, 'expectedVersion' => (string) $row->version], ['id' => (string) $w, 'locationId' => $row->id]);
    $after = null;
    foreach ($http($m->api('GET', "/warehouses/$w/locations"), 200)->data as $x) if ($x->id === $row->id) $after = $x;
    if ($r->status === 303) {
        $opForm($m, 'storage-locations', 'warehouses.updateLocation', ['capacity' => $row->capacity, 'expectedVersion' => (string) $after->version], ['id' => (string) $w, 'locationId' => $row->id]);
    }
    $dat(in_array($r->status, [409, 422], true) && bccomp($after->capacity, $row->capacity, 6) === 0, 'Hạ sức chứa dưới lượng chiếm không bị chặn (HTTP ' . $r->status . ').');
    return "Vị trí {$row->code} chiếm {$row->occupiedCapacity}, đặt $below → HTTP {$r->status} \"{$r->canhBao()}\"; sức chứa giữ {$after->capacity}.";
});
$case('UC19-T05', 'Form', function () use ($nguoi, $http, $dat, &$warehouse, &$location, $opForm) {
    if ($location === null) throw new ThieuDieuKien('Phụ thuộc UC19-T02.');
    $m = $nguoi('manager');
    $http($opForm($m, 'storage-locations', 'warehouses.lockLocation', ['expectedVersion' => (string) $location->version, 'reason' => 'Kiểm thử khóa'], ['id' => $warehouse->id, 'locationId' => $location->id]), 303);
    foreach ($http($m->api('GET', '/warehouses/' . $warehouse->id . '/locations'), 200)->data as $x) if ($x->id === $location->id) $location = $x;
    $dat($location->status === 'LOCKED', 'Vị trí chưa khóa.');
    $form = $http($m->mo('/materials/receipts?op=receipts.allocate'), 200);
    $option = '~<option value="' . $location->id . '"[^>]*data-group="' . $warehouse->id . '"~s';
    $dat(!preg_match($option, $form->html), 'Phiếu nhập kho còn cho chọn vị trí đã khóa.');
    return 'Khóa qua form → LOCKED; vị trí vắng khỏi lựa chọn trên phiếu nhập nguyên liệu.';
});
$case('UC19-T06', 'Form', function () use ($nguoi, $http, $dat, &$warehouse, &$location, $opForm) {
    if ($location === null || $location->status !== 'LOCKED') throw new ThieuDieuKien('Phụ thuộc UC19-T05.');
    $m = $nguoi('manager');
    $http($opForm($m, 'storage-locations', 'warehouses.unlockLocation', ['expectedVersion' => (string) $location->version, 'reason' => 'Kiểm thử mở'], ['id' => $warehouse->id, 'locationId' => $location->id]), 303);
    foreach ($http($m->api('GET', '/warehouses/' . $warehouse->id . '/locations'), 200)->data as $x) if ($x->id === $location->id) $location = $x;
    $dat($location->status === 'ACTIVE', 'Vị trí chưa mở khóa.');
    $form = $http($m->mo('/materials/receipts?op=receipts.allocate'), 200);
    $option = '~<option value="' . $location->id . '"[^>]*data-group="' . $warehouse->id . '"~s';
    $dat(preg_match('~<select[^>]*name="body\[warehouseId\]"[^>]*>(.*?)</select>~s', $form->html, $warehouseSelect)
        && str_contains($warehouseSelect[1], 'value="' . $warehouse->id . '"')
        && !str_contains($warehouseSelect[1], 'data-historical') && preg_match($option, $form->html),
        'Kho hoặc vị trí đã mở khóa chưa có trong lựa chọn của phiếu nhập.');
    return 'Mở khóa qua form → ACTIVE; kho và vị trí ' . $location->code . ' có trong phiếu nhập nguyên liệu.';
});
$case('UC19-T07', 'Form', function () use ($nguoi, $http, $dat, $mot, $opForm) {
    $row = $mot("SELECT id, warehouse_id, version, status FROM ViTriLuuKho WHERE code='VT_NVL_KHOITAO'");
    if ($row === false || $row['status'] !== 'LOCKED') throw new ThieuDieuKien('Không có vị trí VT_NVL_KHOITAO đã ngưng sử dụng.');
    $m = $nguoi('manager');
    $r = $opForm($m, 'storage-locations', 'warehouses.unlockLocation', ['expectedVersion' => (string) $row['version'], 'reason' => 'Thử mở lại'], ['id' => (string) $row['warehouse_id'], 'locationId' => (string) $row['id']]);
    $after = $mot('SELECT status, version FROM ViTriLuuKho WHERE id=?', [$row['id']]);
    if ($after['status'] !== 'LOCKED') {
        $opForm($m, 'storage-locations', 'warehouses.lockLocation', ['expectedVersion' => (string) $after['version'], 'reason' => 'Khôi phục sau kiểm thử'], ['id' => (string) $row['warehouse_id'], 'locationId' => (string) $row['id']]);
    }
    $ledger = (int) $mot('SELECT COUNT(*) n FROM LichSuBienDongTon h JOIN TonKho t ON t.id=h.balance_id WHERE t.location_id=?', [$row['id']])['n'] ?? 0;
    $dat($after['status'] === 'LOCKED', 'Vị trí ngưng sử dụng bị mở lại (HTTP ' . $r->status . ').');
    return 'Mở khóa VT_NVL_KHOITAO: HTTP ' . $r->status . ' "' . $r->canhBao() . '"; vẫn LOCKED; lịch sử biến động còn ' . $ledger . ' dòng.';
});
$case('UC19-T08', 'Form', function () use ($fixture, $dangNhapFixture, $http, $dat, $mot, $opForm) {
    $u = $dangNhapFixture($fixture('qlkhoa', 'UC01_DEMO_warehouse', ['1']));
    $loc = $mot("SELECT TOP 1 id, version FROM ViTriLuuKho WHERE warehouse_id=2 AND status='ACTIVE' ORDER BY id");
    $overview = $http($u->mo('/storage-locations'), 200)->html;
    $dat(!str_contains($overview, 'Kho thành phẩm'), 'Tài khoản scope kho 1 thấy Kho thành phẩm.');
    $path = '/storage-locations?op=warehouses.lockLocation&id=2&locationId=' . $loc['id'];
    $open = $u->mo($path)->status;
    [$csrf, $key] = $http($u->mo('/storage-locations?op=warehouses.create'), 200)->bieuMau();
    $post = $u->gui($path, ['_csrf' => $csrf, '_key' => $key, 'params' => ['id' => '2', 'locationId' => (string) $loc['id']],
        'body' => ['expectedVersion' => (string) $loc['version'], 'reason' => 'Ngoài scope']])->status;
    $after = $mot('SELECT version FROM ViTriLuuKho WHERE id=?', [$loc['id']]);
    $dat(in_array($open, [403, 404], true) && in_array($post, [403, 404], true) && (string) $after['version'] === (string) $loc['version'],
        "Thao tác ngoài scope không bị chặn (mở $open, gửi $post).");
    $dat(!preg_match('/(warehouses|locations)\.delete/', $overview), 'Có thao tác xóa vị trí.');
    return "Quản lý chỉ scope Kho NL: không thấy Kho thành phẩm; mở thẳng URL khóa vị trí Kho TP → HTTP $open, gửi form → HTTP $post, phiên bản vị trí không đổi; không có thao tác xóa vị trí.";
}, 'Fixture quản lý kho chỉ scope kho 1 tạo trong quan_ly_kho_test.');
$case('UC19-T09', 'Form', function () use ($nguoi, $http, $dat, &$warehouse, &$location) {
    if ($location === null) throw new ThieuDieuKien('Phụ thuộc UC19-T02.');
    $m = $nguoi('manager');
    $html = $http($m->mo('/storage-locations'), 200)->html;
    $dat(str_contains($html, 'Danh sách vị trí lưu kho') && str_contains($html, $warehouse->name) && str_contains($html, $location->code), 'Tổng quan không có thẻ kho/vị trí test.');
    $dat(str_contains($html, 'Đang sử dụng') && str_contains($html, 'Đã sử dụng'), 'Thiếu trạng thái hoặc cột đã sử dụng.');
    $f = $http($m->mo('/storage-locations?locationQ=' . urlencode($location->code)), 200)->html;
    preg_match_all('~<td data-label="Mã vị trí"[^>]*>([^<]+)</td>~', $f, $codes);
    $dat($codes[1] === [$location->code], 'Lọc từ khóa giữ ' . count($codes[1]) . ' vị trí.');
    $l = $http($m->mo('/storage-locations?locationStatus=LOCKED'), 200)->html;
    $dat(!str_contains($l, '>' . $location->code . '<'), 'Lọc Đã khóa vẫn hiện vị trí đang dùng.');
    $dat(str_contains($html, 'op=locations.list'), 'Thiếu nút Vị trí để quản lý.');
    return 'Tổng quan có thẻ từng kho, cột sức chứa/đã sử dụng/trạng thái tiếng Việt; lọc từ khóa giữ đúng 1 vị trí; lọc Đã khóa loại vị trí ACTIVE; có nút Vị trí.';
});
$case('UC19-T10', 'Form', function () use ($nguoi, $http, $dat, $tagMa, &$warehouse, $opForm) {
    if ($warehouse === null) throw new ThieuDieuKien('Phụ thuộc UC19-T01.');
    $m = $nguoi('manager');
    $out = [];
    $fail = [];
    foreach (['A' => ['1,5', '1.5'], 'B' => ['1.5', '1.5'], 'C' => ['abc', null], 'D' => ['-5', null], 'E' => ['1.500', '1.5']] as $k => [$input, $expect]) {
        $code = $tagMa . 'SO' . $k;
        $r = $opForm($m, 'storage-locations', 'warehouses.createLocation', ['code' => $code, 'name' => 'Ô số ' . $input, 'capacity' => $input, 'capacityUnitId' => '7'], ['id' => $warehouse->id]);
        $saved = null;
        foreach ($http($m->api('GET', '/warehouses/' . $warehouse->id . '/locations'), 200)->data as $x) if ($x->code === $code) $saved = $x->capacity;
        $out[] = "\"$input\" → HTTP {$r->status}" . ($saved !== null ? ' lưu ' . rtrim(rtrim($saved, '0'), '.') : ' không lưu');
        if ($expect === null ? $saved !== null : ($saved === null || bccomp($saved, $expect, 6) !== 0)) $fail[] = $input;
    }
    $dat($fail === [], 'Sai với: ' . implode(', ', $fail) . '. ' . implode('; ', $out));
    return implode('; ', $out);
}, 'Gửi form không qua JavaScript (đúng hành vi khi tắt JS).');

/* ---------------- UC20 ---------------- */
$sku = null;
$tpLot = null;
$tpBody = null;
$case('UC20-T01', 'Form', function () use ($nguoi, $http, $dat, $day, &$sku, &$tpLot, &$tpBody, $opForm, $idTuViTri, $ghiDuLieuThu) {
    $m = $nguoi('manager');
    foreach ($http($m->api('GET', '/products?q=TP001'), 200)->data as $row) if ($row->code === 'TP001') $sku = $http($m->api('GET', '/products/' . $row->id), 200);
    if ($sku === null || $sku->packaging === []) throw new ThieuDieuKien('Thiếu SKU TP001 có quy cách.');
    $dat((int) $sku->shelfLifeDays === 365, 'TP001 không có HSD mặc định 365 ngày.');
    $form = $http($m->mo('/lots?type=product&op=productLots.create'), 200);
    $dat(!$form->co('name="body[code]"'), 'Biểu mẫu vẫn yêu cầu nhập mã lô thành phẩm.');
    $tpBody = ['itemId' => $sku->id, 'manufacturedOn' => $day->format('Y-m-d'), 'packagingVersionId' => $sku->packaging[0]->id];
    $r = $http($opForm($m, 'lots', 'productLots.create', $tpBody, [], ['type' => 'product']), 303);
    $tpLot = $http($m->api('GET', '/product-lots/' . $idTuViTri($r)), 200);
    $ghiDuLieuThu('Lô thành phẩm ' . $tpLot->code);
    $dat(preg_match('/^LO-TP-TP001-' . $sku->id . '-[0-9]+$/', $tpLot->code) === 1, 'Mã lô không được cấp tự động theo thành phẩm.');
    $dat($tpLot->itemId === $sku->id && $tpLot->packagingVersionId === $tpBody['packagingVersionId'] && $tpLot->expiresOn === $day->modify('+365 days')->format('Y-m-d'), 'HSD/quy cách không đúng: ' . $tpLot->expiresOn);
    return 'Bỏ trống HSD → lô ' . $tpLot->code . ' HSD ' . $tpLot->expiresOn . ' (NSX + 365), giữ quy cách ' . $tpLot->packagingVersionId . '.';
});
$case('UC20-T02', 'Form', function () use ($nguoi, $http, $dat, $day, $tagMa, &$tpBody, $opForm, $idTuViTri) {
    if ($tpBody === null) throw new ThieuDieuKien('Phụ thuộc UC20-T01.');
    $m = $nguoi('manager');
    $exp = $day->modify('+300 days')->format('Y-m-d');
    $r = $http($opForm($m, 'lots', 'productLots.create', array_replace($tpBody, ['code' => $tagMa . 'EXP', 'expiresOn' => $exp]), [], ['type' => 'product']), 303);
    $lot = $http($m->api('GET', '/product-lots/' . $idTuViTri($r)), 200);
    $dat($lot->expiresOn === $exp, 'HSD thực tế không được lưu.');
    return 'Lô ' . $lot->code . ' lưu HSD thực tế ' . $exp . '.';
});
$case('UC20-T03', 'Form', function () use ($nguoi, $dat, $day, $tagMa, &$tpBody, $opForm, $mot) {
    if ($tpBody === null) throw new ThieuDieuKien('Phụ thuộc UC20-T01.');
    $code = $tagMa . 'BADDATE';
    $r = $opForm($nguoi('manager'), 'lots', 'productLots.create', array_replace($tpBody, ['code' => $code, 'expiresOn' => $day->modify('-1 day')->format('Y-m-d')]), [], ['type' => 'product']);
    $dat($r->status === 422 && $mot('SELECT id FROM LoThanhPham WHERE code=?', [$code]) === false, 'HSD trước NSX không bị chặn (HTTP ' . $r->status . ').');
    return 'HTTP 422 "' . $r->canhBao() . '"; không tạo lô.';
});
$case('UC20-T04', 'Form', function () use ($nguoi, $http, $dat, &$tpBody, &$tpLot, $opForm) {
    if ($tpLot === null) throw new ThieuDieuKien('Phụ thuộc UC20-T01.');
    $m = $nguoi('manager');
    $sameCode = ['code' => $tpLot->code] + $tpBody;
    $r = $opForm($m, 'lots', 'productLots.create', $sameCode, [], ['type' => 'product']);
    $other = null;
    foreach ($http($m->api('GET', '/products?q=TP002'), 200)->data as $row) {
        if ($row->code === 'TP002') $other = $http($m->api('GET', '/products/' . $row->id), 200);
    }
    if ($other === null || $other->packaging === []) throw new ThieuDieuKien('Thiếu TP002 có quy cách để thử mã trùng giữa hai thành phẩm.');
    $cross = $opForm($m, 'lots', 'productLots.create', array_replace($sameCode, [
        'itemId' => $other->id, 'packagingVersionId' => $other->packaging[0]->id,
    ]), [], ['type' => 'product']);
    $copy = $http($m->api('GET', '/product-lots/' . $tpLot->id), 200);
    $dat($r->status === 409 && $cross->status === 409 && $copy->expiresOn === $tpLot->expiresOn,
        'Mã trùng chưa bị chặn hoặc lô gốc đã đổi.');
    return 'Trùng mã cùng thành phẩm và khác thành phẩm đều trả HTTP 409; lô gốc giữ nguyên.';
});
$case('UC20-T05', 'Form', function () use ($nguoi, $http, $dat, $tagMa, &$sku, &$tpBody, &$tpLot, $opForm, $idTuViTri) {
    if ($tpLot === null) throw new ThieuDieuKien('Phụ thuộc UC20-T01.');
    $m = $nguoi('manager');
    $cur = $http($m->api('GET', '/products/' . $sku->id), 200);
    $r1 = $http($opForm($m, 'finished-goods/catalog', 'products.update', ['shelfLifeDays' => '540', 'expectedVersion' => (string) $cur->version], ['id' => $sku->id]), 303);
    try {
        $r = $http($opForm($m, 'lots', 'productLots.create', array_replace($tpBody, ['code' => $tagMa . 'LOTB']), [], ['type' => 'product']), 303);
        $b = $http($m->api('GET', '/product-lots/' . $idTuViTri($r)), 200);
        $a = $http($m->api('GET', '/product-lots/' . $tpLot->id), 200);
        $dat($a->expiresOn === $tpLot->expiresOn && $b->expiresOn === (new DateTimeImmutable($tpBody['manufacturedOn']))->modify('+540 days')->format('Y-m-d'), "Lô A {$a->expiresOn}, lô B {$b->expiresOn}.");
        return "Đổi mặc định TP001 365→540: lô A giữ {$a->expiresOn}; lô B mới {$b->expiresOn}.";
    } finally {
        $now = $http($m->api('GET', '/products/' . $sku->id), 200);
        $opForm($m, 'finished-goods/catalog', 'products.update', ['shelfLifeDays' => (string) $cur->shelfLifeDays, 'expectedVersion' => (string) $now->version], ['id' => $sku->id]);
    }
}, 'Sau ca đã trả HSD mặc định TP001 về 365 ngày qua form sửa.');
$case('UC20-T06', 'Form', function () use ($nguoi, $http, $dat, $mot, $opForm) {
    $row = $mot('SELECT TOP 1 l.id FROM LoThanhPham l JOIN TonKho t ON t.product_lot_id=l.id JOIN LichSuBienDongTon h ON h.balance_id=t.id ORDER BY l.id');
    if ($row === false) throw new ThieuDieuKien('Không có lô thành phẩm đã có giao dịch.');
    $m = $nguoi('manager');
    $lot = $http($m->api('GET', '/product-lots/' . $row['id']), 200);
    $detail = $http($m->mo('/lots?type=product&op=productLots.read&id=' . $lot->id), 200);
    $dat(!$detail->co('op=productLots.update'), 'Chi tiết vẫn có thao tác sửa lô đã có lịch sử.');
    $view = $http($m->mo('/lots?type=product&op=productLots.update&id=' . $lot->id), 200);
    preg_match('~<form\b[^>]*data-workflow-fields[^>]*>(.*?)</form>~s', $view->html, $form);
    $dat($lot->hasHistory === true && isset($form[1]) && !str_contains($form[1], 'name="body[expiresOn]"')
        && !str_contains($form[1], 'type="submit"') && $view->co('chỉ để xem'),
        'Biểu mẫu vẫn cho sửa hoặc gửi lô đã có lịch sử.');
    $exp = (new DateTimeImmutable($lot->expiresOn))->modify('+10 days')->format('Y-m-d');
    $r = $opForm($m, 'lots', 'productLots.update', ['expiresOn' => $exp, 'expectedVersion' => (string) $lot->version], ['id' => $lot->id], ['type' => 'product']);
    $after = $http($m->api('GET', '/product-lots/' . $lot->id), 200);
    if ($after->expiresOn !== $lot->expiresOn) {
        $opForm($m, 'lots', 'productLots.update', ['expiresOn' => $lot->expiresOn, 'expectedVersion' => (string) $after->version], ['id' => $lot->id], ['type' => 'product']);
    }
    $dat(in_array($r->status, [409, 422], true) && $after->expiresOn === $lot->expiresOn, 'Sửa HSD lô đã giao dịch không bị chặn (HTTP ' . $r->status . ').');
    return 'Lô ' . $lot->code . ' có ledger: sửa HSD → HTTP ' . $r->status . ' "' . $r->canhBao() . '"; HSD giữ ' . $lot->expiresOn . '.';
});
$case('UC20-T07', 'Form', function () use ($nguoi, $http, $dat, $nhieu) {
    $row = $nhieu("SELECT TOP 1 l.code, l.expires_on FROM LoThanhPham l JOIN TonKho t ON t.product_lot_id=l.id WHERE t.qty_on_hand>0 GROUP BY l.code, l.expires_on HAVING COUNT(DISTINCT t.location_id)>=2");
    if ($row === []) throw new ThieuDieuKien('Không có lô thành phẩm có tồn ở hai vị trí; cần dựng bằng phiếu nhập (nhóm 4).');
    $code = $row[0]['code'];
    $m = $nguoi('manager');
    $html = $http($m->mo('/inventory?q=' . urlencode($code)), 200)->html;
    $api = $http($m->api('GET', '/inventory?q=' . urlencode($code)), 200)->data;
    $locs = array_unique(array_map(static fn ($x) => $x->locationId, $api));
    $dat(count($locs) >= 2 && substr_count($html, $code) >= 2, 'Tra cứu không hiện đủ hai vị trí.');
    $ledger = $http($m->mo('/inventory?view=ledger&lotCode=' . urlencode($code)), 200);
    $filter = $http($m->api('GET', '/inventory/ledger?lotCode=' . urlencode(strtolower($code))), 200)->data;
    $empty = $http($m->api('GET', '/inventory/ledger?lotCode=LOT-KHONG-TON-TAI'), 200)->data;
    $dat($filter !== [] && array_unique(array_column($filter, 'lotCode')) === [$code]
        && $ledger->co('name="lotCode"') && substr_count($ledger->html, $code) >= 2 && $empty === [],
        'Sổ biến động chưa lọc được theo mã lô.');
    $expiry = new DateTimeImmutable($row[0]['expires_on']);
    $dat(array_unique(array_column($api, 'expiresOn')) === [$expiry->format('Y-m-d')]
        && array_unique(array_column($filter, 'expiresOn')) === [$expiry->format('Y-m-d')]
        && str_contains($html, $expiry->format('d/m/Y')) && $ledger->co($expiry->format('d/m/Y')),
        'Hạn sử dụng trên tồn kho hoặc sổ biến động không khớp lô thành phẩm.');
    return 'Tra cứu có ' . count($api) . ' dòng ở ' . count($locs) . ' vị trí; Sổ biến động lọc đúng mã lô và hai màn hình cùng hiển thị HSD ' . $expiry->format('d/m/Y') . '.';
});
$case('UC20-T08', 'Form', function () use ($nguoi, $http, $dat, $mot, $opForm) {
    $row = $mot('SELECT TOP 1 l.id FROM LoThanhPham l JOIN TonKho t ON t.product_lot_id=l.id JOIN LichSuBienDongTon h ON h.balance_id=t.id ORDER BY l.id DESC');
    if ($row === false) throw new ThieuDieuKien('Không có lô thành phẩm có ledger.');
    $m = $nguoi('manager');
    $lot = $http($m->api('GET', '/product-lots/' . $row['id']), 200);
    $html = $http($m->mo('/lots?type=product&op=productLots.read&id=' . $lot->id), 200)->html;
    $dat(!preg_match('/productLots\.(delete|deleteDraft)/', $html), 'Có thao tác xóa lô.');
    $r = $opForm($m, 'lots', 'productLots.lock', ['expectedVersion' => (string) $lot->version, 'reason' => 'Kiểm thử khóa lô'], ['id' => $lot->id], ['type' => 'product']);
    $after = $http($m->api('GET', '/product-lots/' . $lot->id), 200);
    if ($after->status === 'LOCKED') {
        $opForm($m, 'lots', 'productLots.unlock', ['expectedVersion' => (string) $after->version, 'reason' => 'Khôi phục'], ['id' => $lot->id], ['type' => 'product']);
    }
    $ledger = (int) $mot('SELECT COUNT(*) n FROM LichSuBienDongTon h JOIN TonKho t ON t.id=h.balance_id WHERE t.product_lot_id=?', [$lot->id])['n'];
    return 'Không có thao tác xóa; khóa lô → HTTP ' . $r->status . ' (' . $after->status . '), đã mở lại; ledger còn ' . $ledger . ' dòng.';
}, 'Lô fixture được mở khóa lại sau ca.');
$case('UC20-T09', 'Form', function () use ($nguoi, $http, $dat, &$sku) {
    if ($sku === null) throw new ThieuDieuKien('Phụ thuộc UC20-T01.');
    $html = $http($nguoi('manager')->mo('/lots?type=product&op=productLots.create'), 200)->html;
    $dat(preg_match('~<select[^>]*name="body\[packagingVersionId\]"[^>]*data-packaging="itemId"~', $html) === 1, 'Ô quy cách không phải danh sách chọn gắn SKU.');
    preg_match_all('~<option value="(\d+)"[^>]*data-product="(\d+)"~', $html, $opts, PREG_SET_ORDER);
    $own = array_filter($opts, static fn ($o) => $o[2] === $sku->id);
    $dat(count($own) >= 1 && count($opts) > count($own), 'Lựa chọn quy cách không mang SKU để lọc.');
    return 'Ô quy cách là <select data-packaging="itemId">; ' . count($opts) . ' lựa chọn gắn data-product, ' . count($own) . ' thuộc TP001 (JS lọc theo SKU đã chọn).';
});

/* ---------------- UC25 ---------------- */
$newSku = null;
$skuCode = $tagMa . 'TPA';
$skuBody = static fn (array $over = []) => array_replace([
    'code' => $skuCode, 'name' => 'Nước thử ' . $skuCode, 'description' => 'SKU kiểm thử', 'baseUnitId' => '2', 'containerType' => 'CAN',
    'volumeMl' => '330', 'shelfLifeDays' => '365',
    'packaging' => [
        ['unitCode' => 'CAN', 'unitsPerPack' => '1', 'revision' => '1', 'effectiveFrom' => '2026-01-01'],
        ['unitCode' => 'PACK', 'unitsPerPack' => '6', 'revision' => '1', 'effectiveFrom' => '2026-01-01'],
        ['unitCode' => 'CARTON', 'unitsPerPack' => '24', 'revision' => '1', 'effectiveFrom' => '2026-01-01'],
    ],
    'salesPrices' => [['unitId' => '5', 'unitPrice' => '100000']],
], $over);
$case('UC25-T01', 'Form', function () use ($nguoi, $http, $dat, $skuBody, &$newSku, $opForm, $idTuViTri, $ghiDuLieuThu) {
    $m = $nguoi('manager');
    $r = $http($opForm($m, 'finished-goods/catalog', 'products.create', $skuBody()), 303);
    $newSku = $http($m->api('GET', '/products/' . $idTuViTri($r)), 200);
    $ghiDuLieuThu('Thành phẩm ' . $newSku->code);
    $html = $http($m->mo('/finished-goods/catalog?op=products.read&id=' . $newSku->id), 200)->html;
    $dat($newSku->containerType === 'CAN' && $newSku->baseUnitId === '2' && (int) $newSku->shelfLifeDays === 365 && bccomp($newSku->volumeMl, '330', 6) === 0, 'Dữ liệu SKU không khớp.');
    $dat(str_contains($html, 'Lon') && !preg_match('~<dd>\s*CAN\s*</dd>~', $html), 'Chi tiết chưa hiện nhãn tiếng Việt.');
    return 'SKU ' . $newSku->code . ': CAN, 330 ml, đơn vị Lon, HSD 365; chi tiết hiện tiếng Việt.';
});
$case('UC25-T02', 'Form', function () use ($nguoi, $dat, $skuBody, $opForm, $mot, $tagMa, $skuCode) {
    $m = $nguoi('manager');
    $out = [];
    foreach ([['code' => $skuCode], ['code' => $tagMa . 'TPB', 'name' => ''], ['code' => $tagMa . 'TPC', 'volumeMl' => '0'], ['code' => $tagMa . 'TPD', 'volumeMl' => '-330']] as $over) {
        $r = $opForm($m, 'finished-goods/catalog', 'products.create', $skuBody($over));
        $n = (int) $mot('SELECT COUNT(*) n FROM ThanhPham WHERE code=?', [$over['code']])['n'];
        $dat(in_array($r->status, [409, 422], true) && $n === ($over['code'] === $skuCode ? 1 : 0), json_encode($over, JSON_UNESCAPED_UNICODE) . ' không bị chặn (HTTP ' . $r->status . ').');
        $out[] = json_encode($over, JSON_UNESCAPED_UNICODE) . ' → ' . $r->status . ' "' . $r->canhBao() . '"';
    }
    return implode('; ', $out);
});
$case('UC25-T03', 'Form', function () use ($nguoi, $http, $dat) {
    $m = $nguoi('manager');
    $out = [];
    foreach (['TP001' => '1440', 'TP015' => '1920'] as $code => $palletBase) {
        $p = null;
        foreach ($http($m->api('GET', '/products?q=' . $code), 200)->data as $row) if ($row->code === $code) $p = $http($m->api('GET', '/products/' . $row->id), 200);
        if ($p === null) throw new ThieuDieuKien('Thiếu ' . $code);
        $f = [];
        foreach ($p->packaging as $pk) $f[$pk->unitCode] = $pk->unitsPerPack;
        $dat(bccomp($f['PACK'] ?? '0', '6', 6) === 0 && bccomp($f['CARTON'] ?? '0', '24', 6) === 0 && bccomp($f['PALLET'] ?? '0', $palletBase, 6) === 0,
            "$code quy cách " . json_encode($f));
        $html = $http($m->mo('/finished-goods/catalog?op=products.read&id=' . $p->id), 200)->html;
        $dat(str_contains($html, '1.440') || str_contains($html, '1.920') || str_contains($html, '24'), 'Chi tiết không hiện quy cách.');
        $out[] = "$code: lốc 6, thùng 24, pallet " . $palletBase;
    }
    return implode('; ', $out) . '. Đối chiếu dữ liệu quy cách và chi tiết SKU; chưa kiểm form chứng từ (xem UC11).';
});
$case('UC25-T04', 'Form', function () use ($nguoi, $http, $dat, &$newSku, $opForm, $day) {
    if ($newSku === null) throw new ThieuDieuKien('Phụ thuộc UC25-T01.');
    $m = $nguoi('manager');
    $cur = $http($m->api('GET', '/products/' . $newSku->id), 200);
    $pk = array_map(static fn ($p) => ['unitCode' => $p->unitCode, 'unitsPerPack' => rtrim(rtrim($p->unitsPerPack, '0'), '.'), 'revision' => (string) $p->revision, 'effectiveFrom' => $p->effectiveFrom], $cur->packaging);
    $edited = $pk;
    foreach ($edited as &$p) if ($p['unitCode'] === 'CARTON') $p['unitsPerPack'] = '30';
    unset($p);
    $r1 = $opForm($m, 'finished-goods/catalog', 'products.update', ['packaging' => $edited, 'expectedVersion' => (string) $cur->version], ['id' => $newSku->id]);
    $mid = $http($m->api('GET', '/products/' . $newSku->id), 200);
    $v1 = array_values(array_filter($mid->packaging, static fn ($p) => $p->unitCode === 'CARTON' && (int) $p->revision === 1))[0] ?? null;
    $dat($v1 !== null && bccomp($v1->unitsPerPack, '24', 6) === 0, 'Phiên bản v1 bị sửa thành ' . ($v1->unitsPerPack ?? '?'));
    $added = [...$pk, ['unitCode' => 'CARTON', 'unitsPerPack' => '30', 'revision' => '2', 'effectiveFrom' => $day->modify('+1 day')->format('Y-m-d')]];
    $r2 = $http($opForm($m, 'finished-goods/catalog', 'products.update', ['packaging' => $added, 'expectedVersion' => (string) $mid->version], ['id' => $newSku->id]), 303);
    $after = $http($m->api('GET', '/products/' . $newSku->id), 200);
    $revs = array_map(static fn ($p) => $p->unitCode . ' v' . $p->revision . '=' . rtrim(rtrim($p->unitsPerPack, '0'), '.'), $after->packaging);
    $dat(count(array_filter($after->packaging, static fn ($p) => $p->unitCode === 'CARTON')) === 2, 'Không thêm được v2.');
    $newSku = $after;
    return 'Sửa v1 thành 30: HTTP ' . $r1->status . ', v1 vẫn 24; thêm v2 → 303; quy cách: ' . implode(', ', $revs) . '.';
});
$case('UC25-T05', 'Form', function () use ($nguoi, $http, $dat, $day, $tagMa, &$newSku, $opForm, $idTuViTri) {
    if ($newSku === null) throw new ThieuDieuKien('Phụ thuộc UC25-T01.');
    $m = $nguoi('manager');
    $base = ['itemId' => $newSku->id, 'manufacturedOn' => $day->format('Y-m-d'), 'packagingVersionId' => $newSku->packaging[0]->id];
    $l1 = $http($m->api('GET', '/product-lots/' . $idTuViTri($http($opForm($m, 'lots', 'productLots.create', $base + ['code' => $tagMa . 'L1'], [], ['type' => 'product']), 303))), 200);
    $exp2 = $day->modify('+300 days')->format('Y-m-d');
    $l2 = $http($m->api('GET', '/product-lots/' . $idTuViTri($http($opForm($m, 'lots', 'productLots.create', $base + ['code' => $tagMa . 'L2', 'expiresOn' => $exp2], [], ['type' => 'product']), 303))), 200);
    $cur = $http($m->api('GET', '/products/' . $newSku->id), 200);
    $http($opForm($m, 'finished-goods/catalog', 'products.update', ['shelfLifeDays' => '400', 'expectedVersion' => (string) $cur->version], ['id' => $newSku->id]), 303);
    $a = $http($m->api('GET', '/product-lots/' . $l1->id), 200);
    $b = $http($m->api('GET', '/product-lots/' . $l2->id), 200);
    $dat($l1->expiresOn === $day->modify('+365 days')->format('Y-m-d') && $a->expiresOn === $l1->expiresOn && $b->expiresOn === $exp2, 'HSD lô thay đổi sau khi đổi mặc định.');
    return "Lô 1 (trống HSD) {$a->expiresOn}, lô 2 (HSD thực tế) {$b->expiresOn}; đổi mặc định 365→400 không đổi hai lô.";
});
$case('UC25-T06', 'Form', fn () => throw new ThieuDieuKien('Cần đơn khách hàng đã xác nhận và đơn nháp cho SKU có giá; dựng ở nhóm 2 (UC11) rồi chạy lại.'));
$case('UC25-T07', 'Form', fn () => throw new ThieuDieuKien('Cần SKU có chứng từ đã xác nhận; dựng ở nhóm 2 (UC11) rồi chạy lại.'));
$case('UC25-T08', 'Form', function () use ($readOnly, $dangNhapFixture, $nguoi, $http, $dat) {
    $u = $dangNhapFixture($readOnly());
    $list = $http($u->mo('/finished-goods/catalog'), 200);
    $dat(!str_contains($list->html, 'op=products.create'), 'Người chỉ đọc thấy nút Thêm thành phẩm.');
    $s1 = $u->mo('/finished-goods/catalog?op=products.create')->status;
    $s2 = $nguoi('customer')->mo('/finished-goods/catalog')->status;
    $dat($s1 === 403 && $s2 === 403, "Mở form thêm HTTP $s1; khách hàng mở danh mục HTTP $s2.");
    return "Chỉ đọc: danh sách 200, không có nút Thêm, mở thẳng form → $s1. Khách hàng (ngoài chức năng) → $s2.";
});
$case('UC25-T09', 'Form', function () use ($nguoi, $http, $dat) {
    $m = $nguoi('manager');
    $list = $http($m->mo('/finished-goods/catalog'), 200)->html;
    $dat(preg_match('/Chai nhựa PET|Chai thủy tinh|>Lon</u', $list) === 1 && !preg_match('~<td[^>]*>\s*(PET|GLASS|CAN)\s*</td>~', $list), 'Danh sách còn mã bao bì thô.');
    $form = $http($m->mo('/finished-goods/catalog?op=products.create'), 200)->html;
    $dat(str_contains($form, '>Chai nhựa PET<') && str_contains($form, '>Lon<'), 'Ô chọn bao bì chưa có nhãn tiếng Việt.');
    return 'Danh sách và ô chọn loại bao bì hiện Chai nhựa PET / Chai thủy tinh / Lon.';
});

/* ---------------- UC30 (còn lại) ---------------- */
$case('UC30-T04', 'Form', function () use ($nguoi, $dat, $day, &$material, $opForm, $mot) {
    if ($material === null) throw new ThieuDieuKien('Phụ thuộc UC10-T01.');
    $r = $opForm($nguoi('manager'), 'lots', 'materialLots.create', ['code' => 'AUTO', 'itemId' => $material->id,
        'manufacturedOn' => $day->modify('-5 days')->format('Y-m-d'), 'expiresOn' => $day->modify('-6 days')->format('Y-m-d')], [], ['type' => 'material']);
    $dat($r->status === 422, 'HSD trước NSX không bị chặn (HTTP ' . $r->status . ').');
    $expired = $mot("SELECT TOP 1 l.id, l.code FROM LoNguyenLieu l JOIN TonKho t ON t.material_lot_id=l.id WHERE t.qty_on_hand>0 AND l.expires_on < CAST(SYSUTCDATETIME() AS date)");
    if ($expired === false) {
        throw new ThieuDieuKien('Phần 1 đạt (HSD trước NSX → 422 "' . $r->canhBao() . '"). Phần 2 cần lô NL quá HSD còn tồn; bản sao không có, chưa dựng được bằng chứng từ hợp lệ.');
    }
    return 'HSD trước NSX → 422; có lô quá hạn ' . $expired['code'] . ' (kiểm nguồn xuất ở nhóm 3).';
});
$case('UC30-T05', 'Form', function () use ($nguoi, $fixture, $dangNhapFixture, $http, $dat, $mot) {
    $row = $mot("SELECT TOP 1 l.code, w.id wid FROM LoNguyenLieu l JOIN TonKho t ON t.material_lot_id=l.id JOIN ViTriLuuKho v ON v.id=t.location_id JOIN Kho w ON w.id=v.warehouse_id WHERE t.qty_on_hand>0 AND w.id=1 ORDER BY l.id");
    if ($row === false) throw new ThieuDieuKien('Không có lô NL có tồn ở kho 1.');
    $m = $nguoi('manager');
    $html = $http($m->mo('/inventory?q=' . urlencode(explode(' ', $row['code'])[0])), 200)->html;
    $dat(str_contains($html, $row['code']) && str_contains($html, 'Kho nguyên liệu'), 'Người có scope không thấy lô/vị trí.');
    $u = $dangNhapFixture($fixture('nvkho2', 'UC01_DEMO_staff', ['2']));
    $other = $http($u->mo('/inventory?q=' . urlencode($row['code'])), 200)->html;
    $dat(!preg_match('~<td[^>]*>[^<]*' . preg_quote($row['code'], '~') . '~u', $other), 'Tài khoản chỉ scope kho 2 thấy dòng tồn của lô kho 1.');
    $ledger = $http($m->mo('/inventory?view=ledger&warehouseId=1'), 200);
    return 'Quản lý thấy lô ' . $row['code'] . ' ở Kho nguyên liệu kèm vị trí; nhân viên chỉ scope kho 2 không thấy lô này; sổ biến động mở được.';
}, 'Fixture nhân viên kho chỉ scope kho 2 tạo trong quan_ly_kho_test.');
$case('UC30-T06', 'Form', function () use ($nguoi, $dat, $with, &$material, $lotDates, $nhieu, $base) {
    if ($material === null) throw new ThieuDieuKien('Phụ thuộc UC10-T01.');
    $m1 = $nguoi('manager');
    $m2 = $nguoi('manager2');
    $path = $with('/lots', ['type' => 'material', 'op' => 'materialLots.create']);
    $handles = [];
    $mh = curl_multi_init();
    foreach ([$m1, $m2] as $u) {
        [$csrf, $key] = $u->mo($path)->bieuMau();
        $ch = curl_init(str_replace('localhost:', '127.0.0.1:', $base) . $path);
        curl_setopt_array($ch, [CURLOPT_POST => true, CURLOPT_RETURNTRANSFER => true, CURLOPT_HTTPHEADER => [
            'Host: localhost:' . parse_url($base, PHP_URL_PORT), 'Origin: http://localhost:' . parse_url($base, PHP_URL_PORT),
            'Cookie: ' . implode('; ', array_map(static fn ($n, $v) => "$n=$v", array_keys($u->cookies), $u->cookies)),
        ], CURLOPT_POSTFIELDS => http_build_query(['_csrf' => $csrf, '_key' => $key, 'body' => ['code' => 'AUTO', 'itemId' => $material->id] + $lotDates])]);
        curl_multi_add_handle($mh, $ch);
        $handles[] = $ch;
    }
    do { curl_multi_exec($mh, $running); curl_multi_select($mh); } while ($running > 0);
    $codes = array_map(static fn ($ch) => curl_getinfo($ch, CURLINFO_HTTP_CODE), $handles);
    $lots = $nhieu('SELECT code, COUNT(*) n FROM LoNguyenLieu WHERE material_id=? GROUP BY code HAVING COUNT(*)>1', [$material->id]);
    $dat($lots === [], 'Có mã lô trùng: ' . json_encode($lots));
    return 'Hai quản lý gửi song song (curl_multi): HTTP ' . implode(',', $codes) . '; không có mã lô trùng cho nguyên liệu.';
});
$case('UC30-T07', 'Form', function () use ($nguoi, $http, $dat, $mot, $opForm) {
    $row = $mot('SELECT TOP 1 l.id FROM LoNguyenLieu l JOIN TonKho t ON t.material_lot_id=l.id JOIN LichSuBienDongTon h ON h.balance_id=t.id ORDER BY l.id DESC');
    if ($row === false) throw new ThieuDieuKien('Không có lô NL có chứng từ đã ghi sổ.');
    $m = $nguoi('manager');
    $lot = $http($m->api('GET', '/material-lots/' . $row['id']), 200);
    $html = $http($m->mo('/lots?type=material&op=materialLots.read&id=' . $lot->id), 200)->html;
    $dat(!preg_match('/materialLots\.(delete|deleteDraft)/', $html), 'Có thao tác xóa lô.');
    $r = $opForm($m, 'lots', 'materialLots.lock', ['expectedVersion' => (string) $lot->version, 'reason' => 'Kiểm thử'], ['id' => $lot->id], ['type' => 'material']);
    $locked = $http($m->api('GET', '/material-lots/' . $lot->id), 200);
    $inLookup = false;
    if ($m->co('receipts.postMaterial')) {
        foreach ($http($m->api('GET', '/lookups/material-lots'), 200)->data as $x) $inLookup = $inLookup || $x->id === $lot->id;
    }
    if ($locked->status === 'LOCKED') {
        $opForm($m, 'lots', 'materialLots.unlock', ['expectedVersion' => (string) $locked->version, 'reason' => 'Khôi phục'], ['id' => $lot->id], ['type' => 'material']);
    }
    $dat($locked->status === 'LOCKED' && !$inLookup, 'Lô khóa vẫn là lựa chọn cấp mới.');
    $http($m->mo('/lots?type=material&op=materialLots.read&id=' . $lot->id), 200);
    return 'Không có thao tác xóa; khóa → ' . $locked->status . ', không còn trong danh mục chọn lô; chi tiết vẫn đọc được; đã mở khóa lại.';
}, 'Lô fixture được mở khóa lại sau ca.');
$case('UC30-T08', 'Form', function () use ($readOnly, $dangNhapFixture, $nguoi, $http, $dat) {
    $u = $dangNhapFixture($readOnly());
    $list = $http($u->mo('/lots?type=material'), 200);
    $dat(!str_contains($list->html, 'op=materialLots.create'), 'Người chỉ đọc thấy nút Thêm lô.');
    $s1 = $u->mo('/lots?type=material&op=materialLots.create')->status;
    $s2 = $nguoi('customer')->mo('/lots?type=material')->status;
    $dat($s1 === 403 && $s2 === 403, "Mở form thêm lô HTTP $s1; khách hàng HTTP $s2.");
    return "Chỉ đọc: danh sách 200, không có Thêm, mở thẳng form → $s1; khách hàng → $s2.";
});
$case('UC30-T09', 'Form', function () use ($nguoi, $http, $dat, &$material, &$materialLot) {
    if ($materialLot === null) throw new ThieuDieuKien('Phụ thuộc UC30-T01.');
    $html = $http($nguoi('manager')->mo('/lots?type=material&q=' . urlencode($materialLot->code)), 200)->html;
    $dat(preg_match('~' . preg_quote($materialLot->code, '~') . '.*?' . preg_quote($material->name, '~') . '~su', $html) === 1, 'Cột mặt hàng không hiện tên nguyên liệu.');
    return 'Dòng lô ' . $materialLot->code . ' hiện tên "' . $material->name . '".';
});
