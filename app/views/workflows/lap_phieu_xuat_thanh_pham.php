<?php
/* Xuất thành phẩm giao hàng (tạo / sửa phân bổ), chuyển từ SaleIssueForm.jsx. Chạy được khi tắt JavaScript. */
require __DIR__ . '/duong_dan.php';
$return = $workflowUrl($listQuery);
$qty = static fn (mixed $value): string => Kho\SoLuongHienThi::dinhDang((string) ($value ?? ''));
$sourceId = (string) ($values['sourceId'] ?? '');
$warehouseId = (string) ($values['warehouseId'] ?? '');
$sourceLines = array_column(array_map(static fn ($line): array => (array) $line, $source->lines ?? []), null, 'id');
$rows = array_values((array) ($values['lines'] ?? []));
$unitNames = array_column(array_map(static fn ($unit): array => (array) $unit, $units), 'name', 'id');
$lineGroups = static function (object $balance) use ($sourceLines): string {
    $ids = [];
    foreach ($sourceLines as $id => $line) {
        if ((string) ($line['productId'] ?? '') === (string) ($balance->itemId ?? '')) $ids[] = (string) $id;
    }
    return implode(' ', $ids);
};
$row = static function (string $index, array $line) use ($e, $qty, $sourceLines, $balances, $names, $lineGroups, $unitNames, $schemaInput): void {
    $prefix = 'body[lines][' . $index . ']';
    $current = ($line['lotId'] ?? '') !== '' ? $line['lotId'] . '|' . ($line['locationId'] ?? '') . '|' . ($line['unitId'] ?? '') : '';
    $currentLot = '';
    $currentFull = '';
    $known = false;
    ?>
    <div data-row class="wms-form-fields">
        <label>Dòng đơn hàng cần xuất *
            <select class="wms-input" name="<?= $e($prefix) ?>[sourceLineId]" required data-workflow-pick data-parent="" data-row-parent="">
                <option value="">Chọn thành phẩm theo đơn</option>
                <?php foreach ($sourceLines as $id => $sourceLine): ?>
                    <option value="<?= $e($id) ?>" <?= (string) ($line['sourceLineId'] ?? '') === (string) $id ? 'selected' : '' ?>
                        data-copy="<?= $e(json_encode(['unitId' => (string) ($sourceLine['unitId'] ?? '')])) ?>">
                        <?= $e(implode(' — ', array_filter([$sourceLine['productCode'] ?? null, $sourceLine['productName'] ?? 'Thành phẩm']))
                            . ' — ' . $qty($sourceLine['quantityBase'] ?? '') . ' ' . ($sourceLine['unitName'] ?? '')) ?>
                    </option>
                <?php endforeach ?>
            </select>
        </label>
        <label class="wms-form-wide">Chọn tồn lô/vị trí (FEFO) *
            <select class="wms-input wms-select-full" name="<?= $e('ui[lines][' . $index . '][_balance]') ?>" required data-show-full data-workflow-pick data-parent="" data-row-parent="sourceLineId"
                data-empty-label="Không có lựa chọn phù hợp" data-placeholder="Chọn tồn lô/vị trí">
                <option value="">Chọn tồn lô/vị trí</option>
                <?php foreach ($balances as $balance): ?>
                    <?php $value = $balance->lotId . '|' . $balance->locationId . '|' . ($balance->unitId ?? '');
                    $selected = $current !== '' && str_starts_with($value, ($line['lotId'] ?? '') . '|' . ($line['locationId'] ?? '') . '|');
                    $optionText = ($balance->itemName ?? 'Thành phẩm') . ' — ' . ($balance->lotCode ?? '#' . $balance->lotId) . ' — '
                        . ($names?->resolve('locationId', $balance->locationId, $balance) ?? $balance->locationId)
                        . ' — khả dụng ' . $qty($balance->available ?? '0') . (!empty($balance->expiresOn) ? ' — HSD ' . $balance->expiresOn : '')
                        . (!empty($balance->defectNote) ? ' — ' . $balance->defectNote : '');
                    if ($selected) { $known = true; $currentLot = $balance->lotCode ?? ''; $currentFull = $optionText; } ?>
                    <option value="<?= $e($value) ?>" <?= $selected ? 'selected' : '' ?> data-group="" data-row-group="<?= $e($lineGroups($balance)) ?>"
                        data-copy="<?= $e(json_encode(['lotId' => (string) $balance->lotId, 'locationId' => (string) $balance->locationId, 'unitId' => (string) ($balance->unitId ?? '')])) ?>"
                        data-copy-labels="<?= $e(json_encode(['lotId' => (string) ($balance->lotCode ?? ''), 'unitId' => (string) ($unitNames[(string) ($balance->unitId ?? '')] ?? '')], JSON_UNESCAPED_UNICODE)) ?>">
                        <?= $e($optionText) ?>
                    </option>
                <?php endforeach ?>
                <?php if ($current !== '' && !$known): ?>
                    <option value="<?= $e($current) ?>" selected data-historical>
                        <?= $e('Đã phân bổ: lô ' . ($line['lotCode'] ?? '#' . $line['lotId']) . ' — ' . ($names?->resolve('locationId', $line['locationId'] ?? '', $line) ?? '')) ?>
                    </option>
                <?php endif ?>
            </select>
            <span class="text-sm font-normal text-slate-700 whitespace-normal break-words" data-full-text <?= $currentFull === '' ? 'hidden' : '' ?>><?= $e($currentFull) ?></span>
        </label>
        <label>Lô xuất
            <input class="wms-input" readonly aria-readonly="true" value="<?= $e($currentLot ?: ($line['lotCode'] ?? (($line['lotId'] ?? '') !== '' ? '#' . $line['lotId'] : ''))) ?>"
                placeholder="Tự điền khi chọn tồn lô/vị trí" data-copy-display="lotId">
        </label>
        <label>Đơn vị cơ sở
            <input class="wms-input" readonly aria-readonly="true" value="<?= $e($unitNames[(string) ($line['unitId'] ?? '')] ?? '') ?>" data-copy-display="unitId">
        </label>
        <label>Số lượng xuất *
            <?php $schemaInput($prefix . '[quantity]', ['type' => 'string', 'uiType' => 'decimal'], $line['quantity'] ?? '', true); ?>
        </label>
        <input type="hidden" name="<?= $e($prefix) ?>[lotKind]" value="PRODUCT">
        <input type="hidden" name="<?= $e($prefix) ?>[lotId]" value="<?= $e($line['lotId'] ?? '') ?>" data-copy-target="lotId">
        <input type="hidden" name="<?= $e($prefix) ?>[locationId]" value="<?= $e($line['locationId'] ?? '') ?>" data-copy-target="locationId">
        <input type="hidden" name="<?= $e($prefix) ?>[unitId]" value="<?= $e($line['unitId'] ?? '') ?>" data-copy-target="unitId">
        <button type="button" class="wms-button orders-danger" data-remove>Xóa dòng</button>
    </div>
    <?php
};
$heading = $editing ? 'Sửa phân bổ — Xuất thành phẩm giao hàng' : 'Thêm mới — Xuất thành phẩm giao hàng';
$reloadQuery = $editing ? ['op' => $selection, 'id' => $params['id'] ?? '', 'version' => $values['expectedVersion'] ?? '', 'suggest' => '1'] : ['op' => 'issues.allocate'];
ob_start();
?>
<dialog open class="wms-dialog workflow-dialog wms-planning-dialog wms-document-form wms-sale-issue-dialog" aria-labelledby="sale-issue-title" data-workflow-return="<?= $return ?>">
<div class="wms-dialog-panel wms-planning-panel space-y-4">
    <header class="wms-dialog-header">
        <div class="space-y-1">
            <h2 class="wms-section-title" id="sale-issue-title"><?= $e($heading) ?></h2>
            <?php if ($editing && isset($record->code)): ?><p class="font-semibold break-all"><?= $e($record->code) ?></p><?php endif ?>
        </div>
        <a class="wms-button wms-button--ghost wms-button--icon" href="<?= $return ?>" data-workflow-close aria-label="Đóng biểu mẫu">×</a>
    </header>
    <form method="get" action="<?= $url($pagePath) ?>" class="wms-toolbar wms-search-fields" data-sale-issue-source>
        <?php foreach ($reloadQuery + $listQuery as $key => $value): ?><input type="hidden" name="<?= $e($key) ?>" value="<?= $e($value) ?>"><?php endforeach ?>
        <?php if ($source !== null && $sourceId !== ''): ?>
        <div class="wms-search-field"><span>Đơn hàng</span>
            <p class="font-semibold"><?= $e($source->code ?? '#' . $sourceId) ?>
                <?php if (!$editing): ?><a class="ml-2 text-sm font-normal underline" href="<?= $workflowUrl(['op' => 'issues.allocate'] + $listQuery) ?>">Đổi đơn hàng</a><?php endif ?></p>
            <input type="hidden" name="sourceId" value="<?= $e($sourceId) ?>">
        </div>
        <?php else: ?>
        <label class="wms-search-field"><span>Đơn hàng</span>
            <select class="wms-input" name="sourceId" required <?= $editing ? 'disabled' : '' ?> <?= $sources === [] ? 'disabled' : '' ?>>
                <option value=""><?= $sources === [] ? 'Không có lựa chọn phù hợp' : 'Chọn đơn hàng cần xuất' ?></option>
                <?php foreach ($sources as $item): ?>
                    <option value="<?= $e($item->id) ?>" <?= (string) $item->id === $sourceId ? 'selected' : '' ?>><?= $e($item->code ?? '#' . $item->id) ?></option>
                <?php endforeach ?>
            </select>
        </label>
        <?php endif ?>
        <label class="wms-search-field"><span>Kho xuất</span>
            <select class="wms-input" name="warehouseId" required data-auto-submit>
                <option value="">Chọn kho</option>
                <?php foreach ($warehouses as $item): ?>
                    <option value="<?= $e($item->id) ?>" <?= (string) $item->id === $warehouseId ? 'selected' : '' ?>><?= $e($item->name) ?></option>
                <?php endforeach ?>
            </select>
        </label>
        <button type="submit" class="wms-button"><?= $editing ? 'Tải lại gợi ý FEFO' : 'Gợi ý lô và vị trí xuất' ?></button>
    </form>
    <?php if ($message !== null): ?>
        <div role="alert" class="wms-notice wms-tone-danger"><p><?= $e($message) ?></p>
            <?php foreach ($fieldErrors as $error): ?><p><?= $e($error['message'] ?? '') ?></p><?php endforeach ?></div>
    <?php endif ?>
    <?php if ($source !== null && $sourceLines !== []): ?>
        <section class="wms-web-card space-y-2">
            <h3 class="font-semibold">Thành phẩm theo đơn hàng</h3>
            <p class="text-sm text-slate-600">Số lượng nguồn theo đơn vị cơ sở. Gợi ý chỉ lấy phần còn cần xuất sau khi trừ lượng đã xuất hoặc đang giữ.</p>
            <div class="overflow-x-auto"><table class="wms-table">
                <thead><tr><th scope="col">Mã thành phẩm</th><th scope="col">Tên đầy đủ</th><th scope="col">Số lượng nguồn</th><th scope="col">Đơn vị</th></tr></thead>
                <tbody><?php foreach ($sourceLines as $line): ?>
                    <tr><td><?= $e($line['productCode'] ?? '') ?></td><td><?= $e($line['productName'] ?? '') ?></td>
                        <td><?= $e($qty($line['quantityBase'] ?? '')) ?></td><td><?= $e($line['unitName'] ?? '') ?></td></tr>
                <?php endforeach ?></tbody>
            </table></div>
        </section>
    <?php endif ?>
    <?php if (!empty($preview->shortages)): ?>
        <div role="alert" class="wms-notice wms-tone-warning"><p class="font-medium">Chưa đủ tồn khả dụng:</p>
            <ul class="list-disc pl-5"><?php foreach ($preview->shortages as $shortage): ?>
                <li><?= $e(($shortage->productCode ?? '') . ' — ' . ($shortage->productName ?? '') . ': còn thiếu ' . $qty($shortage->remainingBase ?? '') . ' ' . ($shortage->unitName ?? '')) ?></li>
            <?php endforeach ?></ul></div>
    <?php endif ?>
    <?php if ($preview !== null && ($preview->lines ?? []) === [] && ($preview->shortages ?? []) === [] && !$editing): ?>
        <p class="text-sm text-slate-600">Các dòng đã được xuất hoặc giữ đủ theo đơn hàng.</p>
    <?php endif ?>
    <?php if ($source !== null && $warehouseId !== ''): ?>
    <form method="post" action="<?= $workflowUrl(['op' => $selection] + $listQuery) ?>" class="space-y-4" data-workflow-fields>
        <input type="hidden" name="_csrf" value="<?= $e($principal->csrfToken) ?>">
        <input type="hidden" name="_key" value="<?= $e($keyToken) ?>">
        <input type="hidden" name="body[kind]" value="SALE">
        <input type="hidden" name="body[sourceId]" value="<?= $e($sourceId) ?>">
        <input type="hidden" name="body[warehouseId]" value="<?= $e($warehouseId) ?>">
        <?php if ($editing): ?>
            <input type="hidden" name="params[id]" value="<?= $e($params['id'] ?? '') ?>">
            <input type="hidden" name="body[expectedVersion]" value="<?= $e($values['expectedVersion'] ?? '') ?>">
        <?php endif ?>
        <fieldset class="wms-form-array wms-workflow-field-group" data-array data-token="__row_1__" data-next="<?= count($rows) ?>" data-max="100">
            <legend>Phân bổ hàng xuất</legend>
            <div data-rows><?php foreach ($rows as $i => $line) { $row((string) $i, (array) $line); } ?></div>
            <template><?php $row('__row_1__', []); ?></template>
            <button type="button" class="wms-button" data-add>Thêm dòng</button>
        </fieldset>
        <?php
        /* Nhân viên giao hàng (tùy chọn): lưu cùng phiếu, hộp Xác nhận sẽ tick sẵn. Chỉ nhân viên thuộc kho xuất. */
        $staffOptions ??= [];
        $chosenStaff = array_map('strval', (array) ($values['staffIds'] ?? []));
        $khoStaff = array_values(array_filter($staffOptions, static fn ($s): bool =>
            in_array((string) $warehouseId, explode(' ', (string) ($s->warehouseId ?? '')), true)));
        ?>
        <fieldset class="space-y-2">
            <legend class="font-semibold">Nhân viên giao hàng</legend>
            <p class="text-sm text-slate-600">Có thể chọn trước ở đây; khi bấm <strong>Xác nhận</strong> phiếu sẽ được giữ tồn và gửi cho nhân viên đã chọn.</p>
            <?php if ($khoStaff === []): ?><p class="text-sm text-slate-600">Kho xuất chưa có nhân viên đang hoạt động có quyền giao hàng.</p><?php endif ?>
            <?php foreach ($khoStaff as $staff): ?>
                <label class="flex items-center gap-2">
                    <input type="checkbox" name="body[staffIds][]" value="<?= $e((string) $staff->id) ?>" <?= in_array((string) $staff->id, $chosenStaff, true) ? 'checked' : '' ?>>
                    <?= $e((string) ($staff->name ?? $staff->id)) ?>
                </label>
            <?php endforeach ?>
        </fieldset>
        <div class="wms-dialog-footer">
            <a class="wms-button" href="<?= $return ?>" data-workflow-close>Hủy</a>
            <?php if ($stale): ?>
                <a class="wms-button" href="<?= $workflowUrl(['op' => $selection, 'id' => $params['id'] ?? '']) ?>">Mở biểu mẫu với bản ghi hiện hành</a>
            <?php else: ?>
                <button type="submit" class="wms-button wms-button--primary"><?= $editing ? 'Lưu phân bổ' : 'Lưu' ?></button>
            <?php endif ?>
        </div>
    </form>
    <?php endif ?>
</div>
</dialog>
<?php
$noiDung = (string) ob_get_clean();
require __DIR__ . '/../layouts/trang_web.php';
