<?php
$lines = is_array($values['lines'] ?? null) && $values['lines'] !== [] ? array_values($values['lines']) : [[]];
$catalog = [];
foreach ($products as $product) {
    $catalog[(string) $product->id] = array_map(static fn ($pack) => (object) [
        'id' => $pack->id, 'unitId' => $pack->unitId,
        'unitName' => $unitNames[(string) $pack->unitId] ?? $pack->unitCode ?? $pack->unitId,
        'baseName' => mb_strtolower($unitNames[(string) $product->baseUnitId] ?? 'đơn vị cơ sở', 'UTF-8'),
        'revision' => $pack->revision, 'unitsPerPack' => $pack->unitsPerPack,
        'effectiveFrom' => substr((string) ($pack->effectiveFrom ?? ''), 0, 10),
    ], $product->packaging);
}
?>
<?php if ($editing): ?><input type="hidden" name="body[expectedVersion]" value="<?= $e($values['expectedVersion'] ?? $detail->version) ?>">
<p class="text-sm text-slate-600">Chỉnh sửa nội dung đơn nháp rồi bấm Lưu thay đổi. Đơn vẫn ở trạng thái Nháp cho tới khi bạn bấm Đặt hàng.</p><?php else: ?>
<p class="text-sm text-slate-600"><?= $completeProfile
    ? 'Thông tin giao hàng đã được điền từ hồ sơ. Bạn có thể sửa cho đơn này, hoặc cập nhật hồ sơ để dùng cho các đơn sau.'
    : 'Hãy bổ sung các mục giao hàng còn thiếu. Thông tin đã lưu được tự điền.' ?></p><?php endif ?>
<p class="text-sm"><a class="underline text-blue-700" href="<?= $url('profile') ?>">Cập nhật hồ sơ của tôi</a></p>
<p class="text-sm text-slate-600">Ngày giao sớm nhất là <?= $e(implode('/', array_reverse(explode('-', $earliest)))) ?> (sau 7 ngày).</p>
<label class="orders-field">Ngày giao dự kiến *
    <input type="date" class="wms-input" name="body[dueDate]" min="<?= $e($earliest) ?>" value="<?= $e($values['dueDate'] ?? '') ?>" required>
</label>
<label class="orders-field">Địa chỉ giao hàng *
    <textarea class="wms-input" name="body[deliveryAddress]" maxlength="1000" required><?= $e($values['deliveryAddress'] ?? '') ?></textarea>
</label>
<label class="orders-field">Người nhận *
    <input class="wms-input" name="body[recipient]" maxlength="255" value="<?= $e($values['recipient'] ?? '') ?>" required>
</label>
<label class="orders-field">Điện thoại nhận hàng *
    <input type="tel" class="wms-input" name="body[recipientPhone]" maxlength="32" value="<?= $e($values['recipientPhone'] ?? '') ?>" required>
</label>
<fieldset class="orders-lines">
    <legend>Mặt hàng đặt</legend>
    <div data-order-lines data-next="<?= count($lines) ?>">
        <?php foreach ($lines as $index => $line): ?><?php require __DIR__ . '/dong_hang.php'; ?><?php endforeach ?>
    </div>
    <template id="order-line-template"><?php $index = '__INDEX__'; $line = []; require __DIR__ . '/dong_hang.php'; ?></template>
    <button type="button" class="wms-button" data-add-order-line><?= $icon('plus') ?>Thêm dòng</button>
</fieldset>
<script type="application/json" id="order-packaging"><?= json_encode($catalog, JSON_THROW_ON_ERROR | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?></script>
