<?php
$labels = [
    'varianceRatio' => 'Tỷ lệ chênh lệch', 'openingBase' => 'Tồn đầu kỳ', 'increasesBase' => 'Tăng trong kỳ',
    'decreasesBase' => 'Giảm trong kỳ', 'closingBase' => 'Tồn cuối kỳ', 'warehouseId' => 'Kho',
    'locationId' => 'Vị trí', 'lotId' => 'Lô', 'lotCode' => 'Mã lô', 'itemName' => 'Tên hàng', 'itemCode' => 'Mã hàng (SKU)', 'availabilityReason' => 'Lý do không khả dụng',
    'itemKind' => 'Loại hàng', 'itemId' => 'Mặt hàng', 'qualityBucket' => 'Chất lượng', 'onHand' => 'Tồn thực tế',
    'reserved' => 'Đang giữ', 'available' => 'Khả dụng', 'unitId' => 'Đơn vị', 'expiresOn' => 'HSD',
    'daysRemaining' => 'Số ngày còn lại', 'qtyOnHand' => 'Tồn thực tế', 'quantityDelta' => 'Biến động',
    'qtyBefore' => 'Trước', 'qtyAfter' => 'Sau', 'createdAt' => 'Thời điểm (giờ Việt Nam)', 'reason' => 'Lý do',
    'postingId' => 'Bút toán', 'receiptId' => 'Phiếu nhập', 'issueId' => 'Phiếu xuất',
    'returnReceptionId' => 'Tiếp nhận trả', 'adjustmentId' => 'Điều chỉnh', 'dispositionId' => 'Xử lý lỗi',
    'transferId' => 'Phiếu chuyển vị trí',
    'stocktakeCode' => 'Biên bản', 'qtySystem' => 'Sổ sách', 'qtyCounted' => 'Thực đếm', 'delta' => 'Chênh lệch',
    'status' => 'Trạng thái', 'type' => 'Cảnh báo', 'quantityBase' => 'Số lượng',
    'thresholdBase' => 'Ngưỡng tồn', 'availableBase' => 'Khả dụng', 'idleDays' => 'Ngày không biến động',
    'lotCount' => 'Số lô',
];
if ($pagePath === 'inventory' && $view === '0') {
    $labels['expiresOn'] = 'HSD gần nhất';
}
$quantity = array_fill_keys(explode(',', 'openingBase,increasesBase,decreasesBase,closingBase,onHand,reserved,available,qtyOnHand,quantityDelta,qtyBefore,qtyAfter,qtySystem,qtyCounted,delta,quantityBase,thresholdBase,availableBase'), true);
$references ??= null;
$statusLabels ??= [];
$display = static function (object $row, string $column) use ($names, $quantity, $alertTypes, $references, $statusLabels): string {
    $value = $row->{$column} ?? null;
    if ($value === null || $value === '') {
        return '—';
    }
    if ($column === 'warehouseId') {
        return (string) ($row->warehouseName ?? $names[(string) $value] ?? $references?->resolve('warehouseId', $value, $row) ?? $value);
    }
    if ($column === 'type') {
        return $alertTypes[$value] ?? (string) $value;
    }
    if (in_array($column, ['locationId', 'lotId', 'itemId', 'unitId'], true)) {
        return $references !== null ? $references->resolve($column, $value, $row) : (string) $value;
    }
    if (in_array($column, ['qualityBucket', 'itemKind', 'lotKind', 'status'], true)) {
        return $column === 'qualityBucket' && $value === 'QUARANTINE'
            ? 'Cách ly (chờ kiểm tra)' : Kho\TenThamChieuGiaoDien::nhan($value, $statusLabels);
    }
    $numbered = match ($column) {
        'returnReceptionId' => 'TiepNhanTra',
        'adjustmentId' => 'DeNghiDieuChinhTon',
        'dispositionId' => 'XuLyHangLoiTraVe',
        'postingId' => 'StockPosting',
        default => null,
    };
    if ($numbered !== null) {
        return Kho\MaChungTu::theoId($numbered, (string) $value);
    }
    if (in_array($column, ['receiptId', 'issueId', 'transferId'], true)) {
        return (string) ($row->{substr($column, 0, -2) . 'Code'} ?? '#' . $value);
    }
    if ($column === 'varianceRatio' && is_object($value) && !empty($value->denominator)) {
        $value = bcdiv(bcmul((string) $value->numerator, '100', 4), (string) $value->denominator, 4);
        return str_replace('.', ',', rtrim(rtrim($value, '0'), '.')) . '%';
    }
    if ($column === 'createdAt') {
        return (new DateTimeImmutable((string) $value))->setTimezone(new DateTimeZone('Asia/Ho_Chi_Minh'))->format('H:i d/m/Y');
    }
    if ($column === 'expiresOn' && preg_match('~^(\d{4})-(\d{2})-(\d{2})~', (string) $value, $date)) {
        return "$date[3]/$date[2]/$date[1]";
    }
    if (isset($quantity[$column])) {
        $formatted = Kho\SoLuongHienThi::dinhDang((string) $value);
        return $column === 'quantityDelta' && bccomp((string) $value, '0', 6) > 0 ? '+' . $formatted : $formatted;
    }
    return is_scalar($value) ? (string) $value : '—';
};
$link = static fn (array $query): string => $url($pagePath . '?' . http_build_query($query, '', '&', PHP_QUERY_RFC3986));
ob_start();
?>
<nav class="flex gap-2 flex-wrap" aria-label="Chế độ xem">
    <?php foreach ($tabs as $id => [$label]): ?>
        <a class="wms-button<?= (string) $id === $view ? ' wms-button--primary' : '' ?>" href="<?= $link(['view' => $id] + ($pagePath === 'inventory' ? array_intersect_key($values, ['warehouseId' => true]) : [])) ?>" <?= (string) $id === $view ? 'aria-current="page"' : '' ?>><?= $e($label) ?></a>
    <?php endforeach ?>
</nav>
<form method="get" action="<?= $url($pagePath) ?>" class="wms-toolbar wms-search-fields">
    <input type="hidden" name="view" value="<?= $e($view) ?>">
    <label class="wms-search-field"><span>Kho</span>
        <select class="wms-input" name="warehouseId">
            <option value="">Tất cả kho được phân quyền</option>
            <?php foreach ($warehouses as $warehouse): ?>
                <option value="<?= $e($warehouse->id) ?>" <?= ($values['warehouseId'] ?? '') === (string) $warehouse->id ? 'selected' : '' ?>><?= $e($warehouse->name) ?></option>
            <?php endforeach ?>
        </select>
    </label>
    <?php if ($filter === 'q'): ?>
        <input class="wms-input" type="search" name="q" aria-label="Tìm theo mã, tên hoặc lô" placeholder="Tìm theo mã, tên hoặc lô" maxlength="100" value="<?= $e($values['q'] ?? '') ?>">
        <label class="wms-search-field"><span>Chất lượng</span>
            <select class="wms-input" name="qualityBucket">
                <option value="">Tất cả chất lượng</option>
                <?php foreach (['DAT' => 'Đạt', 'QUARANTINE' => 'Cách ly (chờ kiểm tra)', 'FAILED' => 'Không đạt', 'EXPIRED' => 'Hết hạn'] as $bucket => $label): ?>
                    <option value="<?= $e($bucket) ?>" <?= ($values['qualityBucket'] ?? '') === $bucket ? 'selected' : '' ?>><?= $e($label) ?></option>
                <?php endforeach ?>
            </select>
        </label>
    <?php elseif (in_array($filter, ['dates', 'requiredDates', 'ledger'], true)): ?>
        <?php if ($filter === 'ledger'): ?>
            <input class="wms-input" type="search" name="lotCode" aria-label="Tìm theo mã lô" placeholder="Nhập mã lô" maxlength="50" value="<?= $e($values['lotCode'] ?? '') ?>">
        <?php endif ?>
        <label class="wms-search-field"><span>Từ ngày</span><input class="wms-input" type="date" name="from" value="<?= $e($values['from'] ?? '') ?>"></label>
        <label class="wms-search-field"><span>Đến ngày</span><input class="wms-input" type="date" name="to" value="<?= $e($values['to'] ?? '') ?>"></label>
    <?php elseif ($filter === 'type'): ?>
        <label class="wms-search-field"><span>Loại cảnh báo</span><select class="wms-input" name="type">
            <option value="">Tất cả loại cảnh báo</option>
            <?php foreach ($alertTypes as $type => $label): ?>
                <option value="<?= $e($type) ?>" <?= ($values['type'] ?? '') === $type ? 'selected' : '' ?>><?= $e($label) ?></option>
            <?php endforeach ?>
        </select></label>
    <?php endif ?>
    <button class="wms-button" type="submit">Lọc</button>
    <?php if ($values !== []): ?><a class="wms-button" href="<?= $link(['view' => $view]) ?>">Bỏ bộ lọc</a><?php endif ?>
</form>
<?php if ($filter === 'ledger'): ?>
    <p class="text-sm text-slate-600">Lọc theo ngày ghi sổ (giờ Việt Nam), tính cả ngày bắt đầu và ngày kết thúc.</p>
<?php endif ?>
<?php if ($message !== null): ?><p role="status" class="wms-table-message"><?= $e($message) ?></p><?php endif ?>
<?php if ($missing !== []): ?><p role="status" class="wms-table-message">Có mặt hàng chưa cấu hình ngưỡng cảnh báo.</p><?php endif ?>
<div class="overflow-x-auto rounded-xl border border-slate-200 bg-white">
    <table class="wms-table responsive-records" aria-label="<?= $e($tabs[$view][0]) ?>">
        <thead><tr>
            <?php foreach ($columns as $column): ?><th scope="col"><?= $e($labels[$column]) ?></th><?php endforeach ?>
        </tr></thead>
        <tbody>
            <?php foreach ($data as $row): ?>
                <tr><?php foreach ($columns as $index => $column): ?>
                    <td data-label="<?= $e($labels[$column]) ?>" class="<?= $index === 0 ? 'responsive-key font-semibold' : (isset($quantity[$column]) ? 'wms-table-number' : '') ?>"><?= $e($display($row, $column)) ?></td>
                <?php endforeach ?></tr>
            <?php endforeach ?>
            <?php if ($data === [] && $message === null): ?>
                <tr><td colspan="<?= count($columns) ?>" class="wms-table-message"><?= $e($filter === 'ledger' && $values !== [] ? 'Không có biến động khớp với bộ lọc.' : 'Không có dữ liệu.') ?></td></tr>
            <?php endif ?>
        </tbody>
    </table>
</div>
<?php if ($total > 0): ?>
<nav aria-label="Phân trang" class="flex flex-wrap items-center gap-2">
    <?php $paging = ['view' => $view] + $values; ?>
    <?php if ($page > 1): ?><a class="wms-button" href="<?= $link($paging + ['page' => $page - 1]) ?>">Trang trước</a><?php endif ?>
    <span>Trang <?= $e($page) ?> / <?= $e($last) ?> · <?= $e($total) ?> kết quả</span>
    <?php if ($page < $last): ?><a class="wms-button" href="<?= $link($paging + ['page' => $page + 1]) ?>">Trang sau</a><?php endif ?>
</nav>
<?php endif ?>
<?php
$noiDung = (string) ob_get_clean();
require __DIR__ . '/../layouts/trang_web.php';
