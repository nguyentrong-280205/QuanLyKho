<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Đăng nhập · WMS Nhà Máy</title>
    <link rel="icon" href="<?= $url('assets/favicon.svg') ?>">
    <link rel="stylesheet" href="<?= $url('assets/index-TbTsWwJm.css') ?>">
    <link rel="stylesheet" href="<?= $url('assets/css/giao_dien.css') ?>">
    <script defer src="<?= $url('assets/js/dang_nhap.js') ?>"></script>
</head>
<body>
<main class="login-page">
    <section class="login-panel" aria-labelledby="login-title">
        <div class="login-shell">
            <header class="login-brand">
                <span class="login-brand-icon" aria-hidden="true"><?= $icons['box'] ?></span>
                <div><p class="login-brand-name">WMS Nhà Máy</p><p class="login-brand-description">Quản lý kho toàn diện</p></div>
            </header>
            <h1 id="login-title">Đăng nhập hệ thống</h1>
            <p class="login-intro">Vui lòng nhập thông tin tài khoản để tiếp tục.</p>
            <form class="login-form" method="post" action="<?= $url('login') ?>">
                <input type="hidden" name="_csrf" value="<?= $e($csrf) ?>">
                <div class="login-field">
                    <label for="username"><?= $icons['user'] ?>Tên đăng nhập</label>
                    <input id="username" name="username" value="<?= $e($username) ?>" autocomplete="username" autocapitalize="none" placeholder="Nhập tên đăng nhập" spellcheck="false" maxlength="100" required>
                </div>
                <div class="login-field">
                    <label for="password"><?= $icons['lock'] ?>Mật khẩu</label>
                    <div class="login-password">
                        <input id="password" name="password" type="password" autocomplete="current-password" placeholder="Nhập mật khẩu" required>
                        <button type="button" class="login-password-toggle" aria-controls="password" aria-label="Hiện mật khẩu" hidden>
                            <span data-show><?= $icons['eye'] ?></span><span data-hide hidden><?= $icons['eyeOff'] ?></span>
                        </button>
                    </div>
                </div>
                <label class="login-remember" hidden><input type="checkbox" name="remember" value="1" <?= $remember ? 'checked' : '' ?>> Ghi nhớ tên đăng nhập</label>
                <?php if ($message !== null): ?><p role="alert" class="login-error"><?= $e($message) ?></p><?php endif ?>
                <button type="submit" class="login-submit"><?= $icons['login'] ?><span>Đăng nhập</span></button>
            </form>
            <footer class="login-help"><?= $icons['info'] ?><p>Liên hệ quản trị viên nếu bạn cần hỗ trợ tài khoản.</p></footer>
        </div>
    </section>
    <section class="login-hero" aria-labelledby="login-topic" style="--login-warehouse-photo: url('<?= $url('assets/login-warehouse-vDwUy1NM.webp') ?>')">
        <header class="login-hero-brand">
            <?= $icons['boxes'] ?>
            <div><p class="login-brand-name">WMS Nhà Máy</p><p class="login-brand-description">Hệ thống quản lý kho</p></div>
        </header>
        <h2 id="login-topic">Hệ thống quản lý kho cho nhà máy sản xuất nước ngọt đóng chai/lon</h2>
    </section>
</main>
</body>
</html>
