<?php
$workflowUrl = static fn (array $query = []): string => $url($pagePath . ($query + $choices === []
    ? '' : '?' . http_build_query($query + $choices, '', '&', PHP_QUERY_RFC3986)));
$enumLabel = static fn (mixed $value): string => isset($presentation) && $presentation instanceof Kho\HopDongBieuMau
    ? $presentation->value($value) : Kho\TenThamChieuGiaoDien::nhan($value);
$schemaInput = static function (string $name, array $schema, mixed $value, bool $required = false) use ($e, $enumLabel): void {
    $requiredAttr = $required ? ' required' : '';
    $choices = $schema['options'] ?? $schema['enum'] ?? null;
    if (($schema['type'] ?? '') === 'boolean') {
        $choices = ['true' => 'Có', 'false' => 'Không'];
        $value = is_bool($value) ? ($value ? 'true' : 'false') : $value;
    } elseif (is_array($choices) && !isset($schema['options'])) {
        $choices = array_combine($choices, array_map($enumLabel, $choices));
    }
    if ($choices !== null) {
        ?><select name="<?= $e($name) ?>" class="wms-input"<?= $requiredAttr ?>>
            <option value=""><?= $e($schema['emptyLabel'] ?? 'Chọn') ?></option>
            <?php foreach ($choices as $option => $label): ?>
                <option value="<?= $e($option) ?>" <?= (string) $option === (string) $value ? 'selected' : '' ?>><?= $e($label) ?></option>
            <?php endforeach ?>
        </select><?php
        return;
    }
    if (($schema['uiType'] ?? null) === 'textarea') {
        ?><textarea name="<?= $e($name) ?>" class="wms-input" rows="3"<?= $requiredAttr ?><?= isset($schema['maxLength']) ? ' maxlength="' . (int) $schema['maxLength'] . '"' : '' ?>><?= $e($value ?? '') ?></textarea><?php
        return;
    }
    $dateFormat = $schema['format'] ?? '';
    $decimal = ($schema['uiType'] ?? '') === 'decimal';
    if ($decimal) {
        $value = Kho\SoLuongHienThi::dinhDang((string) ($value ?? ''));
    }
    $type = match ($dateFormat) {
        'date' => 'date',
        'date-time' => str_starts_with($name, 'body[') ? 'datetime-local' : 'text',
        default => $name === 'q' ? 'search' : 'text',
    };
    if ($type === 'datetime-local' && is_string($value) && $value !== '') {
        try {
            $timezone = new DateTimeZone('Asia/Ho_Chi_Minh');
            $value = (new DateTimeImmutable($value, $timezone))->setTimezone($timezone)->format('Y-m-d\TH:i:s');
        } catch (Exception) {
            $value = '';
        }
    }
    // minToday: chỉ chọn từ ngày hôm nay (giờ Việt Nam) trở đi.
    $minAttr = '';
    if (!empty($schema['minToday']) && in_array($type, ['date', 'datetime-local'], true)) {
        $homNay = (new DateTimeImmutable('today', new DateTimeZone('Asia/Ho_Chi_Minh')))->format('Y-m-d');
        $minAttr = ' min="' . $e($type === 'date' ? $homNay : $homNay . 'T00:00:00') . '" title="Chỉ chọn từ ngày hôm nay trở đi"';
    }
    ?><input name="<?= $e($name) ?>" class="wms-input" type="<?= $e($type) ?>" value="<?= $e($value ?? '') ?>"<?= $minAttr ?>
        <?= $type === 'date' && !empty($schema['nativePicker']) ? 'data-native-date-picker' : '' ?>
        <?= $type === 'datetime-local' ? 'data-workflow-datetime step="1"' : '' ?>
        <?= $decimal ? 'data-workflow-decimal pattern="(?:[0-9]+|[0-9]{1,3}(?:\.[0-9]{3})+)(?:,[0-9]{1,6})?"' : '' ?>
        <?= $decimal || in_array($schema['type'] ?? '', ['integer', 'number'], true) ? 'inputmode="decimal"' : '' ?>
        <?= $requiredAttr ?><?= isset($schema['maxLength']) ? ' maxlength="' . (int) $schema['maxLength'] . '"' : '' ?>><?php
};
$heading = static fn (string $field): string => $presentation->label($field);
