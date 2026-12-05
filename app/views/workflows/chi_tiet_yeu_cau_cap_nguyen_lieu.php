<?php
$source = $materialRequestReference ?? null;
$status = $detail->receiptStatus ?? $detail->status;
$tone = match ($status) {
    'DA_GUI', 'DANG_CAP' => 'orders-info',
    'HOAN_THANH', 'DA_NHAN_NGUYEN_LIEU' => 'orders-success',
    'CHO_XAC_NHAN_NGUYEN_LIEU' => 'workflow-warning',
    'HUY' => 'orders-danger',
    default => 'orders-neutral',
};
$date = static fn (string $value): string => implode('/', array_reverse(explode('-', $value)));
$schedule = isset($source->startDate, $source->endDate)
    ? $date($source->startDate) . ' → ' . $date($source->endDate) : '—';
$lines = $detail->lines ?? [];
$localTime = static fn (string $stamp): string => (new DateTimeImmutable($stamp))
    ->setTimezone(new DateTimeZone('Asia/Ho_Chi_Minh'))->format('d/m/Y H:i');
$canConfirm = isset($allowed['materialRequests.confirmReceipt']);
$return = $workflowUrl($listQuery);
?>
<dialog open class="wms-dialog workflow-dialog wms-planning-dialog" aria-labelledby="material-request-detail-title" data-workflow-return="<?= $return ?>">
    <section class="wms-dialog-panel wms-planning-panel wms-plan-detail space-y-4">
        <header class="wms-dialog-header wms-dialog-header--detail">
            <div class="space-y-2">
                <h2 class="wms-section-title" id="material-request-detail-title">Chi tiết yêu cầu cấp nguyên liệu</h2>
                <div class="flex flex-wrap items-center gap-2">
                    <strong class="break-all"><?= $e($detail->code) ?></strong>
                    <span class="orders-badge <?= $e($tone) ?>"><?= $e($presentation->value($status)) ?></span>
                </div>
            </div>
            <a class="wms-button wms-button--ghost wms-button--icon" href="<?= $return ?>" data-workflow-close aria-label="Đóng chi tiết">×</a>
        </header>
        <?php $showSuccess(); ?>

        <section class="wms-material-request-source space-y-3" aria-labelledby="material-request-source-title">
            <h3 class="font-semibold" id="material-request-source-title">Phân công sản xuất</h3>
            <dl class="wms-plan-detail-grid">
                <div><dt>Kế hoạch sản xuất</dt><dd><?= $e($source->planCode ?? Kho\ThamChieuYeuCauGiaoDien::nhanPhanCong(null, $detail->planLineId ?? '')) ?></dd></div>
                <div><dt>Thành phẩm</dt><dd><?= $e(($source->productName ?? null) !== null ? implode(' — ', array_filter([$source->productCode ?? null, $source->productName])) : '—') ?></dd></div>
                <div><dt>Xưởng sản xuất</dt><dd><?= $e($source->workshopName ?? '—') ?></dd></div>
                <div><dt>Lịch sản xuất</dt><dd><?= $e($schedule) ?></dd></div>
            </dl>
        </section>

        <section class="wms-web-card space-y-3" aria-labelledby="material-request-lines-title">
            <h3 class="font-semibold" id="material-request-lines-title">Chi tiết yêu cầu</h3>
            <div class="overflow-x-auto">
                <table class="wms-table wms-plan-detail-table" aria-labelledby="material-request-lines-title">
                    <thead><tr>
                        <th scope="col">STT</th>
                        <th scope="col">Nguyên vật liệu</th>
                        <th scope="col">Đơn vị</th>
                        <th scope="col" class="wms-plan-detail-number">Số lượng yêu cầu</th>
                    </tr></thead>
                    <tbody>
                        <?php foreach ($lines as $index => $line): ?>
                            <tr>
                                <td><?= $index + 1 ?></td>
                                <td><?= $e($names->resolve('materialId', $line->materialId ?? '', $line)) ?></td>
                                <td><?= $e($names->resolve('unitId', $line->unitId ?? '', $line)) ?></td>
                                <td class="wms-plan-detail-number"><?= $e(Kho\SoLuongHienThi::dinhDang($line->quantityBase)) ?></td>
                            </tr>
                        <?php endforeach ?>
                        <?php if ($lines === []): ?><tr><td colspan="4" class="wms-table-message">Phiếu chưa có dòng nguyên vật liệu.</td></tr><?php endif ?>
                    </tbody>
                </table>
            </div>
        </section>

        <?php if (!empty($detail->deliveries)): ?>
            <section class="space-y-3" aria-labelledby="material-deliveries-title">
                <h3 class="font-semibold" id="material-deliveries-title">Bàn giao nguyên liệu</h3>
                <?php foreach ($detail->deliveries as $delivery): ?>
                    <div class="wms-web-card space-y-2">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <strong class="break-all"><?= $e($delivery->code) ?></strong>
                            <?php if ($delivery->receivedAt !== null): ?>
                                <span class="orders-badge orders-success">Đã nhận nguyên liệu</span>
                            <?php elseif ($canConfirm): ?>
                                <a class="wms-button wms-button--primary" data-workflow-open href="<?= $workflowUrl([
                                    'op' => 'materialRequests.confirmReceipt', 'id' => $detail->id, 'issueId' => $delivery->id,
                                ] + $listQuery) ?>">Xác nhận đã nhận nguyên liệu</a>
                            <?php endif ?>
                        </div>
                        <p class="text-sm">Kho ghi sổ xuất lúc <?= $e($localTime($delivery->postedAt)) ?></p>
                        <?php if ($delivery->receivedAt !== null): ?>
                            <p class="text-sm">Xưởng xác nhận lúc <?= $e($localTime($delivery->receivedAt)) ?></p>
                        <?php endif ?>
                        <ul class="text-sm">
                            <?php foreach ($lines as $line): ?>
                                <?php $quantity = $delivery->quantities->{$line->id} ?? null; ?>
                                <?php if ($quantity !== null): ?>
                                    <li><?= $e($names->resolve('materialId', $line->materialId, $line)) ?> —
                                        <?= $e(Kho\SoLuongHienThi::dinhDang($quantity)) ?> <?= $e($names->resolve('unitId', $line->unitId, $line)) ?></li>
                                <?php endif ?>
                            <?php endforeach ?>
                        </ul>
                    </div>
                <?php endforeach ?>
            </section>
        <?php endif ?>

        <section class="space-y-1" aria-labelledby="material-request-detail-notes">
            <h3 class="font-semibold wms-plan-detail-label" id="material-request-detail-notes">Ghi chú</h3>
            <p class="whitespace-pre-wrap break-words"><?= $e(($detail->notes ?? '') !== '' ? $detail->notes : '—') ?></p>
        </section>

        <footer class="wms-dialog-footer">
            <a class="wms-button" href="<?= $return ?>" data-workflow-close>Đóng</a>
            <?php $row = $detail; $showDetail = true; require __DIR__ . '/nut_ban_ghi.php'; ?>
        </footer>
    </section>
</dialog>
