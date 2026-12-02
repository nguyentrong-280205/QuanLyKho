<?php
declare(strict_types=1);

return [
    [
        ['/', 'Trang chủ', 'Home', []],
        ['/dashboard', 'Tổng quan kho', 'LayoutDashboard', ['reports.read']],
        ['/orders', 'Đơn hàng', 'FileText', ['orders.read', 'orders.confirm']],
        ['/production-plans', 'Kế hoạch sản xuất', 'Calendar', ['plans.create', 'plans.read', 'plans.decide']],
        ['/workshop-assignments', 'Phân công xưởng', 'Users', ['plans.read']],
        ['/purchases', 'Đơn mua nguyên liệu', 'FileText', ['purchases.read', 'purchases.decide']],
        ['/material-requests', 'Yêu cầu cấp nguyên liệu', 'FileText', ['materialRequests.read']],
        ['/product-requests', 'Yêu cầu nhập thành phẩm', 'FileText', ['productRequests.read']],
    ],
    [
        ['/materials/catalog', 'Danh mục nguyên liệu', 'Boxes', ['materials.read']],
        ['/finished-goods/catalog', 'Danh mục thành phẩm', 'PackageCheck', ['products.read']],
        ['/materials/receipts', 'Nhập kho nguyên liệu', 'Download', ['receipts.postMaterial', 'receipts.allocate']],
        ['/materials/issues', 'Xuất kho nguyên liệu', 'Upload', ['issues.postMaterial', 'issues.allocate']],
        ['/materials/qc', 'QC nguyên liệu', 'ShieldCheck', ['materialQc.read', 'materialQc.write']],
        ['/material-deliveries', 'Giao nguyên liệu từ NCC', 'Download', ['receipts.postMaterial', 'materialQc.read', 'receipts.allocate']],
    ],
    [
        ['/finished-goods/receipts', 'Nhập kho thành phẩm', 'PackageCheck', ['receipts.postProduct', 'receipts.allocate']],
        ['/finished-goods/issues', 'Xuất kho thành phẩm', 'PackageMinus', ['issues.postSale', 'issues.allocate']],
        ['/inventory-counts', 'Kiểm kê kho', 'ClipboardCheck', ['stocktakes.create', 'stocktakes.count', 'stocktakes.confirm', 'variances.verify', 'adjustments.decide']],
        ['/finished-goods/qc', 'QC thành phẩm', 'ShieldCheck', ['productQc.read', 'productQc.write']],
        ['/deliveries', 'Giao hàng thành công', 'PackageCheck', ['deliveries.confirm', 'returnRequests.create']],
    ],
    [
        ['/lots', 'Lô hàng', 'Boxes', ['productLots.read', 'materialLots.read']],
        ['/storage-locations', 'Vị trí lưu kho', 'MapPin', ['warehouses.read']],
        ['/reports', 'Báo cáo & Cảnh báo', 'BarChart3', ['reports.read']],
        ['/inventory', 'Tra cứu tồn và sổ kho', 'Boxes', ['inventory.search']],
        ['/reports/alert-rules', 'Cấu hình cảnh báo', 'BarChart3', ['reports.configureAlerts']],
    ],
    [
        ['/returns/requests', 'Yêu cầu trả hàng', 'FileText', ['returnRequests.create', 'returnReceptions.post', 'unknownReturns.resolve']],
        ['/returns/receptions', 'Tiếp nhận hàng trả', 'Download', ['returnReceptions.post', 'returnQc.read']],
        ['/returns/qc', 'QC hàng trả', 'ShieldCheck', ['returnQc.read', 'returnQc.write']],
        ['/returns/receipts', 'Nhập hàng trả đạt', 'PackageCheck', ['receipts.allocate', 'receipts.postReturn']],
        ['/returns/unidentified', 'Hàng chưa định danh', 'Boxes', ['returnReceptions.post', 'unknownReturns.resolve']],
        ['/returns/rejected-receipts', 'Tiếp nhận hàng lỗi', 'Download', ['receipts.allocate', 'dispositions.execute', 'receipts.postReturn']],
        ['/returns/dispositions', 'Xử lý lỗi / tái xử lý', 'ClipboardCheck', ['dispositions.create', 'dispositions.execute', 'dispositions.decide']],
        ['/users', 'Người dùng', 'User', []],
    ],
];
