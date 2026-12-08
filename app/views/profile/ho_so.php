<?php
$loi = [];
foreach ($fieldErrors as $error) {
    $loi[(string) ($error['field'] ?? '')] = (string) ($error['message'] ?? 'không hợp lệ');
}
ob_start();
?>
<div class="space-y-5 max-w-3xl">
    <?php if ($notice !== null): ?><p class="wms-notice wms-tone-success" role="status"><?= $e($notice) ?></p><?php endif ?>
    <?php if ($message !== null): ?><p class="wms-notice wms-tone-danger" role="alert" tabindex="-1"><?= $e($message) ?></p><?php endif ?>
    <section class="wms-panel p-5 space-y-4">
        <div>
            <h2 class="wms-section-title">Thông tin của bạn</h2>
            <p class="text-sm text-slate-600">Mã khách hàng <strong><?= $e($ho_so->code) ?></strong>. Thông tin dưới đây được điền sẵn vào form đặt hàng mới (người nhận, điện thoại, địa chỉ giao). Bạn vẫn có thể sửa riêng cho từng đơn; đơn đã tạo không bị đổi theo hồ sơ.</p>
            <p class="text-xs text-slate-500">Các tài khoản cùng một khách hàng dùng chung hồ sơ này.</p>
        </div>
        <form method="post" action="<?= $url('profile') ?>" class="space-y-4" id="ho-so-khach">
            <input type="hidden" name="_csrf" value="<?= $e($principal->csrfToken) ?>">
            <input type="hidden" name="_key" value="<?= $e($key) ?>">
            <input type="hidden" name="expectedVersion" value="<?= $e($form['version']) ?>">
            <label class="orders-field">Họ tên / Người nhận mặc định *
                <input class="wms-input" name="name" maxlength="255" value="<?= $e($form['name']) ?>" required>
                <?php if (isset($loi['name'])): ?><small class="text-xs text-red-700"><?= $e($loi['name']) ?></small><?php endif ?>
            </label>
            <label class="orders-field">Điện thoại *
                <input type="tel" class="wms-input" name="phone" maxlength="32" value="<?= $e($form['phone']) ?>" required>
                <small class="text-xs text-slate-500">8–32 ký tự: chữ số, khoảng trắng, + . ( ) -</small>
                <?php if (isset($loi['phone'])): ?><small class="text-xs text-red-700">Số điện thoại chưa hợp lệ.</small><?php endif ?>
            </label>
            <label class="orders-field">Email
                <input type="email" class="wms-input" name="email" maxlength="255" value="<?= $e($form['email']) ?>">
                <?php if (isset($loi['email'])): ?><small class="text-xs text-red-700">Email chưa hợp lệ.</small><?php endif ?>
            </label>
            <label class="orders-field">Địa chỉ giao hàng mặc định *
                <textarea class="wms-input" name="address" maxlength="1000" required><?= $e($form['address']) ?></textarea>
                <?php if (isset($loi['address'])): ?><small class="text-xs text-red-700"><?= $e($loi['address']) ?></small><?php endif ?>
            </label>
            <div class="wms-dialog-footer">
                <a class="wms-button" href="<?= $url('orders') ?>">Đến đơn hàng</a>
                <button type="submit" class="wms-button wms-button--primary">Lưu hồ sơ</button>
            </div>
        </form>
    </section>
</div>
<?php
$noiDung = (string) ob_get_clean();
require __DIR__ . '/../layouts/trang_web.php';
