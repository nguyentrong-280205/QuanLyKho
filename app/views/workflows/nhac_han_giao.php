<section id="nhac-han-giao" class="wms-panel space-y-3 p-4" aria-labelledby="nhac-han-giao-title">
    <h2 class="wms-section-title" id="nhac-han-giao-title">Nhắc hạn giao thành phẩm</h2>
    <p class="text-sm">Xưởng đã nhận đủ nguyên liệu. Hãy hoàn thành sản phẩm trước ngày giao, rồi lập yêu cầu nhập thành phẩm để chuyển QC.</p>
    <ul class="space-y-2">
        <?php foreach ($productRequestReminders as $reminder): ?>
            <?php
            $days = $reminder->daysRemaining;
            $deadline = match (true) {
                $days < 0 => 'Quá hạn ' . abs($days) . ' ngày',
                $days === 0 => 'Giao hôm nay',
                default => 'Còn ' . $days . ' ngày',
            };
            $createUrl = $url('product-requests?' . http_build_query([
                'op' => 'productRequests.create',
                'planLineId' => $reminder->plan_line_id,
            ]));
            ?>
            <li class="flex flex-wrap items-center justify-between gap-3 rounded-lg px-3 py-2 <?= $days <= 0 ? 'orders-danger' : 'workflow-warning' ?>">
                <div class="space-y-1">
                    <strong class="block"><?= $e($reminder->product_name) ?> · <?= $e(Kho\SoLuongHienThi::dinhDang((string) $reminder->qty_base)) ?> <?= $e($reminder->unit_name) ?></strong>
                    <p class="text-sm"><?= $e($reminder->order_code) ?> · <?= $e($reminder->plan_code) ?> · <?= $e($reminder->workshop_name) ?></p>
                    <p class="text-sm">Giao ngày <?= $e($reminder->dueLabel) ?> · <?= $e($deadline) ?></p>
                </div>
                <a class="wms-button wms-button--primary" data-workflow-open href="<?= $createUrl ?>">Lập yêu cầu nhập</a>
            </li>
        <?php endforeach ?>
    </ul>
</section>
