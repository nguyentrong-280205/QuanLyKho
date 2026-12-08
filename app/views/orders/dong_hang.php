<?php
$line = is_array($line) ? $line : (array) $line;
$name = 'body[lines][' . $index . ']';
$packs = $catalog[$line['productId'] ?? ''] ?? [];
$units = [];
foreach ($packs as $pack) {
    $units[(string) $pack->unitId] = $pack->unitName ?? $pack->unitCode ?? $pack->unitId;
}
?>
<div class="orders-line" data-order-line>
    <label class="orders-field">Thành phẩm *
        <select class="wms-input" name="<?= $e($name) ?>[productId]" data-order-product required>
            <option value="">Chọn thành phẩm</option>
            <?php foreach ($products as $product): ?><option value="<?= $e($product->id) ?>" <?= ($line['productId'] ?? '') === (string) $product->id ? 'selected' : '' ?>><?= $e($product->name . ' · ' . $product->code) ?></option><?php endforeach ?>
        </select>
    </label>
    <label class="orders-field">Đơn vị đặt *
        <select class="wms-input" name="<?= $e($name) ?>[unitId]" data-order-unit required>
            <option value="">Chọn đơn vị đặt</option>
            <?php foreach ($units as $id => $label): ?><option value="<?= $e($id) ?>" <?= ($line['unitId'] ?? '') === (string) $id ? 'selected' : '' ?>><?= $e($label) ?></option><?php endforeach ?>
        </select>
    </label>
    <?php
    // Quy cách tự áp theo đơn vị: lấy phiên bản mới nhất đã có hiệu lực của đơn vị đã chọn.
    $chosenPack = null;
    $today = date('Y-m-d');
    foreach ($packs as $pack) {
        if ((string) $pack->unitId !== (string) ($line['unitId'] ?? '')) { continue; }
        $effective = substr((string) ($pack->effectiveFrom ?? ''), 0, 10);
        if ($effective !== '' && $effective > $today && $chosenPack !== null) { continue; }
        if ($chosenPack === null || (int) $pack->revision >= (int) $chosenPack->revision) { $chosenPack = $pack; }
    }
    ?>
    <div class="orders-field">Quy cách đóng gói
        <input type="hidden" name="<?= $e($name) ?>[packagingVersionId]" value="<?= $e($chosenPack->id ?? '') ?>" data-order-pack>
        <output class="wms-input" data-order-pack-label><?= $chosenPack ? $e($chosenPack->unitName . ' × ' . $money($chosenPack->unitsPerPack) . ' ' . $chosenPack->baseName . ' — v' . $chosenPack->revision) : 'Tự áp theo đơn vị đặt' ?></output>
    </div>
    <label class="orders-field">Số lượng theo đơn vị đặt *
        <input class="wms-input" name="<?= $e($name) ?>[quantity]" inputmode="decimal" value="<?= $e($line['quantity'] ?? '') ?>" data-order-quantity required>
        <small class="text-xs text-slate-500" data-order-conversion>Chọn đơn vị và nhập số lượng quy đổi ra chai/lon nguyên.</small>
    </label>
    <button type="button" class="wms-button orders-action orders-danger" data-remove-order-line><?= $icon('trash') ?>Xóa dòng</button>
</div>
