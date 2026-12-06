<?php
$manager = isset($allowed['issues.allocate']);
$queueNumber = (int) $issueQueue->meta->page;
$queueTotal = (int) $issueQueue->meta->total;
$queueParams = $assignmentList ? ['op' => 'materialAssignments.list'] + array_intersect_key($query, ['pending' => true]) : [];
$pagingKey = $assignmentList ? 'page' : 'queuePage';
?>
<section class="wms-panel space-y-4 p-4">
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <h2 class="font-semibold"><?= $manager ? 'Phiếu xưởng gửi — phân công cấp nguyên liệu' : 'Nhiệm vụ cấp nguyên liệu của tôi' ?></h2>
            <p class="mt-1 text-sm text-slate-600"><?= $manager ? 'Nhận phiếu sau khi xưởng bấm Gửi yêu cầu. Phân công nhân viên không trừ tồn kho.' : 'Các phiếu bạn được giao tại kho được cấp quyền.' ?></p>
        </div>
        <a class="wms-button" href="<?= $workflowUrl($queueParams + $listQuery) ?>">Tải lại</a>
    </div>
    <div class="overflow-x-auto">
        <table class="wms-table responsive-records">
            <thead><tr>
                <th scope="col">Phiếu / Thành phẩm</th><th scope="col">Xưởng</th><th scope="col">Trạng thái</th>
                <th scope="col">Nhân viên được giao</th><th scope="col">Thao tác</th>
            </tr></thead>
            <tbody>
            <?php foreach ($issueQueue->data as $entry): ?>
                <tr class="responsive-record">
                    <td data-label="Phiếu / Thành phẩm" class="responsive-key"><span class="break-all"><?= $e($entry->code) ?></span><strong class="block"><?= $e($entry->productName) ?></strong></td>
                    <td data-label="Xưởng"><?= $e($entry->workshopName) ?></td>
                    <td data-label="Trạng thái"><?= $e($presentation->value($entry->receiptStatus ?? $entry->status)) ?></td>
                    <td data-label="Nhân viên được giao"><?php
                        $staffLabel = $entry->staff === [] ? 'Chưa phân công' : implode(', ', array_column($entry->staff, 'name'));
                        $staffTone = $entry->staff === [] ? 'workflow-warning' : 'orders-success';
                        $pickWarehouse = $entry->warehouseId ?: (string) ($assignOptions->warehouses[0]->id ?? '');
                        $pickStaff = array_values(array_filter($assignOptions->staff ?? [], static fn ($p): bool => (string) $p->warehouseId === $pickWarehouse));
                        if ($manager && !empty($entry->canAssign) && isset($allowed['materialAssignments.assign']) && $pickStaff !== []): ?>
                        <details class="wms-staff-picker">
                            <summary class="orders-badge <?= $staffTone ?>" title="Bấm để đổi nhân viên"><?= $e($staffLabel) ?></summary>
                            <form method="post" action="<?= $workflowUrl(['op' => 'materialAssignments.assign', 'id' => $entry->id, 'version' => $entry->version] + $listQuery) ?>">
                                <input type="hidden" name="_csrf" value="<?= $e($principal->csrfToken) ?>">
                                <input type="hidden" name="_key" value="<?= $e(Kho\YeuCau::maNgauNhien()) ?>">
                                <input type="hidden" name="params[id]" value="<?= $e($entry->id) ?>">
                                <input type="hidden" name="body[expectedVersion]" value="<?= $e($entry->version) ?>">
                                <input type="hidden" name="body[warehouseId]" value="<?= $e($pickWarehouse) ?>">
                                <label class="sr-only" for="staff-<?= $e($entry->id) ?>">Nhân viên được giao</label>
                                <select class="wms-input" id="staff-<?= $e($entry->id) ?>" name="body[staffIds][]">
                                    <?php foreach ($pickStaff as $person): ?>
                                        <option value="<?= $e($person->id) ?>" <?= in_array($person->id, array_column($entry->staff, 'id'), true) ? 'selected' : '' ?>><?= $e($person->name) ?></option>
                                    <?php endforeach ?>
                                </select>
                                <button type="submit" class="wms-button wms-button--primary">Lưu</button>
                                <button type="button" class="wms-button" data-picker-cancel>Hủy</button>
                            </form>
                        </details>
                        <?php else: ?><span class="orders-badge <?= $staffTone ?>"><?= $e($staffLabel) ?></span><?php endif ?></td>
                    <td class="responsive-actions">
                        <div class="flex flex-wrap gap-2">
                            <a class="wms-button" data-workflow-open href="<?= $workflowUrl(['op' => 'materialAssignments.list', 'requestId' => $entry->id] + $listQuery) ?>">Chi tiết</a>
                            <?php if ($manager && $entry->staff !== [] && in_array($entry->status, ['DA_GUI', 'DANG_CAP'], true)): ?>
                                <a class="wms-button" data-workflow-open href="<?= $workflowUrl(['op' => 'issues.allocate', 'sourceId' => $entry->id] + $listQuery) ?>">Điều phối xuất</a>
                            <?php endif ?>
                        </div>
                    </td>
                </tr>
            <?php endforeach ?>
            <?php if ($issueQueue->data === []): ?><tr><td colspan="5" class="wms-table-message"><?= $manager ? 'Chưa có phiếu xưởng đã gửi trong phạm vi quản lý.' : 'Bạn chưa được giao phiếu cấp nguyên liệu.' ?></td></tr><?php endif ?>
            </tbody>
        </table>
    </div>
    <div class="flex flex-wrap items-center justify-between gap-2 text-sm">
        <span>Tổng <?= $e($queueTotal) ?> phiếu</span>
        <div class="flex items-center gap-3">
            <?php if ($queueNumber > 1): ?>
                <a class="wms-button" href="<?= $workflowUrl($queueParams + [$pagingKey => $queueNumber - 1] + $listQuery) ?>">Trước</a>
            <?php else: ?><button class="wms-button" type="button" disabled>Trước</button><?php endif ?>
            <span>Trang <?= $e($queueNumber) ?></span>
            <?php if ($queueNumber * (int) $issueQueue->meta->pageSize < $queueTotal): ?>
                <a class="wms-button" href="<?= $workflowUrl($queueParams + [$pagingKey => $queueNumber + 1] + $listQuery) ?>">Sau</a>
            <?php else: ?><button class="wms-button" type="button" disabled>Sau</button><?php endif ?>
        </div>
    </div>
    <?php if ($manager): ?>
        <p class="text-sm text-slate-600">Dùng <strong>Thêm mới</strong> để chọn phiếu, giao nhân viên và phân bổ lô theo vị trí. Nhân viên được giao tiếp nhận phiếu để ghi sổ xuất.</p>
    <?php endif ?>
    <?php if ($assignmentList): ?><a class="wms-button" href="<?= $workflowUrl(array_diff_key($listQuery, ['page' => true])) ?>">Về danh sách phiếu xuất</a><?php endif ?>
</section>
