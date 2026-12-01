<?php
/* Tổng quan vị trí tất cả kho, chuyển từ LocationOverview.jsx. Lọc bằng biểu mẫu GET (không cần JS). */
$overviewTerm = mb_strtolower(trim((string) ($request_q = $_GET['locationQ'] ?? '')), 'UTF-8');
$overviewStatus = (string) ($_GET['locationStatus'] ?? '');
if (!in_array($overviewStatus, ['', 'ACTIVE', 'LOCKED'], true)) $overviewStatus = '';
$locationStatus = ['ACTIVE' => 'Đang sử dụng', 'LOCKED' => 'Đã khóa'];
$locationOp = null;
foreach ($allowed as $opId => [$opPath, $opVerb]) {
    if ($opPath === '/warehouses/{id}/locations' && $opVerb === 'GET') $locationOp = $opId;
}
$qtyText = static fn (mixed $value): string => Kho\SoLuongHienThi::dinhDang((string) ($value ?? '0'));
?>
<section class="space-y-4 wms-location-overview" aria-labelledby="location-overview-title">
    <div>
        <h2 class="wms-section-title" id="location-overview-title">Danh sách vị trí lưu kho</h2>
        <p class="text-sm text-slate-500">Chọn Vị trí tại từng kho để thêm hoặc cập nhật.</p>
    </div>
    <form method="get" action="<?= $url($pagePath) ?>" class="wms-toolbar wms-search-fields" role="search">
        <input type="search" class="wms-input" name="locationQ" maxlength="100" value="<?= $e($request_q) ?>" aria-label="Tìm vị trí" placeholder="Tìm theo mã vị trí, tên hoặc kho">
        <label class="wms-search-field"><span class="sr-only">Lọc trạng thái vị trí</span>
            <select class="wms-input" name="locationStatus">
                <option value="">Tất cả trạng thái</option>
                <?php foreach ($locationStatus as $code => $text): ?>
                    <option value="<?= $e($code) ?>" <?= $overviewStatus === $code ? 'selected' : '' ?>><?= $e($text) ?></option>
                <?php endforeach ?>
            </select>
        </label>
        <button class="wms-button" type="submit">Lọc</button>
    </form>
    <?php foreach ($locationOverview as $group): ?>
        <?php
        $warehouse = $group->warehouse;
        $legacy = null;
        $rowsInGroup = [];
        foreach ($group->locations as $location) {
            if (($location->code ?? '') === 'VT_NVL_KHOITAO') { $legacy = $location; continue; }
            if ($overviewStatus !== '' && ($location->status ?? '') !== $overviewStatus) continue;
            $haystack = mb_strtolower(implode(' ', [$location->code ?? '', $location->name ?? '', $warehouse->name ?? '']), 'UTF-8');
            if ($overviewTerm !== '' && !str_contains($haystack, $overviewTerm)) continue;
            $rowsInGroup[] = $location;
        }
        usort($rowsInGroup, static fn ($a, $b): int => [(int) !preg_match('/^VITRi-[A-F]$/', $a->code ?? ''), $a->code ?? '']
            <=> [(int) !preg_match('/^VITRi-[A-F]$/', $b->code ?? ''), $b->code ?? '']);
        ?>
        <article class="wms-web-card space-y-3">
            <header class="flex flex-wrap items-center justify-between gap-2">
                <h3 class="font-semibold"><?= $e($warehouse->name ?? $warehouse->code ?? '') ?>
                    <span class="orders-badge orders-neutral"><?= $e(Kho\TenThamChieuGiaoDien::nhan($warehouse->type ?? '')) ?></span></h3>
                <?php if ($locationOp !== null): ?>
                    <a class="wms-button orders-action orders-secondary" href="<?= $workflowUrl(['op' => $locationOp, 'id' => $warehouse->id]) ?>"><?= Kho\BieuTuong::ve('MapPin', 14) ?>Vị trí</a>
                <?php endif ?>
            </header>
            <div class="overflow-x-auto">
                <table class="wms-table responsive-records" aria-label="<?= $e('Vị trí của ' . ($warehouse->name ?? '')) ?>">
                    <thead><tr><th scope="col">Mã vị trí</th><th scope="col">Nhóm / Tên</th><th scope="col">Sức chứa</th><th scope="col">Đã sử dụng</th><th scope="col">Trạng thái</th></tr></thead>
                    <tbody>
                        <?php foreach ($rowsInGroup as $location): ?>
                            <tr class="responsive-record">
                                <td data-label="Mã vị trí" class="responsive-key font-semibold"><?= $e($location->code ?? '') ?></td>
                                <td data-label="Nhóm / Tên"><?= $e($location->name ?? '') ?></td>
                                <td data-label="Sức chứa"><?= $e($qtyText($location->capacity ?? '0') . ' ' . $group->unit) ?></td>
                                <td data-label="Đã sử dụng"><?= $e($qtyText($location->occupiedCapacity ?? '0') . ' ' . $group->unit) ?></td>
                                <td data-label="Trạng thái"><span class="orders-badge <?= ($location->status ?? '') === 'LOCKED' ? 'orders-danger' : 'orders-success' ?>"><?= $e($locationStatus[$location->status ?? ''] ?? ($location->status ?? '')) ?></span></td>
                            </tr>
                        <?php endforeach ?>
                        <?php if ($rowsInGroup === []): ?><tr><td colspan="5" class="wms-table-message">Chưa có vị trí.</td></tr><?php endif ?>
                    </tbody>
                </table>
            </div>
            <?php if ($legacy !== null): ?>
                <p class="wms-notice"><?= $e(($legacy->status ?? '') === 'LOCKED'
                    ? 'Vị trí cũ ' . $legacy->code . ' đã ngưng sử dụng; lịch sử vẫn được giữ để tra cứu.'
                    : 'Vị trí cũ ' . $legacy->code . ' còn được giữ để tra cứu và xử lý tồn.') ?></p>
            <?php endif ?>
        </article>
    <?php endforeach ?>
</section>
