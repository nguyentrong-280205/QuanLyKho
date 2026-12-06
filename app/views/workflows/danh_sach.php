<?php
require __DIR__ . '/duong_dan.php';
$columns = $isPrimary ? $resource['columns'] : [];
$standardList = $isPrimary && $columns !== [];
$showRequestAssignments = in_array($selection, ['materialRequests.list', 'productRequests.list'], true);
$materialIssueList = $pagePath === 'materials/issues' && $isPrimary;
$assignmentList = $pagePath === 'materials/issues' && $selection === 'materialAssignments.list';
$buttons = [];
$readId = null;
foreach ($allowed as $opId => [$operationPath, $verb]) {
    if ($operationPath === $resource['endpoint'] . '/{id}' && $verb === 'GET') {
        $readId = $opId;
    }
}
$evidenceId = $_GET['evidenceId'] ?? null;
$showSuccess = static function () use ($successNotice, $e): void {
    if ($successNotice !== null) {
        echo '<p class="wms-notice wms-tone-success" role="status">', $e($successNotice), '</p>';
    }
};
// Danh sách đối tượng phẳng (quy cách đóng gói, giá bán...) → khung có danh sách đánh số 1., 2., 3., mỗi mục một dòng.
$flatList = static function (mixed $value, ?string $collection): ?array {
    if (!is_array($value) || $value === [] || !array_is_list($value)
        || in_array($collection, ['counts', 'countSessions', 'variances', 'adjustments'], true)) {
        return null;
    }
    foreach ($value as $item) {
        if (!is_object($item) && !is_array($item)) return null;
        foreach ((array) $item as $cell) {
            if (is_array($cell) || is_object($cell)) return null;
        }
    }
    return $value;
};
$listBox = static function (array $items) use ($e, $heading, $presentation): void {
    echo '<div class="wms-record-list-box"><ol class="wms-record-list">';
    foreach ($items as $item) {
        $item = (array) $item;
        $parts = [];
        $title = isset($item['unitCode']) && $item['unitCode'] !== '' ? '<strong class="wms-record-list-title">' . $e($presentation->value($item['unitCode'])) . '</strong> ' : '';
        foreach ($item as $field => $cell) {
            if ($field === 'unitCode' && $title !== '') continue;
            if ($field === 'hasHistory' || $field === 'id' || $cell === null || $cell === '') continue;
            if ($field === 'unitId' && isset($item['unitCode'])) continue;
            if (is_string($cell) && preg_match('/\A\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}/', $cell)) {
                try {
                    $cell = (new DateTimeImmutable($cell))->setTimezone(new DateTimeZone('Asia/Ho_Chi_Minh'))->format('H:i d/m/Y');
                } catch (Exception) {
                }
            }
            $parts[] = '<span class="wms-record-list-item"><span>' . $e($heading($field)) . ':</span> <strong>' . $e($presentation->value($cell)) . '</strong></span>';
        }
        echo '<li>', $title, $parts === [] ? ($title === '' ? '—' : '') : implode(' ', $parts), '</li>';
    }
    echo '</ol></div>';
};
$detailRows = static function (mixed $value, ?string $collection = null) use (&$detailRows, $flatList, $listBox, $e, $heading, $presentation, $url, $workflowUrl, $allowed, $contextId): void {
    if (!is_array($value) && !is_object($value)) {
        if (is_string($value) && preg_match('/\A\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}(?:\.\d{1,6})?(?:Z|[+-]\d{2}:\d{2})\z/', $value)) {
            try {
                echo $e((new DateTimeImmutable($value))->setTimezone(new DateTimeZone('Asia/Ho_Chi_Minh'))->format('H:i d/m/Y'));
                return;
            } catch (Exception) {
            }
        }
        echo $e($presentation->value($value));
        return;
    }
    if ((array) $value === []) {
        echo '—';
        return;
    }
    if (($items = $flatList($value, $collection)) !== null) {
        $listBox($items);
        return;
    }
    $groups = [];
    echo '<dl class="wms-record">';
    foreach ((array) $value as $key => $entry) {
        if ($key === 'hasHistory') continue;
        if (is_string($key) && ($items = $flatList($entry, $key)) !== null) {
            $groups[$key] = $items;
            continue;
        }
        echo '<div><dt>', $e(is_int($key) ? $key + 1 : $heading($key)), '</dt><dd>';
        if (in_array($key, ['evidenceId', 'confirmationEvidenceId'], true) && is_scalar($entry) && ctype_digit((string) $entry)) {
            echo '<a class="underline" href="', $url('api/v1/evidence/' . $entry), '">Tải bằng chứng</a>';
        } else {
            $detailRows($entry, is_string($key) ? $key : null);
            if (is_object($entry) && isset($entry->id, $entry->version)) {
                [$op, $params] = match ($collection) {
                    'counts', 'countSessions' => ['stocktakes.submitCount', ['id' => $contextId, 'countId' => $entry->id]],
                    'variances' => ['variances.verify', ['id' => $entry->id, 'stocktakeId' => $contextId]],
                    'adjustments' => ['adjustments.decide', ['id' => $entry->id]],
                    default => [null, []],
                };
                if ($op !== null && isset($allowed[$op])) {
                    echo '<a class="wms-button" href="', $workflowUrl(['op' => $op, 'version' => $entry->version] + $params), '">', $e($allowed[$op][3]), '</a>';
                }
            }
        }
        echo '</dd></div>';
    }
    echo '</dl>';
    foreach ($groups as $key => $items) {
        echo '<section class="wms-record-group"><h4 class="wms-record-group-title">', $e($heading($key)), '</h4>';
        $listBox($items);
        echo '</section>';
    }
};
ob_start();
?>
<?php if ($detail === null && $message === null) $showSuccess(); ?>
<?php if (is_string($evidenceId) && ctype_digit($evidenceId)): ?>
    <p class="wms-notice"><a class="underline" href="<?= $url('api/v1/evidence/' . $evidenceId) ?>">Tải tệp bằng chứng vừa lưu</a> · Mã <?= $e($evidenceId) ?></p>
<?php endif ?>
<?php if ($pagePath === 'lots'): ?>
<nav class="flex flex-wrap gap-2">
    <?php if (in_array('materialLots.read', $principal->permissions, true)): ?><a class="wms-button" href="<?= $workflowUrl(['type' => 'material']) ?>">Lô nguyên liệu</a><?php endif ?>
    <?php if (in_array('productLots.read', $principal->permissions, true)): ?><a class="wms-button" href="<?= $workflowUrl(['type' => 'product']) ?>">Lô thành phẩm</a><?php endif ?>
</nav>
<?php endif ?>
<?php if (!empty($inbox)): ?>
    <?php require __DIR__ . '/hang_doi.php'; ?>
<?php endif ?>
<?php if (!empty($locationOverview)): ?>
    <?php require __DIR__ . '/tong_quan_vi_tri.php'; ?>
<?php endif ?>
<?php if (isset($issueQueue)): require __DIR__ . '/phieu_xuong_xuat.php'; endif ?>
<?php if (!empty($productRequestReminders)): require __DIR__ . '/nhac_han_giao.php'; endif ?>
<?php if (!empty($pendingOrders)): ?>
<section class="wms-panel space-y-3 p-4">
    <h2 class="wms-section-title">Đơn hàng chờ lập kế hoạch</h2>
    <ul class="space-y-2">
        <?php foreach ($pendingOrders as $order): ?>
            <li class="flex flex-wrap items-center justify-between gap-2">
                <span><strong><?= $e($order->code) ?></strong> · Giao ngày <?= $e(Kho\NgayGio::hienThi($order->dueDate)) ?></span>
                <a class="wms-button wms-button--primary" href="<?= $workflowUrl(['op' => 'plans.create', 'orderId' => $order->id]) ?>">Lập kế hoạch</a>
            </li>
        <?php endforeach ?>
    </ul>
</section>
<?php endif ?>
<?php if (!empty($pendingSaleOrders)): ?>
<section class="wms-panel space-y-3 p-4">
    <h2 class="wms-section-title">Đơn hàng chờ xuất kho</h2>
    <p class="text-sm text-slate-600">Đơn đã được giám đốc xác nhận, kho cần lập phiếu xuất.</p>
    <ul class="space-y-2">
        <?php foreach ($pendingSaleOrders as $order): ?>
            <li class="flex flex-wrap items-center justify-between gap-2">
                <span><strong><?= $e($order->code) ?></strong> · <?php foreach ($order->lines ?? [] as $i => $line): ?><?= $i > 0 ? '; ' : '' ?><?= $e($line->productName) ?> × <?= $e(Kho\SoLuongHienThi::dinhDang((string) $line->quantityBase)) ?> <?= $e(mb_strtolower((string) $line->unitName)) ?><?php endforeach ?></span>
                <a class="wms-button wms-button--primary" data-workflow-open href="<?= $workflowUrl(['op' => 'issues.allocate', 'sourceId' => $order->id]) ?>">Lập phiếu xuất</a>
            </li>
        <?php endforeach ?>
    </ul>
</section>
<?php endif ?>
<?php
$filters = array_diff_key($filterFields, ['page' => true, 'pageSize' => true]);
if (isset($filters['status'])) {
    $states = $filters['status']['enum'] ?? $resource['statuses'] ?? (empty($resource['document'])
        ? ['ACTIVE', 'LOCKED'] : ['NHAP', 'XAC_NHAN', 'DANG_GIAO', 'DA_GIAO', 'HUY']);
    $filters['status']['options'] = [];
    foreach ($states as $state) {
        $filters['status']['options'][$state] = $resource['statusLabels'][$state] ?? $presentation->value($state);
    }
    if (isset($query['status']) && !isset($filters['status']['options'][$query['status']])) {
        $filters['status']['options'][$query['status']] = $presentation->value($query['status']);
    }
    $filters['status']['emptyLabel'] = 'Tất cả trạng thái';
}
?>
<?php if (!$assignmentList): ?>
<div class="wms-toolbar wms-search-toolbar<?= $materialIssueList ? ' wms-material-issue-toolbar' : '' ?>">
    <?php if (!$isPrimary && $selection !== null): ?><a class="wms-button" href="<?= $workflowUrl($listQuery) ?>">Quay lại danh sách</a><?php endif ?>
    <?php if (isset($label) && !$isPrimary && $detail === null): ?><h2 class="wms-section-title"><?= $e($label) ?></h2><?php endif ?>
    <?php if ($materialIssueList): ?>
        <form method="get" action="<?= $url($pagePath) ?>" class="wms-search-fields">
            <input type="search" class="wms-input" name="q" maxlength="100" value="<?= $e($query['q'] ?? '') ?>" aria-label="Tìm kiếm" placeholder="Tìm theo mã hoặc tên">
            <button class="wms-button" type="submit">Tìm</button>
            <label class="wms-material-issue-status"><span class="sr-only">Lọc trạng thái</span>
                <?php $schemaInput('status', $filters['status'], $query['status'] ?? ''); ?>
            </label>
        </form>
    <?php elseif ($standardList && $filters): ?>
        <form method="get" action="<?= $url($pagePath) ?>" class="wms-search-fields">
            <?php foreach ($choices as $key => $value): ?><input type="hidden" name="<?= $e($key) ?>" value="<?= $e($value) ?>"><?php endforeach ?>
            <?php foreach ($filters as $key => $schema): ?>
                <?php if ($key === 'q'): ?>
                    <input type="search" class="wms-input" name="q" maxlength="100" value="<?= $e($query['q'] ?? '') ?>" aria-label="Tìm kiếm" placeholder="<?= $pagePath === 'orders' ? 'Tìm theo mã đơn hàng' : 'Tìm theo mã hoặc tên' ?>">
                <?php else: ?>
                    <label class="wms-search-field"><span class="<?= $key === 'status' ? 'sr-only' : '' ?>"><?= $e($key === 'status' ? 'Lọc trạng thái' : $heading($key)) ?></span>
                        <?php $schemaInput($key, $schema, $query[$key] ?? '', $schema['requiredField'] ?? false); ?>
                    </label>
                <?php endif ?>
            <?php endforeach ?>
            <button class="wms-button" type="submit"><?= isset($filters['q']) ? 'Tìm' : 'Lọc' ?></button>
        </form>
    <?php endif ?>
    <?php foreach ($allowed as $opId => [$operationPath, $verb, $operation, $name]): ?>
        <?php if ($operationPath === $resource['endpoint'] && $verb === 'POST'): ?>
            <a <?= $opId === 'plans.create' ? '' : 'data-workflow-open' ?> href="<?= $workflowUrl(['op' => $opId] + $listQuery) ?>" class="wms-button wms-button--primary"><span aria-hidden="true">+</span><?= $e($name) ?></a>
        <?php endif ?>
    <?php endforeach ?>
    <?php if ($selection === 'locations.list' && isset($allowed['warehouses.createLocation'], $params['id']) && $rows !== null): ?>
        <a class="wms-button wms-button--primary" data-workflow-open href="<?= $workflowUrl(['op' => 'warehouses.createLocation', 'id' => $params['id']]) ?>"><span aria-hidden="true">+</span>Thêm vị trí</a>
    <?php endif ?>
    <?php if ($detail === null && !$materialIssueList): require __DIR__ . '/thao_tac.php'; endif ?>
</div>
<?php endif ?>
<?php if ($materialIssueList): ?>
    <p class="wms-notice wms-tone-info"><?= in_array('issues.allocate', $principal->permissions, true)
        ? 'Lập và gửi phiếu để giữ tồn và chuyển cho nhân viên. Nhân viên tiếp nhận thành công thì hệ thống tự động trừ tồn kho.'
        : 'Mở Chi tiết để kiểm tra nguyên liệu, lô, vị trí và số lượng. Bấm Tiếp nhận phiếu để xuất kho và trừ tồn theo phiếu được giao.' ?></p>
<?php endif ?>
<?php if ($message !== null): ?><p role="alert" class="wms-notice wms-tone-danger"><?= $e($message) ?></p><?php endif ?>
<?php if (!$assignmentList && !$standardList && ($filters || (!empty($paramFields) && count($params) < count($paramFields)))): ?>
<form method="get" action="<?= $url($pagePath) ?>" class="wms-toolbar wms-search-fields">
    <input type="hidden" name="op" value="<?= $e($selection) ?>">
    <?php foreach ($choices as $key => $value): ?><input type="hidden" name="<?= $e($key) ?>" value="<?= $e($value) ?>"><?php endforeach ?>
    <?php foreach (($paramFields ?? []) as $key => $schema): ?>
        <label class="wms-search-field"><span><?= $e($heading($key)) ?></span><?php $schemaInput($key, $schema, $params[$key] ?? '', true); ?></label>
    <?php endforeach ?>
    <?php foreach ($filters as $key => $schema): ?>
        <label class="wms-search-field"><span><?= $e(['q' => 'Tìm kiếm', 'status' => 'Trạng thái', 'from' => 'Từ ngày', 'to' => 'Đến ngày', 'audience' => 'Bộ phận tiếp nhận'][$key] ?? $heading($key)) ?></span>
            <?php $schemaInput($key, $schema, $query[$key] ?? '', $schema['requiredField'] ?? false); ?>
        </label>
    <?php endforeach ?>
    <button class="wms-button" type="submit">Xem</button>
</form>
<?php endif ?>
<?php if ($rows !== null): ?>
    <?php if ($columns !== []): ?>
        <div class="wms-panel"><div class="overflow-x-auto">
            <table class="wms-table responsive-records" aria-label="<?= $e($title) ?>">
                <thead><tr><?php foreach ($columns as $column): ?><th scope="col"><?= $e($heading($column)) ?></th><?php endforeach ?><th scope="col">Thao tác</th></tr></thead>
                <tbody>
                <?php if ($rows === []): ?>
                    <tr><td colspan="<?= count($columns) + 1 ?>" class="wms-table-message"><?= array_intersect_key($listQuery, ['q' => true, 'status' => true]) !== []
                        ? 'Không có bản ghi phù hợp với bộ lọc.'
                        : ($selection === 'productLots.list' ? 'Chưa có lô thành phẩm. Lô sẽ xuất hiện trong Tra cứu tồn sau khi ghi sổ nhập kho.' : 'Chưa có bản ghi.') ?></td></tr>
                <?php endif ?>
                <?php foreach ($rows as $row): ?>
                    <?php $assignment = $requestAssignments[(string) ($row->id ?? '')] ?? null; ?>
                    <tr class="responsive-record hover:bg-slate-50/60">
                        <?php foreach ($columns as $index => $column): ?>
                            <?php $value = $row->{$column} ?? null;
                            if ($column === 'lotSummary') {
                                // Lô đã chọn xuất: mã lô × số lượng (đơn vị) — hiện ngay trên danh sách phiếu.
                                $value = implode('; ', array_map(static fn ($l): string => ($l->lotCode ?? '#' . ($l->lotId ?? '')) . ' × '
                                    . Kho\SoLuongHienThi::dinhDang((string) ($l->quantity ?? $l->quantityBase ?? '')) . ' ' . mb_strtolower((string) ($l->unitName ?? '')), $row->lines ?? [])) ?: null;
                            } ?>
                            <td data-label="<?= $e($heading($column)) ?>" class="<?= $index === 0 ? 'responsive-key font-semibold' : '' ?>"><?php if (in_array($column, ['status', 'materialStatus'], true)): ?>
                                <?php if ($column === 'status' && $selection === 'materialRequests.list') $value = $row->receiptStatus ?? $value; ?>
                                <span class="orders-badge <?= $e(match ($value) {
                                    'ACTIVE', 'HOAN_THANH', 'DA_NHAN_NGUYEN_LIEU', 'DA_DUYET', 'DA_XAC_NHAN', 'DU_NGUYEN_VAT_LIEU' => 'orders-success',
                                    'DA_GUI', 'DANG_NHAP', 'DANG_CAP', 'DANG_THUC_HIEN', 'CHO_QC', 'DANG_DEM' => 'orders-info',
                                    'TU_CHOI', 'HUY', 'HET_HAN' => 'orders-danger',
                                    'CHO_DUYET', 'CHO_XAC_NHAN', 'THIEU_NGUYEN_VAT_LIEU', 'CHO_XAC_NHAN_NGUYEN_LIEU' => 'workflow-warning',
                                    default => 'orders-neutral',
                                }) ?>"><?= $e($resource['statusLabels'][$value] ?? $presentation->value($value)) ?></span>
                            <?php else: ?>
                                <?php $display = match (true) {
                                    $value === null || $value === '' => null,
                                    $column === 'orderId' => $row->orderCode ?? '#' . $value,
                                    $column === 'planId' => $row->planCode ?? '#' . $value,
                                    $column === 'sourceId' => $row->sourceCode ?? '#' . $value,
                                    $column === 'reworkBatchId' => $row->reworkBatchCode ?? Kho\MaChungTu::theoId('DotTaiXuLy', (string) $value),
                                    $column === 'returnRequestId' => $row->returnRequestCode ?? '#' . $value,
                                    $column === 'purchaseId' => $row->purchaseCode ?? '#' . $value,
                                    $column === 'planLineId' => $showRequestAssignments ? Kho\ThamChieuYeuCauGiaoDien::nhanPhanCong($assignment, $value) : ($row->planLineName ?? '#' . $value),
                                    $column === 'workshopId' => $assignment->workshopName ?? $row->workshopName ?? $names->resolve('workshopId', $value, $row),
                                    $column === 'baseUnitId' => $row->unitName ?? $names->resolve('unitId', $value, $row),
                                    Kho\TenThamChieuGiaoDien::laKhoaThamChieu($column) => $names->resolve($column, $value, $row),
                                    in_array($column, ['capacity', 'volumeMl', 'quantityBase', 'quantity', 'occupiedCapacity', 'totalAmount', 'lowStockBase'], true) => Kho\SoLuongHienThi::dinhDang((string) $value),
                                    $column === 'storageLocations' && is_array($value) => implode(', ', array_map(static fn ($location): string => is_object($location)
                                        ? (string) ($location->name ?? $location->locationName ?? $location->code ?? '') : (string) $location, $value)),
                                    default => $value,
                                }; ?>
                                <?= $e($presentation->value($display)) ?>
                            <?php endif ?></td>
                        <?php endforeach ?>
                        <td class="responsive-actions">
                            <?php $showDetail = false; require __DIR__ . '/nut_ban_ghi.php'; ?>
                            <?php if ($readId === null): ?><details><summary>Chi tiết</summary><?php $detailRows($row); ?></details><?php endif ?>
                        </td>
                    </tr>
                <?php endforeach ?></tbody>
            </table>
        </div>
        <?php require __DIR__ . '/phan_trang.php'; ?>
        </div>
    <?php elseif ($rows === []): ?>
        <p class="wms-table-message">Không có dữ liệu.</p>
    <?php else: ?>
        <?php foreach ($rows as $row): ?>
        <?php if ($selection === 'reports.stocktake-variances'): ?>
        <?php
            // Chênh lệch kiểm kê: chỉ hiện thông tin đọc được (tên thay mã, số định dạng, nhãn tiếng Việt); ẩn khóa nội bộ.
            $soLuong = static fn ($v): string => is_numeric($v) ? Kho\SoLuongHienThi::dinhDang((string) $v) : '—';
            $lech = (string) ($row->delta ?? '0');
            $tyLe = '—';
            if (is_numeric($row->qtySystem ?? null) && bccomp((string) $row->qtySystem, '0', 6) !== 0 && is_numeric($lech)) {
                $tyLe = Kho\SoLuongHienThi::dinhDang(bcdiv(bcmul($lech, '100', 6), (string) $row->qtySystem, 2)) . '%';
            } elseif (is_numeric($lech) && bccomp($lech, '0', 6) !== 0) {
                $tyLe = 'Sổ sách bằng 0 (hàng thừa)';
            }
            $thoiDiemChot = '—';
            if (!empty($row->cutoffAt)) {
                try {
                    $thoiDiemChot = (new DateTimeImmutable((string) $row->cutoffAt))->setTimezone(new DateTimeZone('Asia/Ho_Chi_Minh'))->format('H:i d/m/Y');
                } catch (Exception) {
                }
            }
            $trangThaiChenhLech = [
                'CHO_XAC_MINH' => 'Chờ xác minh', 'DA_XAC_MINH' => 'Đã xác minh', 'CHO_DUYET' => 'Chờ duyệt điều chỉnh',
                'DA_DIEU_CHINH' => 'Đã điều chỉnh tồn', 'KHONG_DIEU_CHINH' => 'Không điều chỉnh tồn', 'TU_CHOI' => 'Từ chối điều chỉnh',
                'VO_HIEU' => 'Vô hiệu (biên bản đã hủy)',
            ];
            $thongTin = [
                'Biên bản kiểm kê' => $row->stocktakeCode ?? '—',
                'Thời điểm chốt số liệu' => $thoiDiemChot,
                'Kho' => $row->warehouseName ?? '—',
                'Vị trí' => $row->locationName ?? '—',
                'Mặt hàng' => $row->itemName ?? '—',
                'Lô' => $row->lotCode ?? '—',
                'Chất lượng' => $presentation->value($row->qualityBucket ?? '—'),
                'Tồn sổ sách' => $soLuong($row->qtySystem ?? null),
                'Thực đếm' => $soLuong($row->qtyCounted ?? null),
                'Chênh lệch' => is_numeric($lech) ? (bccomp($lech, '0', 6) > 0 ? '+' : '') . Kho\SoLuongHienThi::dinhDang($lech) . (bccomp($lech, '0', 6) > 0 ? ' (thừa)' : (bccomp($lech, '0', 6) < 0 ? ' (thiếu)' : '')) : '—',
                'Tỷ lệ chênh lệch' => $tyLe,
                'Trạng thái' => $trangThaiChenhLech[$row->status ?? ''] ?? $presentation->value($row->status ?? '—'),
                'Lý do' => ($row->reason ?? '') !== '' ? $row->reason : '—',
            ];
        ?>
        <section class="wms-web-card">
            <dl class="wms-record">
                <?php foreach ($thongTin as $nhan => $giaTri): ?><div><dt><?= $e($nhan) ?></dt><dd><?= $e($giaTri) ?></dd></div><?php endforeach ?>
            </dl>
            <?php if (isset($allowed['stocktakes.read'], $row->stocktakeId)): ?>
                <a class="wms-button" href="<?= $workflowUrl(['op' => 'stocktakes.read', 'id' => $row->stocktakeId]) ?>">Xem biên bản</a>
            <?php endif ?>
        </section>
        <?php continue; endif ?>
        <section class="wms-web-card">
            <?php $detailRows($row); ?>
            <?php if ($selection === 'warehouses.createLocation' || $selection === 'locations.list'): ?>
                <?php foreach (['warehouses.updateLocation', 'warehouses.lockLocation', 'warehouses.unlockLocation'] as $op): ?>
                    <?php if (isset($allowed[$op], $row->id, $params['id']) && match ($op) {
                        'warehouses.lockLocation' => ($row->status ?? '') === 'ACTIVE',
                        'warehouses.unlockLocation' => ($row->status ?? '') === 'LOCKED',
                        default => true,
                    }): ?>
                        <a class="wms-button orders-action <?= $op === 'warehouses.lockLocation' ? 'orders-danger' : 'orders-secondary' ?>" data-workflow-open href="<?= $workflowUrl(['op' => $op, 'id' => $params['id'], 'locationId' => $row->id, 'version' => $row->version ?? '']) ?>"><?= $e($allowed[$op][3]) ?></a>
                    <?php endif ?>
                <?php endforeach ?>
            <?php endif ?>
            <?php if (isset($row->id)): ?>
                <?php foreach ($allowed as $id => [$route, $verb, $definition, $name]): ?>
                    <?php if ($route === $resource['endpoint'] . '/{id}' && $verb === 'GET'): ?>
                        <a class="wms-button" href="<?= $workflowUrl(['op' => $id, 'id' => $row->id]) ?>"><?= $e($name) ?></a>
                    <?php endif ?>
                <?php endforeach ?>
            <?php endif ?>
        </section>
        <?php endforeach ?>
    <?php endif ?>
<?php elseif ($detail !== null): ?>
<?php if ($selection === 'plans.read'): ?>
    <?php require __DIR__ . '/chi_tiet_ke_hoach.php'; ?>
<?php elseif ($selection === 'materialRequests.read'): ?>
    <?php require __DIR__ . '/chi_tiet_yeu_cau_cap_nguyen_lieu.php'; ?>
<?php elseif (!empty($resource['document'])): ?>
    <?php require __DIR__ . '/chi_tiet_chung_tu.php'; ?>
<?php else: ?>
<dialog open class="wms-dialog workflow-dialog" aria-labelledby="workflow-title" data-workflow-return="<?= $workflowUrl($listQuery) ?>">
    <section class="wms-dialog-panel space-y-4">
        <div class="wms-dialog-header wms-dialog-header--detail"><div>
            <h2 class="wms-section-title" id="workflow-title"><?= $e('Chi tiết ' . mb_strtolower($title, 'UTF-8')) ?></h2>
            <?php if (isset($detail->code)): ?><p class="font-semibold"><?= $e($detail->code) ?></p><?php endif ?>
        </div><a class="wms-button wms-button--icon" href="<?= $workflowUrl($listQuery) ?>" data-workflow-close aria-label="Đóng chi tiết">×</a></div>
        <?php $showSuccess(); ?>
        <?php
        $detailFields = (array) $detail;
        if (in_array($selection, ['productLots.read', 'materialLots.read'], true)) {
            $detailFields['itemId'] = $detail->itemName ?? 'Chưa có tên mặt hàng';
            unset($detailFields['itemName']);
        }
        if ($selection === 'productLots.read') {
            $detailFields['packagingVersionId'] = $lotPackagingLabel ?? 'Chưa có thông tin quy cách';
        }
        $detailRows($detailFields);
        ?>
        <?php $row = $detail; $showDetail = true; require __DIR__ . '/nut_ban_ghi.php'; ?>
        <?php require __DIR__ . '/thao_tac.php'; ?>
    </section>
</dialog>
<?php endif ?>
<?php endif ?>
<?php if (!$standardList && !$assignmentList): require __DIR__ . '/phan_trang.php'; endif ?>
<?php
$noiDung = (string) ob_get_clean();
require __DIR__ . '/../layouts/trang_web.php';
