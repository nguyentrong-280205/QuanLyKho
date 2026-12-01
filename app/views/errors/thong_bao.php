<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $e($statusCode) ?> · WMS Nhà Máy</title>
    <link rel="stylesheet" href="<?= $url('assets/index-TbTsWwJm.css') ?>">
    <link rel="stylesheet" href="<?= $url('assets/css/giao_dien.css') ?>">
</head>
<body class="wms-app">
<main class="wms-main">
    <section class="wms-web-card space-y-5">
        <h1 class="wms-section-title"><?= $e($statusCode) ?></h1>
        <p role="alert"><?= $e($displayMessage) ?></p>
        <a class="wms-button" href="<?= $url('') ?>">Về trang chủ</a>
    </section>
</main>
</body>
</html>
