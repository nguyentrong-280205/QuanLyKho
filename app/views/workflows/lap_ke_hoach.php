<?php
require __DIR__ . '/duong_dan.php';
$sources = array_column($planning->order->lines ?? [], null, 'id');
$materials = array_column($planning->materials ?? [], null, 'materialId');
$lines = array_values((array) ($values['lines'] ?? []));
$fmt = static fn (mixed $n): string => Kho\SoLuongHienThi::dinhDang((string) ($n ?? '0'));
$materialRow = static function (string $name, array $row) use ($e, $materials, $fmt): void {
    $item = $materials[$row['materialId'] ?? ''] ?? null;
    $quantity = $row['quantityBase'] ?? '1';
    ?>
    <tr data-plan-material>
        <td><select class="wms-input" name="<?= $e($name) ?>[materialId]" aria-label="Nguyên vật liệu" required>
            <option value="">Chọn nguyên vật liệu</option>
            <?php foreach ($materials as $material): ?>
                <option value="<?= $e($material->materialId) ?>" <?= (string) $material->materialId === (string) ($row['materialId'] ?? '') ? 'selected' : '' ?>><?= $e($material->name) ?></option>
            <?php endforeach ?>
        </select></td>
        <td><input type="hidden" name="<?= $e($name) ?>[unitId]" value="<?= $e($item->unitId ?? '') ?>"><span data-plan-unit><?= $e($item->unitName ?? '—') ?></span></td>
        <td><input class="wms-input" name="<?= $e($name) ?>[quantityBase]" value="<?= $e($fmt($quantity)) ?>" data-base-quantity="<?= $e($quantity) ?>" aria-label="Lượng nguyên liệu cần" inputmode="decimal" required></td>
        <td data-plan-stock><?= $item ? $e($fmt($item->onHandBase)) : '—' ?></td>
        <td data-plan-available><?= $item ? $e($fmt($item->availableBase)) : '—' ?></td>
        <td><button type="button" class="wms-button orders-danger" data-plan-remove-material>Xóa</button></td>
    </tr>
<?php };
$assignment = static function (string $index, object $source, array $line) use ($e, $fmt, $materialRow, $values): void {
    $name = 'body[lines][' . $index . ']';
    $items = array_values((array) ($line['materials'] ?? []));
    $quantity = $line['quantityBase'] ?? '';
    ?>
    <fieldset class="wms-web-card space-y-3" data-plan-line="<?= $e($source->id) ?>" data-next-material="<?= count($items) ?>">
        <legend class="font-semibold"><?= $e($source->productName) ?></legend>
        <input type="hidden" name="<?= $e($name) ?>[orderLineId]" value="<?= $e($source->id) ?>">
        <input type="hidden" name="<?= $e($name) ?>[productId]" value="<?= $e($source->productId) ?>">
        <div class="wms-form-fields">
            <label>Bắt đầu dòng
                <input class="wms-input" type="date" name="<?= $e($name) ?>[startDate]" value="<?= $e(($line['startDate'] ?? '') ?: $values['startDate']) ?>"
                    min="<?= $e($values['startDate']) ?>" max="<?= $e($values['endDate']) ?>" required data-plan-line-start>
            </label>
            <label>Kết thúc dòng
                <input class="wms-input" type="date" name="<?= $e($name) ?>[endDate]" value="<?= $e(($line['endDate'] ?? '') ?: $values['endDate']) ?>"
                    min="<?= $e($values['startDate']) ?>" max="<?= $e($values['endDate']) ?>" required data-plan-line-end>
            </label>
            <label>Sản lượng (<?= $e($source->baseUnitName) ?>)
                <input class="wms-input" name="<?= $e($name) ?>[quantityBase]" inputmode="numeric" value="<?= $e($fmt($quantity)) ?>" data-base-quantity="<?= $e($quantity) ?>" required data-plan-quantity>
            </label>
            <label>Xưởng sản xuất
                <select class="wms-input" name="<?= $e($name) ?>[workshopId]" required data-plan-workshop>
                    <option value="">Chọn xưởng đủ năng lực</option>
                    <?php foreach ($source->workshops as $workshop): ?>
                        <option value="<?= $e($workshop->id) ?>" <?= (string) $workshop->id === (string) ($line['workshopId'] ?? '') ? 'selected' : '' ?>><?= $e($workshop->name) ?> · <?= $e($fmt($workshop->freeCapacityBase)) ?></option>
                    <?php endforeach ?>
                </select>
                <span data-plan-workshop-note class="text-sm text-slate-600"><?= $source->workshops === [] ? 'Chưa có lịch năng lực xưởng cho thành phẩm trong khoảng ngày đã chọn.' : '' ?></span>
            </label>
            <label>Phiên bản định mức
                <select class="wms-input" name="<?= $e($name) ?>[bomVersionId]" required data-plan-bom>
                    <option value=""><?= $source->boms === [] ? 'Chưa có định mức hiệu lực' : 'Chọn định mức' ?></option>
                    <?php foreach ($source->boms as $bom): ?>
                        <option value="<?= $e($bom->id) ?>" <?= (string) $bom->id === (string) ($line['bomVersionId'] ?? '') ? 'selected' : '' ?>>Phiên bản <?= $e($bom->revision) ?></option>
                    <?php endforeach ?>
                </select>
            </label>
        </div>
        <div class="overflow-x-auto">
            <table class="wms-table">
                <caption class="sr-only">Nguyên vật liệu của phân công</caption>
                <thead><tr><th>Nguyên vật liệu</th><th>Đơn vị</th><th>Lượng cần</th><th>Tồn thực</th><th>Khả dụng</th><th>Thao tác</th></tr></thead>
                <tbody data-plan-materials>
                <?php foreach ($items as $i => $item) { $materialRow($name . '[materials][' . $i . ']', (array) $item); } ?>
                </tbody>
            </table>
        </div>
        <template data-plan-material-template><?php $materialRow($name . '[materials][__material__]', []); ?></template>
        <div class="flex flex-wrap gap-2">
            <button type="button" class="wms-button" data-plan-add-material>Thêm nguyên vật liệu</button>
            <button type="button" class="wms-button orders-danger" data-plan-remove-line>Xóa phân công</button>
        </div>
    </fieldset>
<?php };
ob_start();
?>
<?php
$editing ??= false;
$stale ??= false;
$money = static fn (mixed $n): string => $n === null || $n === '' ? '—' : Kho\SoLuongHienThi::dinhDang((string) $n) . ' ₫';
?>
<dialog open class="wms-dialog workflow-dialog wms-planning-dialog" aria-labelledby="workflow-title" data-workflow-return="<?= $workflowUrl($listQuery) ?>">
<div class="wms-dialog-panel wms-planning-panel space-y-4">
    <div class="wms-dialog-header"><div class="space-y-1"><h2 id="workflow-title" class="wms-section-title"><?= $editing ? 'Sửa kế hoạch sản xuất' : 'Lập kế hoạch sản xuất' ?></h2>
        <?php if ($editing && isset($record->code)): ?><p class="font-semibold break-all"><?= $e($record->code) ?></p><?php endif ?></div>
        <a class="wms-button wms-button--icon" href="<?= $workflowUrl($listQuery) ?>" data-workflow-close aria-label="Đóng biểu mẫu">×</a></div>
    <form method="get" action="<?= $url($pagePath) ?>" class="wms-form-fields" data-plan-source data-today="<?= $e($today) ?>">
        <input type="hidden" name="op" value="<?= $e($selection) ?>">
        <?php if ($editing): ?>
            <input type="hidden" name="id" value="<?= $e($params['id'] ?? '') ?>">
            <input type="hidden" name="version" value="<?= $e($values['expectedVersion'] ?? '') ?>">
            <input type="hidden" name="orderId" value="<?= $e($values['orderId'] ?? '') ?>">
        <?php endif ?>
        <label>Đơn hàng cần sản xuất
            <select class="wms-input" <?= $editing ? 'disabled aria-label="Đơn hàng của kế hoạch"' : 'name="orderId" required' ?>>
                <option value="">Chọn đơn hàng đã xác nhận</option>
                <?php foreach ($pendingOrders as $order): ?>
                    <option value="<?= $e($order->id) ?>" data-due="<?= $e($order->dueDate) ?>" <?= $order->id === ($values['orderId'] ?? '') ? 'selected' : '' ?>><?= $e($order->code) ?> · Giao <?= $e($order->dueDate) ?></option>
                <?php endforeach ?>
            </select>
        </label>
        <?php $ngayToiThieu = $editing && ($values['startDate'] ?? '') !== '' && $values['startDate'] < $today ? $values['startDate'] : $today; ?>
        <label>Bắt đầu <input class="wms-input" type="date" name="startDate" min="<?= $e($ngayToiThieu) ?>" title="Chỉ chọn từ ngày hôm nay trở đi" value="<?= $e($values['startDate'] ?? $today) ?>"></label>
        <label>Kết thúc <input class="wms-input" type="date" name="endDate" min="<?= $e($ngayToiThieu) ?>" title="Chỉ chọn từ ngày hôm nay trở đi" value="<?= $e($values['endDate'] ?? '') ?>"></label>
        <div class="self-end"><button type="submit" class="wms-button">Tải theo lịch</button></div>
    </form>
    <?php if ($message !== null): ?>
        <div class="wms-notice wms-tone-danger" role="alert"><?= $e($message) ?>
            <?php foreach ($fieldErrors as $error): ?><p><?= $e($error['message'] ?? '') ?></p><?php endforeach ?>
        </div>
    <?php endif ?>
    <?php if ($planning !== null): ?>
        <?php $order = $planning->order; ?>
        <div class="wms-plan-material-status" data-plan-material-status data-stock-balance="<?= $e($stockState) ?>">
            <strong data-plan-material-title role="status" aria-atomic="true"><?= $e(match ($stockState) {
                'enough' => 'Đủ nguyên vật liệu',
                'shortage' => 'Thiếu nguyên vật liệu',
                default => 'Chưa đủ dữ liệu để kiểm tra nguyên vật liệu',
            }) ?></strong>
            <p>Tính theo tồn khả dụng lập kế hoạch. Khi thiếu vật tư, bạn vẫn có thể lưu kế hoạch chờ duyệt để tiếp tục mua bổ sung.</p>
        </div>
        <section class="wms-web-card space-y-2">
            <h3 class="wms-section-title"><?= $e($order->code) ?> · <?= $e($order->customerName) ?></h3>
            <p>Giao ngày <?= $e(Kho\NgayGio::hienThi($order->dueDate)) ?> · <?= $e($order->recipient) ?> · <?= $e($order->recipientPhone) ?></p>
            <p><?= $e($order->deliveryAddress) ?> · <?= $e($fmt($order->totalAmount)) ?> ₫</p>
            <div class="overflow-x-auto"><table class="wms-table">
                <thead><tr><th>Thành phẩm</th><th>Lượng đặt</th><th>Quy đổi cơ sở</th><th>Đã lập</th><th>Còn cần lập</th><th>Tối đa được lập (gồm hao hụt)</th><th>Đơn giá</th><th>Thành tiền</th><th>Phân công</th></tr></thead>
                <tbody><?php foreach ($sources as $source): ?>
                    <tr>
                        <td><?= $e($source->productCode . ' · ' . $source->productName) ?></td>
                        <td><?= $e(isset($source->quantity) ? $fmt($source->quantity) . ' ' . ($source->unitName ?? '') : '—') ?></td>
                        <td><?= $e($fmt($source->quantityBase) . ' ' . $source->baseUnitName) ?></td>
                        <td><?= $e($fmt($source->plannedBase)) ?></td><td><?= $e($fmt($source->remainingBase)) ?></td>
                        <td><?= $e($fmt($source->maxRemainingBase ?? $source->remainingBase)) ?><?= bccomp((string) ($source->allowanceBase ?? '0'), '0', 6) > 0 ? $e(' (dư ' . $fmt($source->allowanceBase) . ' = ' . ($source->allowancePercent ?? '') . '%)') : '' ?></td>
                        <td><?= $e($money($source->unitPrice ?? null)) ?></td><td><?= $e($money($source->amount ?? null)) ?></td>
                        <td><button form="wms-planning-form" type="button" class="wms-button" data-plan-split="<?= $e($source->id) ?>">Thêm phân công</button></td>
                    </tr>
                <?php endforeach ?></tbody>
            </table></div>
        </section>
        <form method="post" action="<?= $workflowUrl(['op' => $selection] + $listQuery) ?>" class="space-y-4"
            id="wms-planning-form" data-next-line="<?= count($lines) ?>"
            data-plan-context="<?= $e(json_encode(['sources' => $sources, 'materials' => $materials], JSON_THROW_ON_ERROR)) ?>">
            <input type="hidden" name="_csrf" value="<?= $e($principal->csrfToken) ?>">
            <input type="hidden" name="_key" value="<?= $e($keyToken) ?>">
            <?php foreach (['orderId', 'startDate', 'endDate'] as $field): ?>
                <input type="hidden" name="body[<?= $e($field) ?>]" value="<?= $e($values[$field]) ?>">
            <?php endforeach ?>
            <?php if ($editing): ?>
                <input type="hidden" name="params[id]" value="<?= $e($params['id'] ?? '') ?>">
                <input type="hidden" name="body[expectedVersion]" value="<?= $e($values['expectedVersion'] ?? '') ?>">
            <?php endif ?>
            <div class="space-y-3" data-plan-lines>
                <?php foreach ($lines as $i => $line) {
                    $line = (array) $line;
                    if (isset($sources[$line['orderLineId'] ?? ''])) {
                        $assignment((string) $i, $sources[$line['orderLineId']], $line);
                    }
                } ?>
            </div>
            <?php foreach ($sources as $source): ?>
                <template data-plan-line-template="<?= $e($source->id) ?>"><?php $assignment('__line__', $source, []); ?></template>
            <?php endforeach ?>
            <section class="space-y-2" aria-labelledby="wms-plan-stock-title">
                <h3 class="wms-section-title" id="wms-plan-stock-title">Nguyên vật liệu và tồn kho phục vụ kế hoạch</h3>
                <p class="text-sm text-slate-600">Nhu cầu cộng theo tất cả phân công. Tồn khả dụng đã loại hàng không đạt QC, hết hạn, đang giữ, vị trí khóa kiểm kê và lượng dự kiến dùng cho kế hoạch khác.</p>
                <div class="overflow-x-auto">
                    <table class="wms-table wms-plan-stock-table" aria-labelledby="wms-plan-stock-title">
                        <thead><tr>
                            <th scope="col">Nguyên vật liệu</th><th scope="col">Đơn vị</th>
                            <th scope="col">Cần sản xuất</th><th scope="col">Tồn vật lý</th>
                            <th scope="col">Đang giữ</th><th scope="col">Khả dụng lập kế hoạch</th>
                            <th scope="col">Còn thiếu</th>
                        </tr></thead>
                        <tbody data-plan-stock-summary>
                            <?php foreach ($stockRows as $row): ?>
                                <?php $item = $row['item']; ?>
                                <tr>
                                    <th scope="row"><?= $e($item->name) ?></th>
                                    <td><?= $e($item->unitName) ?></td>
                                    <td><?= $e($fmt($row['quantity'])) ?></td>
                                    <td><?= $e($fmt($item->onHandBase)) ?></td>
                                    <td><?= $e($fmt($item->reservedBase)) ?></td>
                                    <td><?= $e($fmt($item->availableBase)) ?></td>
                                    <td data-stock-balance="<?= $row['shortage'] ? 'shortage' : 'enough' ?>"><?= $e($fmt($row['missing'])) ?></td>
                                </tr>
                            <?php endforeach ?>
                            <?php if ($stockRows === []): ?>
                                <tr><td colspan="7" class="wms-table-message">Chưa có nhu cầu nguyên vật liệu để tổng hợp.</td></tr>
                            <?php endif ?>
                        </tbody>
                    </table>
                </div>
            </section>
            <div class="wms-dialog-footer">
                <a class="wms-button" href="<?= $workflowUrl($listQuery) ?>" data-workflow-close>Hủy</a>
                <?php if ($stale): ?>
                    <a class="wms-button" href="<?= $workflowUrl(['op' => $selection, 'id' => $params['id'] ?? '']) ?>">Mở biểu mẫu với bản ghi hiện hành</a>
                <?php else: ?>
                    <button class="wms-button wms-button--primary" type="submit" data-plan-save><?= $editing ? 'Lưu thay đổi' : 'Lưu kế hoạch' ?></button>
                <?php endif ?>
            </div>
        </form>
    <?php elseif ($pendingOrders === []): ?>
        <p class="wms-notice">Không có đơn hàng chờ lập kế hoạch.</p>
    <?php endif ?>
</div>
</dialog>
<?php
$noiDung = (string) ob_get_clean();
require __DIR__ . '/../layouts/trang_web.php';
