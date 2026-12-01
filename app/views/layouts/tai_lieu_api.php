<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Tài liệu API · WMS Nhà Máy</title>
    <link rel="stylesheet" href="<?= $url('assets/index-TbTsWwJm.css') ?>">
    <link rel="stylesheet" href="<?= $url('assets/css/giao_dien.css') ?>">
</head>
<body class="wms-app">
<main class="wms-main space-y-5">
    <h1 class="wms-section-title">Tài liệu API quản lý kho</h1>
    <a href="<?= $url('api/v1/openapi.json') ?>" class="wms-button">Mở hợp đồng OpenAPI JSON</a>
    <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white">
        <table class="wms-table responsive-records">
            <thead><tr><th scope="col">Phương thức</th><th scope="col">Đường dẫn</th><th scope="col">Thao tác</th><th scope="col">Quyền</th></tr></thead>
            <tbody>
                <?php foreach ($paths as $path => $methods): ?>
                    <?php foreach ($methods as $verb => $operation): ?>
                        <tr><td data-label="Phương thức"><?= $e(strtoupper($verb)) ?></td>
                            <td data-label="Đường dẫn"><code><?= $url('api/v1' . $path) ?></code></td>
                            <td data-label="Thao tác"><?= $e($operation->summary ?? $operation->operationId) ?></td>
                            <td data-label="Quyền"><?= $e(implode(', ', $operation->{'x-permissions'} ?? [])) ?></td></tr>
                    <?php endforeach ?>
                <?php endforeach ?>
            </tbody>
        </table>
    </div>
</main>
</body>
</html>
