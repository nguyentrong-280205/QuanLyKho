<?php
$status = $detail->status ?? '';
$statusLabel = $presentation->value($status);
$statusTone = match ($status) {
    'CHO_DUYET' => 'workflow-warning',
    'DANG_THUC_HIEN' => 'orders-info',
    'DA_DUYET', 'HOAN_THANH' => 'orders-success',
    'TU_CHOI', 'HUY' => 'orders-danger',
    default => 'orders-neutral',
};
$stockState = match ($detail->materialStatus ?? '') {
    'DU_NGUYEN_VAT_LIEU' => 'enough',
    'THIEU_NGUYEN_VAT_LIEU' => 'shortage',
    default => 'incomplete',
};
$date = static function (?string $value): string {
    return preg_match('/\A(\d{4})-(\d{2})-(\d{2})/', $value ?? '', $parts)
        ? "$parts[3]/$parts[2]/$parts[1]" : '—';
};
$quantity = static fn (mixed $value): string => $value === null
    ? '—' : Kho\SoLuongHienThi::dinhDang((string) $value);
$materialTable = static function (array $rows, array $columns, string $caption) use ($e, $quantity): void {
    ?>
    <div class="overflow-x-auto">
        <table class="wms-table wms-plan-detail-table">
            <caption><?= $e($caption) ?></caption>
            <thead><tr><?php foreach ($columns as $key => $label): ?>
                <th scope="col" class="<?= str_ends_with($key, 'Base') ? 'wms-plan-detail-number' : '' ?>"><?= $e($label) ?></th>
            <?php endforeach ?></tr></thead>
            <tbody>
                <?php foreach ($rows as $material): ?>
                    <tr><?php foreach ($columns as $key => $label): ?>
                        <?php if (str_ends_with($key, 'Base')): ?>
                            <td class="wms-plan-detail-number"><?= $e($quantity($material->{$key} ?? null)) ?></td>
                        <?php else: ?>
                            <td><?= $e($material->{$key} ?? '—') ?></td>
                        <?php endif ?>
                    <?php endforeach ?></tr>
                <?php endforeach ?>
                <?php if ($rows === []): ?>
                    <tr><td class="wms-table-message" colspan="<?= count($columns) ?>">Chưa có dữ liệu nguyên vật liệu.</td></tr>
                <?php endif ?>
            </tbody>
        </table>
    </div>
<?php };
?>
<dialog open class="wms-dialog workflow-dialog wms-planning-dialog" aria-labelledby="workflow-title" data-workflow-return="<?= $workflowUrl($listQuery) ?>">
    <section class="wms-dialog-panel wms-planning-panel wms-plan-detail space-y-4">
        <header class="wms-dialog-header wms-dialog-header--detail">
            <div class="space-y-2">
                <h2 class="wms-section-title" id="workflow-title">Chi tiết kế hoạch sản xuất</h2>
                <div class="flex flex-wrap items-center gap-2">
                    <strong class="break-all"><?= $e($detail->code ?? '') ?></strong>
                    <span class="orders-badge <?= $e($statusTone) ?>"><?= $e($statusLabel) ?></span>
                </div>
            </div>
            <a class="wms-button wms-button--ghost wms-button--icon" href="<?= $workflowUrl($listQuery) ?>" data-workflow-close aria-label="Đóng chi tiết">×</a>
        </header>
        <?php $showSuccess(); ?>

        <?php if (isset($detail->materialStatus)): ?>
            <section class="wms-plan-material-status space-y-2" data-stock-balance="<?= $e($stockState) ?>">
                <h3 class="font-semibold"><?= $e($presentation->value($detail->materialStatus)) ?></h3>
                <p>Tình trạng vật tư theo tồn khả dụng trong phạm vi kho được cấp tại thời điểm tải phiếu. Trạng thái duyệt <?= $e($statusLabel) ?>. Chỉ kế hoạch chờ duyệt mới có thể sửa.</p>
                <?php if (!empty($detail->materialShortages)): ?>
                    <?php $materialTable($detail->materialShortages, ['materialName' => 'Nguyên vật liệu', 'unitName' => 'Đơn vị', 'shortageBase' => 'Còn thiếu'], 'Vật tư còn thiếu'); ?>
                <?php endif ?>
            </section>
        <?php endif ?>
        <?php if (!empty($detail->rejectionReason)): ?>
            <p class="wms-notice wms-tone-warning">Lý do từ chối <?= $e($detail->rejectionReason) ?></p>
        <?php endif ?>
        <?php if (!empty($detail->workshopScoped)): ?>
            <p class="wms-notice wms-tone-info">Phân công hiển thị theo phạm vi xưởng của bạn. Tình trạng vật tư được kiểm tra trên toàn bộ kế hoạch.</p>
        <?php endif ?>

        <dl class="wms-plan-detail-grid wms-plan-detail-meta">
            <div><dt>Đơn hàng</dt><dd><?= $e($detail->orderCode ?? '—') ?></dd></div>
            <div><dt>Bắt đầu</dt><dd><?= $e($date($detail->startDate ?? null)) ?></dd></div>
            <div><dt>Kết thúc</dt><dd><?= $e($date($detail->endDate ?? null)) ?></dd></div>
        </dl>

        <section class="space-y-3" aria-labelledby="wms-plan-assignments">
            <h3 class="wms-plan-detail-label font-semibold" id="wms-plan-assignments">Phân công sản xuất</h3>
            <?php foreach (($detail->lines ?? []) as $index => $line): ?>
                <article class="wms-web-card space-y-4">
                    <h4 class="font-semibold">Phân công <?= $index + 1 ?> — <?= $e($line->productName ?? '—') ?></h4>
                    <dl class="wms-plan-detail-grid">
                        <div><dt>Dòng đơn hàng</dt><dd>Dòng <?= $e($line->orderLineNumber ?? '—') ?> — <?= $e($line->productName ?? '—') ?></dd></div>
                        <div><dt>Xưởng sản xuất</dt><dd><?= $e($line->workshopName ?? '—') ?></dd></div>
                        <div><dt>Phiên bản định mức</dt><dd>
                            Định mức <?= $e($line->productName ?? '') ?> — phiên bản <?= $e($line->bomRevision ?? '—') ?>
                            <?php if (!empty($line->bomIsPlanOverride)): ?>(riêng kế hoạch, từ định mức gợi ý phiên bản <?= $e($line->sourceBomRevision ?? '—') ?>)<?php endif ?>
                        </dd></div>
                        <div><dt>Sản lượng cơ sở</dt><dd><?= $e($quantity($line->quantityBase ?? null)) ?> <?= $e($line->baseUnitName ?? '') ?></dd></div>
                        <div><dt>Bắt đầu phân công</dt><dd><?= $e($date($line->startDate ?? null)) ?></dd></div>
                        <div><dt>Kết thúc phân công</dt><dd><?= $e($date($line->endDate ?? null)) ?></dd></div>
                    </dl>
                    <?php
                    $approvedDemand = !empty($line->materialDemands);
                    $columns = ['materialName' => 'Nguyên vật liệu', 'unitName' => 'Đơn vị'];
                    if ($approvedDemand) {
                        $columns += [
                            'requiredBase' => 'Số lượng cần', 'issuedBase' => 'Đã cấp', 'heldForDemandBase' => 'Đang giữ',
                            'assignedFreeBase' => 'Khả dụng dự kiến', 'shortageBase' => 'Còn thiếu hiện tại',
                            'assignedFreeSnapshotBase' => 'Tồn dự kiến lúc duyệt', 'shortageSnapshotBase' => 'Thiếu lúc duyệt',
                        ];
                    } else {
                        $columns['quantityBase'] = 'Số lượng cần';
                    }
                    $materialTable($approvedDemand ? $line->materialDemands : ($line->materials ?? []), $columns, 'Nguyên vật liệu');
                    ?>
                </article>
            <?php endforeach ?>
            <?php if (empty($detail->lines)): ?><p class="wms-table-message">Chưa có phân công sản xuất.</p><?php endif ?>
        </section>

        <footer class="wms-dialog-footer">
            <?php $row = $detail; $showDetail = true; require __DIR__ . '/nut_ban_ghi.php'; ?>
        </footer>
    </section>
</dialog>
