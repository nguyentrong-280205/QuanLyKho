<?php
/*
 * Dựng danh sách lựa chọn cho một trường theo cấu hình (chuyển từ Fields.jsx).
 * Trả về null nếu trường không lấy lựa chọn từ danh mục.
 * $present: tên các trường cấp gốc đang có trong biểu mẫu (body, ui hoặc tham số đường dẫn).
 * $rowPresent: tên các trường cùng dòng đang có trong biểu mẫu.
 * Khi ô cha không có trong biểu mẫu nhưng giá trị cha đã biết (ví dụ params[id]), chỉ in lựa chọn của đúng cha đó
 * và không gắn data-parent.
 */
use Kho\BieuMauDong;
use Kho\SoLuongHienThi;
use Kho\TenThamChieuGiaoDien;

return static function (array $f, array $root, array $row, array $present, array $rowPresent = []) use ($lookups, $resource, $names): ?array {
    $type = $f['type'] ?? '';
    $field = $f['name'];
    $lookup = $f['lookup'] ?? null;
    if ($lookup === null && $type !== 'record-line') {
        return null;
    }
    $qty = static fn (mixed $value): string => SoLuongHienThi::dinhDang((string) ($value ?? ''));
    $text = static fn (mixed $value): string => is_scalar($value) ? (string) $value : '';
    $lotName = static function (mixed $id, bool $product = true, ?object $row = null) use ($names, $text): string {
        if ($text($id) === '') return '—';
        if ($row !== null && !empty($row->lotCode)) return (string) $row->lotCode;
        $resolved = $names?->resolve($product ? 'productLotId' : 'lotId', $id, $row ?? []);
        return $resolved === null || $resolved === 'Lô chưa có thông tin' ? '#' . $id : $resolved;
    };
    $items = $lookups[$lookup] ?? [];
    $kind = $resource['listParams']['kind'] ?? $text($root['kind'] ?? '');
    $parent = $rowParent = $alternate = '';
    $choices = [];
    $add = static function (string $value, string $label, string $group = '', string $rowGroup = '', bool $rework = false, array $copy = [], array $extra = []) use (&$choices): void {
        if ($value === '') return;
        $choices[] = compact('value', 'label', 'group', 'rowGroup', 'rework', 'copy', 'extra');
    };
    $passes = static function (object $item) use ($f): bool {
        foreach ($f['filter'] ?? [] as $key => $value) {
            if (($item->{$key} ?? null) !== $value) return false;
        }
        if (isset($f['dimension']) && !in_array($item->dimension ?? null, $f['dimension'], true)) return false;
        return true;
    };

    switch ($type) {
        case 'location':
        case 'multi-child':
            $parent = $f['parent'] ?? 'warehouseId';
            foreach ($items as $warehouse) {
                $rules = !empty($warehouse->materialLocationRulesEnabled);
                foreach ($warehouse->{$f['collection'] ?? 'locations'} ?? [] as $location) {
                    $locked = ($location->status ?? '') === 'LOCKED';
                    if ($locked && (($location->code ?? '') === 'VT_NVL_KHOITAO' || ($resource['endpoint'] ?? '') === '/receipts')) continue;
                    $add((string) $location->id, TenThamChieuGiaoDien::tenBanGhi($location) . (($location->status ?? '') === 'LOCKED' ? ' (đã khóa)' : ''),
                        (string) $warehouse->id, '', false, [],
                        $rules ? ['allowed-materials' => implode(' ', array_map('strval', $location->allowedMaterialIds ?? []))] : []);
                }
            }
            break;
        case 'child-select':
            $parent = $f['parent'];
            $materials = array_column($lookups['/lookups/materials'] ?? $lookups['/materials'] ?? [], null, 'id');
            foreach ($items as $item) {
                foreach ($item->{$f['collection']} ?? [] as $child) {
                    $name = $child->materialName ?? $child->productName ?? ($materials[$child->materialId ?? ''] ?? null)?->name
                        ?? (isset($child->productLotId) ? 'Lô ' . $lotName($child->productLotId) : 'Mặt hàng');
                    $amount = $child->purchaseRequiredBase ?? $child->requiredBase ?? $child->qtyRequired ?? $child->quantityBase ?? $child->remainingBase ?? null;
                    if (isset($child->lotCode) && $child->lotCode !== '') {
                        // Dòng yêu cầu trả: mã lô + thành phẩm thay cho "Lô #id".
                        $name = 'Lô ' . $child->lotCode . (isset($child->originalIssueLineName) ? ' — ' . $child->originalIssueLineName : '');
                    }
                    $labels = array_filter([
                        'productLotId' => $child->lotCode ?? null,
                        'unitId' => $child->unitName ?? null,
                    ], static fn ($v): bool => is_string($v) && $v !== '');
                    $add((string) $child->id, $name . ($amount === null ? '' : ' — ' . $qty($amount) . (isset($child->unitName) ? ' ' . mb_strtolower((string) $child->unitName, 'UTF-8') : '')),
                        (string) $item->id, '', false, BieuMauDong::giaTriCopy($f, $child),
                        $labels === [] ? [] : ['copy-labels' => json_encode($labels, JSON_UNESCAPED_UNICODE)]);
                }
            }
            break;
        case 'qc-source-line':
        case 'qc-source-lot':
            $parent = 'sourceId';
            $alternate = 'reworkBatchId';
            $rowParent = $type === 'qc-source-lot' ? 'sourceLineId' : '';
            foreach ($items as $item) {
                if (($item->kind ?? '') !== $f['sourceType']) continue;
                foreach ($item->lines ?? [] as $line) {
                    $line_ = $type === 'qc-source-line';
                    $add((string) ($line_ ? $line->id : ($line->lotId ?? '')),
                        ($line_ ? ($line->itemName ?? $line->materialName ?? $line->productName ?? 'Dòng ' . $line->id) : 'Lô ' . $lotName($line->lotId ?? '', $f['sourceType'] !== 'MATERIAL', $line))
                            . (isset($line->remainingBase) ? ' — còn kiểm ' . $qty($line->remainingBase) : ''),
                        (string) $item->id, $line_ ? '' : (string) $line->id, false, [],
                        isset($line->remainingBase) ? ['remaining' => (string) $line->remainingBase] : []);
                }
            }
            foreach ($lookups['/lookups/rework-batches'] ?? [] as $batch) {
                if (($batch->sourceQcType ?? '') !== $f['sourceType']) continue;
                $add((string) ($rowParent === '' ? $batch->id : $batch->lotId),
                    ($rowParent === '' ? 'Đợt tái xử lý ' . ($batch->code ?? $batch->id) : 'Lô ' . $lotName($batch->lotId, $f['sourceType'] !== 'MATERIAL', $batch))
                        . (isset($batch->remainingBase) ? ' — còn kiểm ' . $qty($batch->remainingBase) : ''),
                    (string) $batch->id, $rowParent === '' ? '' : (string) $batch->id, true, [],
                    isset($batch->remainingBase) ? ['remaining' => (string) $batch->remainingBase] : []);
            }
            break;
        case 'issue-line':
            $parent = 'sourceId';
            foreach ($items as $item) {
                if (($item->family ?? '') !== 'ISSUE' || ($item->kind ?? '') !== ($kind ?: 'SALE')) continue;
                foreach ($item->lines ?? [] as $line) {
                    $add((string) $line->id, implode(' — ', array_filter([$line->materialCode ?? $line->productCode ?? null,
                        $line->materialName ?? $line->productName ?? 'Chưa có tên mặt hàng'])) . ' — ' . $qty($line->quantityBase ?? '') . ' ' . ($line->unitName ?? ''),
                        (string) $item->id, '', false, ['unitId' => (string) ($line->unitId ?? '')]);
                }
            }
            break;
        case 'issue-source':
            foreach ($items as $item) {
                if (($item->family ?? '') === 'ISSUE' && ($item->kind ?? '') === ($kind ?: 'SALE')) {
                    $add((string) $item->id, (string) ($item->code ?? $item->id));
                }
            }
            break;
        case 'receipt-qc':
            $tenLoaiQc = ['PRODUCT' => 'QC thành phẩm', 'RETURN' => 'QC hàng trả', 'MATERIAL' => 'QC nguyên liệu'];
            foreach ($items as $item) {
                if (($item->family ?? '') !== 'RECEIPT') continue;
                // Chỉ QC còn hàng chờ: đạt còn chờ nhập / lỗi còn chờ tiếp nhận.
                $conDat = (string) ($item->remainingAcceptedBase ?? $item->acceptedBase ?? '0');
                $conLoi = (string) ($item->remainingRejectedBase ?? $item->rejectedBase ?? '0');
                $ok = $kind === 'REJECTED' ? bccomp($conLoi, '0', 6) > 0
                    : ($item->kind ?? '') === $kind && bccomp($conDat, '0', 6) > 0;
                if (!$ok) continue;
                if ($kind === 'REJECTED' && ($item->sourceQcType ?? '') === 'MATERIAL') continue; // NL không đạt trả NCC khi giao
                $lot = $lotName($item->lotId ?? '', ($item->lotKind ?? '') !== 'MATERIAL', $item);
                // Dòng tóm tắt kết quả QC hiện dưới ô chọn (bieu_mau.js: data-qc-summary).
                $dv = isset($item->unitName) && $item->unitName !== '' ? ' ' . mb_strtolower((string) $item->unitName, 'UTF-8') : '';
                $tomTatQc = implode(' · ', array_filter([
                    isset($item->inspectedBase) && is_numeric($item->inspectedBase) ? 'Lượng kiểm ' . $qty($item->inspectedBase) . $dv : null,
                    'Đạt ' . $qty($item->acceptedBase ?? '0') . $dv,
                    'Không đạt ' . $qty($item->rejectedBase ?? '0') . $dv
                        . (($item->sourceQcType ?? '') === 'MATERIAL' && bccomp((string) ($item->rejectedBase ?? '0'), '0', 6) > 0 ? ' (đã trả nhà cung cấp khi giao)' : ''),
                    $kind === 'REJECTED' ? 'Lỗi còn chờ tiếp nhận ' . $qty($conLoi) . $dv : 'Đạt còn chờ nhập ' . $qty($conDat) . $dv,
                ]));
                // Hàng lỗi: hiện mọi loại QC (ghi rõ loại), Loại QC nguồn tự điền theo lựa chọn (data-source-qc-type).
                $add((string) $item->id, ($kind === 'REJECTED' ? ($tenLoaiQc[$item->sourceQcType ?? ''] ?? 'QC') : 'QC') . ' ' . $item->id . ' — lô ' . $lot
                    . ($kind === 'REJECTED' ? ' — lỗi còn chờ tiếp nhận ' . $qty($conLoi) . ' (lỗi ' . $qty($item->rejectedBase ?? '0') . ')'
                        : ' — còn chờ nhập ' . $qty($conDat) . ' (đạt ' . $qty($item->acceptedBase ?? '0') . ')'),
                    '', '', false,
                    BieuMauDong::giaTriCopy($f, $item), ['item-id' => (string) ($item->itemId ?? ''), 'source-qc-type' => (string) ($item->sourceQcType ?? ''),
                        'qc-summary' => $tomTatQc,
                        'copy-labels' => json_encode(['lotId' => $lot, 'lotKind' => TenThamChieuGiaoDien::nhan($item->lotKind ?? ''),
                            'unitId' => (string) ($item->unitName ?? $item->unitId ?? ''),
                            'packagingVersionId' => isset($item->packagingLabel) ? $item->packagingLabel . ' (theo lô — nhập theo ' . mb_strtolower((string) ($item->unitName ?? 'đơn vị cơ sở'), 'UTF-8') . ')' : 'Không dùng — nhập theo đơn vị cơ sở'], JSON_UNESCAPED_UNICODE)]);
            }
            break;
        case 'delivery-line':
            $parent = 'orderId';
            foreach ($items as $delivery) {
                foreach ($delivery->lines ?? [] as $line) {
                    $add((string) $line->id, 'Giao ' . ($delivery->code ?? $line->id) . ' — lô ' . $lotName($line->productLotId ?? '', true, $line)
                        . ' — đã giao ' . $qty($line->quantityDeliveredBase ?? '0'),
                        (string) ($delivery->orderId ?? ''), '', false, BieuMauDong::giaTriCopy($f, $line),
                        // Ô tự điền hiển thị mã phiếu xuất + thành phẩm và mã lô thay cho ID nội bộ.
                        ['copy-labels' => json_encode([
                            'originalIssueLineId' => trim(($delivery->issueCode ?? '') . ' — ' . ($line->issueLineName ?? 'Thành phẩm'), ' —'),
                            'productLotId' => $lotName($line->productLotId ?? '', true, $line),
                        ], JSON_UNESCAPED_UNICODE),
                            // Khung "Số lượng đã nhận" của dòng trả hàng (bieu_mau.js).
                            'delivered' => (string) ($line->quantityDeliveredBase ?? '0'),
                            'return-requested' => (string) ($line->quantityReturnRequestedBase ?? '0')]);
                }
            }
            break;
        case 'record-line':
            $valueKey = $f['valueKey'] ?? 'id';
            foreach ((array) (($root['_record'] ?? null)?->{$f['collection'] ?? 'lines'} ?? []) as $line) {
                $add((string) ($line->{$valueKey} ?? ''), 'Lô ' . $lotName($line->productLotId ?? '', true, $line)
                    . ' — đã xuất ' . $qty($line->quantityDispatchedBase ?? '0') . ' — đã giao ' . $qty($line->quantityDeliveredBase ?? '0'));
            }
            break;
        case 'stock-balance':
            $parent = 'warehouseId';
            foreach ($items as $item) {
                if (($item->qualityBucket ?? 'DAT') !== 'DAT') continue;
                $add((string) $item->id, ($item->itemName ?? 'Mặt hàng') . ' — ' . ($item->lotCode ?? '#' . ($item->lotId ?? ''))
                    . ' — ' . ($names?->resolve('locationId', $item->locationId ?? '', $item) ?? $item->locationId ?? '')
                    . ' — khả dụng ' . $qty($item->available ?? '0') . (!empty($item->expiresOn) ? ' — HSD ' . $item->expiresOn : ''),
                    (string) ($item->warehouseId ?? ''), '', false, BieuMauDong::giaTriCopy($f, $item));
            }
            break;
        default:
            if (isset($f['filterFrom'])) {
                [$itemKey, $rootKey] = [array_key_first($f['filterFrom']), reset($f['filterFrom'])];
                $parent = $rootKey;
            }
            if (isset($f['filterLocalFrom'])) {
                [$localKey, $rowKey] = [array_key_first($f['filterLocalFrom']), reset($f['filterLocalFrom'])];
                $rowParent = $rowKey;
            }
            if (!empty($f['productBaseUnit'])) $parent = 'containerType';
            $packaging = !empty($f['productUnits']) ? BieuMauDong::quyCach($lookups) : [];
            if (!empty($f['productUnits'])) $rowParent = 'productId';
            $special = $field === 'productLotId' && $resource['endpoint'] === '/product-requests';
            if ($special) $parent = 'planLineId';
            if ($field === 'unitCode') $parent = 'containerType';
            foreach ($items as $item) {
                if (!is_object($item) || !$passes($item)) continue;
                // Yêu cầu nhập thành phẩm: chỉ phân công mà xưởng đã xác nhận nhận nguyên liệu (giữ lại giá trị đang lưu khi sửa).
                if ($field === 'planLineId' && $resource['endpoint'] === '/product-requests' && ($item->materialsReceived ?? true) === false
                    && (string) ($item->id ?? '') !== $text($root['planLineId'] ?? '')) continue;
                // Phân công đã báo hoàn thành đủ sản lượng thì không còn gì để lập yêu cầu mới.
                if ($field === 'planLineId' && $resource['endpoint'] === '/product-requests' && isset($item->remainingCompletedBase)
                    && bccomp((string) $item->remainingCompletedBase, '0', 6) <= 0
                    && (string) ($item->id ?? '') !== $text($root['planLineId'] ?? '')) continue;
                if (isset($itemKey) && !isset($item->{$itemKey})) continue;
                if ($lookup === '/lookups/allocation-sources' && isset($itemKey) && ($item->family ?? 'RECEIPT') !== 'RECEIPT') continue;
                $value = (string) ($item->{$f['valueKey'] ?? 'id'} ?? '');
                $group = $rowGroup = '';
                if (isset($itemKey)) $group = (string) ($item->{$itemKey} ?? '');
                if ($field === 'unitCode') {
                    $group = match ($item->code ?? '') { 'BOTTLE' => 'PET GLASS', 'CAN' => 'CAN', 'PACK', 'CARTON', 'PALLET' => 'PET GLASS CAN', default => null };
                    if ($group === null) continue;
                }
                if (isset($localKey)) $rowGroup = (string) ($item->{$localKey} ?? '');
                if (!empty($f['productBaseUnit'])) {
                    $group = match ($item->code ?? '') { 'CAN' => 'CAN', 'BOTTLE' => 'PET GLASS', default => null };
                    if ($group === null) continue;
                }
                if ($packaging !== []) {
                    $products = [];
                    foreach ($packaging as $pack) {
                        if ($pack->current && $pack->unitId === $value) $products[$pack->productId] = true;
                    }
                    if ($products === []) continue;
                    $rowGroup = implode(' ', array_keys($products));
                }
                $label = match (true) {
                    $lookup === '/lookups/allocation-sources' && ($item->family ?? '') === 'RECEIPT' => 'QC ' . $item->id . ' — lô '
                        . $lotName($item->lotId ?? '', ($item->lotKind ?? '') !== 'MATERIAL', $item) . ' — không đạt ' . $qty($item->rejectedBase ?? '0'),
                    $lookup === '/inventory' => ($item->itemName ?? 'Mặt hàng') . ' — ' . ($item->lotCode ?? '#' . ($item->lotId ?? ''))
                        . ' — ' . ($names?->resolve('locationId', $item->locationId ?? '', $item) ?? '') . ' — ' . $qty($item->onHand ?? $item->available ?? ''),
                    in_array($lookup, ['/material-assignment-options', '/receipt-assignment-options'], true) => (string) ($item->name ?? $item->displayName ?? $item->id),
                    $lookup === '/lookups/count-members' => (string) ($item->displayName ?? $item->username ?? $item->name ?? $item->id),
                    default => TenThamChieuGiaoDien::tenBanGhi($item, (string) $value),
                };
                if ($special) {
                    foreach ($lookups['/lookups/plan-lines'] ?? [] as $line) {
                        if (($line->productId ?? null) === ($item->itemId ?? $item->productId ?? null)) $add($value, $label, (string) $line->id);
                    }
                    continue;
                }
                $extra = [];
                if (isset($item->shelfLifeDays)) $extra['shelf-life'] = (string) $item->shelfLifeDays;
                // Yêu cầu nhập thành phẩm: sản lượng còn lại của phân công để form tự điền ô Sản lượng hoàn thành (bieu_mau.js).
                if ($field === 'planLineId' && $resource['endpoint'] === '/product-requests' && isset($item->remainingCompletedBase)) {
                    $extra['remaining-completed'] = (string) $item->remainingCompletedBase;
                    $extra['planned-completed'] = (string) ($item->qtyBase ?? '');
                    $extra['unit-name'] = (string) ($item->unitName ?? '');
                }
                if (isset($item->baseUnitId)) {
                    $extra['base-unit'] = (string) $item->baseUnitId;
                    foreach ($lookups['/lookups/units'] ?? [] as $unit) {
                        if ((string) $unit->id === (string) $item->baseUnitId) $extra['base-unit-name'] = (string) $unit->name;
                    }
                }
                $add($value, $label, $group, $rowGroup, false, BieuMauDong::giaTriCopy($f, $item), $extra);
            }
    }

    // Cha cố định phía server: ô cha không có trong biểu mẫu.
    if ($parent !== '' && !in_array($parent, $present, true)) {
        $known = $text($root[$parent] ?? '');
        if ($known !== '' || $type === 'child-select') {
            $choices = array_values(array_filter($choices, static fn (array $choice): bool => in_array($known, explode(' ', $choice['group']), true)));
        }
        $parent = '';
        $alternate = '';
    }
    if ($rowParent !== '' && !in_array($rowParent, $rowPresent, true)) {
        $known = $text($row[$rowParent] ?? '');
        if ($known !== '') {
            $choices = array_values(array_filter($choices, static fn (array $choice): bool => in_array($known, explode(' ', $choice['rowGroup']), true)));
        }
        $rowParent = '';
    }
    return compact('choices', 'parent', 'rowParent', 'alternate');
};
