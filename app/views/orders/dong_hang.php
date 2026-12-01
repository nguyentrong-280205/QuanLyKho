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
    <label class="orders-field">Phiên bản quy cách *
        <select class="wms-input" name="<?= $e($name) ?>[packagingVersionId]" data-order-pack required>
            <option value="">Chọn phiên bản quy cách</option>
            <?php foreach ($packs as $pack): ?>
                <?php if ((string) $pack->unitId !== ($line['unitId'] ?? '')) { continue; } ?>
                <option value="<?= $e($pack->id) ?>" <?= ($line['packagingVersionId'] ?? '') === (string) $pack->id ? 'selected' : '' ?>><?= $e($pack->unitName . ' × ' . $money($pack->unitsPerPack) . ' ' . $pack->baseName . ' — v' . $pack->revision) ?></option>
            <?php endforeach ?>
        </select>
    </label>
    <label class="orders-field">Số lượng theo đơn vị đặt *
        <input class="wms-input" name="<?= $e($name) ?>[quantity]" inputmode="decimal" value="<?= $e($line['quantity'] ?? '') ?>" data-order-quantity required>
        <small class="text-xs text-slate-500" data-order-conversion>Chọn quy cách và nhập số lượng quy đổi ra chai/lon nguyên.</small>
    </label>
    <button type="button" class="wms-button orders-action orders-danger" data-remove-order-line><?= $icon('trash') ?>Xóa dòng</button>
</div>
