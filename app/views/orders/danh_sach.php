<?php
$ordersUrl = static fn (array $params = []): string => $url('orders' . ($params ? '?' . http_build_query($params) : ''));
$open = static fn (string $op, array $extra = []): string => $ordersUrl(['op' => $op] + $extra + $query);
$money = static fn ($amount): string => Kho\SoLuongHienThi::dinhDang((string) $amount);
$statuses = ['NHAP' => 'Nháp', 'CHO_XAC_NHAN' => 'Chờ xác nhận', 'XAC_NHAN' => 'Đã xác nhận', 'DANG_GIAO' => 'Đang giao', 'DA_GIAO' => 'Đã giao', 'HUY' => 'Bị từ chối'];
$badge = static function (string $status) use ($e, $statuses): void {
    $tone = match ($status) {'CHO_XAC_NHAN', 'DANG_GIAO' => 'info', 'XAC_NHAN', 'DA_XAC_NHAN', 'DA_GIAO', 'HOAN_THANH' => 'success', 'HUY' => 'danger', default => 'neutral'};
    ?><span class="orders-badge orders-<?= $e($tone) ?>"><?= $e($statuses[$status] ?? $status) ?></span><?php
};
$icon = static function (string $key): string {
    $paths = [
        'plus' => 'M12 5v14M5 12h14',
        'eye' => 'M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Zm10 3a3 3 0 1 0 0-6 3 3 0 0 0 0 6Z',
        'trash' => 'M3 6h18M8 6V3h8v3M6 6l1 15h10l1-15M10 10v7m4-7v7',
        'edit' => 'M12 20h9M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4Z', 'check' => 'm5 12 4 4L19 6', 'left' => 'm15 18-6-6 6-6', 'right' => 'm9 18 6-6-6-6', 'close' => 'm6 6 12 12M18 6 6 18',
    ];
    return '<svg aria-hidden="true" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="' . $paths[$key] . '"/></svg>';
};
$canCreate = in_array('orders.create', $principal->permissions, true);
$canSubmit = in_array('orders.submit', $principal->permissions, true);
$canConfirm = in_array('orders.confirm', $principal->permissions, true);
$page = (int) $result->meta->page;
$total = (int) $result->meta->total;
ob_start();
?>
<div class="space-y-5">
    <?php if ($notice !== null && $selection === ''): ?><p class="wms-notice wms-tone-success" role="status"><?= $e($notice) ?></p><?php endif ?>
    <div class="wms-toolbar wms-search-toolbar orders-toolbar">
        <form method="get" action="<?= $url('orders') ?>" class="wms-search-fields">
            <?php if (isset($query['status'])): ?><input type="hidden" name="status" value="<?= $e($query['status']) ?>"><?php endif ?>
            <input type="search" class="wms-input" id="orders-search" name="q" maxlength="100" value="<?= $e($query['q'] ?? '') ?>" aria-label="Tìm theo mã đơn hàng" placeholder="Tìm theo mã đơn hàng">
            <button class="wms-button shrink-0">Tìm</button>
        </form>
        <div class="wms-search-fields">
            <form method="get" action="<?= $url('orders') ?>">
                <?php if (isset($query['q'])): ?><input type="hidden" name="q" value="<?= $e($query['q']) ?>"><?php endif ?>
                <select class="wms-input w-auto max-w-full" name="status" aria-label="Lọc trạng thái" data-order-filter>
                    <option value="">Tất cả trạng thái</option>
                    <?php foreach ($statuses as $key => $label): ?><option value="<?= $e($key) ?>" <?= ($query['status'] ?? '') === $key ? 'selected' : '' ?>><?= $e($label) ?></option><?php endforeach ?>
                </select>
                <noscript><button class="wms-button">Lọc</button></noscript>
            </form>
            <?php if ($canCreate): ?><a class="wms-button wms-button--primary shrink-0" id="them-don-hang" href="<?= $open('orders.create') ?>"><?= $icon('plus') ?>Thêm mới</a><?php endif ?>
        </div>
    </div>
    <div class="wms-panel">
        <div class="overflow-x-auto">
            <table class="wms-table responsive-records" role="table" aria-label="Đơn hàng">
                <thead role="rowgroup"><tr role="row">
                    <?php foreach (['Mã hồ sơ', 'Ngày giao', 'Người nhận', 'Trạng thái', 'Tiến độ xử lý', 'Tổng tiền VND', 'Thao tác'] as $label): ?><th scope="col" role="columnheader"><?= $e($label) ?></th><?php endforeach ?>
                </tr></thead>
                <tbody role="rowgroup">
                    <?php if ($result->data === []): ?><tr role="row"><td role="cell" colspan="7" class="wms-table-message"><?= isset($query['q']) || isset($query['status']) ? 'Không có bản ghi phù hợp với bộ lọc.' : 'Chưa có đơn hàng.' ?></td></tr><?php endif ?>
                    <?php foreach ($result->data as $row): ?>
                    <?php $draft = $row->status === 'NHAP'; $amount = $draft ? ($row->estimatedTotalAmount ?? null) : ($row->totalAmount ?? null); ?>
                    <tr role="row" class="responsive-record hover:bg-slate-50/60">
                        <td role="cell" data-label="Mã hồ sơ" class="responsive-key font-semibold"><?= $e($row->code ?: '#' . $row->id) ?></td>
                        <td role="cell" data-label="Ngày giao"><?= $e(Kho\NgayGio::hienThi($row->dueDate)) ?></td>
                        <td role="cell" data-label="Người nhận"><?= $e($row->recipient) ?></td>
                        <td role="cell" data-label="Trạng thái"><?php $badge($row->status); ?></td>
                        <td role="cell" data-label="Tiến độ xử lý" class="text-sm"><?= $e($row->progress ?? '—') ?></td>
                        <td role="cell" data-label="Tổng tiền VND" class="wms-table-number">
                            <?php if ($amount === null): ?><span class="text-xs text-slate-500"><?= $draft ? 'Chưa đủ giá' : 'Chưa chốt' ?></span>
                            <?php else: ?><span class="font-semibold tabular-nums"><?= $e($money($amount)) ?></span>
                                <?php if ($draft): ?><span class="block text-xs text-slate-500">Tạm tính</span><?php endif ?>
                            <?php endif ?>
                        </td>
                        <td role="cell" class="responsive-actions">
                            <div class="flex flex-wrap items-center gap-2 sm:min-w-max">
                                <a class="wms-button orders-action orders-secondary" id="chi-tiet-<?= $e($row->id) ?>" href="<?= $open('orders.read', ['id' => $row->id]) ?>"><?= $icon('eye') ?>Chi tiết</a>
                                <?php if ($draft && $canCreate): ?><a class="wms-button orders-action orders-secondary" id="sua-<?= $e($row->id) ?>" href="<?= $open('orders.update', ['id' => $row->id]) ?>"><?= $icon('edit') ?>Sửa</a>
                                <?php else: ?><button type="button" class="wms-button orders-action orders-secondary" disabled title="Chỉ được sửa bản nháp và phải có quyền tạo đơn."><?= $icon('edit') ?>Sửa</button><?php endif ?>
                                <?php if ($draft && $canCreate): ?><a class="wms-button orders-action orders-danger" id="xoa-<?= $e($row->id) ?>" href="<?= $open('orders.deleteDraft', ['id' => $row->id]) ?>"><?= $icon('trash') ?>Xóa</a>
                                <?php else: ?><button type="button" class="wms-button orders-action orders-danger" disabled title="Chỉ được xóa bản nháp và phải có quyền tạo đơn."><?= $icon('trash') ?>Xóa</button><?php endif ?>
                                <?php if ($draft && $canSubmit): ?><a class="wms-button wms-button--primary orders-action" id="xac-nhan-<?= $e($row->id) ?>" href="<?= $open('orders.submit', ['id' => $row->id]) ?>"><?= $icon('check') ?>Đặt hàng</a><?php endif ?>
                                <?php if ($row->status === 'CHO_XAC_NHAN' && $canConfirm): ?><a class="wms-button wms-button--primary orders-action" id="duyet-<?= $e($row->id) ?>" href="<?= $open('orders.confirm', ['id' => $row->id]) ?>"><?= $icon('check') ?>Xác nhận đơn</a><?php endif ?>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach ?>
                </tbody>
            </table>
        </div>
        <div class="flex flex-wrap items-center justify-between gap-2 border-t border-slate-200 px-3 py-2 text-sm text-slate-600">
            <span>Tổng <?= $e($total) ?> bản ghi</span>
            <div class="flex items-center gap-3">
                <?php foreach (['left' => ['Trang trước', $page - 1], 'right' => ['Trang sau', $page + 1]] as $direction => [$label, $target]): ?>
                    <?php if ($direction === 'right'): ?><span>Trang <?= $e($page) ?></span><?php endif ?>
                    <?php if ($target > 0 && ($target - 1) * 20 < $total): ?><a class="wms-button wms-button--icon" aria-label="<?= $e($label) ?>" href="<?= $ordersUrl(['page' => $target] + $query) ?>"><?= $icon($direction) ?></a>
                    <?php else: ?><button type="button" class="wms-button wms-button--icon" aria-label="<?= $e($label) ?>" disabled><?= $icon($direction) ?></button><?php endif ?>
                <?php endforeach ?>
            </div>
        </div>
    </div>
</div>
<?php if ($selection !== ''): ?>
    <?php require __DIR__ . '/hop_thoai.php'; ?>
<?php endif ?>
<?php
$noiDung = (string) ob_get_clean();
require __DIR__ . '/../layouts/trang_web.php';
