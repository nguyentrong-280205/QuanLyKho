<?php
require __DIR__ . '/duong_dan.php';
$return = $workflowUrl($listQuery);
ob_start();
?>
<dialog open class="wms-dialog workflow-dialog wms-planning-dialog" aria-labelledby="issue-source-detail-title" data-workflow-return="<?= $return ?>">
    <section class="wms-dialog-panel wms-planning-panel space-y-4">
        <header class="wms-dialog-header wms-dialog-header--detail">
            <div class="space-y-2">
                <h2 class="wms-section-title" id="issue-source-detail-title">Chi tiết phiếu xưởng gửi</h2>
                <p class="break-all"><strong><?= $e($entry->code) ?></strong> · <?= $e($presentation->value($entry->receiptStatus ?? $entry->status)) ?></p>
            </div>
            <a class="wms-button wms-button--ghost wms-button--icon" href="<?= $return ?>" data-workflow-close aria-label="Đóng chi tiết">×</a>
        </header>
        <dl class="wms-plan-detail-grid">
            <div><dt>Kế hoạch</dt><dd><?= $e($entry->planCode) ?></dd></div>
            <div><dt>Thành phẩm</dt><dd><?= $e($entry->productName) ?></dd></div>
            <div><dt>Xưởng</dt><dd><?= $e($entry->workshopName) ?></dd></div>
            <div><dt>Nhân viên được giao</dt><dd><?= $e($entry->staff === [] ? 'Chưa phân công' : implode(', ', array_column($entry->staff, 'name'))) ?></dd></div>
        </dl>
        <?php if (!empty($entry->notes)): ?><p class="whitespace-pre-wrap"><?= $e($entry->notes) ?></p><?php endif ?>
        <?php require __DIR__ . '/vat_tu_phieu_xuong.php'; ?>
        <footer class="wms-dialog-footer">
            <a class="wms-button" href="<?= $return ?>" data-workflow-close>Đóng</a>
            <?php if (!empty($entry->canAssign) && isset($allowed['materialAssignments.assign'])): ?>
                <a class="wms-button" data-workflow-open href="<?= $workflowUrl(['op' => 'materialAssignments.assign', 'id' => $entry->id, 'version' => $entry->version] + $listQuery) ?>">
                    <?= $entry->staff === [] ? 'Phân công' : 'Đổi phân công' ?>
                </a>
            <?php endif ?>
            <?php if (isset($allowed['issues.allocate']) && in_array($entry->status, ['DA_GUI', 'DANG_CAP'], true)): ?>
                <a class="wms-button wms-button--primary" data-workflow-open href="<?= $workflowUrl(['op' => 'issues.allocate', 'sourceId' => $entry->id] + $listQuery) ?>">Điều phối xuất</a>
            <?php endif ?>
        </footer>
    </section>
</dialog>
<?php
$noiDung = (string) ob_get_clean();
require __DIR__ . '/../layouts/trang_web.php';
