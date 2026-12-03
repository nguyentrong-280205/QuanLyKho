<?php
$extraActions = array_filter($allowed, static function (array $entry, string $id) use ($resource, $detail, $buttons, $selection): bool {
    [$path, $verb, $op] = $entry;
    if ($id === $selection || $path === $resource['endpoint']) {
        return false;
    }
    // Endpoint tra cứu nhân viên chỉ phục vụ ô chọn trong form; phiếu xuất bán chỉ giữ nút Chi tiết/Xóa/Xác nhận (yêu cầu 01/12/2026).
    if (in_array($id, ['receiptAssignments.options', 'issueAssignments.options'], true)
        || ($resource['endpoint'] === '/issues' && ($resource['listParams']['kind'] ?? '') === 'SALE')
        || ($resource['endpoint'] === '/receipts' && in_array($resource['listParams']['kind'] ?? '', ['FINISHED', 'RETURN', 'REJECTED', 'MATERIAL'], true))) {
        return false;
    }
    if (in_array($id, ['plans.queue', 'plans.planningContext'], true)
        || ($id === 'productLots.update' && ($detail->hasHistory ?? false))) {
        return false;
    }
    $primaryDetail = $path === $resource['endpoint'] . '/{id}' && $verb === 'GET';
    if ($primaryDetail || ($detail === null && str_contains($path, '{id}')
        && str_starts_with($path, $resource['endpoint'] . '/{id}'))) {
        return false;
    }
    if ($detail !== null && !empty($resource['document'])) {
        $recordAction = $resource['endpoint'] . '/{id}';
        if ($path === $recordAction && in_array($verb, ['PUT', 'DELETE'], true)) {
            return false;
        }
        if ($verb === 'POST' && $path === $recordAction . '/' . basename($path)
            && in_array(basename($path), array_column($resource['actions'] ?? [], 'name'), true)) {
            return false;
        }
        if ($resource['endpoint'] === '/stocktakes'
            && in_array($id, ['stocktakes.submitCount', 'variances.verify', 'adjustments.decide'], true)) {
            return false;
        }
    }
    foreach ($detail === null ? [] : $buttons as [$buttonId]) {
        if ($buttonId === $op->operationId) {
            return false;
        }
    }
    return true;
}, ARRAY_FILTER_USE_BOTH);
?>
<?php if ($extraActions !== []): ?>
    <div class="flex flex-wrap items-center gap-2">
        <?php foreach ($extraActions as $opId => [$operationPath, $verb, $operation, $name]): ?>
            <?php
            $link = ['op' => $opId];
            if ($contextId !== null && str_starts_with($operationPath, $resource['endpoint'] . '/{id}')) {
                $link['id'] = $contextId;
                if (isset($detail->version)) {
                    $link['version'] = $detail->version;
                }
            }
            if ($contextId !== null && $opId === 'evidence.create') {
                $link[$resource['endpoint'] === '/stocktakes' ? 'stocktakeId' : 'issueId'] = $contextId;
                $link['warehouseId'] = $detail->warehouseId ?? '';
            }
            ?>
            <a href="<?= $workflowUrl($link + $listQuery) ?>" class="wms-button" data-workflow-open><?= $e($name) ?></a>
        <?php endforeach ?>
    </div>
<?php endif ?>
