<?php
$groups = require __DIR__ . '/../layouts/muc_dieu_huong.php';
$permissionsByPath = array_column(array_merge(...$groups), 3, 0);
$permissionsByPath['/production-orders'] = ['plans.read', 'plans.decide'];
$canAccess = static fn (string $path): bool => (bool) array_intersect($permissionsByPath[explode('?', $path, 2)[0]] ?? [], $principal->permissions);
$quickActions = [
    ['/materials/receipts', 'Tạo phiếu nhập kho', 'Nhập kho nguyên liệu, vật tư', 'Download', 'info'],
    ['/materials/issues', 'Tạo phiếu xuất kho', 'Xuất kho cho sản xuất, xuất bán', 'Upload', 'success'],
    ['/inventory-counts', 'Kiểm kê nhanh', 'Tạo phiếu kiểm kê kho', 'ClipboardCheck', 'warning'],
    ['/reports?view=alerts', 'Xem cảnh báo', 'Tồn kho thấp, sắp hết hạn', 'Alert', 'danger'],
];
$quickAccess = [
    ['/materials/receipts', 'Kho nguyên liệu', 'Quản lý tồn kho nguyên liệu, vật tư', 'Boxes', 'info'],
    ['/finished-goods/receipts', 'Kho thành phẩm', 'Quản lý tồn kho thành phẩm', 'PackageCheck', 'success'],
    ['/production-orders', 'Kế hoạch đã duyệt', 'Theo dõi kế hoạch và phân công xưởng', 'Calendar', 'info'],
    ['/materials/qc', 'Kiểm tra chất lượng', 'Quản lý QC nguyên liệu và thành phẩm', 'ShieldCheck', 'warning'],
    ['/lots', 'Quản lý lô', 'Theo dõi lô hàng, hạn sử dụng', 'Boxes', 'danger'],
    ['/reports', 'Báo cáo tồn kho', 'Xem báo cáo chi tiết tồn kho', 'BarChart3', 'info'],
];
ob_start();
?>
<?php if ($principal->customerId !== null && in_array('orders.read', $principal->permissions, true)): ?>
<section class="wms-toolbar">
    <h2 class="wms-section-title">Đơn hàng của tôi</h2>
    <a class="wms-button" href="<?= $url('orders') ?>">Xem đơn hàng</a>
    <?php if (in_array('orders.create', $principal->permissions, true)): ?>
        <a class="wms-button wms-button--primary" href="<?= $url('orders?op=orders.create') ?>">Đặt hàng</a>
    <?php endif ?>
</section>
<?php endif ?>
<?php if (!empty($productRequestReminders)): require __DIR__ . '/nhac_han_giao.php'; endif ?>
<?php if ($plans !== [] || $assignments !== []): ?>
<div class="grid gap-4 lg:grid-cols-2">
    <?php if ($plans !== []): ?>
        <section class="wms-web-card"><h2 class="wms-section-title">Kế hoạch xưởng tiếp nhận</h2>
            <ul><?php foreach ($plans as $plan): ?><li><?= $e($plan->code ?? $plan->planCode ?? $plan->id ?? 'Kế hoạch sản xuất') ?></li><?php endforeach ?></ul>
            <a class="wms-button" href="<?= $url('workshop-assignments') ?>">Xem kế hoạch</a>
        </section>
    <?php endif ?>
    <?php if ($assignments !== []): ?>
        <section class="wms-web-card"><h2 class="wms-section-title">Phiếu cấp nguyên liệu</h2>
            <ul><?php foreach ($assignments as $item): ?><li><?= $e($item->code ?? $item->id ?? 'Phiếu cấp nguyên liệu') ?></li><?php endforeach ?></ul>
            <a class="wms-button" href="<?= $url('materials/issues?op=materialAssignments.list') ?>">Xem phân công</a>
        </section>
    <?php endif ?>
</div>
<?php endif ?>
<section class="wms-panel space-y-1 px-4 py-3">
    <h2 class="wms-section-title">WMS Nhà Máy</h2>
    <p class="text-sm text-slate-600">Theo dõi nhập kho, xuất kho, tồn kho, QC và kiểm kê.</p>
</section>
<?php foreach ([[$quickActions, 'grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4', false],
    [$quickAccess, 'grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4', true]] as [$cards, $classes, $access]): ?>
    <?php $cards = array_filter($cards, static fn (array $card) => $canAccess($card[0])); ?>
    <?php if ($cards === []) { continue; } ?>
    <?php if ($access): ?><h2 class="wms-section-title">Truy cập nhanh</h2><?php endif ?>
    <div class="<?= $e($classes) ?>">
        <?php foreach ($cards as [$path, $label, $description, $icon, $tone]): ?>
            <a class="workflow-home-card <?= $access ? 'wms-panel' : 'wms-tone-' . $e($tone) ?>" href="<?= $url($path) ?>">
                <span class="workflow-home-icon wms-tone-<?= $e($tone) ?>"><?= Kho\BieuTuong::ve($icon, 24) ?></span>
                <span><strong class="block text-sm"><?= $e($label) ?></strong><small class="text-slate-600"><?= $e($description) ?></small></span>
                <span aria-hidden="true">›</span>
            </a>
        <?php endforeach ?>
    </div>
<?php endforeach ?>
<?php if ($reports || $inventory): ?>
<div class="grid gap-4 lg:grid-cols-2">
    <section class="wms-web-card"><h2 class="wms-section-title">Hoạt động gần đây</h2>
        <ul><?php foreach ($activities as $item): ?><li><?= $e($item->warehouseName ?? 'Kho') ?> · <?= $e($item->reason ?? '') ?> · <?= $e(Kho\SoLuongHienThi::dinhDang((string) ($item->quantityDelta ?? ''))) ?></li><?php endforeach ?></ul>
        <?php if ($activities === []): ?><p>Chưa có hoạt động trong phạm vi kho.</p><?php endif ?>
        <a class="wms-button" href="<?= $url($activityPath) ?>">Xem sổ biến động</a>
    </section>
    <?php if ($reports): ?>
        <section class="wms-web-card"><h2 class="wms-section-title">Cảnh báo</h2>
            <ul><?php foreach ($notices as $item): ?><li><?= $e($item->itemName ?? 'Mặt hàng') ?> · <?= $e($item->warehouseName ?? 'Kho') ?></li><?php endforeach ?></ul>
            <?php if ($notices === []): ?><p>Chưa có cảnh báo trong phạm vi kho.</p><?php endif ?>
            <a class="wms-button" href="<?= $url('reports?view=alerts') ?>">Xem cảnh báo</a>
        </section>
    <?php endif ?>
</div>
<?php endif ?>
<?php
$noiDung = (string) ob_get_clean();
require __DIR__ . '/../layouts/trang_web.php';
