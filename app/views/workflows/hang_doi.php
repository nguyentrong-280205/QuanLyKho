<section class="wms-panel space-y-3 p-4">
    <div class="flex flex-wrap items-center justify-between gap-2">
        <h2 class="wms-section-title">Kế hoạch chờ tiếp nhận</h2>
        <a class="wms-button" href="<?= $workflowUrl(['op' => 'plans.queue']) ?>">Xem danh sách</a>
    </div>
    <div class="overflow-x-auto">
        <table class="wms-table responsive-records">
            <thead><tr><th scope="col">Mã hồ sơ</th><th scope="col">Trạng thái</th><th scope="col">Thao tác</th></tr></thead>
            <tbody><?php foreach ($inbox as $entry): ?>
                <?php $id = $entry->requestId ?? $entry->id ?? null; ?>
                <tr class="responsive-record">
                    <td data-label="Mã hồ sơ" class="responsive-key"><?= $e($entry->code ?? $entry->planCode ?? $id ?? '—') ?></td>
                    <td data-label="Trạng thái"><?= $e($presentation->value($entry->status ?? null)) ?></td>
                    <td class="responsive-actions">
                    <?php if ($id !== null && $pagePath === 'purchases' && isset($allowed['purchases.create'])): ?>
                        <a class="wms-button wms-button--primary orders-action" data-workflow-open href="<?= $workflowUrl(['op' => 'purchases.create', 'planId' => $id]) ?>">Lập đơn mua</a>
                    <?php elseif ($id !== null && isset($allowed['plans.read'])): ?>
                        <a class="wms-button orders-action orders-secondary" data-workflow-open href="<?= $workflowUrl(['op' => 'plans.read', 'id' => $id]) ?>">Chi tiết</a>
                    <?php endif ?>
                    </td>
                </tr>
            <?php endforeach ?></tbody>
        </table>
    </div>
</section>
