<?php
require __DIR__ . '/duong_dan.php';
$editing ??= false;
$stale ??= false;
$record ??= null;
$selection ??= 'issues.allocate';
$return = $workflowUrl($listQuery);
$sourceId = $source->id ?? '';
$warehouseId = $warehouse->id ?? '';
$staff = array_filter($options->staff, static fn (object $person): bool => $person->warehouseId === $warehouseId);
$staffIds = array_map('strval', $values['assignment']['staffIds'] ?? array_column($source->staff ?? [], 'id'));
$balances = $preview->balances ?? [];
$materials = array_column($source->materials ?? [], null, 'id');
$qty = static fn (mixed $value): string => Kho\SoLuongHienThi::dinhDang((string) $value);
$rows = array_values((array) ($values['lines'] ?? []));
/* Ô chọn tồn là transient: tên ui[lines][i][_balance], giá trị "lotId|locationId" để server điền lô/vị trí khi tắt JS. */
$allocation = static function (string $index, array $line) use ($e, $qty, $materials, $balances, $locations): void {
    $prefix = 'body[lines][' . $index . ']';
    $material = $materials[$line['sourceLineId'] ?? ''] ?? null;
    $current = ($line['lotId'] ?? '') !== '' ? ($line['lotId'] . '|' . ($line['locationId'] ?? '')) : '';
    $known = false;
    ?>
    <fieldset class="wms-web-card space-y-3" data-issue-line>
        <div class="wms-form-fields">
            <label>Nguyên liệu theo phiếu
                <select class="wms-input" name="<?= $e($prefix) ?>[sourceLineId]" required data-issue-material>
                    <option value="">Chọn nguyên liệu</option>
                    <?php foreach ($materials as $item): ?>
                        <option value="<?= $e($item->id) ?>" data-material-id="<?= $e($item->materialId) ?>"
                            data-unit-id="<?= $e($item->unitId) ?>" data-unit-name="<?= $e($item->unitName) ?>"
                            <?= $material === $item ? 'selected' : '' ?>><?= $e($item->code . ' — ' . $item->name) ?></option>
                    <?php endforeach ?>
                </select>
            </label>
            <label>Lô và vị trí xuất
                <select class="wms-input" name="<?= $e('ui[lines][' . $index . '][_balance]') ?>" required data-issue-balance>
                    <option value="">Chọn lô và vị trí</option>
                    <?php foreach ($balances as $balance): ?>
                        <?php $value = $balance->lotId . '|' . $balance->locationId; $known = $known || $value === $current; ?>
                        <option value="<?= $e($value) ?>" data-material-id="<?= $e($balance->itemId) ?>"
                            data-lot-id="<?= $e($balance->lotId) ?>" data-location-id="<?= $e($balance->locationId) ?>"
                            <?= $value === $current ? 'selected' : '' ?>
                            <?= $material !== null && $balance->itemId !== $material->materialId ? 'hidden disabled' : '' ?>>
                            <?= $e(($material === null ? $balance->itemName . ' — ' : '') . $balance->lotCode . ' — ' . ($locations[$balance->locationId] ?? $balance->locationId)
                                . ($balance->expiresOn ? ' · HSD ' . $balance->expiresOn : '') . ' · Khả dụng ' . $qty($balance->available)) ?>
                        </option>
                    <?php endforeach ?>
                    <?php if ($current !== '' && !$known): ?>
                        <option value="<?= $e($current) ?>" selected data-historical data-material-id="<?= $e($material->materialId ?? '') ?>"
                            data-lot-id="<?= $e($line['lotId']) ?>" data-location-id="<?= $e($line['locationId'] ?? '') ?>">
                            <?= $e('Đã phân bổ: ' . ($line['lotCode'] ?? 'lô #' . $line['lotId']) . ' — ' . ($locations[$line['locationId'] ?? ''] ?? $line['locationName'] ?? 'vị trí #' . ($line['locationId'] ?? ''))) ?>
                        </option>
                    <?php endif ?>
                </select>
            </label>
            <label>Đơn vị cơ sở
                <input class="wms-input" value="<?= $e($material->unitName ?? '') ?>" readonly data-issue-unit>
            </label>
            <label>Số lượng xuất
                <input class="wms-input" name="<?= $e($prefix) ?>[quantity]" value="<?= $e($qty($line['quantity'] ?? '')) ?>"
                    inputmode="decimal" required data-issue-quantity>
            </label>
        </div>
        <input type="hidden" name="<?= $e($prefix) ?>[lotKind]" value="MATERIAL">
        <input type="hidden" name="<?= $e($prefix) ?>[lotId]" value="<?= $e($line['lotId'] ?? '') ?>" data-issue-lot-id>
        <input type="hidden" name="<?= $e($prefix) ?>[locationId]" value="<?= $e($line['locationId'] ?? '') ?>" data-issue-location-id>
        <input type="hidden" name="<?= $e($prefix) ?>[unitId]" value="<?= $e($material->unitId ?? ($line['unitId'] ?? '')) ?>" data-issue-unit-id>
        <button type="button" class="wms-button orders-danger" data-issue-remove>Xóa dòng</button>
    </fieldset>
    <?php
};
$heading = $editing ? 'Sửa phân bổ — Xuất nguyên liệu cho xưởng' : 'Thêm mới — Xuất nguyên liệu cho xưởng';
$reloadQuery = $editing ? ['op' => $selection, 'id' => $params['id'] ?? '', 'version' => $values['expectedVersion'] ?? ''] : ['op' => 'issues.allocate'];
ob_start();
?>
<dialog open class="wms-dialog workflow-dialog wms-planning-dialog wms-material-request-dialog"
    aria-labelledby="material-issue-title" data-workflow-return="<?= $return ?>">
    <section class="wms-dialog-panel wms-planning-panel space-y-4" data-material-issue-panel>
        <header class="wms-dialog-header">
            <div class="space-y-1">
                <h2 class="wms-section-title" id="material-issue-title"><?= $e($heading) ?></h2>
                <?php if ($editing && isset($record->code)): ?><p class="font-semibold break-all"><?= $e($record->code) ?></p><?php endif ?>
            </div>
            <a class="wms-button wms-button--ghost wms-button--icon" href="<?= $return ?>" data-workflow-close aria-label="Đóng biểu mẫu">×</a>
        </header>
        <p class="wms-notice wms-tone-info">Lập và gửi phiếu sẽ giữ nguyên liệu theo phân bổ. Tồn thực tế được trừ khi nhân viên bấm <strong>Tiếp nhận phiếu</strong>.</p>
        <?php if ($message !== null): ?>
            <div class="wms-notice wms-tone-danger" role="alert">
                <p><?= $e($message) ?></p>
                <?php foreach ($fieldErrors as $error): ?><p><?= $e($error['message'] ?? '') ?></p><?php endforeach ?>
            </div>
        <?php endif ?>
        <form method="get" action="<?= $url($pagePath) ?>" class="space-y-4" data-issue-preview>
            <?php foreach ($reloadQuery + $listQuery as $filter => $filterValue): ?>
                <input type="hidden" name="<?= $e($filter) ?>" value="<?= $e($filterValue) ?>">
            <?php endforeach ?>
            <?php if ($editing): ?><input type="hidden" name="suggest" value="1"><?php endif ?>
            <label class="block font-semibold">Phiếu xưởng đã gửi *
                <select class="wms-input" name="sourceId" autofocus <?= $sources === [] || $editing ? 'disabled' : '' ?>>
                    <option value="">Chọn phiếu yêu cầu</option>
                    <?php foreach ($sources as $requestSource): ?>
                        <option value="<?= $e($requestSource->id) ?>" <?= $source === $requestSource ? 'selected' : '' ?>>
                            <?= $e($requestSource->productName . ' — ' . $requestSource->workshopName . ' — ' . $requestSource->code) ?>
                        </option>
                    <?php endforeach ?>
                </select>
            </label>
            <?php if ($editing): ?><input type="hidden" name="sourceId" value="<?= $e($sourceId) ?>"><?php endif ?>
            <?php if ($sources === []): ?><p class="wms-notice wms-tone-warning">Chưa có phiếu xưởng đã gửi cần điều phối.</p><?php endif ?>
            <?php if ($source !== null): ?>
                <section class="wms-material-request-source space-y-1">
                    <p><strong>Kế hoạch</strong> <?= $e($source->planCode) ?></p>
                    <?php if (!empty($source->notes)): ?><p class="whitespace-pre-wrap"><strong>Ghi chú xưởng</strong> <?= $e($source->notes) ?></p><?php endif ?>
                </section>
                <?php $entry = $source; require __DIR__ . '/vat_tu_phieu_xuong.php'; ?>
                <label class="block font-semibold">Kho xuất nguyên liệu *
                    <select class="wms-input" name="warehouseId" <?= $source->warehouseId || $editing ? 'disabled' : '' ?>>
                        <option value="">Chọn kho</option>
                        <?php foreach ($options->warehouses as $warehouseOption): ?>
                            <option value="<?= $e($warehouseOption->id) ?>" <?= $warehouse === $warehouseOption ? 'selected' : '' ?>><?= $e($warehouseOption->name) ?></option>
                        <?php endforeach ?>
                    </select>
                </label>
                <?php if ($source->warehouseId || $editing): ?><input type="hidden" name="warehouseId" value="<?= $e($source->warehouseId ?: $warehouseId) ?>"><?php endif ?>
            <?php endif ?>
            <button type="submit" class="wms-button" data-issue-preview-button><?= $editing ? 'Tải lại gợi ý FEFO' : 'Tải gợi ý lô và vị trí' ?></button>
        </form>
        <p data-issue-loading role="status" class="text-sm text-slate-600" hidden>Đang tải gợi ý lô và vị trí…</p>
        <?php if ($source !== null): ?>
            <form method="post" action="<?= $workflowUrl(['op' => $selection] + $listQuery) ?>" class="space-y-4" data-issue-submit>
                <input type="hidden" name="_csrf" value="<?= $e($principal->csrfToken) ?>">
                <input type="hidden" name="_key" value="<?= $e($keyToken) ?>">
                <input type="hidden" name="body[kind]" value="MATERIAL">
                <input type="hidden" name="body[sourceId]" value="<?= $e($sourceId) ?>">
                <input type="hidden" name="body[warehouseId]" value="<?= $e($warehouseId) ?>">
                <?php if ($editing): ?>
                    <input type="hidden" name="params[id]" value="<?= $e($params['id'] ?? '') ?>">
                    <input type="hidden" name="body[expectedVersion]" value="<?= $e($values['expectedVersion'] ?? '') ?>">
                <?php else: ?>
                <fieldset class="wms-web-card space-y-2" data-issue-staff>
                    <legend class="font-semibold">Nhân viên thực hiện *</legend>
                    <?php if ($source->canAssign): ?>
                        <input type="hidden" name="body[assignment][expectedVersion]" value="<?= $e($values['assignment']['expectedVersion'] ?? $source->version) ?>">
                        <?php foreach ($staff as $person): ?>
                            <label class="flex items-center gap-2">
                                <input type="checkbox" name="body[assignment][staffIds][]" value="<?= $e($person->id) ?>" <?= in_array($person->id, $staffIds, true) ? 'checked' : '' ?>>
                                <?= $e($person->name) ?>
                            </label>
                        <?php endforeach ?>
                        <?php if ($staff === []): ?><p class="text-sm text-slate-600"><?= $warehouse === null ? 'Chọn kho để xem nhân viên đủ quyền.' : 'Kho này chưa có nhân viên đủ quyền.' ?></p><?php endif ?>
                    <?php else: ?>
                        <p><?= $e(implode(', ', array_column($source->staff, 'name'))) ?></p>
                        <p class="text-sm text-slate-600">Phiếu đã điều phối. Kho và nhân viên đã giao được giữ theo phiếu.</p>
                    <?php endif ?>
                </fieldset>
                <?php endif ?>
                <?php if ($warehouse !== null || $editing): ?>
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <p class="text-sm text-slate-600">Gợi ý theo hạn dùng sớm nhất (FEFO). Hệ thống kiểm tra lại tồn và QC khi gửi phiếu.</p>
                        <button type="button" class="wms-button" data-issue-reload hidden>Tải lại gợi ý</button>
                    </div>
                    <?php if (!empty($preview->shortages)): ?>
                        <div class="wms-notice wms-tone-warning">
                            <strong>Chưa đủ tồn khả dụng</strong>
                            <ul class="list-disc pl-5">
                                <?php foreach ($preview->shortages as $shortage): ?>
                                    <li><?= $e($shortage->materialName) ?> còn thiếu <?= $e($qty($shortage->remainingBase)) ?> <?= $e($shortage->unitName) ?></li>
                                <?php endforeach ?>
                            </ul>
                        </div>
                    <?php endif ?>
                    <?php if ($preview !== null && $preview->lines === [] && $preview->shortages === [] && !$editing): ?>
                        <p class="text-sm text-slate-600">Nhu cầu của phiếu đã được giữ hoặc cấp đủ.</p>
                    <?php endif ?>
                    <?php if ($balances !== [] || $rows !== []): ?>
                        <section class="space-y-3">
                            <h3 class="font-semibold">Phân bổ xuất kho</h3>
                            <div class="space-y-3" data-issue-lines data-next="<?= count($rows) ?>">
                                <?php foreach ($rows as $i => $line) { $allocation((string) $i, (array) $line); } ?>
                            </div>
                            <template data-issue-line-template><?php $allocation('__line__', []); ?></template>
                            <button type="button" class="wms-button" data-issue-add>Thêm dòng</button>
                        </section>
                    <?php endif ?>
                <?php endif ?>
                <div class="wms-dialog-footer">
                    <a class="wms-button" href="<?= $return ?>" data-workflow-close>Hủy</a>
                    <?php if ($stale): ?>
                        <a class="wms-button" href="<?= $workflowUrl(['op' => $selection, 'id' => $params['id'] ?? '']) ?>">Mở biểu mẫu với bản ghi hiện hành</a>
                    <?php else: ?>
                        <button type="submit" class="wms-button wms-button--primary" data-issue-save><?= $editing ? 'Lưu phân bổ' : 'Lập và gửi phiếu' ?></button>
                    <?php endif ?>
                </div>
            </form>
        <?php else: ?>
            <div class="wms-dialog-footer">
                <a class="wms-button" href="<?= $return ?>" data-workflow-close>Hủy</a>
                <button type="button" class="wms-button wms-button--primary" disabled>Lập và gửi phiếu</button>
            </div>
        <?php endif ?>
    </section>
</dialog>
<?php
$noiDung = (string) ob_get_clean();
require __DIR__ . '/../layouts/trang_web.php';
