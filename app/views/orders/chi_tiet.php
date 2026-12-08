<?php
$draft = $detail->status === 'NHAP';
$totalAmount = $draft ? ($detail->estimatedTotalAmount ?? null) : ($detail->totalAmount ?? null);
?>
<section class="orders-summary rounded-xl bg-slate-50 p-4 space-y-2">
    <h3 class="text-sm font-semibold"><?= $draft ? 'Giá và thành tiền tạm tính' : 'Giá và thành tiền đã xác nhận' ?></h3>
    <p class="text-sm"><?= $draft ? 'Tổng tiền tạm tính' : 'Tổng tiền' ?> <strong><?= $totalAmount !== null ? $e($money($totalAmount) . ' VND') : ($draft ? 'Chưa tính đủ — cần kiểm tra giá từng dòng' : 'Chưa có giá đã chốt') ?></strong></p>
    <?php if ($draft): ?><p class="text-xs text-slate-500">Tạm tính theo giá đang hiệu lực. Đơn giá và thành tiền được chốt khi bạn bấm Xác nhận đơn.</p><?php endif ?>
    <div class="overflow-x-auto">
        <table class="wms-table responsive-records" aria-label="Mặt hàng đặt">
            <thead><tr><?php foreach (['Thành phẩm', 'Số lượng', 'Đơn vị', 'Lượng quy đổi', 'Đơn giá VND', 'Thành tiền VND'] as $column): ?><th scope="col"><?= $e($column) ?></th><?php endforeach ?></tr></thead>
            <tbody>
                <?php foreach ($detail->lines as $item): ?>
                <tr class="responsive-record">
                    <td class="responsive-key" data-label="Thành phẩm"><?= $e($item->productName) ?></td>
                    <td data-label="Số lượng"><?= $e($money($item->quantity)) ?></td>
                    <td data-label="Đơn vị"><?= $e($item->unitName) ?></td>
                    <td data-label="Lượng quy đổi"><?= $e(isset($item->quantityBase) ? $money($item->quantityBase) . ' ' . ($item->baseUnitName ?? '') : '—') ?></td>
                    <td data-label="Đơn giá VND"><?= $e($money($draft ? ($item->estimatedUnitPrice ?? 'Chưa cấu hình giá') : ($item->unitPrice ?? '—'))) ?></td>
                    <td data-label="Thành tiền VND"><?= $e($money($draft ? ($item->estimatedAmount ?? '—') : ($item->amount ?? '—'))) ?></td>
                </tr>
                <?php endforeach ?>
            </tbody>
        </table>
    </div>
</section>
<dl class="orders-delivery-summary">
    <?php foreach (['dueDate' => 'Ngày giao', 'recipient' => 'Người nhận', 'recipientPhone' => 'Điện thoại nhận hàng', 'deliveryAddress' => 'Địa chỉ giao hàng', 'progress' => 'Tiến độ xử lý', 'rejectionReason' => 'Lý do từ chối'] as $key => $label): ?>
        <?php if ($key === 'rejectionReason' && empty($detail->rejectionReason)) continue;
        if ($key === 'progress' && empty($detail->progress)) continue; ?>
        <div><dt><?= $e($label) ?></dt><dd><?= $e($key === 'dueDate' ? Kho\NgayGio::hienThi($detail->{$key} ?? '') : ($detail->{$key} ?? '—')) ?></dd></div>
    <?php endforeach ?>
</dl>
<?php
// Nút sang bước xác nhận: từ khi xem trước (op=confirm/submit) hoặc xem chi tiết đơn đang chờ/nháp.
$buocTiep = null;
if ($detail->status === 'CHO_XAC_NHAN' && in_array('orders.confirm', $principal->permissions, true)) {
    $buocTiep = ['orders.confirm', 'Xác nhận đơn'];
} elseif ($detail->status === 'NHAP' && in_array('orders.submit', $principal->permissions, true)) {
    $buocTiep = ['orders.submit', 'Đặt hàng'];
}
?>
<div class="wms-dialog-footer">
    <a class="wms-button" href="<?= $return ?>"><?= $xemTruoc ? 'Hủy' : 'Đóng' ?></a>
    <?php if ($detail->status === 'NHAP' && in_array('orders.create', $principal->permissions, true)): ?><a class="wms-button" id="sua-trong-chi-tiet-<?= $e($detail->id) ?>" href="<?= $open('orders.update', ['id' => $detail->id]) ?>">Sửa</a><?php endif ?>
    <?php if ($buocTiep !== null): ?><a class="wms-button wms-button--primary" id="buoc-xac-nhan-<?= $e($detail->id) ?>" href="<?= $open($buocTiep[0], ['id' => $detail->id, 'buoc' => 'xacnhan']) ?>"><?= $e($buocTiep[1]) ?></a><?php endif ?>
</div>
