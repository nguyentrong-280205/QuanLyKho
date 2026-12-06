<?php
$kind = $pagePath === 'materials/issues' && $selection === 'issues.read' ? 'materialIssue' : null;
$status = $detail->status ?? '';
$tone = match ($status) {
    'HOAN_THANH', 'ACTIVE', 'DA_DUYET', 'DA_XAC_NHAN' => 'orders-success',
    'DA_GUI', 'DANG_CAP', 'DANG_NHAP' => 'orders-info',
    'CHO_DUYET', 'CHO_QC', 'CHO_XAC_NHAN', 'DANG_DEM' => 'workflow-warning',
    'TU_CHOI', 'HUY', 'HET_HAN' => 'orders-danger',
    default => 'orders-neutral',
};
$return = $workflowUrl($listQuery);
$caption = match ($kind) {
    'materialIssue' => 'Chi tiết phiếu xuất nguyên liệu cho xưởng',
    default => 'Chi tiết ' . mb_strtolower($title, 'UTF-8'),
};
$fields = [];
$index = static function (array $items) use (&$index, &$fields): void {
    foreach ($items as $item) {
        $fields[$item['name']] = $item['label'];
        $index($item['fields'] ?? []);
    }
};
$index($resource['fields'] ?? []);
$labels = [
    'warehouseId' => 'Kho', 'workshopId' => 'Xưởng', 'unitId' => 'Đơn vị', 'qualityBucket' => 'Chất lượng',
    'lotId' => 'Lô', 'locationId' => 'Vị trí', 'lotKind' => 'Loại lô', 'productLotId' => 'Lô thành phẩm',
    'itemId' => 'Mặt hàng', 'itemName' => 'Nguyên liệu / Thành phẩm', 'planLineId' => 'Phân công',
    'sourceLineId' => 'Dòng nguồn', 'qcLineId' => 'Dòng QC', 'materialName' => 'Nguyên vật liệu',
    'quantity' => 'Lượng theo đơn vị', 'quantityBase' => 'Lượng cơ sở', 'allocationVersion' => 'Phiên bản phân bổ',
    'expiresAt' => 'Hạn giữ tồn', 'postedAt' => 'Đã ghi sổ lúc', 'onHandChanged' => 'Đã cập nhật tồn kho',
    'receiptStatus' => 'Bàn giao của yêu cầu cấp nguyên liệu',
    'returnRequestId' => 'Yêu cầu trả hàng', 'issueId' => 'Phiếu xuất', 'scopeGeneration' => 'Thế hệ phạm vi',
    'snapshots' => 'Tồn tại thời điểm chốt', 'locations' => 'Vị trí kiểm kê', 'members' => 'Thành viên',
    'cutoffAt' => 'Thời điểm chốt số liệu', 'plannedCutoff' => 'Dự kiến chốt số liệu',
    'counts' => 'Lượt đếm', 'countSessions' => 'Lượt đếm', 'variances' => 'Chênh lệch kiểm kê',
    'verifications' => 'Kết quả xác minh', 'adjustments' => 'Đề nghị điều chỉnh tồn',
    'reworkBatches' => 'Đợt tái xử lý', 'evidenceIds' => 'Bằng chứng', 'evidenceId' => 'Bằng chứng',
    'confirmationEvidenceId' => 'Bằng chứng giao hàng', 'orderId' => 'Đơn hàng', 'purchaseId' => 'Đơn mua',
    'sourceId' => 'Chứng từ nguồn', 'id' => 'Mã dòng', 'version' => 'Phiên bản',
    'reworkBatchId' => 'Đợt tái xử lý',
    'coordinatorId' => 'Mã người điều phối', 'capacitySnapshot' => 'Sức chứa lúc phân bổ',
    'kind' => 'Loại phiếu', 'sourceQcType' => 'Loại nguồn QC', 'rejectionReason' => 'Lý do từ chối',
    'assignedStaffNames' => 'Nhân viên được giao nhập kho', 'lastDeliveredAt' => 'Giao thành công lúc',
    'supplierCode' => 'Mã nhà cung cấp', 'countBreakdown' => 'Cách đếm',
    'qtySystem' => 'Tồn sổ sách', 'qtyReserved' => 'Đang giữ', 'qtyCounted' => 'Lượng đếm', 'delta' => 'Chênh lệch', 'qtySigned' => 'Lượng điều chỉnh',
    'materialLotId' => 'Lô nguyên liệu', 'conditionNote' => 'Tình trạng', 'submittedAt' => 'Nộp lúc', 'decidedAt' => 'Quyết định lúc',
    'counterId' => 'Người đếm', 'verifierId' => 'Người xác minh', 'proposerId' => 'Người đề nghị', 'approverId' => 'Người duyệt',
    'counterName' => 'Người đếm', 'verifierName' => 'Người xác minh', 'proposerName' => 'Người đề nghị', 'approverName' => 'Người duyệt',
    'emptyLocationIds' => 'Vị trí xác nhận trống', 'emptyLocationNames' => 'Vị trí xác nhận trống', 'lockExpiresAt' => 'Khóa phạm vi đến', 'demandId' => 'Nhu cầu theo kế hoạch sản xuất', 'amount' => 'Thành tiền VND',
    'originalDeliveryLineId' => 'Đợt giao hàng', 'originalIssueLineId' => 'Thành phẩm', 'originalIssueId' => 'Phiếu xuất', 'originalWarehouseId' => 'Kho xuất', 'deliveryStaffNames' => 'Nhân viên giao hàng',
    'snapshotAt' => 'Thời điểm tính', 'capacityReservation' => 'Giữ trước sức chứa',
    'warehouseOccupiedText' => 'Kho đang chứa', 'warehouseProjectedText' => 'Kho sau khi nhập',
    'capacityLocations' => 'Sức chứa theo vị trí nhập', 'occupiedText' => 'Đang chứa', 'projectedText' => 'Sau khi nhập',
    'receivedGoodBase' => 'Đã nhập kho', 'remainingAcceptedBase' => 'Đạt còn chờ nhập kho', 'condition' => 'Tình trạng',
];
$labelFor = static fn (string $key): string => $labels[$key] ?? $fields[$key] ?? $heading($key);
$valueFor = static function (string $key, mixed $value) use ($e, $presentation, $url): string {
    if (in_array($key, ['evidenceIds', 'evidenceId', 'confirmationEvidenceId'], true) && is_scalar($value) && ctype_digit((string) $value)) {
        return '<a class="underline" href="' . $url('api/v1/evidence/' . $value) . '">Tải bằng chứng</a>';
    }
    if (is_string($value) && preg_match('/\A\d{4}-\d{2}-\d{2}(?:T\d{2}:\d{2}:\d{2}(?:\.\d{1,6})?(?:Z|[+-]\d{2}:\d{2}))?\z/', $value)) {
        try {
            $timezone = new DateTimeZone('Asia/Ho_Chi_Minh');
            $date = (new DateTimeImmutable($value, $timezone))->setTimezone($timezone);
            return $e($date->format(strlen($value) === 10 ? 'd/m/Y' : 'H:i d/m/Y'));
        } catch (Exception) {
            return $e($value);
        }
    }
    if (is_numeric($value) && (preg_match('/(?:Base|Amount|Quantity|Capacity|Price)\z/i', $key) || preg_match('/^qty[A-Z]/', $key) === 1
        || in_array($key, ['total', 'quantity', 'delta'], true))) {
        return $e(Kho\SoLuongHienThi::dinhDang((string) $value));
    }
    return $e($presentation->value($value));
};
$names ??= null;
$displayFields = static function (array $record, bool $header = false) use ($names): array {
    $original = (object) $record;
    if ($header) {
        // countRoundIds trùng mục Lượt đếm của biên bản kiểm kê → không hiện.
        unset($record['id'], $record['code'], $record['status'], $record['version'], $record['staffIds'], $record['countRoundIds'], $record['canCancel']);
        // Biên bản kiểm kê: locationIds (mã vị trí) trùng bảng "Vị trí kiểm kê"; scopeGeneration là số đếm nội bộ của khóa phạm vi
        // → ẩn. members (mã tài khoản) → tên thành viên hội đồng.
        if (array_key_exists('locations', $record)) {
            unset($record['locationIds'], $record['scopeGeneration']);
        }
        if (array_key_exists('members', $record) && !empty($record['memberNames'])) {
            $record['members'] = $record['memberNames'];
        }
        unset($record['memberNames']);
    } else {
        // inspectedBase trùng quantityInspectedBase (Lượng kiểm) trong dòng QC → không hiện cột lặp.
        unset($record['id'], $record['version'], $record['inspectedBase']);
        // Khóa nội bộ của dòng kiểm kê (snapshot, vòng đếm, dòng chênh lệch, thế hệ…) không có ý nghĩa với người đọc.
        unset($record['snapshotId'], $record['acceptedCountId'], $record['stocktakeLineId'], $record['verificationId'],
            $record['stocktakeId'], $record['balanceId'], $record['scopeGeneration'], $record['countId']);
    }
    // Dòng đếm kiểm kê: breakdown (cách nhập) → "Cách đếm" dễ đọc; factorsSnapshot là hệ số nội bộ → ẩn.
    if (array_key_exists('breakdown', $record)) {
        $bd = json_decode(json_encode($record['breakdown']), true) ?: [];
        $phan = [];
        foreach (['pallets' => 'pallet', 'cartons' => 'thùng', 'packs' => 'lốc', 'looseUnits' => 'lẻ'] as $k => $ten) {
            if (isset($bd[$k]) && is_numeric($bd[$k]) && bccomp((string) $bd[$k], '0', 6) > 0) $phan[] = Kho\SoLuongHienThi::dinhDang((string) $bd[$k]) . ' ' . $ten;
        }
        if ($phan === [] && isset($bd['materialQuantityBase'])) $phan[] = Kho\SoLuongHienThi::dinhDang((string) $bd['materialQuantityBase']) . ' (lượng cơ sở)';
        $record['countBreakdown'] = $phan === [] ? '—' : implode(' + ', $phan);
        unset($record['breakdown']);
    }
    unset($record['factorsSnapshot']);
    foreach (['sourceId' => 'sourceCode', 'sourceLineId' => 'sourceLineName', 'issueId' => 'issueCode', 'issueLineId' => 'issueLineName', 'demandId' => 'demandName',
        'counterId' => 'counterName', 'verifierId' => 'verifierName', 'proposerId' => 'proposerName', 'approverId' => 'approverName',
        'counterName' => 'Người đếm', 'verifierName' => 'Người xác minh', 'proposerName' => 'Người đề nghị', 'approverName' => 'Người duyệt',
    'emptyLocationIds' => 'emptyLocationNames',
        'originalDeliveryLineId' => 'originalDeliveryLineName', 'originalIssueLineId' => 'originalIssueLineName',
        'originalIssueId' => 'originalIssueCode', 'originalWarehouseId' => 'originalWarehouseName', 'returnRequestId' => 'returnRequestCode',
        'reworkBatchId' => 'reworkBatchCode',
        'itemId' => 'itemName', 'planLineId' => 'planLineName', 'lotId' => 'lotCode', 'productLotId' => 'lotCode', 'materialLotId' => 'materialLotCode',
        'warehouseId' => 'warehouseName', 'workshopId' => 'workshopName', 'locationId' => 'locationName',
        'unitId' => 'unitName', 'materialId' => 'materialName', 'productId' => 'productName', 'planId' => 'planCode',
        'orderId' => 'orderCode', 'supplierId' => 'supplierName', 'purchaseId' => 'purchaseCode'] as $key => $display) {
        if (array_key_exists($key, $record) && !empty($record[$display])) {
            $record[$key] = $record[$display];
        } elseif ($names !== null && array_key_exists($key, $record) && is_scalar($record[$key]) && $record[$key] !== ''
            && Kho\TenThamChieuGiaoDien::laKhoaThamChieu($key)) {
            $record[$key] = $names->resolve($key, $record[$key], $original);
        }
        if (array_key_exists($key, $record) && (!empty($record[$display]) || in_array($display, ['counterName', 'verifierName', 'proposerName', 'approverName'], true))) {
            unset($record[$display]);
        }
    }
    foreach (['capacityUnitId', 'baseUnitId', 'materialLotId'] as $key) {
        if ($names !== null && isset($record[$key]) && is_scalar($record[$key])) {
            $record[$key] = $names->resolve($key, $record[$key], $original);
        }
    }
    return $record;
};
$nestedAction = static function (string $collection, array $entry) use ($allowed, $contextId, $detail, $principal): array {
    if (!isset($entry['id'], $entry['version'])) return [];
    if (in_array($collection, ['counts', 'countSessions'], true)
        && (($detail->status ?? null) !== 'DANG_DEM' || ($entry['status'] ?? null) !== 'NHAP'
            || (string) ($entry['scopeGeneration'] ?? '') !== (string) ($detail->scopeGeneration ?? '')
            || (string) ($entry['counterId'] ?? '') !== (string) $principal->accountId)) {
        return [];
    }
    if ($collection === 'adjustments' && (($detail->status ?? null) !== 'DA_XAC_NHAN'
        || ($entry['status'] ?? null) !== 'CHO_DUYET' || (string) ($entry['proposerId'] ?? '') === (string) $principal->accountId)) {
        return [];
    }
    if ($collection === 'variances' && (($detail->status ?? null) !== 'DA_XAC_NHAN' || ($entry['status'] ?? null) !== 'CHO_XAC_MINH')) {
        return [];
    }
    [$op, $params] = match ($collection) {
        'counts', 'countSessions' => ['stocktakes.submitCount', ['id' => $contextId, 'countId' => $entry['id']]],
        'variances' => ['variances.verify', ['id' => $entry['id'], 'stocktakeId' => $contextId]],
        'adjustments' => ['adjustments.decide', ['id' => $entry['id'], 'stocktakeId' => $contextId]],
        default => ['', []],
    };
    return isset($allowed[$op]) ? ['op' => $op, 'version' => $entry['version']] + $params : [];
};
$table = static function (string $key, array $rows, array $preferred = []) use (&$table, $displayFields, $nestedAction, $workflowUrl, $valueFor, $labelFor, $allowed, $e): void {
    if ($rows === []) {
        echo '<p class="wms-table-message">Chưa có dữ liệu.</p>';
        return;
    }
    if (!is_array(reset($rows)) && !is_object(reset($rows))) {
        echo '<ul class="wms-document-values">';
        foreach ($rows as $entry) echo '<li>', $valueFor($key, $entry), '</li>';
        echo '</ul>';
        return;
    }
    $data = array_map(static fn ($entry): array => $displayFields((array) $entry), array_values($rows));
    $keys = [];
    foreach ($data as $entry) {
        foreach ($entry as $field => $value) {
            if (!is_array($value) && !is_object($value)) $keys[$field] = true;
        }
    }
    $columns = array_keys($keys);
    if ($preferred !== []) {
        $columns = array_values(array_unique([...array_intersect($preferred, $columns), ...($key === 'lines' ? [] : $columns)]));
    }
    $withAction = false;
    foreach ($rows as $entry) $withAction = $withAction || $nestedAction($key, (array) $entry) !== [];
    ?>
    <div class="overflow-x-auto">
        <table class="wms-table wms-plan-detail-table wms-document-table" aria-label="<?= $e($labelFor($key)) ?>">
            <thead><tr><th scope="col">STT</th><?php foreach ($columns as $column): ?><th scope="col"><?= $e($labelFor($column)) ?></th><?php endforeach ?>
                <?php if ($withAction): ?><th scope="col">Thao tác</th><?php endif ?></tr></thead>
            <tbody>
                <?php foreach (array_values($rows) as $i => $entry): ?>
                    <tr><td><?= $i + 1 ?></td>
                        <?php foreach ($columns as $column): ?><td><?= $valueFor($column, $data[$i][$column] ?? null) ?></td><?php endforeach ?>
                        <?php if ($withAction): ?><td><?php $action = $nestedAction($key, (array) $entry); ?>
                            <?php if (($action['op'] ?? '') === 'adjustments.decide'): ?>
                                <div class="flex gap-2">
                                    <a class="wms-button orders-action orders-info" data-workflow-open href="<?= $workflowUrl($action + ['decision' => 'APPROVE']) ?>">Duyệt</a>
                                    <a class="wms-button orders-action orders-danger" data-workflow-open href="<?= $workflowUrl($action + ['decision' => 'REJECT']) ?>">Từ chối</a>
                                </div>
                            <?php elseif ($action !== []): ?><a class="wms-button" data-workflow-open href="<?= $workflowUrl($action) ?>"><?= $e($allowed[$action['op']][3]) ?></a><?php endif ?>
                        </td><?php endif ?>
                    </tr>
                    <?php $children = array_filter($data[$i], static fn ($value): bool => (is_array($value) || is_object($value)) && (array) $value !== []); ?>
                    <?php if ($children !== []): ?><tr><td colspan="<?= 1 + count($columns) + (int) $withAction ?>">
                        <?php foreach ($children as $field => $value): ?>
                            <details><summary><?= $e($labelFor($field)) ?></summary><?php $table($field, is_object($value) ? [$value] : $value); ?></details>
                        <?php endforeach ?>
                    </td></tr><?php endif ?>
                <?php endforeach ?>
            </tbody>
        </table>
    </div>
    <?php
};
$record = (array) $detail;
if ($issueSource !== null) {
    $record['sourceCode'] = $issueSource->code;
    $record['planCode'] = $issueSource->planCode;
    $record['productName'] = $issueSource->productName;
    $record['workshopName'] = $issueSource->workshopName;
    $record['receiptStatus'] = $issueSource->receiptStatus;
    $record['staffNames'] = implode(', ', array_column($issueSource->staff, 'name'));
}
/* Sức chứa lúc phân bổ (capacity_snapshot): nhãn tiếng Việt, giờ Việt Nam, số theo định dạng hệ thống kèm đơn vị sức chứa của kho. */
if (isset($record['capacitySnapshot'])) {
    $snap = $record['capacitySnapshot'];
    $snap = is_string($snap) ? json_decode($snap, true) : json_decode(json_encode($snap), true);
    if (is_array($snap)) {
        $warehouse = $names?->tim('warehouses', $detail->warehouseId ?? '');
        $unit = $warehouse !== null && !empty($warehouse->capacityUnitId) ? (string) $names->resolve('capacityUnitId', $warehouse->capacityUnitId) : '';
        $unit = $unit === 'Đơn vị chưa có tên' ? (string) ($warehouse->capacityUnitCode ?? '') : $unit;
        $amount = static fn (mixed $v): string => is_numeric($v) ? Kho\SoLuongHienThi::dinhDang((string) $v) . ($unit !== '' ? ' ' . $unit : '') : (string) $v;
        $at = $snap['at'] ?? null;
        $record['capacitySnapshot'] = (object) array_filter([
            'snapshotAt' => is_string($at) && $at !== '' ? str_replace(' ', 'T', $at) . (preg_match('/(Z|[+-]\d{2}:\d{2})$/', $at) ? '' : 'Z') : null,
            'capacityReservation' => $snap['capacityReservation'] ?? null,
            'warehouseOccupiedText' => isset($snap['warehouseOccupied']) ? $amount($snap['warehouseOccupied']) : null,
            'warehouseProjectedText' => isset($snap['warehouseProjected']) ? $amount($snap['warehouseProjected']) : null,
            'capacityLocations' => array_map(static fn (array $l): object => (object) [
                'locationId' => $l['locationId'] ?? '',
                'occupiedText' => $amount($l['occupied'] ?? ''),
                'projectedText' => $amount($l['projected'] ?? ''),
            ], array_values(array_filter((array) ($snap['locations'] ?? []), 'is_array'))),
        ], static fn ($v): bool => $v !== null && $v !== []);
    }
}
$summary = $displayFields($record, true);
$sections = array_filter($summary, static fn ($value): bool => is_array($value) || is_object($value));
$scalars = array_diff_key($summary, $sections);
if ($kind === 'materialIssue') {
    $scalars = array_filter(array_replace(array_intersect_key(array_flip([
        'sourceId', 'planCode', 'productName', 'workshopName', 'warehouseId', 'staffNames', 'allocationVersion',
        'expiresAt', 'postedAt', 'onHandChanged', 'receiptStatus',
    ]), $scalars), $scalars), static fn ($value): bool => $value !== null && $value !== '');
    unset($scalars['kind'], $scalars['sourceQcType'], $scalars['capacitySnapshot']);
}
$lineColumns = match (true) {
    $resource['endpoint'] === '/issues', $resource['endpoint'] === '/receipts' => [
        'itemName', 'sourceLineId', 'qcLineId', 'lotId', 'locationId', 'unitId', 'quantity', 'quantityBase', 'qualityBucket',
    ],
    default => [],
};
?>
<dialog open class="wms-dialog workflow-dialog wms-planning-dialog" aria-labelledby="document-detail-title" data-workflow-return="<?= $return ?>">
    <section class="wms-dialog-panel wms-planning-panel wms-plan-detail space-y-4">
        <header class="wms-dialog-header wms-dialog-header--detail">
            <div class="min-w-0 space-y-2">
                <h2 class="wms-section-title" id="document-detail-title"><?= $e($caption) ?></h2>
                <div class="flex flex-wrap items-center gap-2">
                    <?php if (isset($detail->code) || isset($detail->id)): ?><strong class="break-all"><?= $e($detail->code ?? '#' . $detail->id) ?></strong><?php endif ?>
                    <?php if ($status !== ''): ?><span class="orders-badge <?= $e($tone) ?>"><?= $e($resource['statusLabels'][$status] ?? $presentation->value($status)) ?></span><?php endif ?>
                </div>
            </div>
            <a class="wms-button wms-button--ghost wms-button--icon" href="<?= $return ?>" data-workflow-close aria-label="Đóng chi tiết">×</a>
        </header>
        <?php $showSuccess(); ?>
        <?php if ($pagePath === 'materials/qc' && $status === 'DA_XAC_NHAN'):
            $tongDat = $tongLoi = '0';
            foreach ($detail->lines ?? [] as $dongQc) {
                $tongDat = bcadd($tongDat, is_numeric($dongQc->acceptedBase ?? null) ? (string) $dongQc->acceptedBase : '0', 6);
                $tongLoi = bcadd($tongLoi, is_numeric($dongQc->rejectedBase ?? null) ? (string) $dongQc->rejectedBase : '0', 6);
            } ?>
            <p class="wms-notice wms-tone-info">
                Phần đạt <strong><?= $e(Kho\SoLuongHienThi::dinhDang($tongDat)) ?></strong> đã gửi quản lý kho để lập phiếu nhập kho nguyên liệu.
                <?php if (bccomp($tongLoi, '0', 6) > 0): ?>
                    Phần không đạt <strong><?= $e(Kho\SoLuongHienThi::dinhDang($tongLoi)) ?></strong> không nhập kho, được trả trực tiếp cho bên giao hàng mang về nhà cung cấp; đơn mua mở lại để nhà cung cấp giao bù.
                <?php endif ?>
            </p>
        <?php endif ?>
        <?php if ($kind === 'materialIssue' && $status === 'DA_XAC_NHAN'): ?>
            <p class="wms-notice wms-tone-info">Phiếu đang giữ tồn. Nhân viên được phân công bấm <strong>Tiếp nhận phiếu</strong> để ghi sổ xuất và trừ tồn.</p>
        <?php endif ?>
        <?php if ($scalars !== []): ?>
            <dl class="wms-plan-detail-grid wms-plan-detail-meta wms-document-summary">
                <?php foreach ($scalars as $field => $value): ?>
                    <div><dt><?= $e(['productName' => 'Thành phẩm', 'planCode' => 'Kế hoạch', 'workshopName' => 'Xưởng', 'staffNames' => 'Nhân viên được giao'][$field] ?? $labelFor($field)) ?></dt><dd><?= $valueFor($field, $value) ?></dd></div>
                <?php endforeach ?>
            </dl>
        <?php endif ?>
        <?php foreach ($sections as $key => $rows): ?>
            <section class="wms-web-card space-y-3">
                <h3 class="font-semibold"><?= $e($key === 'lines' && $lineColumns !== [] ? 'Chi tiết lô, vị trí và số lượng' : $labelFor($key)) ?></h3>
                <?php $table($key, is_object($rows) ? [$rows] : $rows, $key === 'lines' ? $lineColumns : []); ?>
            </section>
        <?php endforeach ?>
        <footer class="wms-dialog-footer">
            <a class="wms-button" href="<?= $return ?>" data-workflow-close>Đóng</a>
            <?php $row = $detail; $showDetail = true; require __DIR__ . '/nut_ban_ghi.php'; ?>
            <?php if ($kind !== 'materialIssue'): require __DIR__ . '/thao_tac.php'; endif ?>
        </footer>
    </section>
</dialog>
