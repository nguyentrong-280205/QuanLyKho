<?php
declare(strict_types=1);

$material = null;
$materialCode = $tag . 'NL';
$materialBody = ['code' => $materialCode, 'name' => 'Đường thử ' . $tag, 'baseUnitId' => '7', 'requiresExpiry' => true, 'storageCondition' => 'Khô'];
$case('UC10-T01', function () use ($manager, &$material, $status, $check, $materialBody, $db) {
    $form = $status($manager->http('GET', '/materials/catalog/them'), 200);
    $check(preg_match('/name="_key" value="([^"]+)"/', $form, $key) === 1, 'Thiếu idempotency key.');
    $status($manager->http('POST', '/materials/catalog/them', $materialBody + [
        '_csrf' => $manager->csrf, '_key' => $key[1], 'requiresExpiry' => '1',
    ]), 303);
    $q = $db->prepare('SELECT id FROM NguyenLieu WHERE code=?');
    $q->execute([$materialBody['code']]);
    $id = $q->fetchColumn();
    $q->closeCursor();
    $check($id !== false, 'Không thấy nguyên liệu mới.');
    $material = $status($manager->api('GET', '/materials/' . $id), 200);
    $check($material->name === $materialBody['name'] && $material->baseUnitId === '7' && $material->requiresExpiry, 'Dữ liệu nguyên liệu không khớp.');
});
$case('UC10-T02', function () use ($manager, $status, $check, $materialBody, $db) {
    $status($manager->api('POST', '/materials', array_replace($materialBody, ['name' => 'Bản trùng'])), 409);
    $q = $db->prepare('SELECT name FROM NguyenLieu WHERE code=?'); $q->execute([$materialBody['code']]);
    $check($q->fetchAll(PDO::FETCH_COLUMN) === [$materialBody['name']], 'Mã trùng làm thay đổi bản gốc.');
});
$case('UC10-T03', function () use ($manager, $status, $check, $materialBody, $db, $tag) {
    $data = array_replace($materialBody, ['code' => $tag . 'BAD', 'baseUnitId' => '']);
    $html = $status($manager->http('POST', '/materials/catalog/them', $data + [
        '_csrf' => $manager->csrf, '_key' => Kho\YeuCau::maNgauNhien(),
    ]), 422);
    $q = $db->prepare('SELECT COUNT(*) FROM NguyenLieu WHERE code=?'); $q->execute([$data['code']]);
    $check(str_contains($html, 'role="alert"') && (int) $q->fetchColumn() === 0, 'Thiếu đơn vị không hiển thị lỗi hoặc đã tạo dữ liệu.');
    $q->closeCursor();
});
$case('UC10-T04', function () use ($manager, &$material, $status, $check) {
    $id = $material->id;
    $status($manager->api('PUT', '/materials/' . $id, ['expectedVersion' => $material->version, 'storageCondition' => 'Khô ráo']), 200);
    $material = $status($manager->api('GET', '/materials/' . $id), 200);
    $check($material->id === $id && $material->storageCondition === 'Khô ráo', 'Cập nhật mô tả không đúng.');
});
$case('UC10-T06', function () use ($manager, &$material, $status, $check) {
    $path = '/materials/' . $material->id;
    $status($manager->api('POST', $path . '/lock', ['expectedVersion' => $material->version]), 200);
    $material = $status($manager->api('GET', $path), 200);
    $check($material->status === 'LOCKED', 'Không khóa được.');
    $status($manager->api('POST', $path . '/unlock', ['expectedVersion' => $material->version]), 200);
    $material = $status($manager->api('GET', $path), 200);
    $check($material->status === 'ACTIVE', 'Không mở khóa được.');
});

$materialLot = null;
$lotQuery = ['type' => 'material', 'op' => 'materialLots.create'];
$lotDates = ['manufacturedOn' => $day->modify('-1 day')->format('Y-m-d'), 'expiresOn' => $day->modify('+90 days')->format('Y-m-d')];
$case('UC30-T01', function () use ($manager, &$materialLot, &$material, $status, $check, $lotDates, $with, $lotQuery) {
    $html = $status($manager->http('GET', $with('/lots', $lotQuery)), 200);
    $check($material !== null, 'Thiếu nguyên liệu fixture.');
    $saved = $manager->http('POST', $with('/lots', $lotQuery), [
        '_csrf' => $manager->csrf, '_key' => Kho\YeuCau::maNgauNhien(),
        'body' => ['itemId' => $material->id] + $lotDates,
    ]);
    $status($saved, 303);
    $location = implode("\n", $saved[2]);
    $check(preg_match('/^Location: [^\n]*[?&]id=([0-9]+)$/mi', $location, $id) === 1, 'Thiếu liên kết tới lô vừa tạo.');
    $materialLot = $status($manager->api('GET', '/material-lots/' . $id[1]), 200);
    $check(str_starts_with($materialLot->code, 'LO-'), 'API không sinh mã lô nguyên liệu.');
    $check(!preg_match('/<input(?=[^>]*name="body\[code\]")(?![^>]*(?:readonly|type="hidden"))[^>]*>/', $html), 'PHP View vẫn cho nhập mã lô nguyên liệu khi tạo.');
});
$case('UC30-T02', function () use ($manager, &$materialLot, $status, $check, $with) {
    $check($materialLot !== null, 'Thiếu lô nguyên liệu fixture.');
    $path = '/material-lots/' . $materialLot->id;
    $status($manager->api('PUT', $path, ['expectedVersion' => $materialLot->version, 'itemId' => '1']), 409, 422);
    $actual = $status($manager->api('GET', $path), 200);
    $check($actual->code === $materialLot->code && $actual->itemId === $materialLot->itemId, 'API đã đổi định danh của lô.');
    $html = $status($manager->http('GET', $with('/lots', ['type' => 'material', 'op' => 'materialLots.update', 'id' => $actual->id])), 200);
    $check(!str_contains($html, 'name="body[itemId]"') && !str_contains($html, 'name="body[code]"'), 'PHP View vẫn cho sửa nguyên liệu hoặc mã lô.');
});
$case('UC30-T03', function () use ($manager, &$material, $status, $check, $lotDates) {
    $check($material !== null, 'Thiếu nguyên liệu fixture.');
    $error = $status($manager->api('POST', '/material-lots', ['code' => 'AUTO', 'itemId' => $material->id, 'manufacturedOn' => $lotDates['manufacturedOn']]), 422);
    $check(str_contains($error->error->message, 'hạn sử dụng'), 'Không xác minh được lý do thiếu hạn sử dụng.');
});
$case('UC10-T05', function () use ($manager, &$material, &$materialLot, $status, $check) {
    $check($materialLot !== null, 'Thiếu lô nguyên liệu ràng buộc.');
    $path = '/materials/' . $material->id;
    $status($manager->api('PUT', $path, ['expectedVersion' => $material->version, 'baseUnitId' => '8']), 409, 422);
    $check($status($manager->api('GET', $path), 200)->baseUnitId === '7', 'Đã đổi đơn vị của nguyên liệu có lô.');
});

$orderDraft = null;
$orderBody = null;
$customerId = $status($customer->api('GET', '/auth/me'), 200)->customerId;
$profile = $db->prepare('UPDATE KhachHang SET name=?,address=?,phone=? WHERE id=?');
$profile->execute(['Người nhận kiểm thử', 'Địa chỉ hồ sơ ' . $tag, '0900000001', $customerId]);
$case('UC11-T01', function () use ($customer, $status, $check, $apiRows, $day, &$orderDraft, &$orderBody, $db) {
    $products = $apiRows($customer, '/lookups/products');
    $pack = $sku = null;
    foreach ($products as $row) {
        foreach ($row->packaging as $packaging) {
            if ((string) $packaging->unitId === '5' && bccomp($packaging->unitsPerPack, '24', 6) === 0) {
                $sku = $row; $pack = $packaging; break 2;
            }
        }
    }
    $check($sku !== null, 'Không có SKU bán theo thùng 24 lon.');
    $defaults = $status($customer->api('GET', '/orders/delivery-defaults'), 200);
    $defaults = $defaults->data ?? $defaults;
    $form = $status($customer->http('GET', '/orders?op=orders.create'), 200);
    $orderBody = [
        'dueDate' => $day->modify('+7 days')->format('Y-m-d'),
        'deliveryAddress' => $defaults->deliveryAddress ?? 'Địa chỉ kiểm thử',
        'recipient' => $defaults->recipient ?? 'Người nhận kiểm thử', 'recipientPhone' => $defaults->recipientPhone ?? '0900000001',
        'lines' => [['productId' => $sku->id, 'unitId' => $pack->unitId, 'packagingVersionId' => $pack->id, 'quantity' => '2']],
    ];
    $check(str_contains($form, htmlspecialchars($defaults->deliveryAddress ?? '', ENT_QUOTES, 'UTF-8'))
        && str_contains($form, 'value="' . ($defaults->recipientPhone ?? '') . '"'), 'Form không tự điền thông tin giao hàng.');
    $status($customer->http('POST', '/orders?op=orders.create', ['_csrf' => $customer->csrf,
        '_key' => Kho\YeuCau::maNgauNhien(), 'body' => $orderBody]), 303);
    $row = $status($customer->api('GET', '/orders?page=1&pageSize=1&status=NHAP'), 200)->data[0] ?? null;
    $check($row !== null, 'Không thấy đơn nháp sau khi gửi HTML Form.');
    $orderDraft = $status($customer->api('GET', '/orders/' . $row->id), 200);
    $q = $db->prepare('SELECT qty_base FROM ChiTietDonHang WHERE id=?'); $q->execute([$orderDraft->lines[0]->id]);
    $baseQuantity = $q->fetchColumn(); $q->closeCursor();
    $check($orderDraft->status === 'NHAP' && $baseQuantity !== false && bccomp((string) $baseQuantity, '48', 6) === 0
        && $orderDraft->deliveryAddress === $orderBody['deliveryAddress'] && $orderDraft->recipientPhone === $orderBody['recipientPhone'], 'Đơn nháp, thông tin giao hoặc quy đổi 48 lon không đúng.');
});
$case('UC11-T02', function () use ($customer, &$orderBody, $customerId, $profile, $tag, $status, $check) {
    if ($orderBody === null) { throw new ThieuDuLieuKiemThu('Thiếu dữ liệu đặt hàng.'); }
    $address = 'Địa chỉ hồ sơ ' . $tag;
    $profile->execute(['Người nhận kiểm thử', $address, null, $customerId]);
    try {
        $form = $status($customer->http('GET', '/orders?op=orders.create'), 200);
        $check(str_contains($form, $address) && str_contains($form, 'Người nhận kiểm thử')
            && preg_match('/name="body\[recipientPhone\]"[^>]*value=""/', $form) === 1, 'Hai trường hồ sơ hoặc ô điện thoại trống không đúng.');
        $r = $status($customer->api('POST', '/orders', array_replace($orderBody, ['recipientPhone' => '0900000002'])), 201);
        $check($r->recipientPhone === '0900000002', 'Chưa lưu số điện thoại bổ sung.');
    } finally {
        $profile->execute(['Người nhận kiểm thử', $address, '0900000001', $customerId]);
    }
});
$case('UC11-T03', function () use ($customer, &$orderBody, $tag, $status, $check) {
    if ($orderBody === null) { throw new ThieuDuLieuKiemThu('Thiếu dữ liệu đặt hàng.'); }
    $addr = 'Địa chỉ riêng của đơn ' . $tag;
    $r = $status($customer->api('POST', '/orders', array_replace($orderBody, ['deliveryAddress' => $addr])), 201);
    $details = $status($customer->api('GET', '/orders/' . $r->id), 200);
    $defaults = $status($customer->api('GET', '/orders/delivery-defaults'), 200);
    $check($details->deliveryAddress === $addr && ($defaults->data ?? $defaults)->deliveryAddress === 'Địa chỉ hồ sơ ' . $tag, 'Địa chỉ đơn hoặc hồ sơ không được tách riêng.');
});
$case('UC11-T04', function () use ($customer, &$orderBody, $day, $status, $check) {
    $check($orderBody !== null, 'Thiếu dữ liệu đặt hàng kiểm thử.');
    $error = $status($customer->api('POST', '/orders', array_replace($orderBody, ['dueDate' => $day->modify('+6 days')->format('Y-m-d')])), 422);
    $check($error->error->code !== 'VALIDATION_FAILED', 'Lỗi không đến từ quy tắc nghiệp vụ ngày giao.');
});
$confirmed = null;
$case('UC11-T05', function () use ($customer, &$orderDraft, &$confirmed, $status, $check) {
    $check($orderDraft !== null, 'Thiếu đơn nháp để xác nhận.');
    $status($customer->http('POST', '/orders?op=orders.submit&id=' . $orderDraft->id, [
        '_csrf' => $customer->csrf, '_key' => Kho\YeuCau::maNgauNhien(),
        'body' => ['expectedVersion' => $orderDraft->version],
    ]), 303);
    $result = $status($customer->api('GET', '/orders/' . $orderDraft->id), 200);
    $check($result->status !== 'NHAP' && isset($result->totalAmount, $orderDraft->estimatedTotalAmount, $result->lines[0]->unitPrice)
        && bccomp($result->totalAmount, $orderDraft->estimatedTotalAmount, 0) === 0, 'Không xác nhận hoặc chốt tiền theo đơn giá hiệu lực.');
    $confirmed = $result;
});
$case('UC11-T08', function () use ($customer, $status, $check) {
    $html = $status($customer->http('GET', '/orders?op=orders.create'), 200);
    $check(str_contains($html, '<dialog open') && str_contains($html, 'data-return="/kho/orders#them-don-hang"'), 'Thiếu hộp thoại đặt hàng hoặc đích khôi phục focus.');
    throw new ThieuDuLieuKiemThu('HTML đúng. Cần chạy Edge để xác minh phím Esc và focus.');
});

$warehouse = null;
$warehouseBody = ['code' => $tag . 'KHO', 'name' => 'Kho kiểm thử ' . $tag, 'type' => 'MATERIAL', 'capacity' => '6000', 'capacityUnitId' => '7'];
$case('UC19-T01', function () use ($manager, &$warehouse, $warehouseBody, $status, $check, $db) {
    $warehouse = $status($manager->api('POST', '/warehouses', $warehouseBody), 201);
    $check($warehouse->type === 'MATERIAL' && bccomp($warehouse->capacity, '6000', 6) === 0 && $warehouse->capacityUnitId === '7', 'Sai sức chứa hoặc đơn vị.');
    $me = $status($manager->api('GET', '/auth/me'), 200);
    $check(in_array($warehouse->id, $me->warehouseIds, true), 'Kho mới không được cấp scope cho người tạo.');
});
$case('UC19-T02', function () use ($manager, &$warehouse, $status, $check, $tag, $apiRows) {
    $warehouses = $apiRows($manager, '/lookups/warehouses');
    $fixture = $warehouse ?? (array_values(array_filter($warehouses, static fn ($w) => ($w->capacityUnitId ?? '') === '7'))[0] ?? null);
    if ($fixture === null) { throw new ThieuDuLieuKiemThu('Thiếu kho test dùng kg.'); }
    $path = '/warehouses/' . $fixture->id . '/locations';
    $code = $tag . 'VT';
    $status($manager->api('POST', $path, ['code' => $code, 'name' => 'Vị trí thử', 'capacity' => '2000', 'capacityUnitId' => '7', 'storageRule' => 'Khô']), 201);
    $list = $status($manager->api('GET', $path), 200);
    $rows = $list->data ?? $list;
    $check(count(array_filter((array) $rows, static fn ($x) => ($x->code ?? '') === $code && bccomp($x->capacity, '2000', 6) === 0)) === 1, 'Vị trí chưa xuất hiện đúng kho với sức chứa cấu hình.');
});
$case('UC19-T03', function () use ($manager, $warehouseBody, $status, $db, $tag, $check) {
    $code = $tag . 'COUNT';
    $status($manager->api('POST', '/warehouses', array_replace($warehouseBody, ['code' => $code, 'capacityUnitId' => '2'])), 422);
    $stmt = $db->prepare('SELECT COUNT(*) FROM Kho WHERE code=?'); $stmt->execute([$code]);
    $check((int) $stmt->fetchColumn() === 0, 'Đã tạo kho với đơn vị đếm.'); $stmt->closeCursor();
});
$case('UC05-T06', function () use ($manager, $status, $check, $with) {
    $html = $status($manager->http('GET', $with('/reports', ['view' => 'movements', 'from' => '2020-01-01', 'to' => '2020-01-02'])), 200);
    $check(str_contains($html, 'Không có dữ liệu.'), 'Báo cáo kho trống không có trạng thái rỗng.');
});

$tpPath = '/product-lots';
$tpBody = null;
$tpLot = null;
$case('UC20-T01', function () use ($customer, $manager, $apiRows, $day, $tag, $tpPath, &$tpBody, &$tpLot, $status, $check) {
    $skus = array_values(array_filter($apiRows($customer, '/lookups/products'), static fn ($sku) => $sku->code === 'TP001'));
    $sku = $skus[0] ?? null;
    $check($sku !== null && $sku->packaging !== [], 'Thiếu quy cách SKU TP001.');
    $tpBody = ['code' => $tag . 'LOT', 'itemId' => $sku->id, 'manufacturedOn' => $day->format('Y-m-d'), 'packagingVersionId' => $sku->packaging[0]->id];
    $status($manager->http('GET', '/lots?type=product&op=productLots.create'), 200);
    $tpLot = $status($manager->api('POST', $tpPath, $tpBody), 201);
    $check($tpLot->itemId === $sku->id && $tpLot->packagingVersionId === $tpBody['packagingVersionId']
        && $tpLot->expiresOn === $day->modify('+365 days')->format('Y-m-d'), 'Phiên bản đóng gói hoặc ngày mặc định không chính xác.');
});
$case('UC20-T02', function () use ($manager, $day, $tag, $tpPath, &$tpBody, $status, $check) {
    $check($tpBody !== null, 'Thiếu SKU test.');
    $expiresOn = $day->modify('+300 days')->format('Y-m-d');
    $lot = $status($manager->api('POST', $tpPath, array_replace($tpBody, ['code' => $tag . 'EXP', 'expiresOn' => $expiresOn])), 201);
    $check($lot->expiresOn === $expiresOn, 'HSD thực tế không được lưu.');
});
$case('UC20-T03', function () use ($manager, $day, $tag, $tpPath, &$tpBody, $status, $check) {
    $check($tpBody !== null, 'Thiếu SKU test.');
    $status($manager->api('POST', $tpPath, array_replace($tpBody, ['code' => $tag . 'BADDATE', 'expiresOn' => $day->modify('-1 day')->format('Y-m-d')])), 422);
});
$case('UC20-T04', function () use ($manager, $tpPath, &$tpBody, &$tpLot, $status, $check) {
    $check($tpLot !== null, 'Thiếu lô gốc.');
    $status($manager->api('POST', $tpPath, $tpBody), 409);
    $copy = $status($manager->api('GET', $tpPath . '/' . $tpLot->id), 200);
    $check($copy->code === $tpLot->code && $copy->expiresOn === $tpLot->expiresOn, 'Lô gốc đã bị đổi.');
});

$plan = null;
$planBody = null;
$planDates = ['startDate' => $day->modify('+1 day')->format('Y-m-d'), 'endDate' => $day->modify('+1 day')->format('Y-m-d')];
$case('UC02-T02', function () use ($customer, $planner, &$orderBody, &$confirmed, $status, $check, $apiRows) {
    if ($orderBody === null || $confirmed === null) {
        throw new ThieuDuLieuKiemThu('Thiếu đơn đã xác nhận và dữ liệu tạo đơn nháp.');
    }
    $draft = $status($customer->api('POST', '/orders', $orderBody), 201);
    $ids = array_column($apiRows($planner, '/lookups/orders'), 'id');
    $check(in_array($confirmed->id, $ids, true) && !in_array($draft->id, $ids, true), 'Danh sách nguồn chứa đơn nháp hoặc thiếu đơn vừa xác nhận.');
});
$case('UC02-T01', function () use ($planner, &$confirmed, $planDates, $with, $status, $check, &$plan, &$planBody) {
    if ($confirmed === null) {
        throw new ThieuDuLieuKiemThu('Thiếu đơn nguồn đã xác nhận.');
    }
    $ctx = $status($planner->api('GET', $with('/production-plans/order-context/' . $confirmed->id, $planDates)), 200);
    $line = $ctx->order->lines[0] ?? null;
    if ($line === null || empty($line->workshops) || empty($line->boms)) {
        throw new ThieuDuLieuKiemThu('Bản sao chưa có BOM hoặc năng lực xưởng cho SKU và ngày thử.');
    }
    $planBody = ['orderId' => $confirmed->id] + $planDates + ['lines' => [[
        'orderLineId' => $line->id, 'productId' => $line->productId, 'workshopId' => $line->workshops[0]->id,
        'bomVersionId' => $line->boms[array_key_last($line->boms)]->id, 'quantityBase' => '24',
    ] + $planDates]];
    $form = $status($planner->http('GET', $with('/production-plans', ['op' => 'plans.create', 'orderId' => $confirmed->id] + $planDates)), 200);
    $check(str_contains($form, 'Xưởng và định mức theo dòng đơn'), 'Form không hiển thị bối cảnh đơn.');
    $plan = $status($planner->api('POST', '/production-plans', $planBody), 201);
    $check($plan->status === 'CHO_DUYET' && (string) $plan->orderId === (string) $confirmed->id, 'Kế hoạch không ở Chờ duyệt hoặc sai nguồn.');
});
$case('UC02-T05', function () use ($planner, &$planBody, $status, $check) {
    if ($planBody === null) { throw new ThieuDuLieuKiemThu('Thiếu dữ liệu phân công hợp lệ.'); }
    $body = $planBody;
    $body['lines'][0]['quantityBase'] = '49';
    $response = $status($planner->api('POST', '/production-plans', $body), 409);
    $check($response->error->code === 'ORDER_QUOTA_EXCEEDED', 'Chưa xác minh lỗi vượt chỉ tiêu đơn.');
});
$case('UC03-T04', function () use ($board, &$plan, $status, $check) {
    if ($plan === null) { throw new ThieuDuLieuKiemThu('Thiếu kế hoạch chờ duyệt.'); }
    $r = $status($board->api('POST', '/production-plans/' . $plan->id . '/decision', ['decision' => 'REJECT', 'expectedVersion' => $plan->version]), 422);
    $check($r->error->code === 'REASON_REQUIRED', 'Chưa xác minh lỗi thiếu lý do từ chối.');
});
$case('UC03-T03', function () use ($board, &$plan, $status, $check, $db) {
    if ($plan === null) { throw new ThieuDuLieuKiemThu('Thiếu kế hoạch chờ duyệt.'); }
    $r = $status($board->api('POST', '/production-plans/' . $plan->id . '/decision', ['decision' => 'REJECT', 'reason' => 'Kiem tra ly do tu choi', 'expectedVersion' => $plan->version]), 200);
    $updated = $r->data ?? $r;
    $check($updated->status === 'TU_CHOI', 'Kế hoạch không chuyển Từ chối.');
    $queue = $status($board->api('GET', '/production-plans/' . $plan->id), 200);
    $check(($queue->data ?? $queue)->status === 'TU_CHOI', 'Không đọc lại được trạng thái từ chối.');
});
$case('UC03-T07', function () use ($board, &$plan, $status, $check) {
    if ($plan === null) { throw new ThieuDuLieuKiemThu('Thiếu kế hoạch đã ra quyết định.'); }
    $path = '/production-plans/' . $plan->id;
    $r = $status($board->api('GET', $path), 200);
    if (($r->data ?? $r)->status !== 'TU_CHOI') { throw new ThieuDuLieuKiemThu('Kế hoạch chưa chuyển trạng thái.'); }
    $status($board->api('POST', $path . '/decision', ['decision' => 'APPROVE', 'expectedVersion' => $plan->version]), 409);
    $after = $status($board->api('GET', $path), 200);
    $check(($after->data ?? $after)->version === ($r->data ?? $r)->version, 'Phiên bản cũ làm đổi kế hoạch.');
});

$stocktake = null;
$scope = null;
$case('UC07-T01', function () use ($manager, &$stocktake, &$scope, $status, $check, $db) {
    $row = $db->query("SELECT TOP (1) l.id,l.warehouse_id FROM ViTriLuuKho l JOIN TonKho t ON t.location_id=l.id WHERE l.status='ACTIVE' AND t.material_lot_id IS NOT NULL AND t.qty_on_hand>0 ORDER BY l.id")->fetch();
    $counters = $db->query("SELECT id FROM TaiKhoan WHERE login IN ('kiemke01','uc01.council') AND status='ACTIVE'")->fetchAll(PDO::FETCH_COLUMN);
    if ($row === false || count($counters) !== 2) { throw new ThieuDuLieuKiemThu('Thiếu vị trí có tồn hoặc hai tài khoản kiểm kê.'); }
    $scope = ['warehouseId' => (string) $row['warehouse_id'], 'locationIds' => [(string) $row['id']], 'counterAccountIds' => array_map('strval', $counters), 'mode' => 'FROZEN_SCOPE'];
    $draft = $status($manager->api('POST', '/stocktakes', $scope), 201);
    $draft = $draft->data ?? $draft;
    $response = $status($manager->api('POST', '/stocktakes/' . $draft->id . '/cutoff', ['expectedVersion' => $draft->version]), 200);
    $stocktake = $response->data ?? $response;
    $actual = $status($manager->api('GET', '/stocktakes/' . $draft->id), 200);
    $stocktake = $actual->data ?? $actual;
    $check($stocktake->status === 'DANG_DEM' && $stocktake->scopeGeneration > 0 && $stocktake->snapshots !== []
        && $stocktake->locationIds === $scope['locationIds'] && isset($stocktake->lockExpiresAt), 'Chốt phạm vi, snapshot hoặc khóa vị trí chưa đúng.');
});
$case('UC07-T05', function () use ($staff, &$stocktake, $status, $check) {
    if ($stocktake === null) { throw new ThieuDuLieuKiemThu('Thiếu biên bản đang đếm.'); }
    $r = $status($staff->api('POST', '/stocktakes/' . $stocktake->id . '/counts', ['expectedVersion' => $stocktake->version,
        'scopeGeneration' => $stocktake->scopeGeneration, 'round' => 1, 'lines' => []]), 403);
    $check($r->error->code !== 'CSRF_INVALID', 'Request chưa kiểm tra được quyền kiểm kê.');
});
$case('UC07-T08', function () use ($manager, $people, &$stocktake, $status, $check) {
    if ($stocktake === null) { throw new ThieuDuLieuKiemThu('Thiếu biên bản có khóa để kiểm tra hủy.'); }
    $path = '/stocktakes/' . $stocktake->id;
    $status($manager->api('POST', $path . '/cancel', ['expectedVersion' => $stocktake->version, 'scopeGeneration' => $stocktake->scopeGeneration,
        'reason' => 'Kiểm thử hủy kiểm kê']), 200);
    $r = $status($manager->api('GET', $path), 200);
    $after = $r->data ?? $r;
    $check($after->status === 'HUY' && !isset($after->lockExpiresAt), 'Biên bản hủy chưa giải phóng khóa.');
    $status($people['counter']->api('POST', $path . '/counts', ['expectedVersion' => $stocktake->version,
        'scopeGeneration' => $stocktake->scopeGeneration, 'round' => 1, 'lines' => []]), 409, 422);
});
