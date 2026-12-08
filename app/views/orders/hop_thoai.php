<?php
$creating = $selection === 'orders.create';
$editing = $selection === 'orders.update';
$reading = $selection === 'orders.read';
$deleting = $selection === 'orders.deleteDraft';
$showDetail = $reading || $xemTruoc;
$heading = match ($selection) {
    'orders.create' => 'Thêm mới — Đơn hàng', 'orders.update' => 'Sửa đơn hàng nháp', 'orders.read' => 'Chi tiết đơn hàng',
    'orders.deleteDraft' => 'Xóa bản nháp',
    'orders.confirm' => $xemTruoc ? 'Xem lại đơn trước khi xác nhận' : 'Xác nhận đơn hàng',
    default => $xemTruoc ? 'Xem lại đơn trước khi đặt hàng' : 'Đặt hàng',
};
$focus = $creating ? 'them-don-hang' : (($editing ? 'sua-' : ($reading ? 'chi-tiet-' : ($deleting ? 'xoa-' : ($selection === 'orders.confirm' ? 'duyet-' : 'xac-nhan-')))) . ($detail->id ?? ''));
$return = $ordersUrl($query) . '#' . $focus;
?>
<dialog open class="wms-dialog orders-dialog" aria-labelledby="order-dialog-title" data-return="<?= $return ?>">
    <div class="wms-dialog-panel space-y-5">
        <div class="wms-dialog-header<?= $reading ? ' wms-dialog-header--detail' : '' ?>">
            <div class="min-w-0 space-y-2">
                <h2 id="order-dialog-title" class="wms-section-title"><?= $e($heading) ?></h2>
                <?php if ($showDetail): ?><div class="flex flex-wrap items-center gap-2"><span class="text-sm font-semibold"><?= $e($detail->code) ?></span><?php $badge($detail->status); ?></div><?php endif ?>
            </div>
            <a href="<?= $return ?>" class="wms-button wms-button--icon wms-button--ghost shrink-0" aria-label="<?= $reading ? 'Đóng chi tiết' : 'Đóng biểu mẫu' ?>"><?= $icon('close') ?></a>
        </div>
        <?php if ($message !== null): ?>
            <div class="wms-notice wms-tone-danger" role="alert" tabindex="-1" data-order-error>
                <p><?= $e($message) ?></p>
                <?php foreach ($fieldErrors as $error): ?>
                    <p><?= $e($presentation->label($error['field'] ?? '')) ?> <?= $e($error['message'] ?? '') ?></p>
                <?php endforeach ?>
            </div>
        <?php endif ?>
        <?php if ($showDetail): ?>
            <?php require __DIR__ . '/chi_tiet.php'; ?>
        <?php else: ?>
            <form method="post" action="<?= $open($selection, $creating ? [] : ['id' => $detail->id]) ?>" class="space-y-5">
                <input type="hidden" name="_csrf" value="<?= $e($principal->csrfToken) ?>">
                <input type="hidden" name="_key" value="<?= $e($keyToken) ?>">
                <?php if ($creating || $editing): ?>
                    <?php require __DIR__ . '/tao_don.php'; ?>
                <?php else: ?>
                    <input type="hidden" name="body[expectedVersion]" value="<?= $e($values['expectedVersion'] ?? $detail->version) ?>">
                    <p class="text-sm text-slate-600"><?= $deleting ? 'Chỉ bản nháp chưa có dữ liệu phụ thuộc mới được xóa.' : ($selection === 'orders.confirm' ? 'Xác nhận đơn khách đã đặt; sau bước này đơn được đưa vào kế hoạch sản xuất/xuất kho.' : 'Đơn giá và thành tiền được chốt khi đặt hàng. Đơn hàng sẽ chờ lên kế hoạch.') ?><?php if ($selection !== 'orders.submit'): ?> <strong><?= $e($detail->code) ?></strong><?php endif ?></p>
                <?php endif ?>
                <div class="wms-dialog-footer">
                    <a href="<?= $return ?>" class="wms-button">Hủy</a>
                    <?php if (!$creating && !$editing && !$deleting): ?><a href="<?= $open($selection, ['id' => $detail->id]) ?>" class="wms-button">Quay lại xem đơn</a><?php endif ?>
                    <?php if ($stale): ?><a href="<?= $open($selection, ['id' => $detail->id]) ?>" class="wms-button wms-button--primary">Tải lại đơn</a>
                    <?php else: ?><button type="submit" class="wms-button <?= $deleting ? 'orders-danger' : 'wms-button--primary' ?>"><?= $creating ? 'Lưu' : ($editing ? 'Lưu thay đổi' : ($deleting ? 'Xóa' : ($selection === 'orders.confirm' ? 'Xác nhận đơn' : 'Đặt hàng'))) ?></button><?php endif ?>
                </div>
            </form>
        <?php endif ?>
    </div>
</dialog>
