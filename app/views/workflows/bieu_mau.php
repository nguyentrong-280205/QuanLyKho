<?php
require __DIR__ . '/duong_dan.php';

use Kho\BieuMauDong;
use Kho\SoLuongHienThi;
use Kho\TenThamChieuGiaoDien;

$names ??= null;
$uiFields ??= [];
$evidenceErrors ??= [];
$historicalProductLot ??= false;
$packagingDates = [];
foreach ($selection === 'products.update' ? ($record->packaging ?? []) : [] as $version) {
    $packagingDates[$version->unitCode][$version->revision] = $version->effectiveFrom;
}
$optionsFor = require __DIR__ . '/tuy_chon_chung_tu.php';
$text = static fn (mixed $value): string => is_scalar($value) ? (string) $value : '';
$decision = $values['decision'] ?? null;
$document = !empty($resource['document']);
$hasContext = isset($record->id, $params['id']) && ($document || $selection === 'warehouses.updateLocation');
$root = $values;
$root['_record'] = $record;
$hiddenRoot = static fn (string $field): bool => isset($fixedFields[$field])
    || array_key_exists($field, $defaults)
    || (in_array($field, ['expectedVersion', 'expectedAllocationVersion', 'scopeGeneration'], true) && isset($values[$field]) && $values[$field] !== '')
    || ($field === 'decision' && in_array($decision, ['APPROVE', 'REJECT'], true))
    || ($selection === 'evidence.create' && in_array($field, ['contentBase64', 'mediaType', 'fileName'], true))
    || ($selection === 'evidence.create' && in_array($field, ['stocktakeId', 'issueId'], true) && $text($values[$field] ?? '') !== '')
    || ($field === 'storageRule' && in_array($selection, ['warehouses.createLocation', 'warehouses.updateLocation'], true))
    || ($field === 'packagingVersionId' && in_array($selection, ['materialLots.create', 'materialLots.update'], true));
$isTransient = static fn (array $f): bool => !empty($f['transient']);
/* Thao tác trên chứng từ (vd. Gửi duyệt): ô "Lý do" tùy chọn của CommandInput chỉ hiện khi cấu hình thao tác cần lý do
   ("reason": true, có trường reason riêng) hoặc là Từ chối; còn lại là hộp xác nhận gọn. */
$actionPath = (string) ($path ?? ($allowed[$selection][0] ?? ''));
if (isset($fields['reason']) && str_starts_with($actionPath, ($resource['endpoint'] ?? '') . '/{id}/')) {
    $actionConfigs = array_filter($resource['actions'] ?? [], static fn (array $a): bool => ($a['name'] ?? '') === basename($actionPath)
        && (!isset($a['decision']) || $decision === null || $a['decision'] === $decision));
    $needsReason = $decision === 'REJECT';
    foreach ($actionConfigs as $actionConfig) {
        $needsReason = $needsReason || !empty($actionConfig['reason'])
            || in_array('reason', array_column($actionConfig['fields'] ?? [], 'name'), true);
    }
    if ($actionConfigs !== [] && !$needsReason) {
        unset($fields['reason']);
    }
}
$present = [];
foreach ($fields as $field => $schema) {
    if (!$hiddenRoot($field)) $present[] = $field;
}
foreach ($uiFields as $f) {
    if ($isTransient($f)) $present[] = $f['name'];
}
$paramRoot = $selection === 'materialDeliveries.create' && ($params['id'] ?? '') === '' ? 'purchaseId' : null;
if ($paramRoot !== null) $present[] = $paramRoot;

/* Nhãn hiển thị cho giá trị đích của copy. */
$copyLabel = static function (string $target, mixed $value, array $level = []) use ($names, $text): string {
    $value = $text($value);
    if ($value === '') return '—';
    if ((str_ends_with($target, 'LotId') || $target === 'lotId') && $names !== null) {
        $product = $target !== 'lotId' || ($level['lotKind'] ?? 'PRODUCT') !== 'MATERIAL';
        $name = $names->resolve($product ? 'productLotId' : 'lotId', $value, $level);
        return $name === 'Lô chưa có thông tin' ? '#' . $value : $name;
    }
    if (in_array($target, ['lotKind', 'kind', 'sourceQcType'], true)) return TenThamChieuGiaoDien::nhan($value);
    if ($target === 'unitId' && $names !== null) return $names->resolve('unitId', $value, $level);
    if (in_array($target, ['_evidenceWarehouse', 'warehouseId'], true) && $names !== null) return $names->resolve('warehouseId', $value);
    if (in_array($target, ['_issueId', 'originalIssueLineId'], true)) return '#' . $value;
    return $value;
};
$dataAttrs = static function (array $attrs) use ($e): string {
    $out = '';
    foreach ($attrs as $key => $value) {
        $out .= ' data-' . $key . '="' . $e($value) . '"';
    }
    return $out;
};

/* Một ô select dựa trên danh mục. Rỗng → "Không có lựa chọn phù hợp" và vô hiệu hóa (lỗi 1.3). */
$selectField = static function (array $f, string $name, string $label, mixed $value, bool $must, array $options, array $extraAttrs = [], bool $multiple = false)
    use ($e, $text, $dataAttrs): void {
    $choices = $options['choices'];
    $dependent = $options['parent'] !== '' || $options['rowParent'] !== '';
    $empty = $choices === [];
    $current = $text($value);
    ?><label><?= $e($label) ?><?= $must ? ' *' : '' ?>
        <select class="wms-input" name="<?= $e($name) ?>" <?= $must && !$empty ? 'required' : '' ?> <?= $empty && !$dependent ? 'disabled' : '' ?>
            data-workflow-pick data-parent="<?= $e($options['parent']) ?>" data-row-parent="<?= $e($options['rowParent']) ?>"
            data-alternate="<?= $e($options['alternate']) ?>" data-empty-label="<?= $e($f['emptyLabel'] ?? 'Không có lựa chọn phù hợp') ?>"
            data-placeholder="<?= $e('Chọn ' . mb_strtolower($label, 'UTF-8')) ?>"<?= $dataAttrs($extraAttrs) ?>>
            <option value=""><?= $e($empty ? 'Không có lựa chọn phù hợp' : 'Chọn ' . mb_strtolower($label, 'UTF-8')) ?></option>
            <?php foreach ($choices as $choice): ?>
                <option value="<?= $e($choice['value']) ?>" <?= $choice['value'] === $current ? 'selected' : '' ?>
                    data-group="<?= $e($choice['group']) ?>" data-row-group="<?= $e($choice['rowGroup']) ?>" data-rework="<?= $choice['rework'] ? 'true' : 'false' ?>"
                    <?= $choice['copy'] !== [] ? 'data-copy="' . $e(json_encode($choice['copy'], JSON_UNESCAPED_UNICODE)) . '"' : '' ?><?= $dataAttrs($choice['extra']) ?>><?= $e($choice['label']) ?></option>
            <?php endforeach ?>
            <?php if ($current !== '' && !in_array($current, array_column($choices, 'value'), true)): ?>
                <option selected value="<?= $e($current) ?>" data-historical><?= $e('Giá trị đã lưu #' . $current) ?></option>
            <?php endif ?>
        </select>
    </label><?php
};

$renderLevel = null;
$renderField = static function (array $f, array $schema, string $name, mixed $value, bool $must, array $row, array $rowPresent, int $depth, array $siblings)
    use (&$renderLevel, &$renderField, $e, $text, $lookups, $resource, $selection, $presentation, $schemaInput, $optionsFor, $root, $present,
        $selectField, $copyLabel, $names, $url, $evidenceErrors, $dataAttrs, $packagingDates): void {
    $field = $f['name'];
    $type = $schema['type'] ?? 'string';
    $uiType = $f['type'] ?? '';
    $label = $f['label'] ?? $presentation->label($field);
    if ($value === null && isset($f['default'])) $value = $f['default'];
    if ($uiType === 'hidden') {
        ?><input type="hidden" name="<?= $e($name) ?>" value="<?= $e($text($value)) ?>"><?php
        return;
    }
    if ($uiType === 'evidence') {
        $ids = array_values(array_filter(array_map($text, (array) ($value ?? [])), static fn (string $id): bool => ctype_digit($id)));
        $fileKey = 'evidence_' . preg_replace('/[^A-Za-z0-9_]/', '', $field);
        ?>
        <fieldset class="wms-form-array wms-workflow-field-group" data-evidence-picker>
            <legend><?= $e($label) ?><?= $must ? ' *' : '' ?></legend>
            <?php foreach ($ids as $id): ?>
                <label class="wms-evidence-chip"><input type="checkbox" name="<?= $e($name) ?>[]" value="<?= $e($id) ?>" checked>
                    <a class="underline" href="<?= $url('api/v1/evidence/' . $id) ?>">Bằng chứng #<?= $e($id) ?></a>
                    <span class="text-xs text-slate-500">(bỏ chọn để không dùng)</span></label>
            <?php endforeach ?>
            <label>Tải thêm tệp (PNG, JPEG hoặc PDF, tối đa <?= Kho\BangChung::KICH_THUOC_TOI_DA / 1024 ?> KiB mỗi tệp)
                <input type="file" class="wms-input" name="<?= $e($fileKey) ?>[]" multiple accept="image/png,image/jpeg,application/pdf" data-evidence-input>
            </label>
            <p class="text-xs text-slate-500">Tệp được tải lên khi bấm Lưu; mã bằng chứng tự gắn vào thao tác.</p>
            <?php foreach ($evidenceErrors as $error): ?><p role="alert" class="text-sm text-rose-700"><?= $e($error) ?></p><?php endforeach ?>
        </fieldset>
        <?php
        return;
    }
    $isList = $type === 'array' && in_array(($schema['items']['type'] ?? 'string'), ['string', 'integer'], true);
    if ($isList || str_starts_with($uiType, 'multi')) {
        $options = $optionsFor($f + ['type' => $uiType ?: 'multi'], $root, $row, $present, $rowPresent) ?? ['choices' => [], 'parent' => '', 'rowParent' => '', 'alternate' => ''];
        $selected = array_map($text, (array) ($value ?? []));
        ?>
        <fieldset class="wms-form-array wms-workflow-field-group" data-workflow-multi data-parent="<?= $e($options['parent']) ?>">
            <legend><?= $e($label) ?><?= $must ? ' *' : '' ?></legend>
            <div class="wms-checkbox-list">
                <?php foreach ($options['choices'] as $choice): ?>
                    <label class="flex items-center gap-2" data-group="<?= $e($choice['group']) ?>">
                        <input type="checkbox" name="<?= $e($name) ?>[]" value="<?= $e($choice['value']) ?>" <?= in_array($choice['value'], $selected, true) ? 'checked' : '' ?>>
                        <?= $e($choice['label']) ?>
                    </label>
                <?php endforeach ?>
            </div>
            <p class="text-sm text-slate-600" data-empty-note <?= $options['choices'] === [] ? '' : 'hidden' ?>>Không có lựa chọn phù hợp.</p>
        </fieldset>
        <?php
        return;
    }
    if ($type === 'array') {
        $rows = array_values((array) $value);
        if ($rows === [] && $must && ($schema['minItems'] ?? 0) > 0) $rows = [[]];
        $token = '__row_' . $depth . '__';
        ?>
        <fieldset class="wms-form-array wms-workflow-field-group" data-array data-token="<?= $e($token) ?>" data-next="<?= count($rows) ?>" data-max="<?= (int) ($schema['maxItems'] ?? 100) ?>"
            <?php if ($field === 'packaging' && in_array($selection, ['products.create', 'products.update'], true)): ?>
                data-packaging-dates="<?= $e(json_encode($packagingDates, JSON_THROW_ON_ERROR)) ?>"
                data-packaging-today="<?= $e(Kho\NguCanhNghiepVu::businessDate()) ?>"
            <?php endif ?>>
            <legend><?= $e($label) ?></legend>
            <div data-rows>
                <?php foreach ($rows as $index => $rowValue): ?>
                    <div data-row class="wms-form-fields">
                        <?php $renderLevel($f['fields'] ?? [], $schema['items'] ?? [], $name . '[' . $index . ']', (array) $rowValue, $depth + 1, true); ?>
                        <button type="button" class="wms-button orders-danger" data-remove>Xóa dòng</button>
                    </div>
                <?php endforeach ?>
            </div>
            <template><div data-row class="wms-form-fields">
                <?php $renderLevel($f['fields'] ?? [], $schema['items'] ?? [], $name . '[' . $token . ']', [], $depth + 1, true); ?>
                <button type="button" class="wms-button orders-danger" data-remove>Xóa dòng</button>
            </div></template>
            <button type="button" class="wms-button" data-add>Thêm dòng</button>
        </fieldset>
        <?php
        return;
    }
    if ($type === 'object') {
        ?><fieldset class="wms-form-object"><legend><?= $e($label) ?></legend><div class="wms-form-fields">
            <?php $renderLevel($f['fields'] ?? [], $schema, $name, (array) $value, $depth + 1, $must || (array) $value !== []); ?>
        </div></fieldset><?php
        return;
    }
    if ($uiType === 'checkbox' || ($type === 'boolean' && $uiType === '')) {
        $checked = $value === true || $value === 'true' || $value === '1';
        ?><label class="flex items-center gap-2 wms-checkbox-field">
            <input type="hidden" name="<?= $e($name) ?>" value="false">
            <input type="checkbox" name="<?= $e($name) ?>" value="true" <?= $checked ? 'checked' : '' ?>>
            <?= $e($label) ?>
        </label><?php
        return;
    }
    if ($uiType === 'material-lot-code') {
        ?><label>Mã lô<input class="wms-input" readonly aria-readonly="true" value="<?= $e($text($value) !== 'AUTO' ? $text($value) : '') ?>" placeholder="Tự tạo khi lưu, ví dụ LO-DUONG-01">
            <input type="hidden" name="<?= $e($name) ?>" value="<?= $e($text($value) ?: 'AUTO') ?>"></label><?php
        return;
    }
    if (in_array($uiType, ['material-base-unit', 'fixed-material-issue-unit'], true)) {
        $unitId = $text($value);
        if ($uiType === 'material-base-unit') {
            foreach ($lookups['/lookups/materials'] ?? [] as $material) {
                if ((string) $material->id === $text($row['materialId'] ?? '')) $unitId = (string) ($material->baseUnitId ?? $unitId);
            }
        }
        $unitName = '';
        foreach ($lookups['/lookups/units'] ?? [] as $unit) {
            if ((string) $unit->id === $unitId) $unitName = $unit->name;
        }
        ?><label><?= $e($label) ?> *
            <input class="wms-input" readonly aria-readonly="true" value="<?= $e($unitName) ?>" placeholder="Tự điền theo nguyên liệu" data-fixed-unit-display>
            <input type="hidden" name="<?= $e($name) ?>" value="<?= $e($unitId) ?>" data-fixed-unit="<?= $e($uiType) ?>">
            <span class="text-xs text-slate-500"><?= $uiType === 'material-base-unit' ? 'Đơn vị cố định của nguyên liệu, không được thay đổi trong đơn mua.' : 'Đơn vị cơ sở cố định của nguyên liệu.' ?></span>
        </label><?php
        return;
    }
    if ($uiType === 'fixed-warehouse') {
        // Khi lập phiếu, cho chọn nếu có nhiều kho nguyên liệu đang hoạt động trong phạm vi.
        $loaiKho = (string) ($f['filter']['type'] ?? '');
        $khoPhuHop = array_values(array_filter($lookups[$f['lookup'] ?? '/lookups/warehouses'] ?? [], static fn (object $kho): bool =>
            ($loaiKho === '' || ($kho->type ?? '') === $loaiKho) && ($kho->status ?? 'ACTIVE') === 'ACTIVE'));
        $khoChon = null;
        foreach ($khoPhuHop as $kho) {
            if ((string) $kho->id === $text($value)) $khoChon = $kho;
        }
        $khoChon ??= $khoPhuHop[0] ?? null;
        if (count($khoPhuHop) > 1 && $root['_record'] === null) {
            $f['type'] = 'select';
            $options = $optionsFor($f, $root, $row, $present, $rowPresent);
            $activeIds = array_map('strval', array_column($khoPhuHop, 'id'));
            $options['choices'] = array_filter($options['choices'], static fn (array $choice): bool =>
                in_array($choice['value'], $activeIds, true));
            $selectField($f, $name, $label, (string) $khoChon->id, $must, $options, []);
            return;
        }
        ?><label><?= $e($label) ?> *
            <input class="wms-input" readonly aria-readonly="true" value="<?= $e($khoChon->name ?? '') ?>" placeholder="Chưa có kho phù hợp đang hoạt động">
            <input type="hidden" name="<?= $e($name) ?>" value="<?= $e($khoChon === null ? '' : (string) $khoChon->id) ?>">
        </label><?php
        return;
    }
    if ($uiType === 'packaging' || $field === 'packagingVersionId') {
        $packs = array_values(array_filter(BieuMauDong::quyCach($lookups), static fn (object $pack): bool => $pack->current));
        $product = $text($row['productId'] ?? $row['itemId'] ?? $root['itemId'] ?? $root['productId'] ?? '');
        $productSibling = in_array('productId', $siblings, true) ? 'productId' : (in_array('itemId', $siblings, true) ? 'itemId' : '');
        if ($productSibling === '' && $product !== '') {
            $packs = array_values(array_filter($packs, static fn (object $pack): bool => $pack->productId === $product));
        }
        $choices = array_map(static fn (object $pack): array => [
            'value' => $pack->id, 'label' => ($productSibling === '' && $product !== '' ? '' : $pack->productName . ' · ') . $pack->label,
            'group' => '', 'rowGroup' => '', 'rework' => false, 'copy' => [],
            'extra' => ['product' => $pack->productId, 'unit' => $pack->unitId],
        ], $packs);
        $selectField($f, $name, $label === 'packagingVersionId' ? 'Phiên bản quy cách' : $label, $value, $must,
            ['choices' => $choices, 'parent' => '', 'rowParent' => '', 'alternate' => ''],
            ['packaging' => $productSibling]);
        return;
    }
    if (($f['lookup'] ?? '') === '/stocktake-rounds' && !array_key_exists('/stocktake-rounds', $lookups)) {
        unset($f['lookup']); // Thiếu ngữ cảnh biên bản: nhập số vòng đếm.
    }
    $options = $optionsFor($f, $root, $row, $present, $rowPresent);
    if ($options !== null && !isset($f['options'])) {
        $attrs = [];
        if (($f['type'] ?? '') === 'receipt-qc') $attrs['receipt-qc'] = '1';
        if (($f['type'] ?? '') === 'location' && ($resource['listParams']['kind'] ?? '') !== '') $attrs['material-rule'] = '1';
        $selectField($f, $name, $label, $value, $must, $options, $attrs);
        return;
    }
    if (!empty($f['options']) && !isset($schema['enum'])) $schema['enum'] = $f['options'];
    if (($f['type'] ?? '') === 'textarea' || in_array($field, ['notes', 'reason', 'rejectionReason', 'condition'], true)) $schema['uiType'] = 'textarea';
    if (($f['type'] ?? '') === 'decimal' || (str_contains((string) ($schema['pattern'] ?? ''), '{1,14}') && str_contains((string) ($schema['pattern'] ?? ''), '{1,6}'))) $schema['uiType'] = 'decimal';
    if (($f['type'] ?? '') === 'datetime') $schema['format'] = 'date-time';
    if (($f['type'] ?? '') === 'date') $schema['format'] = 'date';
    if (!empty($f['nativePicker'])) {
        $schema['nativePicker'] = true;
        $schema['minToday'] = !isset($packagingDates[$row['unitCode'] ?? ''][$row['revision'] ?? '']);
    }
    if (!empty($f['minToday'])) $schema['minToday'] = true;
    ?><label><?= $e($label) ?><?= $must ? ' *' : '' ?>
        <?php $schemaInput($name, $schema, $value, $must); ?>
        <?php if (!empty($f['hint'])): ?><span class="wms-field-hint"><?= $e($f['hint']) ?></span><?php endif ?>
        <?php if (!empty($f['autoExpiry'])): ?><span class="text-xs text-slate-500" data-auto-expiry-note>Tự tính theo ngày sản xuất và hạn dùng của thành phẩm; vẫn có thể sửa.</span><?php endif ?>
    </label><?php
};

/* Dựng một cấp (gốc hoặc một dòng): theo thứ tự cấu hình, rồi các trường còn lại của schema. */
/* Yêu cầu nhập thành phẩm: khung sản lượng của phân công đang chọn (phân công / đã lập yêu cầu / còn lại), bieu_mau.js cập nhật khi đổi KHSX. */
$completedSummary = in_array($selection, ['productRequests.create', 'productRequests.update'], true)
    ? static function (string $planLineId) use ($e, $lookups): void {
        $line = null;
        foreach ($lookups['/lookups/plan-lines'] ?? [] as $item) {
            if ((string) ($item->id ?? '') === $planLineId) $line = $item;
        }
        $qty = static fn (string $value): string => Kho\SoLuongHienThi::dinhDang($value);
        $planned = (string) ($line->qtyBase ?? '0');
        $remaining = (string) ($line->remainingCompletedBase ?? '0');
        $unit = (string) ($line->unitName ?? '');
        ?><div class="wms-notice wms-tone-info wms-form-wide wms-completed-summary" data-completed-summary aria-live="polite" <?= $line === null ? 'hidden' : '' ?>>
            <p><strong>Sản lượng phân công:</strong> <span data-completed-planned><?= $e($qty($planned)) ?></span> <span data-completed-unit><?= $e($unit) ?></span></p>
            <p><strong>Đã lập yêu cầu nhập:</strong> <span data-completed-requested><?= $e($qty(bcsub($planned, $remaining, 6))) ?></span> <span data-completed-unit><?= $e($unit) ?></span></p>
            <p><strong>Còn lại có thể báo hoàn thành:</strong> <span data-completed-remaining><?= $e($qty($remaining)) ?></span> <span data-completed-unit><?= $e($unit) ?></span></p>
            <p class="text-sm">Tổng "Sản lượng hoàn thành" các dòng bên dưới không được vượt phần còn lại.</p>
        </div><?php
    }
    : null;
/* Yêu cầu trả hàng: mỗi dòng hiện số lượng khách đã nhận / đã yêu cầu trả / còn có thể trả của dòng giao đang chọn. */
$returnSummary = $selection === 'returnRequests.create'
    ? static function (string $deliveryLineId) use ($e, $lookups): void {
        $line = null;
        foreach ($lookups['/deliveries'] ?? [] as $delivery) {
            foreach ($delivery->lines ?? [] as $item) {
                if ((string) ($item->id ?? '') === $deliveryLineId) $line = $item;
            }
        }
        $qty = static fn (string $value): string => Kho\SoLuongHienThi::dinhDang($value);
        $delivered = (string) ($line->quantityDeliveredBase ?? '0');
        $requested = (string) ($line->quantityReturnRequestedBase ?? '0');
        $left = bccomp($delivered, $requested, 6) > 0 ? bcsub($delivered, $requested, 6) : '0';
        ?><div class="wms-notice wms-tone-info wms-form-wide wms-return-summary" data-return-summary aria-live="polite" <?= $line === null ? 'hidden' : '' ?>>
            <p><strong>Số lượng đã nhận:</strong> <span data-return-delivered><?= $e($qty($delivered)) ?></span></p>
            <p><strong>Đã yêu cầu trả:</strong> <span data-return-requested><?= $e($qty($requested)) ?></span></p>
            <p><strong>Còn có thể trả:</strong> <span data-return-left><?= $e($qty($left)) ?></span></p>
        </div><?php
    }
    : null;
$renderLevel = static function (array $uiList, array $schema, string $prefix, array $levelValues, int $depth, bool $mustLevel)
    use (&$renderField, $e, $text, $copyLabel, $presentation, $completedSummary, $returnSummary): void {
    $props = $schema['properties'] ?? [];
    $required = $schema['required'] ?? [];
    $byName = array_column($uiList, null, 'name');
    $order = [];
    foreach ($uiList as $f) {
        if (!empty($f['transient']) || isset($props[$f['name']])) $order[] = $f['name'];
    }
    foreach (array_keys($props) as $name) {
        /* Trường tùy chọn không có trong cấu hình (ví dụ sourceQcType ở phiếu nhập thường, evidenceIds ở xác nhận giao)
           không hiện, giống Fields.jsx chỉ dựng trường trong cấu hình. Không có cấu hình thì giữ mọi trường của schema. */
        if ($uiList !== [] && !isset($byName[$name]) && !in_array($name, $required, true)) continue;
        if (!in_array($name, $order, true)) $order[] = $name;
    }
    $targets = Kho\BieuMauDong::dichCopy($uiList);
    $siblings = $order;
    $uiPrefix = preg_replace('/^body/', 'ui', $prefix);
    foreach ($order as $name) {
        $f = $byName[$name] ?? ['name' => $name];
        $transient = !empty($f['transient']);
        $control = ($transient ? $uiPrefix : $prefix) . '[' . $name . ']';
        $value = $levelValues[$name] ?? null;
        $must = $transient ? false : $mustLevel && in_array($name, $required, true);
        if (isset($targets[$name]) && ($f['type'] ?? '') === 'hidden') {
            // Đích copy kỹ thuật (vd. phiên bản chứng từ nguồn): chỉ ô ẩn, không hiển thị.
            ?><input type="hidden" name="<?= $e($control) ?>" value="<?= $e($text($value)) ?>" data-copy-target="<?= $e($name) ?>"><?php
            continue;
        }
        if (isset($targets[$name]) && !$transient || isset($targets[$name]) && $transient) {
            ?><label><?= $e($f['label'] ?? $presentation->label($name)) ?>
                <input class="wms-input" readonly aria-readonly="true" value="<?= $e($copyLabel($name, $value, $levelValues)) ?>" data-copy-display="<?= $e($name) ?>" placeholder="Tự điền theo lựa chọn">
                <input type="hidden" name="<?= $e($control) ?>" value="<?= $e($text($value)) ?>" data-copy-target="<?= $e($name) ?>">
            </label><?php
            continue;
        }
        $renderField($f, $transient ? ['type' => 'string'] : $props[$name], $control, $value, $must, $levelValues, $siblings, $depth, $siblings);
        if ($completedSummary !== null && $control === 'body[planLineId]') $completedSummary($text($value));
        if ($returnSummary !== null && $name === 'originalDeliveryLineId') $returnSummary($text($value));
    }
    /* Đích copy chỉ dùng nội bộ (ví dụ _issueId, _evidenceWarehouse): ô ẩn ui[...], không gửi lên API. */
    foreach ($targets as $name => $sourceField) {
        if (!in_array($name, $order, true) && str_starts_with($name, '_')) {
            ?><input type="hidden" name="<?= $e($uiPrefix . '[' . $name . ']') ?>" value="<?= $e($text($levelValues[$name] ?? '')) ?>" data-copy-target="<?= $e($name) ?>"><?php
        }
    }
};

ob_start();
$return = $workflowUrl($selection === 'warehouses.createLocation' && isset($params['id'])
    ? ['op' => 'locations.list', 'id' => $params['id']] : $listQuery);
$headingText = $method === 'PUT' ? 'Cập nhật — ' . $title : ($label === 'Thêm mới' ? 'Thêm mới — ' . $title : $label);
if ($hasContext && $decision === 'REJECT' && isset($fields['reason'])) $required[] = 'reason';
if ($decision === 'APPROVE' || $decision === 'REJECT') {
    $headingText = $decision === 'APPROVE' ? 'Phê duyệt' : 'Từ chối';
}
$rootFields = [];
foreach ($fields as $field => $schema) {
    if (!$hiddenRoot($field)) $rootFields[$field] = $schema;
}
?>
<dialog open class="wms-dialog workflow-dialog<?= $document ? ' wms-planning-dialog wms-document-form' : '' ?>" aria-labelledby="workflow-title" data-workflow-return="<?= $return ?>">
<div class="wms-dialog-panel space-y-5<?= $document ? ' wms-planning-panel' : '' ?>">
<div class="wms-dialog-header">
    <div class="space-y-2">
        <h2 id="workflow-title" class="wms-section-title"><?= $e($headingText) ?></h2>
        <?php if ($hasContext && !empty($record->code)): ?><p class="font-semibold break-all"><?= $e($record->code) ?></p><?php endif ?>
    </div>
    <a class="wms-button wms-button--ghost wms-button--icon" href="<?= $return ?>" data-workflow-close aria-label="Đóng biểu mẫu">×</a>
</div>
<?php if ($selection === 'stocktakes.count'): ?>
    <p class="text-sm text-slate-600">Vòng đầu điền sẵn từ tồn kho đã chốt. Khi đếm lại, form lấy số liệu vòng trước đã nộp. Hãy kiểm tra tại kho và sửa số lượng, chất lượng hoặc tình trạng theo thực tế trước khi lưu.</p>
<?php endif ?>
<?php if (in_array($selection, ['purchases.create', 'purchases.update'], true)): ?>
    <form method="get" action="<?= $url($pagePath) ?>" class="wms-toolbar wms-search-fields">
        <input type="hidden" name="op" value="<?= $e($selection) ?>">
        <?php if ($selection === 'purchases.update'): ?>
            <input type="hidden" name="id" value="<?= $e($params['id'] ?? '') ?>"><input type="hidden" name="version" value="<?= $e($values['expectedVersion'] ?? '') ?>">
            <input type="hidden" name="suggest" value="1">
        <?php endif ?>
        <label class="wms-search-field"><span>Kế hoạch thiếu nguyên liệu</span>
            <select class="wms-input" name="planId" required><option value="">Chọn chứng từ</option>
                <?php foreach ($lookups['/lookups/approved-plans'] ?? [] as $source): ?>
                    <option value="<?= $e($source->id) ?>" <?= (string) $source->id === (string) ($values['planId'] ?? '') ? 'selected' : '' ?>><?= $e($source->code ?? $source->id) ?></option>
                <?php endforeach ?>
            </select>
        </label>
        <button type="submit" class="wms-button">Nạp dữ liệu gợi ý</button>
    </form>
<?php endif ?>
<?php if ($historicalProductLot): ?>
    <p class="wms-notice wms-tone-info">Lô đã phát sinh chứng từ hoặc tồn kho. Các thông tin dưới đây chỉ để xem.</p>
<?php endif ?>
<?php if ($message !== null): ?>
    <div role="alert" class="wms-notice wms-tone-danger">
        <p><?= $e($message) ?></p>
        <?php if ($fieldErrors !== []): ?><ul><?php foreach ($fieldErrors as $error): ?>
            <li><?= $e($presentation->label((string) preg_replace('/^.*\./', '', (string) ($error['field'] ?? '')))) ?> <?= $e($error['message'] ?? '') ?></li>
        <?php endforeach ?></ul><?php endif ?>
    </div>
<?php endif ?>
<form method="post" enctype="multipart/form-data" action="<?= $workflowUrl(['op' => $selection] + $listQuery) ?>" class="space-y-5" data-workflow-fields>
    <input type="hidden" name="_csrf" value="<?= $e($principal->csrfToken) ?>">
    <input type="hidden" name="_key" value="<?= $e($keyToken) ?>">
    <?php foreach ($contextQuery ?? [] as $contextKey => $contextValue): ?>
        <input type="hidden" name="context[<?= $e($contextKey) ?>]" value="<?= $e($contextValue) ?>">
    <?php endforeach ?>
    <?php if ($selection === 'evidence.create'): ?><label>Tệp PNG, JPEG hoặc PDF (tối đa <?= Kho\BangChung::KICH_THUOC_TOI_DA / 1024 ?> KiB)
        <input name="evidence" type="file" class="wms-input" accept="image/png,image/jpeg,application/pdf" required>
    </label><?php endif ?>
    <div class="wms-form-fields">
        <?php foreach ($fixedFields as $field => $display): ?>
            <div><strong><?= $e($heading($field)) ?></strong><p><?= $e($display) ?></p></div>
        <?php endforeach ?>
        <?php foreach ($paramFields as $field => $schema): ?>
            <?php if (isset($params[$field]) && $params[$field] !== ''): ?>
                <input type="hidden" name="params[<?= $e($field) ?>]" value="<?= $e($params[$field]) ?>">
            <?php elseif ($selection === 'warehouses.createLocation' && $field === 'id'): ?>
                <label>Kho *
                    <select name="params[id]" class="wms-input" required>
                        <option value="">Chọn kho</option>
                        <?php foreach ($lookups['/lookups/warehouses'] ?? [] as $warehouse): ?>
                            <option value="<?= $e($warehouse->id) ?>"><?= $e($warehouse->name) ?></option>
                        <?php endforeach ?>
                    </select>
                </label>
            <?php elseif ($paramRoot !== null && $field === 'id'): ?>
                <?php $selectField(['name' => 'purchaseId'], 'params[id]', 'Đơn mua đã duyệt', $values['purchaseId'] ?? '', true, [
                    'choices' => array_map(static fn (object $purchase): array => ['value' => (string) $purchase->id,
                        'label' => (string) ($purchase->code ?? $purchase->id), 'group' => '', 'rowGroup' => '', 'rework' => false, 'copy' => [], 'extra' => []],
                        $lookups['/lookups/approved-purchases'] ?? []),
                    'parent' => '', 'rowParent' => '', 'alternate' => '',
                ], ['root-field' => 'purchaseId']); ?>
            <?php else: ?>
                <label><?= $e($heading($field)) ?> *<?php $schemaInput('params[' . $field . ']', $schema, $params[$field] ?? '', true); ?></label>
            <?php endif ?>
        <?php endforeach ?>
        <?php foreach ($fields as $field => $schema): ?>
            <?php if ($hiddenRoot($field)): ?>
                <?php if (array_key_exists($field, $defaults) || (!isset($fixedFields[$field])
                    && !in_array($field, ['contentBase64', 'mediaType', 'fileName', 'storageRule', 'packagingVersionId'], true))): ?>
                    <input type="hidden" name="<?= $e('body[' . $field . ']') ?>" value="<?= $e($defaults[$field] ?? $text($values[$field] ?? '')) ?>">
                <?php endif ?>
            <?php endif ?>
        <?php endforeach ?>
        <?php $renderLevel($uiFields, ['properties' => $rootFields, 'required' => $required], 'body', $values, 0, true); ?>
    </div>
    <div class="wms-dialog-footer">
    <a class="wms-button" href="<?= $return ?>" data-workflow-close><?= $historicalProductLot ? 'Đóng' : 'Hủy' ?></a>
    <?php if (!$historicalProductLot && $stale): ?>
        <a class="wms-button" href="<?= $workflowUrl(['op' => $selection] + $params) ?>">Mở biểu mẫu với bản ghi hiện hành</a>
    <?php elseif (!$historicalProductLot): ?>
        <button type="submit" class="wms-button wms-button--primary"><?= $e($method === 'PUT' || $label === 'Thêm mới' ? 'Lưu' : $headingText) ?></button>
    <?php endif ?>
    </div>
</form>
</div></dialog>
<?php
$noiDung = (string) ob_get_clean();
require __DIR__ . '/../layouts/trang_web.php';
