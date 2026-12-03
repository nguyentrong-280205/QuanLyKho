<?php
declare(strict_types=1);

$unwrap = static fn (stdClass $response): stdClass => $response->data ?? $response;
$command = static fn (stdClass $record): array => ['expectedVersion' => (int) $record->version];
$posting = static fn (stdClass $record): array => [
    'expectedVersion' => (int) $record->version,
    'expectedAllocationVersion' => (int) $record->allocationVersion,
];
$qtyProduct = static function (string $lot, string $loc, string $bucket = 'DAT') use ($mot): string {
    $row = $mot('SELECT qty_on_hand FROM TonKho WHERE product_lot_id=? AND location_id=? AND quality_bucket=?', [$lot, $loc, $bucket]);
    return (string) ($row['qty_on_hand'] ?? '0');
};

$case('MYSQL-PRODUCT-RETURN', 'API', function () use ($nguoi, $http, $dat, $mot, $day, $unwrap, $command, $posting, $qtyProduct) {
    $customer = $nguoi('customer');
    $manager = $nguoi('manager');
    $staff = $nguoi('staff');
    $qc = $nguoi('qc');
    $workshop = $nguoi('workshop');
    $source = $mot("SELECT TOP (1) l.id,l.product_id,d.order_id,t.base_unit_id,
        (SELECT MAX(pk.id) FROM QuyCachDongGoi pk WHERE pk.product_id=l.product_id AND pk.unit_id=t.base_unit_id) AS pack
        FROM ChiTietKeHoachSanXuat l JOIN KeHoachSanXuat p ON p.id=l.plan_id
        JOIN ChiTietDonHang d ON d.id=l.order_line_id JOIN DonHang o ON o.id=d.order_id
        JOIN ThanhPham t ON t.id=l.product_id
        WHERE p.status IN ('DA_DUYET','DANG_THUC_HIEN') AND o.status IN ('XAC_NHAN','DANG_GIAO') AND o.customer_id=?
        AND l.qty_base>COALESCE((SELECT SUM(r.qty_completed) FROM ChiTietYeuCauNhapTP r WHERE r.plan_line_id=l.id),0)
        AND EXISTS(SELECT 1 FROM PhieuXuatKhoNguyenLieu y JOIN PhieuXuatKho i ON i.material_request_id=y.id AND i.kind='MATERIAL' AND i.status='HOAN_THANH' AND i.posted_at IS NOT NULL
            WHERE y.plan_line_id=l.id AND y.status='HOAN_THANH'
              AND EXISTS(SELECT 1 FROM AuditLog a WHERE a.target_type='PhieuXuatKho' AND a.target_id=i.id AND a.action='materialRequests.confirmReceipt'))
        AND NOT EXISTS(SELECT 1 FROM PhieuXuatKhoNguyenLieu y JOIN PhieuXuatKho i ON i.material_request_id=y.id AND i.kind='MATERIAL' AND i.status='HOAN_THANH' AND i.posted_at IS NOT NULL
            WHERE y.plan_line_id=l.id AND y.status<>'HUY'
              AND NOT EXISTS(SELECT 1 FROM AuditLog a WHERE a.target_type='PhieuXuatKho' AND a.target_id=i.id AND a.action='materialRequests.confirmReceipt'))
        ORDER BY l.id", [$customer->me->customerId]);
    if (!$source || !$source['pack']) throw new ThieuDieuKien('Thiếu kế hoạch thành phẩm có quy cách cơ sở.');
    $tp = $mot("SELECT TOP (1) id FROM ViTriLuuKho WHERE warehouse_id=2 AND status='ACTIVE' ORDER BY id");
    $hl = $mot("SELECT TOP (1) id FROM ViTriLuuKho WHERE warehouse_id=3 AND status='ACTIVE' ORDER BY id");
    if (!$tp || !$hl) throw new ThieuDieuKien('Thiếu vị trí kho thành phẩm hoặc cách ly.');
    $tpLocation = (string) $tp['id'];
    $returnLocation = (string) $hl['id'];
    $lot = $unwrap($http($manager->api('POST', '/product-lots', [
        'itemId' => (string) $source['product_id'],
        'manufacturedOn' => $day->format('Y-m-d'), 'expiresOn' => $day->modify('+60 days')->format('Y-m-d'),
        'packagingVersionId' => (string) $source['pack'],
    ]), 201));
    $dat(str_starts_with($lot->code, 'LO-TP-'), 'Mã lô dùng cho phiếu nhập chưa được tự cấp.');
    $request = $unwrap($http($workshop->api('POST', '/product-requests', [
        'planLineId' => (string) $source['id'],
        'lines' => [['productLotId' => $lot->id, 'quantityCompletedBase' => '1']],
    ]), 201));
    $request = $unwrap($http($workshop->api('POST', "/product-requests/{$request->id}/submit", $command($request)), 200));
    $dat($request->status === 'CHO_QC', 'Yêu cầu nhập thành phẩm chưa vào QC.');
    $inspect = static function (string $kind, stdClass $record, string $lotId) use ($qc, $http, $unwrap, $command): stdClass {
        $draft = $unwrap($http($qc->api('POST', "/qc/$kind", ['sourceId' => $record->id, 'lines' => [[
            'sourceLineId' => $record->lines[0]->id, 'lotId' => $lotId,
            'quantityInspectedBase' => '1', 'acceptedBase' => '1', 'rejectedBase' => '0', 'batchSequence' => 1,
        ]]]), 201));
        return $unwrap($http($qc->api('POST', "/qc/$kind/{$draft->id}/confirm", $command($draft)), 200));
    };
    // Phiếu nhập thành phẩm bắt buộc phân công nhân viên (PhanCongNhapKho) và được gửi ngay (DA_XAC_NHAN).
    $staffId = (string) $mot('SELECT id FROM TaiKhoan WHERE login=?', [VAI_TRO['staff']])['id'];
    $receive = static function (string $kind, string $action, string $warehouse, string $position, stdClass $qcDoc, string $lotId) use (
        $manager, $staff, $http, $unwrap, $command, $posting, $source, $staffId
    ): stdClass {
        $draft = $unwrap($http($manager->api('POST', '/receipts', ['kind' => $kind, 'warehouseId' => $warehouse, 'lines' => [[
            'qcLineId' => $qcDoc->lines[0]->id, 'lotKind' => 'PRODUCT', 'lotId' => $lotId, 'locationId' => $position,
            'unitId' => (string) $source['base_unit_id'], 'quantity' => '1',
        ]]] + (in_array($kind, ['FINISHED', 'RETURN'], true) ? ['staffIds' => [$staffId]] : [])), 201));
        $base = '/receipts/' . $draft->id;
        $sent = $draft->status === 'DA_XAC_NHAN' ? $draft : $unwrap($http($manager->api('POST', $base . '/confirm-allocation', $command($draft)), 200));
        return $unwrap($http($staff->api('POST', $base . '/' . $action, $posting($sent)), 200));
    };
    $qcProduct = $inspect('products', $request, $lot->id);
    $productReceipt = $receive('FINISHED', 'post-product', '2', $tpLocation, $qcProduct, $lot->id);
    $dat($productReceipt->status === 'HOAN_THANH' && bccomp($qtyProduct($lot->id, $tpLocation), '1', 6) === 0,
        'Tồn thành phẩm chưa tăng đúng.');
    $stock = $http($manager->api('GET', '/inventory?q=' . urlencode($lot->code)), 200)->data;
    $ledger = $http($manager->api('GET', '/inventory/ledger?lotCode=' . urlencode($lot->code)), 200)->data;
    $dat(count($stock) === 1 && $stock[0]->lotCode === $lot->code && $stock[0]->expiresOn === $lot->expiresOn
        && $ledger !== [] && array_unique(array_column($ledger, 'lotCode')) === [$lot->code],
        'Lô vừa nhập không đồng nhất giữa danh mục, tồn kho và sổ biến động.');
    $orderId = (string) $source['order_id'];
    $suggestions = $unwrap($http($manager->api('GET', "/orders/$orderId/issue-suggestions?warehouseId=2"), 200));
    if ($suggestions->lines === []) throw new ThieuDieuKien('Thiếu tồn khả dụng để xuất cho đơn giao.');
    $line = array_intersect_key((array) $suggestions->lines[0], array_flip(['sourceLineId', 'lotKind', 'lotId', 'locationId', 'unitId', 'quantity']));
    $line['quantity'] = '1';
    $beforeIssue = $qtyProduct($line['lotId'], $line['locationId']);
    $issue = $unwrap($http($manager->api('POST', '/issues', [
        'kind' => 'SALE', 'sourceId' => $orderId, 'warehouseId' => '2', 'lines' => [$line],
    ]), 201));
    $issuePath = '/issues/' . $issue->id;
    // Xuất bán: xác nhận phải chọn nhân viên giao hàng (PhanCongXuatBan).
    $sent = $unwrap($http($manager->api('POST', $issuePath . '/confirm-allocation', $command($issue) + ['staffIds' => [$staffId]]), 200));
    if (getenv('WMS_TEST_PARALLEL_HTTP') === '1') {
        $payload = $posting($sent);
        $multi = curl_multi_init();
        $handles = [];
        $url = rtrim((string) getenv('WMS_TEST_HTTP'), '/') . '/api/v1' . $issuePath . '/post-sale';
        $origin = parse_url($url, PHP_URL_SCHEME) . '://' . parse_url($url, PHP_URL_HOST) . ':' . parse_url($url, PHP_URL_PORT);
        try {
            for ($i = 0; $i < 2; $i++) {
                $requestHandle = curl_init($url);
                curl_setopt_array($requestHandle, [
                    CURLOPT_POST => true, CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 30,
                    CURLOPT_POSTFIELDS => json_encode($payload, JSON_THROW_ON_ERROR),
                    CURLOPT_COOKIE => implode('; ', array_map(static fn ($k, $v) => "$k=$v", array_keys($staff->cookies), $staff->cookies)),
                    CURLOPT_HTTPHEADER => [
                        'Content-Type: application/json', 'Origin: ' . $origin, 'X-CSRF-Token: ' . $staff->csrf,
                        'Idempotency-Key: ' . Kho\YeuCau::maNgauNhien(),
                    ],
                ]);
                curl_multi_add_handle($multi, $requestHandle);
                $handles[] = $requestHandle;
            }
            do {
                $state = curl_multi_exec($multi, $running);
                if ($state !== CURLM_OK) throw new KhongDat('Không gửi đồng thời được hai HTTP request.');
                if ($running && curl_multi_select($multi, 0.2) === -1) usleep(1000);
            } while ($running);
            $statuses = [];
            $issued = null;
            foreach ($handles as $requestHandle) {
                $statusCode = curl_getinfo($requestHandle, CURLINFO_RESPONSE_CODE);
                $statuses[] = $statusCode;
                if ($statusCode === 200) {
                    $issued = $unwrap(json_decode(curl_multi_getcontent($requestHandle), false, 512, JSON_THROW_ON_ERROR));
                }
            }
            sort($statuses, SORT_NUMERIC);
            $dat($statuses === [200, 409] && $issued !== null,
                'Hai lượt ghi sổ đồng thời phải trả 200 và 409, thực tế ' . implode(', ', $statuses));
        } finally {
            foreach ($handles as $requestHandle) {
                curl_multi_remove_handle($multi, $requestHandle);
                curl_close($requestHandle);
            }
            curl_multi_close($multi);
        }
    } else {
        $issued = $unwrap($http($staff->api('POST', $issuePath . '/post-sale', $posting($sent)), 200));
    }
    $dat($issued->status === 'HOAN_THANH' && bccomp(bcsub($beforeIssue, '1', 6), $qtyProduct($line['lotId'], $line['locationId']), 6) === 0,
        'Ghi sổ xuất thành phẩm chưa trừ đúng tồn.');
    $dispatch = $mot('SELECT id,version FROM DotGiaoHang WHERE issue_id=?', [$issued->id]);
    $dispatchLine = $mot('SELECT id,issue_line_id FROM ChiTietGiaoHang WHERE delivery_id=?', [$dispatch['id']]);
    $deliveredAt = (new DateTimeImmutable('now', new DateTimeZone('UTC')))->format('Y-m-d\TH:i:s.v\Z');
    $http($staff->api('POST', '/deliveries/' . $dispatch['id'] . '/confirm', [
        'expectedVersion' => (int) $dispatch['version'], 'deliveredAt' => $deliveredAt,
        'lines' => [['issueLineId' => (string) $dispatchLine['issue_line_id'], 'quantityDeliveredBase' => '1']],
    ]), 200);
    $returnLot = $line['lotId'];
    $returnRequest = $unwrap($http($customer->api('POST', '/return-requests', [
        'orderId' => $orderId, 'reason' => 'Kiểm thử hàng trả',
        'lines' => [[
            'originalDeliveryLineId' => (string) $dispatchLine['id'], 'originalIssueLineId' => (string) $dispatchLine['issue_line_id'],
            'productLotId' => $returnLot, 'quantityBase' => '1',
        ]],
    ]), 201));
    $beforeQuarantine = $qtyProduct($returnLot, $returnLocation, 'QUARANTINE');
    $beforeAccepted = $qtyProduct($returnLot, $tpLocation); // hàng trả đạt QC nhập về Kho thành phẩm
    $reception = $unwrap($http($staff->api('POST', '/return-receptions', [
        'returnRequestId' => $returnRequest->id, 'warehouseId' => '3', 'expectedVersion' => (int) $returnRequest->version,
        'lines' => [[
            'returnLineId' => $returnRequest->lines[0]->id, 'locationId' => $returnLocation, 'productLotId' => $returnLot,
            'quantityBase' => '1', 'unitId' => $line['unitId'],
        ]],
    ]), 201));
    $dat(bccomp($qtyProduct($returnLot, $returnLocation, 'QUARANTINE'), bcadd($beforeQuarantine, '1', 6), 6) === 0,
        'Tiếp nhận hàng trả chưa tăng tồn cách ly.');
    $qcReturn = $inspect('returns', $reception, $returnLot);
    $returnReceipt = $receive('RETURN', 'post-return', '2', $tpLocation, $qcReturn, $returnLot);
    $dat($returnReceipt->status === 'HOAN_THANH'
        && bccomp($qtyProduct($returnLot, $returnLocation, 'QUARANTINE'), $beforeQuarantine, 6) === 0
        && bccomp($qtyProduct($returnLot, $tpLocation), bcadd($beforeAccepted, '1', 6), 6) === 0,
        'Hàng trả đạt chưa chuyển đúng một đơn vị từ cách ly sang đạt.');
    $parallel = getenv('WMS_TEST_PARALLEL_HTTP') === '1' ? ' Hai yêu cầu xuất song song trả HTTP 200 và 409, tồn chỉ giảm một lần.' : '';
    return 'Yêu cầu nhập thành phẩm → QC → nhập kho → xuất bán → xác nhận giao → hàng trả cách ly → QC → chuyển sang tồn đạt, không cộng vật lý hai lần.' . $parallel;
});
