<?php
$workshop = in_array('materialRequests.create', $principal->permissions, true);
$groups = require __DIR__ . '/muc_dieu_huong.php';
$queues = Kho\ViecChoXuLy::choNguoiDung($principal);
$queryUrl = static function (string $path, array $query) use ($url): string {
    $fragment = $query['#'] ?? '';
    unset($query['#']);
    return $url($path . ($query === [] ? '' : '?' . http_build_query($query)) . ($fragment === '' ? '' : '#' . $fragment));
};
?>
<aside id="wms-navigation" class="wms-web-sidebar" aria-label="Menu nghiệp vụ"
    data-work-count-url="<?= $url('/work-queue-counts') ?>">
    <div class="wms-sidebar-brand">
        <span class="wms-sidebar-mark" aria-hidden="true"><svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2"><path d="m12 2 9 5v10l-9 5-9-5V7l9-5ZM3 7l9 5 9-5M12 12v10"/></svg></span>
        <a href="<?= $url('') ?>" class="font-bold text-slate-900">WMS Nhà Máy<small class="orders-brand-caption">Quản lý kho toàn diện</small></a>
        <button type="button" class="wms-button wms-button--icon orders-collapse" data-orders-collapse aria-label="Thu gọn menu" aria-expanded="true"><svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 4h18v16H3zM9 4v16m7-12-3 4 3 4"/></svg></button>
        <button type="button" class="wms-button wms-button--icon workflow-sidebar-close" aria-label="Đóng menu điều hướng" hidden>×</button>
    </div>
    <nav aria-label="Điều hướng">
        <?php foreach ($groups as $group): ?>
            <?php $links = array_filter($group, static fn (array $item): bool =>
                ($item[0] === '/' || (bool) array_intersect($item[3], $principal->permissions))
                && ($item[0] !== '/production-plans' || !$workshop)
                && ($item[0] !== '/workshop-assignments' || $workshop)); ?>
            <?php if ($links === []) { continue; } ?>
            <?php
            // Gom các mục liền nhau có cùng tên nhóm (phần tử thứ 5) thành một khối có tiêu đề.
            $blocks = [];
            foreach ($links as $item) {
                $section = $item[4] ?? '';
                $last = count($blocks) - 1;
                if ($last >= 0 && $blocks[$last]['section'] === $section) {
                    $blocks[$last]['items'][] = $item;
                } else {
                    $blocks[] = ['section' => $section, 'items' => [$item]];
                }
            }
            ?>
            <?php foreach ($blocks as $block): ?>
            <ul class="<?= $block['section'] === '' ? '' : 'wms-nav-section' ?>">
                <?php if ($block['section'] !== ''): ?>
                    <li class="wms-nav-section-title"><?= $e($block['section']) ?></li>
                <?php endif ?>
                <?php foreach ($block['items'] as $item): ?>
                    <?php
                    [$path, $label, $icon] = $item;
                    if ($block['section'] !== '') {
                        $label = $item[5] ?? $label;
                    }
                    $badge = array_map(static fn (array $q): array => [
                        'href' => $queryUrl($path, $q[3]),
                        'label' => $q[4],
                    ], $queues[$path] ?? []);
                    ?>
                    <li class="<?= $badge === [] ? '' : 'wms-nav-with-count' ?>"><a href="<?= $url($path) ?>" <?= $path === '/' . $pagePath ? 'aria-current="page"' : '' ?>>
                        <span class="orders-nav-icon"><?= Kho\BieuTuong::ve($icon, 20) ?></span>
                        <span><?= $e($label) ?></span>
                    </a>
                    <?php if ($badge !== []): ?>
                        <a class="wms-nav-count" href="<?= $url($path) ?>" data-work-menu="<?= $e($path) ?>"
                            data-work-queues="<?= $e(json_encode($badge, JSON_THROW_ON_ERROR)) ?>" hidden></a>
                    <?php endif ?>
                    </li>
                <?php endforeach ?>
            </ul>
            <?php endforeach ?>
        <?php endforeach ?>
    </nav>
</aside>
