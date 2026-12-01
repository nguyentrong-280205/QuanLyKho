<?php
$ordersLayout = $pagePath === 'orders' && $principal->customerId !== null;
$planningLayout = in_array($pagePath, ['production-plans', 'production-orders', 'workshop-assignments'], true);
$asset = static fn (string $path): string => $url($path . '?v=' . substr(hash_file('sha256', KHO_ROOT . '/public/' . $path), 0, 12));
$searchScopes = $ordersLayout ? [] : Kho\TimKiemChung::phamVi($principal);
/* Chuông cảnh báo kho (WarehouseNoticeBell.jsx): 8 cảnh báo mới nhất từ /reports/alerts cho người có reports.read. */
$noticeBell = in_array('reports.read', $principal->permissions ?? [], true) && $principal->customerId === null;
if ($noticeBell && !isset($warehouseNotices)) {
    try {
        $warehouseNotices = (new Kho\TruyVanGiaoDien())->doc('/reports/alerts', ['page' => '1', 'pageSize' => '8'],
            new Kho\YeuCau('GET', '/reports/alerts'), $principal)->data;
    } catch (Throwable) {
        $warehouseNotices = null;
    }
}
$noticeNames = ['LOW_STOCK' => 'Tồn dưới ngưỡng', 'NEAR_EXPIRY' => 'Lô cận hạn', 'EXPIRED' => 'Lô đã hết hạn', 'SLOW_MOVING' => 'Hàng chậm luân chuyển'];
$noticeRows = [];
foreach (array_slice((array) ($warehouseNotices ?? []), 0, 8) as $notice) {
    $notice = (object) $notice;
    $noticeRows[] = [
        'id' => implode(':', [$notice->type ?? '', $notice->warehouseId ?? '', $notice->itemKind ?? '', $notice->itemId ?? '',
            $notice->balanceId ?? $notice->lotId ?? '', $notice->configurationRevision ?? '']),
        'badge' => $noticeNames[$notice->type ?? ''] ?? Kho\TenThamChieuGiaoDien::nhan($notice->type ?? ''),
        'danger' => in_array($notice->type ?? '', ['LOW_STOCK', 'EXPIRED'], true),
        'title' => ($notice->itemName ?? 'Mặt hàng') . ' · ' . ($notice->warehouseName ?? 'Kho'),
        'description' => match ($notice->type ?? '') {
            'LOW_STOCK' => 'Khả dụng ' . Kho\SoLuongHienThi::dinhDang((string) ($notice->availableBase ?? '0')) . ' · ngưỡng ' . Kho\SoLuongHienThi::dinhDang((string) ($notice->thresholdBase ?? '0')),
            'SLOW_MOVING' => ($notice->idleDays ?? '') . ' ngày không biến động',
            default => ($notice->lotCode ?? 'Lô hàng') . ' · HSD ' . (isset($notice->expiresOn) ? implode('/', array_reverse(explode('-', substr((string) $notice->expiresOn, 0, 10)))) : '—'),
        },
    ];
}
?>
<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $e($title) ?> · WMS Nhà Máy</title>
    <link rel="icon" href="<?= $url('assets/favicon.svg') ?>">
    <link rel="stylesheet" href="<?= $url('assets/index-TbTsWwJm.css') ?>">
    <link rel="stylesheet" href="<?= $asset('assets/css/giao_dien.css') ?>">
    <link rel="stylesheet" href="<?= $asset('assets/css/don_hang.css') ?>">
    <?php if ($ordersLayout): ?><script defer src="<?= $url('assets/js/don_hang.js') ?>"></script><?php endif ?>
    <script defer src="<?= $asset('assets/js/thanh_ben.js') ?>"></script>
    <?php if ($planningLayout): ?>
        <script defer src="<?= $asset('assets/js/lap_ke_hoach.js') ?>"></script>
    <?php endif ?>
    <?php if ($pagePath === 'materials/issues'): ?>
        <script defer src="<?= $asset('assets/js/xuat_nguyen_lieu.js') ?>"></script>
    <?php endif ?>
    <script defer src="<?= $asset('assets/js/bieu_mau.js') ?>"></script>
</head>
<body class="wms-app wms-web-shell" data-idle-expires-at="<?= $e($principal->idleExpiresAt ?? '') ?>"
    data-absolute-expires-at="<?= $e($principal->absoluteExpiresAt ?? '') ?>" data-login-url="<?= $url('login') ?>">
    <a href="#wms-main" class="sr-only focus:not-sr-only">Bỏ qua menu, đến nội dung</a>
    <button class="workflow-sidebar-backdrop" type="button" aria-label="Đóng menu điều hướng" hidden></button>
    <?php require __DIR__ . '/thanh_ben.php'; ?>
    <div class="wms-web-body">
        <header class="wms-header sticky top-0 z-30 flex items-center justify-between gap-2 px-3 py-2 sm:px-4 lg:px-6">
            <button type="button" class="wms-button wms-menu-toggle wms-button--ghost wms-button--icon" aria-label="Mở menu điều hướng" aria-controls="wms-navigation" aria-expanded="false" hidden><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h16"/></svg></button>
            <div class="min-w-0 flex-1"><h1 class="wms-page-title text-lg leading-tight sm:text-2xl sm:leading-8"><?= $e($title) ?></h1><?php if ($pagePath === 'dashboard'): ?><p class="text-xs text-slate-500 hidden sm:block">Tồn kho, cảnh báo và biến động trong phạm vi được cấp</p><?php endif ?></div>
            <div class="flex shrink-0 items-center gap-2 orders-header-tools">
                <?php if ($ordersLayout): ?><form class="orders-header-search" action="<?= $url('orders') ?>" method="get">
                    <input type="search" name="q" class="wms-input" placeholder="Tìm kiếm đơn hàng" aria-label="Tìm kiếm đơn hàng" maxlength="100">
                </form><?php endif ?>
                <?php if ($searchScopes !== []): ?>
                    <details class="wms-header-search">
                        <summary class="wms-button wms-button--ghost wms-button--icon" aria-label="Tìm kiếm"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg><span class="wms-header-search-text">Tìm kiếm</span></summary>
                        <form method="get" action="<?= $url('') ?>" class="wms-header-search-panel space-y-3" role="search" aria-label="Tìm trong hệ thống">
                            <h2 class="font-semibold">Tìm trong hệ thống</h2>
                            <label class="block text-sm">Phạm vi
                                <select class="wms-input" name="timPhamVi" required>
                                    <?php foreach ($searchScopes as $scopePath => $scopeLabel): ?>
                                        <option value="<?= $e($scopePath) ?>" <?= '/' . $pagePath === $scopePath ? 'selected' : '' ?>><?= $e($scopeLabel) ?></option>
                                    <?php endforeach ?>
                                </select>
                            </label>
                            <label class="block text-sm">Từ khóa
                                <input type="search" class="wms-input" name="q" required maxlength="100" placeholder="Mã chứng từ, mã hoặc tên hàng">
                            </label>
                            <button type="submit" class="wms-button wms-button--primary">Tìm</button>
                        </form>
                    </details>
                <?php endif ?>
                <?php if ($noticeBell): ?>
                    <details class="wms-notice-bell" data-notice-bell data-account="<?= $e($principal->accountId ?? '') ?>">
                        <summary class="wms-button wms-button--ghost wms-button--icon" aria-label="Cảnh báo kho">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9M10.3 21a1.94 1.94 0 0 0 3.4 0"/></svg>
                            <span class="wms-notice-count" data-notice-count hidden></span>
                        </summary>
                        <div class="wms-notice-panel">
                            <p class="font-semibold">Cảnh báo kho</p>
                            <?php if ($warehouseNotices === null): ?>
                                <p role="alert" class="text-rose-700">Không tải được cảnh báo kho.</p>
                            <?php elseif ($noticeRows === []): ?>
                                <p class="text-slate-600">Không có cảnh báo trong phạm vi của bạn.</p>
                            <?php endif ?>
                            <ul class="wms-notice-list">
                                <?php foreach ($noticeRows as $notice): ?>
                                    <li data-notice-id="<?= $e($notice['id']) ?>" class="<?= $notice['danger'] ? 'wms-notice-danger' : '' ?>">
                                        <p class="font-medium"><?= $e($notice['badge'] . ' · ' . $notice['title']) ?></p>
                                        <p class="text-xs text-slate-600"><?= $e($notice['description']) ?></p>
                                    </li>
                                <?php endforeach ?>
                            </ul>
                            <a class="underline text-blue-700" href="<?= $url('reports?view=alerts') ?>">Xem báo cáo cảnh báo</a>
                        </div>
                    </details>
                <?php endif ?>
                <details class="orders-profile">
                    <summary class="wms-button wms-button--ghost" aria-label="Menu tài khoản">
                        <span class="wms-profile text-left text-xs"><strong class="block"><?= $e(preg_replace('/^demo\s+/i', '', $principal->displayName)) ?></strong><span><?= $e($principal->role) ?></span></span>
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
                    </summary>
            <form method="post" action="<?= $url('logout') ?>" class="orders-account-menu">
                <input type="hidden" name="_csrf" value="<?= $e($principal->csrfToken) ?>">
                <input type="hidden" name="_key" value="<?= $e($logoutKey) ?>">
                <button type="submit" class="wms-button">Đăng xuất</button>
            </form>
            </details></div>
        </header>
        <main class="wms-main space-y-5" id="wms-main" tabindex="-1">
            <?= $noiDung ?>
        </main>
    </div>
</body>
</html>
