<?php
$names = [];
foreach ($units as $unit) {
    $names[(string) $unit->id] = $unit->name;
}
ob_start();
?>
<div class="wms-toolbar wms-search-toolbar">
    <form action="<?= $url($pagePath) ?>" method="get" class="wms-search-fields">
        <input type="search" class="wms-input" name="q" aria-label="Tìm kiếm" placeholder="Tìm theo mã hoặc tên" maxlength="100" value="<?= $e($filters['q'] ?? '') ?>">
        <select class="wms-input w-auto" name="status" aria-label="Lọc trạng thái"><option value="">Tất cả trạng thái</option>
          <?php foreach (['ACTIVE' => 'Hoạt động', 'LOCKED' => 'Đã khóa'] as $value => $name): ?><option value="<?= $e($value) ?>" <?= ($filters['status'] ?? '') === $value ? 'selected' : '' ?>><?= $e($name) ?></option><?php endforeach ?>
        </select>
        <button type="submit" class="wms-button">Tìm</button>
    </form>
    <?php if ($canWrite): ?><a class="wms-button wms-button--primary" data-workflow-open href="<?= $url($pagePath . '/them') ?>"><span aria-hidden="true">+</span>Thêm mới</a><?php endif ?>
</div>
<div class="wms-panel"><div class="overflow-x-auto">
<table class="wms-table responsive-records">
    <thead><tr><th scope="col">Mã</th><th scope="col">Tên</th><th scope="col">Đơn vị cơ sở</th><th scope="col">Trạng thái</th><th scope="col">Thao tác</th></tr></thead>
    <tbody>
        <?php foreach ($rows as $item): ?>
            <?php $itemPath = $pagePath . '/' . $item->id; ?>
            <tr class="responsive-record hover:bg-slate-50/60">
                <td data-label="Mã" class="responsive-key font-semibold"><?= $e($item->code) ?></td>
                <td data-label="Tên"><?= $e($item->name) ?></td>
                <td data-label="Đơn vị cơ sở"><?= $e($names[(string) $item->baseUnitId] ?? $item->baseUnitId) ?></td>
                <td data-label="Trạng thái"><span class="orders-badge <?= $item->status === 'ACTIVE' ? 'orders-success' : 'orders-neutral' ?>"><?= $item->status === 'ACTIVE' ? 'Hoạt động' : 'Đã khóa' ?></span></td>
                <td class="responsive-actions"><div class="flex flex-wrap items-center gap-2">
                    <a class="wms-button orders-action orders-secondary" data-workflow-open href="<?= $url($itemPath) ?>">Chi tiết</a>
                    <?php if ($canWrite && $item->status === 'ACTIVE'): ?>
                        <a class="wms-button orders-action orders-secondary" data-workflow-open href="<?= $url($itemPath . '/sua') ?>">Sửa</a>
                        <a class="wms-button orders-action orders-danger" data-workflow-open href="<?= $url($itemPath . '/khoa') ?>">Khóa</a>
                    <?php elseif ($canWrite && $item->status === 'LOCKED'): ?>
                        <a class="wms-button orders-action orders-secondary" data-workflow-open href="<?= $url($itemPath . '/mo_khoa') ?>">Mở khóa</a>
                    <?php endif ?>
                </div></td>
            </tr>
        <?php endforeach ?>
        <?php if ($rows === []): ?><tr><td colspan="5" class="wms-table-message">Không có dữ liệu.</td></tr><?php endif ?>
    </tbody>
</table>
</div>
<?php $meta = (object) ['total' => $total, 'page' => $page, 'pageSize' => 20];
$query = $filters;
$selection = null;
$workflowUrl = static fn (array $params) => $url($pagePath . '?' . http_build_query($params));
require __DIR__ . '/../workflows/phan_trang.php'; ?>
</div>
<?php
$noiDung = (string) ob_get_clean();
require __DIR__ . '/../layouts/trang_web.php';
