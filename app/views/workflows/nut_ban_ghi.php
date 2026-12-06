<?php
$buttons = [];
$recordId = $row->id ?? null;
$recordStatus = $row->status ?? '';
$hasDelete = false;
$materialIssue = $pagePath === 'materials/issues' && $resource['endpoint'] === '/issues';
if ($recordId !== null) {
    if ($readId !== null && !$showDetail) {
        $buttons[] = [$readId, 'Chi tiết', 'secondary', []];
    }
    foreach ($allowed as $operationId => [$route, $method, , $label]) {
        // "Tiếp nhận phiếu" hiện ngay ở danh sách (và trong chi tiết) để nhân viên duyệt nhanh.
        if ($materialIssue && $operationId !== 'issues.cancel' && $operationId !== 'issues.postMaterial') {
            continue;
        }
        if ($route === $resource['endpoint'] . '/{id}' && $method === 'PUT'
            && $recordStatus !== 'LOCKED'
            && !($operationId === 'productLots.update' && ($row->hasHistory ?? false))
            && (empty($resource['document']) || in_array($recordStatus, $resource['editableStates'] ?? [], true))) {
            $buttons[] = [$operationId, 'Sửa', 'secondary', []];
        }
        if ($route === $resource['endpoint'] . '/{id}' && $method === 'DELETE') {
            $buttons[] = [$recordStatus === 'NHAP' ? $operationId : null, 'Xóa', 'danger', []];
            $hasDelete = true;
        }
        if ($route === $resource['endpoint'] . '/{id}/lock' && $recordStatus === 'ACTIVE') {
            $buttons[] = [$operationId, 'Khóa', 'danger', []];
        }
        if ($route === $resource['endpoint'] . '/{id}/unlock' && $recordStatus === 'LOCKED') {
            $buttons[] = [$operationId, 'Mở khóa', 'secondary', []];
        }
        if ($route === '/warehouses/{id}/locations' && $method === 'GET') {
            $buttons[] = [$operationId, 'Vị trí', 'secondary', []];
        }
        foreach ($resource['actions'] ?? [] as $action) {
            if ($route !== $resource['endpoint'] . '/{id}/' . $action['name']
                || $method !== 'POST' || !in_array($recordStatus, $action['states'] ?? [], true)
                || ($operationId === 'plans.cancel' && !($row->canCancel ?? false))
                || ($materialIssue && $action['name'] === 'cancel' && !empty($row->postedAt))
                || !in_array($action['permission'], $principal->permissions, true)) {
                continue;
            }
            $tone = match (true) {
                ($action['decision'] ?? '') === 'REJECT', $action['name'] === 'cancel' => 'danger',
                preg_match('/^(confirm|submit|post-|execute|resolve|cutoff|decision)/', $action['name']) === 1 => 'primary',
                default => 'secondary',
            };
            // Thao tác cần xem nội dung trước (reviewFirst): ở danh sách chỉ mở chi tiết; nút xác nhận/từ chối nằm trong chi tiết.
            if (!$showDetail && !empty($action['reviewFirst']) && $readId !== null) {
                $buttons[] = [$readId, $action['label'], $tone, []];
                continue;
            }
            $buttons[] = [$operationId, $action['label'], $tone, array_intersect_key($action, ['decision' => true])];
        }
    }
    // Đợt giao hàng không có thao tác xóa → không hiện nút Xóa mờ.
    if (!$materialIssue && !empty($resource['document']) && $readId !== null && !$hasDelete && !in_array($resource['endpoint'], ['/deliveries', '/production-plans'], true)) {
        array_splice($buttons, $showDetail ? 0 : 1, 0, [[null, 'Xóa', 'danger', []]]);
    }
}
/* Phiếu nhập thành phẩm / nhập hàng trả đạt QC (gửi thẳng cho nhân viên được giao): quản lý chỉ còn Chi tiết, Xóa (= hủy phiếu);
   nhân viên được giao: Xác nhận đã nhập kho. Yêu cầu ngày 01/12/2026. */
if ($resource['endpoint'] === '/receipts' && in_array($resource['listParams']['kind'] ?? '', ['FINISHED', 'RETURN', 'REJECTED', 'MATERIAL'], true)) {
    $theoOp = [];
    foreach ($buttons as $button) {
        if ($button[0] !== null) $theoOp[$button[0]] = $button;
    }
    $buttons = array_values(array_filter([
        isset($readId, $theoOp[$readId]) ? $theoOp[$readId] : null,
        // Phiếu nhập nguyên liệu lập theo cách cũ (chưa gửi nhân viên): Sửa → chọn nhân viên → lưu là gửi đi.
        ($resource['listParams']['kind'] ?? '') === 'MATERIAL' && isset($theoOp['receipts.updateAllocation'])
            ? ['receipts.updateAllocation', 'Sửa / chọn nhân viên', 'secondary', []] : null,
        isset($theoOp['receipts.cancel']) ? ['receipts.cancel', 'Xóa', 'danger', []] : null,
        isset($theoOp['receipts.postMaterial']) ? $theoOp['receipts.postMaterial'] : null,
        isset($theoOp['receipts.postProduct']) ? $theoOp['receipts.postProduct'] : null,
        isset($theoOp['receipts.postReturn']) ? $theoOp['receipts.postReturn'] : null,
        isset($theoOp['receipts.postRejected']) ? $theoOp['receipts.postRejected'] : null,
    ]));
}
/* Phiếu xuất thành phẩm giao hàng: chỉ giữ Chi tiết, Xóa (hủy phiếu, trả tồn đang giữ), Xác nhận (chọn nhân viên giao hàng)
   và với nhân viên được giao: Giao hàng thành công. Yêu cầu ngày 01/12/2026. */
if ($resource['endpoint'] === '/issues' && ($resource['listParams']['kind'] ?? '') === 'SALE') {
    $theoOp = [];
    foreach ($buttons as $button) {
        if ($button[0] !== null) $theoOp[$button[0]] = $button;
    }
    $buttons = array_values(array_filter([
        isset($readId, $theoOp[$readId]) ? $theoOp[$readId] : null,
        isset($theoOp['issues.updateAllocation']) ? ['issues.updateAllocation', 'Sửa', 'secondary', []] : null,
        isset($theoOp['issues.cancel']) ? ['issues.cancel', 'Xóa', 'danger', []] : null,
        isset($theoOp['issues.confirmAllocation']) ? ['issues.confirmAllocation', 'Xác nhận', 'primary', []] : null,
        isset($theoOp['issues.postSale']) ? ['issues.postSale', 'Giao hàng thành công', 'primary', []] : null,
    ]));
}
/* Yêu cầu cấp nguyên liệu chờ xưởng xác nhận: nút xác nhận đã nhận nguyên liệu ngay ở danh sách (lần xuất chưa xác nhận đầu tiên). */
if ($resource['endpoint'] === '/material-requests' && !$showDetail && !empty($row->pendingReceiptIssueId)
    && isset($allowed['materialRequests.confirmReceipt'])) {
    $buttons[] = ['materialRequests.confirmReceipt', 'Xác nhận đã nhận nguyên liệu', 'primary', ['issueId' => (string) $row->pendingReceiptIssueId]];
}
?>
<div class="flex flex-wrap items-center gap-2 sm:min-w-max">
    <?php foreach ($buttons as [$op, $text, $tone, $extra]): ?>
        <?php $class = 'wms-button orders-action ' . ($tone === 'primary' ? 'wms-button--primary' : 'orders-' . $tone); ?>
        <?php $icon = Kho\BieuTuong::ve(match ($text) { 'Chi tiết' => 'Eye', 'Sửa' => 'Pencil', 'Xóa' => 'Trash', 'Khóa', 'Mở khóa' => 'Lock', 'Vị trí' => 'MapPin', default => 'Check' }, 14); ?>
        <?php if ($op === null): ?>
            <button type="button" class="<?= $e($class) ?>" disabled><?= $icon ?><?= $e($text) ?></button>
        <?php else: ?>
            <a class="<?= $e($class) ?>" data-workflow-open href="<?= $workflowUrl(['op' => $op, 'id' => $recordId, 'version' => $row->version ?? ''] + $extra + $listQuery) ?>"><?= $icon ?><?= $e($text) ?></a>
        <?php endif ?>
    <?php endforeach ?>
</div>
