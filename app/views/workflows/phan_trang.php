<?php if (isset($meta->total, $meta->page, $meta->pageSize)): ?>
<nav class="flex flex-wrap items-center justify-between gap-2 border-t border-slate-200 px-3 py-2 text-sm text-slate-600" aria-label="Phân trang">
    <span>Tổng <?= $e($meta->total) ?> bản ghi</span>
    <div class="flex items-center gap-3">
        <?php if ($meta->page > 1): ?><a class="wms-button wms-button--icon" aria-label="Trang trước" href="<?= $workflowUrl(['op' => $selection, 'page' => $meta->page - 1] + $query) ?>">‹</a>
        <?php else: ?><button class="wms-button wms-button--icon" type="button" aria-label="Trang trước" disabled>‹</button><?php endif ?>
        <span>Trang <?= $e($meta->page) ?></span>
        <?php if ($meta->page * $meta->pageSize < $meta->total): ?><a class="wms-button wms-button--icon" aria-label="Trang sau" href="<?= $workflowUrl(['op' => $selection, 'page' => $meta->page + 1] + $query) ?>">›</a>
        <?php else: ?><button class="wms-button wms-button--icon" type="button" aria-label="Trang sau" disabled>›</button><?php endif ?>
    </div>
</nav>
<?php endif ?>
