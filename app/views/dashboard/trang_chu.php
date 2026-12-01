<?php
$number = static fn (mixed $value): string => $value === null ? '—' : Kho\SoLuongHienThi::dinhDang((string) $value);
$sections = [
    'Cảnh báo tồn thấp' => [$low, ['itemCode' => 'Mã hàng', 'itemName' => 'Mặt hàng', 'warehouseName' => 'Kho', 'availableBase' => 'Khả dụng', 'thresholdBase' => 'Ngưỡng tồn']],
    'Lô cận hạn và hết hạn' => [$expiry, ['lotCode' => 'Mã lô', 'itemName' => 'Mặt hàng', 'expiresOn' => 'HSD', 'daysRemaining' => 'Số ngày còn lại']],
    'Hoạt động kho gần đây' => [$activity, ['createdAt' => 'Thời điểm', 'warehouseName' => 'Kho', 'quantityDelta' => 'Biến động', 'reason' => 'Lý do']],
];
$quality = ['DAT' => 'Đạt QC', 'QUARANTINE' => 'Cách ly', 'FAILED' => 'Không đạt', 'EXPIRED' => 'Hết hạn'];
$format = static function (string $field, mixed $value) use ($number): string {
    if ($value === null) {
        return '—';
    }
    return match ($field) {
        'createdAt' => (new DateTimeImmutable((string) $value))->setTimezone(new DateTimeZone('Asia/Ho_Chi_Minh'))->format('d/m/Y H:i:s'),
        'expiresOn' => (new DateTimeImmutable((string) $value))->format('d/m/Y'),
        'availableBase', 'thresholdBase', 'quantityDelta' => $number($value),
        default => (string) $value,
    };
};
ob_start();
?>
<?php if ($missing > 0): ?>
    <p class="wms-notice wms-tone-warning">
        <?= $e($missing) ?> mặt hàng/kho chưa đặt ngưỡng cảnh báo.
        <?php if (in_array('reports.configureAlerts', $principal->permissions, true)): ?><a class="ml-2 underline" href="<?= $url('reports/alert-rules') ?>">Cấu hình cảnh báo</a><?php endif ?>
    </p>
<?php endif ?>
<form method="get" action="<?= $url('dashboard') ?>" class="wms-toolbar wms-search-fields">
    <span><?= $e($start->format('d/m/Y')) ?> – <?= $e($today->format('d/m/Y')) ?> (giờ Việt Nam)</span>
    <label class="wms-search-field"><span>Đơn vị biểu đồ</span>
        <select name="unitId" class="wms-input">
            <option value="">Chọn đơn vị</option>
            <?php foreach ($units as $unit): ?><option value="<?= $e($unit->id) ?>" <?= (string) $unit->id === $unitId ? 'selected' : '' ?>><?= $e($unit->name) ?></option><?php endforeach ?>
        </select>
    </label>
    <button class="wms-button">Xem</button>
</form>

<dl class="grid grid-cols-2 gap-3 sm:grid-cols-3 xl:grid-cols-5">
    <?php $icons = ['Boxes', 'Download', 'Upload', 'Clock', 'Alert']; $tones = ['info', 'success', 'warning', 'danger', 'warning']; $index = 0; ?>
    <?php foreach ($kpis as $label => $count): ?>
        <div class="wms-panel flex min-w-0 items-start justify-between gap-2 p-3 sm:p-4">
            <div><dt class="text-sm font-medium text-slate-600"><?= $e($label) ?></dt><dd class="mt-1 text-xl font-semibold tabular-nums text-slate-900 sm:text-2xl"><?= $e($count) ?></dd></div>
            <span class="hidden size-8 shrink-0 items-center justify-center rounded-lg sm:flex wms-tone-<?= $e($tones[$index]) ?>"><?= Kho\BieuTuong::ve($icons[$index++], 16) ?></span>
        </div>
    <?php endforeach ?>
</dl>

<div class="grid min-w-0 grid-cols-1 gap-4 xl:grid-cols-2">
<?php foreach (array_slice($sections, 0, 2, true) as $sectionTitle => [$rows, $headers]): ?>
    <?php require __DIR__ . '/bang_tong_quan.php'; ?>
<?php endforeach ?>
</div>

<?php if ($unitLabel !== ''): ?>
<?php
$rangeMax = max(1, ...array_map(static fn (array $d): float => max((float) $d['imports'], (float) $d['exports']), array_values($dates)));
$stockMax = max(1, ...array_map(static fn (array $d): float => max(0, (float) $d['stock']), array_values($dates)));
$stockMin = min(0, ...array_map(static fn (array $d): float => (float) $d['stock'], array_values($dates)));
$points = [];
foreach (array_values($dates) as $index => $row) {
    $points[] = [40 + $index * 46, 184 - 158 * ((float) $row['stock'] - $stockMin) / ($stockMax - $stockMin), $row];
}
$colors = ['DAT' => '#2563eb', 'QUARANTINE' => '#fbbf24', 'FAILED' => '#ef4444', 'EXPIRED' => '#94a3b8'];
$visibleTotal = array_sum(array_map(static fn ($key): float => max(0, (float) ($buckets[$key] ?? 0)), array_keys($quality)));
$segments = [];
$offset = 0.0;
if ($visibleTotal > 0) {
    foreach ($colors as $key => $color) {
        $end = $offset + 100 * max(0, (float) ($buckets[$key] ?? 0)) / $visibleTotal;
        $segments[] = sprintf('%s %.5F%% %.5F%%', $color, $offset, $end);
        $offset = $end;
    }
}
?>
<div class="grid min-w-0 grid-cols-1 gap-4 xl:grid-cols-12" aria-label="Biểu đồ tồn và biến động">
    <section class="wms-panel min-w-0 p-4 xl:col-span-5">
        <h2 class="wms-section-title">Nhập / xuất 7 ngày gần đây</h2>
        <ul class="workflow-column-chart" aria-label="Số lượng nhập và xuất theo ngày">
            <?php foreach ($dates as $row): ?>
                <li>
                    <div class="workflow-chart-bars">
                        <?php foreach (['imports' => 'Nhập', 'exports' => 'Xuất'] as $key => $caption): ?>
                            <span style="--bar-height:<?= $e(sprintf('%.4F%%', 100 * (float) $row[$key] / $rangeMax)) ?>" title="<?= $e($caption . ' ' . $number($row[$key]) . ' ' . $unitLabel) ?>"></span>
                        <?php endforeach ?>
                    </div><small><?= $e($row['label']) ?></small>
                </li>
            <?php endforeach ?>
        </ul>
        <p class="text-xs text-slate-600 flex justify-center gap-3"><span>🔹 Nhập</span><span>🔸 Xuất</span></p>
    </section>
    <section class="wms-panel min-w-0 p-4 xl:col-span-3">
        <h2 class="wms-section-title">Cơ cấu tồn kho</h2>
        <div class="workflow-donut" <?= $segments === [] ? '' : 'style="--donut:conic-gradient(' . $e(implode(',', $segments)) . ')"' ?>><strong><?= $e($number($total)) ?><small><?= $e($unitLabel) ?></small></strong></div>
        <ul class="space-y-2">
            <?php foreach ($quality as $key => $label): ?>
                <li class="flex justify-between gap-2 text-sm"><span><i class="workflow-dot" style="--dot:<?= $e($colors[$key]) ?>"></i><?= $e($label) ?></span><span><?= $e($number($buckets[$key])) ?></span></li>
            <?php endforeach ?>
        </ul>
    </section>
    <section class="wms-panel min-w-0 p-4 xl:col-span-4">
        <h2 class="wms-section-title">Tồn theo sổ 7 ngày gần đây</h2>
        <svg class="workflow-line-chart" viewBox="0 0 340 220" role="img" aria-label="Tồn cuối ngày">
            <?php foreach ([26, 65, 105, 144, 184] as $grid): ?><path d="M38 <?= $grid ?>h285" stroke="#e2e8f0" stroke-dasharray="3 3"/><?php endforeach ?>
            <polyline fill="none" stroke="#2563eb" stroke-width="3" points="<?= $e(implode(' ', array_map(static fn (array $point) => sprintf('%.3F,%.3F', $point[0], $point[1]), $points))) ?>"/>
            <?php foreach ($points as [$x, $y, $row]): ?>
                <circle cx="<?= $e($x) ?>" cy="<?= $e(sprintf('%.3F', $y)) ?>" r="4" fill="#2563eb"><title><?= $e($row['label'] . ' · ' . $number($row['stock']) . ' ' . $unitLabel) ?></title></circle>
                <text x="<?= $e($x) ?>" y="208" text-anchor="middle" font-size="11" fill="#64748b"><?= $e($row['label']) ?></text>
            <?php endforeach ?>
        </svg>
    </section>
</div>
<?php endif ?>

<div class="grid min-w-0 grid-cols-1 gap-4 xl:grid-cols-2">
    <?php
    $sectionTitle = 'Hoạt động kho gần đây';
    [$rows, $headers] = $sections[$sectionTitle];
    require __DIR__ . '/bang_tong_quan.php';
    ?>
    <section class="wms-web-card">
        <h2 class="wms-section-title">Sức chứa kho</h2>
        <?php foreach ($warehouses as $warehouse): ?>
            <?php $capacity = max(0.001, (float) $warehouse->capacity); ?>
            <div class="mt-3"><label><?= $e($warehouse->name) ?><br>
                <meter min="0" max="<?= $e($capacity) ?>" value="<?= $e($warehouse->occupiedCapacity) ?>"></meter>
                <?= $e($number($warehouse->occupiedCapacity)) ?> / <?= $e($number($warehouse->capacity)) ?> <?= $e($warehouse->capacityUnitCode) ?>
            </label></div>
        <?php endforeach ?>
        <?php if ($warehouses === []): ?><p>Không có kho trong phạm vi được cấp.</p><?php endif ?>
    </section>
</div>
<?php
$noiDung = (string) ob_get_clean();
require __DIR__ . '/../layouts/trang_web.php';
