<?php
declare(strict_types=1);

$status = static fn (string $permission, string $endpoint, string $state, string $label, array $scope = []): array => [
    $permission, $endpoint, ['status' => $state, ...$scope], ['status' => $state], $label,
];
$receipt = static fn (string $permission, string $kind, string $state, string $label): array =>
    $status($permission, '/receipts', $state, $label, ['kind' => $kind]);
$issue = static fn (string $permission, string $kind, string $state, string $label): array =>
    $status($permission, '/issues', $state, $label, ['kind' => $kind]);
$qc = static fn (string $type, string $endpoint, string $kind, string $label): array => [
    $type . '.write', $endpoint, ['kind' => $kind], [], $label, 'qc',
];
$receiptSource = static fn (string $kind, string $label): array => [
    'receipts.allocate', '/lookups/allocation-sources', ['kind' => $kind], ['op' => 'receipts.allocate'], $label, 'receipt-source',
];

return [
    '/orders' => [
        $status('orders.confirm', '/orders', 'CHO_XAC_NHAN', 'đơn hàng khách đặt chờ giám đốc xác nhận'),
    ],
    '/production-plans' => [
        $status('plans.decide', '/production-plans', 'CHO_DUYET', 'kế hoạch sản xuất chờ duyệt'),
        ['plans.create', '/production-plans/pending-orders', [], ['op' => 'plans.create'], 'đơn hàng chờ lập kế hoạch', 'planning'],
    ],
    '/purchases' => [
        $status('purchases.decide', '/purchases', 'CHO_DUYET', 'đơn mua nguyên liệu chờ duyệt'),
        $status('purchases.submit', '/purchases', 'NHAP', 'đơn mua nguyên liệu chờ gửi duyệt'),
        ['purchases.create', '/production-plans/receiving-queue', ['audience' => 'PURCHASING'],
            ['op' => 'plans.queue', 'audience' => 'PURCHASING'], 'kế hoạch cần mua bổ sung nguyên liệu'],
    ],
    '/material-deliveries' => [
        ['receipts.postMaterial', '/lookups/approved-purchases', [], ['op' => 'materialDeliveries.create'],
            'đơn mua đã duyệt còn chờ giao nguyên liệu', 'purchase-source'],
    ],
    '/material-requests' => [
        ['materialRequests.create', '/lookups/plan-lines', ['purpose' => 'MATERIAL'], ['op' => 'materialRequests.create'],
            'phân công chờ lập yêu cầu cấp nguyên liệu', 'material-plan'],
        $status('materialRequests.submit', '/material-requests', 'NHAP', 'yêu cầu cấp nguyên liệu chờ gửi'),
        $status('materialRequests.submit', '/material-requests', 'CHO_XAC_NHAN_NGUYEN_LIEU', 'phiếu cấp nguyên liệu chờ xưởng xác nhận đã nhận'),
    ],
    '/product-requests' => [
        ['productRequests.create', '/product-requests', [], ['#' => 'nhac-han-giao'],
            'phân công cần hoàn thành trước hạn giao', 'product-deadline'],
        $status('productRequests.submit', '/product-requests', 'NHAP', 'yêu cầu nhập thành phẩm chờ gửi'),
    ],
    '/materials/issues' => [
        ['issues.allocate', '/material-assignments', ['pending' => 'true'], [], 'phiếu cấp nguyên liệu chờ điều phối'],
        $issue('issues.confirmAllocation', 'MATERIAL', 'DA_PHAN_BO', 'phiếu xuất nguyên liệu chờ gửi nhân viên'),
        $issue('issues.postMaterial', 'MATERIAL', 'DA_XAC_NHAN', 'phiếu xuất nguyên liệu chờ tiếp nhận'),
        $issue('issues.allocate', 'MATERIAL', 'HET_HAN', 'phiếu xuất nguyên liệu hết hạn giữ tồn'),
    ],
    '/finished-goods/issues' => [
        ['issues.allocate', '/lookups/allocation-sources', [], ['op' => 'issues.allocate'],
            'đơn hàng còn số lượng chờ xuất kho', 'sale-source'],
        $issue('issues.postSale', 'SALE', 'DA_XAC_NHAN', 'phiếu xuất thành phẩm chờ ghi sổ'),
        $issue('issues.confirmAllocation', 'SALE', 'DA_PHAN_BO', 'phiếu xuất thành phẩm chờ xác nhận phân bổ'),
        $issue('issues.allocate', 'SALE', 'HET_HAN', 'phiếu xuất thành phẩm hết hạn giữ tồn'),
    ],
    '/materials/receipts' => [
        $receiptSource('MATERIAL', 'nguyên liệu QC đạt chờ lập phiếu nhập kho'),
        $receipt('receipts.postMaterial', 'MATERIAL', 'DA_XAC_NHAN', 'phiếu nhập nguyên liệu được giao chờ nhập kho'),
        $receipt('receipts.confirmAllocation', 'MATERIAL', 'DA_PHAN_BO', 'phiếu nhập nguyên liệu chưa gửi nhân viên (bấm Sửa để chọn nhân viên)'),
    ],
    '/finished-goods/receipts' => [
        $receiptSource('FINISHED', 'biên bản QC thành phẩm chờ lập phiếu nhập'),
        $receipt('receipts.postProduct', 'FINISHED', 'DA_XAC_NHAN', 'phiếu nhập thành phẩm được giao chờ nhập kho'),
        $receipt('receipts.confirmAllocation', 'FINISHED', 'DA_PHAN_BO', 'phiếu nhập thành phẩm chờ xác nhận phân bổ'),
    ],
    '/returns/receipts' => [
        $receiptSource('RETURN', 'biên bản QC hàng trả chờ lập phiếu nhập'),
        $receipt('receipts.postReturn', 'RETURN', 'DA_XAC_NHAN', 'phiếu nhập hàng trả được giao chờ nhập kho'),
        $receipt('receipts.confirmAllocation', 'RETURN', 'DA_PHAN_BO', 'phiếu nhập hàng trả chờ xác nhận phân bổ'),
    ],
    '/returns/rejected-receipts' => [
        $receiptSource('REJECTED', 'biên bản QC có hàng lỗi chờ lập phiếu nhập'),
        $receipt('receipts.postReturn', 'REJECTED', 'DA_XAC_NHAN', 'phiếu nhập hàng lỗi được giao chờ nhập kho'),
        $receipt('receipts.confirmAllocation', 'REJECTED', 'DA_PHAN_BO', 'phiếu nhập hàng lỗi chờ xác nhận phân bổ'),
    ],
    '/materials/qc' => [
        $qc('materialQc', '/qc/materials', 'MATERIAL', 'phiếu nguồn chờ kiểm tra QC nguyên liệu'),
    ],
    '/finished-goods/qc' => [
        $qc('productQc', '/qc/products', 'PRODUCT', 'phiếu nguồn chờ kiểm tra QC thành phẩm'),
    ],
    '/returns/qc' => [
        $qc('returnQc', '/qc/returns', 'RETURN', 'phiếu nguồn chờ kiểm tra QC hàng trả'),
    ],
    '/deliveries' => [
        ['deliveries.confirm', '/deliveries', [], [], 'đợt giao hàng chờ xác nhận', 'delivery'],
    ],
    '/returns/receptions' => [
        ['returnReceptions.post', '/return-requests', [], ['op' => 'returnReceptions.post'],
            'yêu cầu trả hàng chờ tiếp nhận', 'return-source'],
    ],
    '/inventory-counts' => [
        ['stocktakes.count', '/stocktakes', [], ['status' => 'DANG_DEM'],
            'biên bản chờ kiểm đếm', 'stocktake-count'],
        $status('stocktakes.confirm', '/stocktakes', 'CHO_XAC_NHAN', 'biên bản kiểm kê chờ xác nhận'),
        ['variances.verify', '/stocktakes', [], [], 'biên bản có chênh lệch chờ xác minh', 'stocktake-variance'],
        ['adjustments.decide', '/stocktakes', [], [], 'biên bản có đề nghị điều chỉnh chờ duyệt', 'stocktake-adjustment'],
    ],
    '/returns/unidentified' => [
        $status('unknownReturns.resolve', '/unknown-returns', 'CACH_LY', 'phiếu hàng cách ly chờ định danh'),
    ],
    '/returns/dispositions' => [
        ['dispositions.create', '/lookups/allocation-sources', [], ['op' => 'dispositions.create'],
            'biên bản QC có hàng lỗi đã nhập kho chờ lập phương án', 'disposition-source'],
        $status('dispositions.create', '/dispositions', 'NHAP', 'phương án xử lý hàng lỗi chờ gửi duyệt'),
        $status('dispositions.decide', '/dispositions', 'CHO_DUYET', 'phương án xử lý hàng lỗi chờ duyệt'),
        $status('dispositions.execute', '/dispositions', 'DA_DUYET', 'phương án xử lý hàng lỗi chờ thực hiện'),
    ],
];
