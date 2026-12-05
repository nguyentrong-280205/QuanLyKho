<?php
require __DIR__ . '/duong_dan.php';
$sending = $selection === 'materialRequests.submit';
$sendingProduct = $selection === 'productRequests.submit'; // gửi yêu cầu nhập TP sang QC: chỉ xác nhận, không nhập lý do
$postingProduct = in_array($selection, ['receipts.postProduct', 'receipts.postReturn', 'receipts.postRejected', 'receipts.postMaterial'], true); // nhân viên được giao xác nhận đã nhập kho → ghi sổ, cộng tồn
$qcConfirm = in_array($selection, ['productQc.confirm', 'materialQc.confirm', 'returnQc.confirm'], true); // chốt biên bản QC: không nhập lý do
$accepting = $selection === 'issues.postMaterial';
$stocktakeConfirm = $selection === 'stocktakes.confirm';
$stocktakeSubmit = $selection === 'stocktakes.submitCount';
$count = $stocktakeSubmit ? (array_column($record->counts ?? [], null, 'id')[$params['countId'] ?? ''] ?? null) : null;
$countCanSubmit = $count !== null && $count->status === 'NHAP'
    && (string) $count->scopeGeneration === (string) $record->scopeGeneration
    && (string) ($count->counterId ?? '') === (string) $principal->accountId;
$receivingMaterial = $selection === 'materialRequests.confirmReceipt';
$delivery = $receivingMaterial ? (array_column($record->deliveries ?? [], null, 'id')[$values['issueId'] ?? ''] ?? null) : null;
$saleIssue = ($resource['listParams']['kind'] ?? '') === 'SALE' && $resource['endpoint'] === '/issues';
$saleDelete = $saleIssue && $selection === 'issues.cancel';      // Xóa phiếu xuất bán = hủy, trả tồn đang giữ (lý do ghi tự động)
$saleConfirm = $saleIssue && $selection === 'issues.confirmAllocation'; // chọn nhân viên giao hàng → giữ tồn → gửi nhân viên
$saleDeliver = $saleIssue && $selection === 'issues.postSale';        // nhân viên: giao hàng thành công → trừ tồn
$staffOptions ??= [];
$receiptDelete = $selection === 'receipts.cancel'; // Xóa phiếu nhập TP / hàng trả = hủy, giải phóng phần QC (lý do ghi tự động)
$cancelling = $selection === 'issues.cancel' && !$saleDelete;
$adjusting = $selection === 'adjustments.decide';
$cancellingPlan = $selection === 'plans.cancel';
$reject = ($values['decision'] ?? null) === 'REJECT';
[$heading, $read, $allowedStates, $recordLabel, $question, $submitLabel] = match (true) {
    $sending => ['Xác nhận gửi yêu cầu', 'materialRequests.read', ['NHAP'], 'Phiếu yêu cầu',
        'Bạn có muốn gửi yêu cầu cấp nguyên liệu này cho quản lý kho?', 'Xác nhận gửi'],
    $sendingProduct => ['Xác nhận gửi yêu cầu', 'productRequests.read', ['NHAP'], 'Phiếu yêu cầu',
        'Bạn có muốn gửi yêu cầu nhập thành phẩm này cho bộ phận QC kiểm tra?', 'Xác nhận gửi'],
    $postingProduct => [match ($selection) { 'receipts.postReturn' => 'Xác nhận đã nhập hàng trả đạt QC', 'receipts.postRejected' => 'Xác nhận đã nhập hàng lỗi vào kho', 'receipts.postMaterial' => 'Xác nhận đã nhập kho nguyên liệu', default => 'Xác nhận đã nhập kho thành phẩm' }, 'receipts.read', ['DA_XAC_NHAN'], 'Phiếu nhập',
        $selection === 'receipts.postMaterial'
            ? 'Bạn xác nhận đã đưa đủ nguyên liệu QC đạt vào đúng vị trí ở Kho nguyên liệu theo phiếu này? Sau khi xác nhận, tồn kho nguyên liệu được cộng ngay và phiếu chuyển Hoàn thành.'
            : ($selection === 'receipts.postRejected'
            ? 'Bạn xác nhận đã đưa đủ hàng lỗi vào đúng vị trí ở Kho hàng lỗi theo phiếu này? Sau khi xác nhận, hàng được ghi vào tồn hàng lỗi (không bán được) để chờ phương án xử lý.'
            : ($selection === 'receipts.postReturn'
            ? 'Bạn xác nhận đã chuyển đủ hàng trả đạt QC vào đúng vị trí theo phiếu này? Sau khi xác nhận, hàng chuyển từ cách ly sang tồn đạt (bán được) và phiếu chuyển Hoàn thành.'
            : 'Bạn xác nhận đã đưa đủ hàng vào đúng vị trí theo phiếu này? Sau khi xác nhận, tồn kho thành phẩm được cộng ngay và phiếu chuyển Hoàn thành.')),
        'Xác nhận đã nhập kho'],
    $qcConfirm => ['Xác nhận kết quả QC', strtok($selection, '.') . '.read', ['NHAP'], 'Biên bản QC',
        $selection === 'materialQc.confirm'
            ? 'Sau khi xác nhận, kết quả đạt/không đạt được chốt và không sửa được nữa. Phần nguyên liệu đạt được gửi cho quản lý kho để lập phiếu nhập kho nguyên liệu. Phần không đạt không nhập kho: trả trực tiếp cho bên giao hàng mang về nhà cung cấp, đơn mua được mở lại để nhà cung cấp giao bù.'
            : 'Sau khi xác nhận, kết quả đạt/không đạt được chốt và không sửa được nữa. Phần đạt chuyển sang lập phiếu nhập kho, phần không đạt chuyển sang tiếp nhận hàng lỗi.',
        'Xác nhận kết quả QC'],
    $receivingMaterial => ['Xác nhận đã nhận nguyên liệu', 'materialRequests.read', ['DANG_CAP', 'HOAN_THANH'], 'Phiếu yêu cầu',
        'Bạn xác nhận xưởng đã nhận đủ nguyên liệu của phiếu xuất này?', 'Xác nhận đã nhận'],
    $stocktakeSubmit => ['Gửi lượt đếm', 'stocktakes.read', ['DANG_DEM'], 'Phiếu kiểm kê',
        'Bạn có muốn gửi kết quả lượt đếm này?', 'Gửi lượt đếm'],
    $stocktakeConfirm => ['Xác nhận kiểm kê', 'stocktakes.read', ['CHO_XAC_NHAN'], 'Phiếu kiểm kê',
        'Bạn có muốn xác nhận kết quả kiểm kê của phiếu này?', 'Xác nhận kiểm kê'],
    $accepting => ['Xác nhận tiếp nhận phiếu', 'issues.read', ['DA_XAC_NHAN'], 'Phiếu xuất',
        'Xác nhận sẽ ghi sổ xuất, trừ tồn kho theo số lượng trên phiếu và chuyển phiếu cho xưởng xác nhận đã nhận nguyên liệu.', 'Xác nhận tiếp nhận'],
    $cancelling => ['Xác nhận hủy phiếu xuất', 'issues.read',
        array_column($resource['actions'], 'states', 'name')['cancel'] ?? [], 'Phiếu xuất',
        'Hủy phiếu sẽ giải phóng lượng tồn còn giữ của phiếu này.', 'Xác nhận hủy'],
    $receiptDelete => ['Xóa phiếu nhập', 'receipts.read', array_column($resource['actions'], 'states', 'name')['cancel'] ?? [], 'Phiếu nhập',
        'Phiếu sẽ bị hủy (trạng thái Đã hủy, vẫn lưu lịch sử). Tồn kho không thay đổi vì phiếu chưa ghi sổ; phần QC đạt được trả lại để lập phiếu nhập khác.', 'Xóa phiếu'],
    $saleDelete => ['Xóa phiếu xuất', 'issues.read', array_column($resource['actions'], 'states', 'name')['cancel'] ?? [], 'Phiếu xuất',
        'Phiếu sẽ bị hủy (trạng thái Đã hủy, vẫn lưu lịch sử) và lượng tồn đang giữ cho phiếu được trả lại kho.', 'Xóa phiếu'],
    $saleConfirm => ['Xác nhận và gửi nhân viên giao hàng', 'issues.read', ['DA_PHAN_BO'], 'Phiếu xuất',
        'Chọn nhân viên giao hàng. Sau khi xác nhận, hệ thống giữ tồn cho phiếu và gửi yêu cầu đến nhân viên được chọn.', 'Xác nhận'],
    $saleDeliver => ['Xác nhận giao hàng thành công', 'issues.read', ['DA_XAC_NHAN'], 'Phiếu xuất',
        'Bạn xác nhận đã xuất kho và giao đủ hàng cho khách theo phiếu này? Tồn kho của lô thành phẩm sẽ bị trừ ngay.', 'Giao hàng thành công'],
    $adjusting && $reject => ['Từ chối điều chỉnh tồn', 'stocktakes.read', ['DA_XAC_NHAN'], 'Phiếu kiểm kê',
        'Đề nghị sẽ được trả về cho quản lý kho xác minh và lập lại.', 'Từ chối'],
    $adjusting => ['Duyệt điều chỉnh tồn', 'stocktakes.read', ['DA_XAC_NHAN'], 'Phiếu kiểm kê',
        'Xác nhận duyệt đề nghị này? Hệ thống sẽ ghi sổ và tự động cập nhật tồn kho.', 'Duyệt'],
    $cancellingPlan => ['Xóa kế hoạch sản xuất', 'plans.read', ['CHO_DUYET', 'TU_CHOI'], 'Kế hoạch',
        'Bạn có muốn xóa kế hoạch này? Sản lượng của kế hoạch sẽ được đưa về đơn hàng để lập lại.', 'Xóa kế hoạch'],
    $reject => ['Từ chối kế hoạch sản xuất', 'plans.read', ['CHO_DUYET'], 'Kế hoạch', '', 'Xác nhận từ chối'],
    default => ['Xác nhận phê duyệt kế hoạch', 'plans.read', ['CHO_DUYET'], 'Kế hoạch',
        'Bạn có muốn phê duyệt kế hoạch này?', 'Xác nhận phê duyệt'],
};
$requiresReason = $reject || $cancelling;
$return = $workflowUrl(['op' => $read, 'id' => $record->id] + $listQuery);
$actionParams = $selection === 'plans.decide' || $adjusting ? ['decision' => $values['decision']] : [];
$action = $workflowUrl(['op' => $selection] + $actionParams + $listQuery);
ob_start();
?>
<dialog open class="wms-dialog workflow-dialog wms-planning-dialog" aria-labelledby="plan-decision-title" data-workflow-return="<?= $return ?>">
    <section class="wms-dialog-panel wms-planning-panel wms-plan-decision-panel space-y-4">
        <header class="wms-dialog-header">
            <h2 class="wms-section-title" id="plan-decision-title"><?= $e($heading) ?></h2>
            <a class="wms-button wms-button--ghost wms-button--icon" href="<?= $return ?>" data-workflow-close aria-label="Đóng">×</a>
        </header>
        <p><?= $e($recordLabel) ?> <strong class="break-all"><?= $e($record->code) ?></strong></p>
        <?php if ($adjusting): ?><p>Đề nghị <strong><?= $e($adjustment->code) ?></strong>
            · Lượng điều chỉnh <strong><?= $e(Kho\SoLuongHienThi::dinhDang((string) $adjustment->qtySigned)) ?></strong></p><?php endif ?>
        <?php if ($delivery !== null): ?><p>Phiếu xuất <strong class="break-all"><?= $e($delivery->code) ?></strong></p><?php endif ?>
        <?php if ($message !== null): ?>
            <p class="wms-notice wms-tone-danger" role="alert"><?= $e($message) ?></p>
        <?php endif ?>
        <?php if ($stale || !in_array($record->status, $allowedStates, true) || ($cancelling && !empty($record->postedAt))
            || ($cancellingPlan && !($record->canCancel ?? false))
            || ($adjusting && ($adjustment->status !== 'CHO_DUYET' || (string) $adjustment->proposerId === (string) $principal->accountId))
            || ($receivingMaterial && ($delivery === null || $delivery->receivedAt !== null)) || ($stocktakeSubmit && !$countCanSubmit)): ?>
            <?php if ($message === null): ?>
                <?php if ($stocktakeConfirm && $record->status === 'DANG_DEM'): ?>
                    <p>Hãy nộp lượt đếm trước khi xác nhận kiểm kê.</p>
                <?php elseif ($adjusting): ?>
                    <p>Đề nghị này không còn chờ quyết định hoặc bạn là người lập đề nghị.</p>
                <?php elseif ($stocktakeSubmit && ($count->status ?? null) === 'DA_NOP'): ?>
                    <p>Lượt đếm này đã được nộp. Hãy mở chi tiết biên bản để tiếp tục.</p>
                <?php elseif ($stocktakeSubmit): ?>
                    <p>Lượt đếm này không còn ở trạng thái có thể gửi.</p>
                <?php else: ?>
                    <p><?= $e($recordLabel) ?> này đã được xử lý.</p>
                <?php endif ?>
            <?php endif ?>
            <div class="wms-dialog-footer"><a class="wms-button" href="<?= $return ?>">Xem chi tiết hiện tại</a></div>
        <?php else: ?>
            <form method="post" action="<?= $action ?>" class="space-y-4">
                <input type="hidden" name="_csrf" value="<?= $e($principal->csrfToken) ?>">
                <input type="hidden" name="_key" value="<?= $e($keyToken) ?>">
                <input type="hidden" name="params[id]" value="<?= $e($params['id']) ?>">
                <?php if ($stocktakeSubmit): ?><input type="hidden" name="params[countId]" value="<?= $e($count->id) ?>"><?php endif ?>
                <input type="hidden" name="body[expectedVersion]" value="<?= $e($values['expectedVersion'] ?? $count->version ?? $record->version) ?>">
                <?php if ($accepting || $postingProduct || $saleDeliver): ?>
                    <input type="hidden" name="body[expectedAllocationVersion]" value="<?= $e($values['expectedAllocationVersion'] ?? $record->allocationVersion) ?>">
                <?php elseif ($receivingMaterial): ?>
                    <input type="hidden" name="body[issueId]" value="<?= $e($delivery->id) ?>">
                <?php elseif ($adjusting): ?>
                    <input type="hidden" name="context[stocktakeId]" value="<?= $e($record->id) ?>">
                    <input type="hidden" name="body[decision]" value="<?= $e($values['decision']) ?>">
                    <input type="hidden" name="body[scopeGeneration]" value="<?= $e($values['scopeGeneration']) ?>">
                <?php elseif ($selection === 'plans.decide'): ?>
                    <input type="hidden" name="body[decision]" value="<?= $e($values['decision']) ?>">
                <?php endif ?>
                <?php if ($saleDeliver): ?><input type="hidden" name="body[markDelivered]" value="true"><?php endif ?>
                <?php if ($saleDelete): ?><input type="hidden" name="body[reason]" value="Quản lý xóa phiếu xuất thành phẩm"><?php endif ?>
                <?php if ($receiptDelete): ?><input type="hidden" name="body[reason]" value="Quản lý xóa phiếu nhập kho"><?php endif ?>
                <?php if ($question !== ''): ?><p><?= $e($question) ?></p><?php endif ?>
                <?php if ($saleConfirm): ?>
                    <fieldset class="space-y-2">
                        <legend class="font-semibold">Nhân viên giao hàng *</legend>
                        <?php if ($staffOptions === []): ?>
                            <p class="wms-notice wms-tone-danger">Kho của phiếu chưa có nhân viên đang hoạt động có quyền xuất bán/giao hàng.</p>
                        <?php endif ?>
                        <?php $chosen = array_map('strval', (array) ($values['staffIds'] ?? $record->staffIds ?? [])); ?>
                        <?php foreach ($staffOptions as $staff): ?>
                            <label class="flex items-center gap-2">
                                <input type="checkbox" name="body[staffIds][]" value="<?= $e((string) $staff->id) ?>" <?= in_array((string) $staff->id, $chosen, true) ? 'checked' : '' ?>>
                                <?= $e((string) ($staff->name ?? $staff->id)) ?>
                            </label>
                        <?php endforeach ?>
                    </fieldset>
                <?php endif ?>
                <?php if ($requiresReason): ?>
                    <label for="workflow-confirm-reason" class="block font-semibold"><?= $cancelling ? 'Lý do hủy' : 'Lý do từ chối' ?></label>
                    <textarea class="wms-input" id="workflow-confirm-reason" name="body[reason]" rows="4" maxlength="1000" required autofocus><?= $e($values['reason'] ?? '') ?></textarea>
                <?php endif ?>
                <div class="wms-dialog-footer">
                    <a class="wms-button" href="<?= $return ?>" data-workflow-close <?= $requiresReason ? '' : 'autofocus' ?>><?= $cancelling ? 'Quay lại' : 'Hủy' ?></a>
                    <button type="submit" class="wms-button <?= $requiresReason || $cancellingPlan ? 'orders-action orders-danger' : 'wms-button--primary' ?>">
                        <?= $e($submitLabel) ?>
                    </button>
                </div>
            </form>
        <?php endif ?>
    </section>
</dialog>
<?php
$noiDung = (string) ob_get_clean();
require __DIR__ . '/../layouts/trang_web.php';
