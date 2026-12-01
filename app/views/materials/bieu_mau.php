<?php
$heading = ['them' => 'Thêm nguyên liệu', 'sua' => 'Cập nhật nguyên liệu', 'khoa' => 'Khóa bản ghi', 'mo_khoa' => 'Mở khóa bản ghi'][$mode];
$itemPath = $record === null ? $pagePath : $pagePath . '/' . $record->id;
ob_start();
?>
<dialog open class="wms-dialog workflow-dialog" aria-labelledby="workflow-title" data-workflow-return="<?= $url($pagePath) ?>">
<section class="wms-dialog-panel space-y-5">
    <div class="wms-dialog-header"><h2 class="wms-section-title" id="workflow-title"><?= $e($heading) ?></h2><a class="wms-button wms-button--icon" href="<?= $url($pagePath) ?>" data-workflow-close aria-label="Đóng biểu mẫu">×</a></div>
    <?php if ($message !== null): ?><p role="alert" class="wms-notice wms-tone-danger"><?= $e($message) ?></p><?php endif ?>
    <form class="space-y-5" method="post" action="<?= $url($itemPath . '/' . $mode) ?>">
        <input type="hidden" name="_csrf" value="<?= $e($principal->csrfToken) ?>">
        <input type="hidden" name="_key" value="<?= $e($key) ?>">
        <?php if ($record !== null): ?><input type="hidden" name="expectedVersion" value="<?= $e($form['version'] ?? $record->version) ?>"><?php endif ?>
        <?php if (in_array($mode, ['them', 'sua'], true)): ?>
            <div class="grid gap-4 sm:grid-cols-2">
                <label>Mã <input class="wms-input" name="code" required maxlength="50" value="<?= $e($form['code'] ?? '') ?>"></label>
                <label>Tên <input class="wms-input" name="name" required value="<?= $e($form['name'] ?? '') ?>"></label>
                <label>Đơn vị cơ sở
                    <select class="wms-input" name="baseUnitId" required>
                        <option value="">Chọn đơn vị</option>
                        <?php foreach ($units as $unit): ?>
                            <option value="<?= $e($unit->id) ?>" <?= (string) $unit->id === (string) ($form['baseUnitId'] ?? '') ? 'selected' : '' ?>><?= $e($unit->name) ?></option>
                        <?php endforeach ?>
                    </select>
                </label>
                <label><input type="checkbox" name="requiresExpiry" value="1" <?= !empty($form['requiresExpiry']) ? 'checked' : '' ?>> Quản lý hạn sử dụng</label>
            </div>
            <label>Điều kiện bảo quản <textarea class="wms-input" name="storageCondition" maxlength="1000"><?= $e($form['storageCondition'] ?? '') ?></textarea></label>
        <?php else: ?>
            <p><?= $e($record->code) ?> · <?= $e($record->name) ?></p>
            <label>Lý do <textarea class="wms-input" name="reason" maxlength="1000"><?= $e($form['reason'] ?? '') ?></textarea></label>
        <?php endif ?>
        <div class="wms-dialog-footer">
            <a class="wms-button" href="<?= $url($itemPath) ?>" data-workflow-close>Hủy</a>
            <button class="wms-button wms-button--primary" type="submit"><?= $mode === 'them' || $mode === 'sua' ? 'Lưu' : 'Xác nhận' ?></button>
        </div>
    </form>
</section>
</dialog>
<?php
$noiDung = (string) ob_get_clean();
require __DIR__ . '/../layouts/trang_web.php';
