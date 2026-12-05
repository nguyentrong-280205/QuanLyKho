<?php
$unitName = (string) $record->baseUnitId;
foreach ($units as $unit) {
    if ((string) $unit->id === (string) $record->baseUnitId) {
        $unitName = $unit->name;
        break;
    }
}
$itemPath = $pagePath . '/' . $record->id;
ob_start();
?>
<dialog open class="wms-dialog workflow-dialog" aria-labelledby="workflow-title" data-workflow-return="<?= $url($pagePath) ?>">
<section class="wms-dialog-panel space-y-5">
    <div class="wms-dialog-header wms-dialog-header--detail"><div><h2 class="wms-section-title" id="workflow-title">Chi tiết danh mục nguyên liệu</h2><p><?= $e($record->name) ?></p></div><a class="wms-button wms-button--icon" href="<?= $url($pagePath) ?>" data-workflow-close aria-label="Đóng chi tiết">×</a></div>
    <dl class="grid gap-4 sm:grid-cols-2">
        <div><dt>Mã nguyên liệu</dt><dd><?= $e($record->code) ?></dd></div>
        <div><dt>Đơn vị cơ sở</dt><dd><?= $e($unitName) ?></dd></div>
        <div><dt>Quản lý hạn sử dụng</dt><dd><?= $record->requiresExpiry ? 'Có' : 'Không' ?></dd></div>
        <div><dt>Điều kiện bảo quản</dt><dd><?= $e($record->storageCondition ?? '—') ?></dd></div>
        <div><dt>Trạng thái</dt><dd><?= $record->status === 'ACTIVE' ? 'Hoạt động' : 'Đã khóa' ?></dd></div>
    </dl>
    <div class="flex flex-wrap gap-2">
        <a class="wms-button" href="<?= $url($pagePath) ?>" data-workflow-close>Đóng</a>
        <?php if ($canWrite): ?>
            <a class="wms-button" href="<?= $url($itemPath . '/sua') ?>">Chỉnh sửa</a>
            <?php if ($record->status === 'ACTIVE'): ?>
                <a class="wms-button" href="<?= $url($itemPath . '/khoa') ?>">Khóa bản ghi</a>
            <?php elseif ($record->status === 'LOCKED'): ?>
                <a class="wms-button" href="<?= $url($itemPath . '/mo_khoa') ?>">Mở khóa</a>
            <?php endif ?>
        <?php endif ?>
    </div>
</section>
</dialog>
<?php
$noiDung = (string) ob_get_clean();
require __DIR__ . '/../layouts/trang_web.php';
