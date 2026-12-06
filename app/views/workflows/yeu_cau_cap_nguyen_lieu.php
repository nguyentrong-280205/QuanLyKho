<?php
require __DIR__ . '/duong_dan.php';
$return = $workflowUrl($listQuery);
$sourceId = $values['planLineId'] ?? '';
$sourcesById = array_column($sources, null, 'id');
$selected = is_string($sourceId) ? ($sourcesById[$sourceId] ?? null) : null;
$quantity = static fn (string $value): string => Kho\SoLuongHienThi::dinhDang($value);
$preview = static function (object $source) use ($e, $quantity): void {
    $available = $source->canCreateRequest;
    ?>
    <div class="space-y-4" data-material-request-preview="<?= $available ? 'ready' : 'unavailable' ?>">
        <section class="wms-material-request-source space-y-1" aria-label="Thông tin phân công">
            <h3 class="font-semibold"><?= $e($source->productName) ?></h3>
            <p>Kế hoạch <?= $e($source->planCode) ?></p>
            <p>Xưởng <?= $e($source->workshopName) ?></p>
            <p>Sản lượng <?= $e($quantity($source->qtyBase)) ?> <?= $e($source->unitName) ?></p>
            <p>Lịch sản xuất <?= $e($source->startDate) ?> → <?= $e($source->endDate) ?></p>
        </section>
        <section class="wms-web-card space-y-3" aria-label="Nguyên vật liệu theo kế hoạch">
            <h3 class="font-semibold">Nguyên vật liệu theo kế hoạch</h3>
            <p class="text-sm text-slate-600">Số lượng cố định theo kế hoạch đã duyệt. Tồn kho được cập nhật ở bước xuất kho.</p>
            <?php if (!$available): ?>
                <p class="wms-notice wms-tone-warning">Phân công này không còn đủ nhu cầu để lập một phiếu mới. Hãy kiểm tra các phiếu đã lập hoặc chọn phân công khác.</p>
            <?php endif ?>
            <?php if ($source->demands !== []): ?>
                <div class="overflow-x-auto">
                    <table class="wms-table wms-material-request-table" aria-label="Số lượng nguyên vật liệu">
                        <thead><tr>
                            <th scope="col">Nguyên liệu</th><th scope="col">Đơn vị</th><th scope="col">Nhu cầu</th>
                            <th scope="col">Đã yêu cầu</th><th scope="col">Còn chưa yêu cầu</th><th scope="col">Lượng theo kế hoạch</th>
                        </tr></thead>
                        <tbody>
                            <?php foreach ($source->demands as $index => $demand): ?>
                                <tr>
                                    <td><?= $e($demand->materialName) ?></td>
                                    <td><?= $e($demand->unitName) ?></td>
                                    <td><?= $e($quantity($demand->qtyRequired)) ?></td>
                                    <td><?= $e($quantity($demand->requestedBase)) ?></td>
                                    <td><?= $e($quantity($demand->remainingBase)) ?></td>
                                    <td>
                                        <input class="wms-input" value="<?= $e($quantity($demand->qtyRequired)) ?>"
                                            aria-label="<?= $e('Lượng theo kế hoạch của ' . $demand->materialName) ?>" readonly>
                                        <?php if ($available): ?>
                                            <input type="hidden" name="body[lines][<?= $index ?>][demandId]" value="<?= $e($demand->id) ?>">
                                            <input type="hidden" name="body[lines][<?= $index ?>][materialId]" value="<?= $e($demand->materialId) ?>">
                                            <input type="hidden" name="body[lines][<?= $index ?>][quantityBase]" value="<?= $e($demand->qtyRequired) ?>">
                                        <?php endif ?>
                                    </td>
                                </tr>
                            <?php endforeach ?>
                        </tbody>
                    </table>
                </div>
            <?php endif ?>
        </section>
    </div>
    <?php
};
ob_start();
?>
<dialog open class="wms-dialog workflow-dialog wms-planning-dialog wms-material-request-dialog"
    aria-labelledby="material-request-title" data-workflow-return="<?= $return ?>">
    <section class="wms-dialog-panel wms-planning-panel space-y-5">
        <header class="wms-dialog-header">
            <h2 class="wms-section-title" id="material-request-title">Thêm mới — Yêu cầu cấp nguyên liệu</h2>
            <a class="wms-button wms-button--ghost wms-button--icon" href="<?= $return ?>" data-workflow-close aria-label="Đóng biểu mẫu">×</a>
        </header>
        <?php if ($message !== null): ?>
            <div class="wms-notice wms-tone-danger" role="alert">
                <p><?= $e($message) ?></p>
                <?php foreach ($fieldErrors as $error): ?><p><?= $e($error['message'] ?? '') ?></p><?php endforeach ?>
            </div>
        <?php endif ?>
        <form method="get" action="<?= $url($pagePath) ?>" class="space-y-2" data-material-request-load>
            <input type="hidden" name="op" value="<?= $e($selection) ?>">
            <?php foreach ($listQuery as $filter => $filterValue): ?><input type="hidden" name="<?= $e($filter) ?>" value="<?= $e($filterValue) ?>"><?php endforeach ?>
            <label class="block font-semibold" for="material-request-assignment">Phân công đủ điều kiện cấp nguyên liệu *</label>
            <div class="wms-search-fields">
                <select class="wms-input" id="material-request-assignment" name="planLineId" data-material-request-picker
                    required <?= $sources === [] ? 'disabled' : 'autofocus' ?>>
                    <option value=""><?= $sources === [] ? 'Không có lựa chọn phù hợp' : 'Chọn kế hoạch — thành phẩm — xưởng' ?></option>
                    <?php foreach ($sources as $source): ?>
                        <option value="<?= $e($source->id) ?>" <?= $selected === $source ? 'selected' : '' ?>><?= $e($source->name) ?></option>
                    <?php endforeach ?>
                </select>
                <button type="submit" class="wms-button" data-material-request-load-button>Tải nhu cầu</button>
            </div>
        </form>
        <form method="post" action="<?= $workflowUrl(['op' => $selection] + $listQuery) ?>" class="space-y-4" data-material-request-form>
            <input type="hidden" name="_csrf" value="<?= $e($principal->csrfToken) ?>">
            <input type="hidden" name="_key" value="<?= $e($keyToken) ?>">
            <input type="hidden" name="body[planLineId]" value="<?= $e($selected->id ?? '') ?>" data-material-request-value>
            <?php if ($sources === []): ?>
                <p class="wms-notice wms-tone-warning">Chưa có phân công đủ điều kiện. Với kế hoạch thiếu vật tư, hãy chờ nhân viên kho xác nhận nhập nguyên liệu mua bổ sung và cập nhật tồn kho.</p>
            <?php endif ?>
            <div data-material-request-details <?= $selected === null ? 'hidden' : '' ?>>
                <?php if ($selected !== null) { $preview($selected); } ?>
            </div>
            <?php foreach ($sources as $source): ?>
                <template data-material-request-source="<?= $e($source->id) ?>"><?php $preview($source); ?></template>
            <?php endforeach ?>
            <div class="space-y-1">
                <label class="block font-semibold" for="material-request-notes">Ghi chú</label>
                <textarea class="wms-input" id="material-request-notes" name="body[notes]" rows="3" maxlength="2000"
                    placeholder="Xưởng ghi thêm thông tin cần lưu ý…" aria-describedby="material-request-notes-limit"><?= $e($values['notes'] ?? '') ?></textarea>
                <p class="text-sm text-slate-600" id="material-request-notes-limit">Tối đa 2000 ký tự.</p>
            </div>
            <div class="wms-dialog-footer">
                <a class="wms-button" href="<?= $return ?>" data-workflow-close>Hủy</a>
                <button type="submit" class="wms-button wms-button--primary" data-material-request-save
                    <?= !empty($selected->canCreateRequest) ? '' : 'disabled' ?>>Lưu</button>
            </div>
        </form>
    </section>
</dialog>
<?php
$noiDung = (string) ob_get_clean();
require __DIR__ . '/../layouts/trang_web.php';
