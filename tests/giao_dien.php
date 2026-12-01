<?php
declare(strict_types=1);

require dirname(__DIR__) . '/core/bootstrap.php';

foreach (['index-TbTsWwJm.css', 'css/giao_dien.css', 'js/dang_nhap.js', 'js/thanh_ben.js', 'js/bieu_mau.js', 'favicon.svg'] as $asset) {
    if (!is_file(KHO_ROOT . '/public/assets/' . $asset)) {
        throw new RuntimeException('Thiếu tài nguyên giao diện ' . $asset);
    }
}
$rootUrl = getenv('APP_URL');
putenv('APP_URL=http://localhost/quanLyKho');
try {
    $login = Kho\GiaoDienController::hienThi('auth/dang_nhap', [
        'icons' => array_fill_keys(['box', 'boxes', 'user', 'lock', 'eye', 'eyeOff', 'login', 'info'], ''),
        'username' => 'a"<b', 'remember' => false, 'message' => null, 'csrf' => str_repeat('A', 43),
    ]);
    if (!str_contains($login->body, 'action="/quanLyKho/login"')
        || !str_contains($login->body, 'a&quot;&lt;b')
        || !str_contains($login->body, 'name="_csrf"')
        || str_contains($login->body, 'data-api-base=')) {
        throw new RuntimeException('Biểu mẫu PHP đăng nhập bị sai base path, escape hoặc CSRF.');
    }

    $router = new Kho\DinhTuyen();
    $auth = new Kho\XacThuc();
    (require KHO_ROOT . '/routes/web.php')($router, '/quanLyKho', $auth);
    $contract = new Kho\HopDongBieuMau();
    foreach (['/', '/dashboard', '/inventory', '/reports', '/materials/catalog', ...array_map(static fn (string $path): string => '/' . $path, array_keys($contract->routes()))] as $path) {
        $response = $router->xuLy(new Kho\YeuCau('GET', $path));
        if ($response->status !== 303 || $response->headers['Location'] !== '/quanLyKho/login') {
            throw new RuntimeException('Trang chưa chuyển về đăng nhập theo URL đang chạy: ' . $path);
        }
    }
    $api = json_decode(file_get_contents(KHO_ROOT . '/docs/api_contract.yaml'), false, 256, JSON_THROW_ON_ERROR);
    $permissions = [];
    $writes = [];
    foreach ($api->paths as $methods) {
        foreach ($methods as $verb => $operation) {
            $permissions = [...$permissions, ...($operation->{'x-permissions'} ?? [])];
            if ($verb !== 'get' && !preg_match('/^(auth|materials)\./', $operation->operationId)) {
                $writes[] = $operation->operationId;
            }
        }
    }
    $mapped = [];
    foreach ([...array_values($contract->routes()), 'materialLots'] as $resource) {
        $mapped += $contract->allowed($contract->resource($resource), $resource, (object) ['permissions' => $permissions]);
    }
    if ($missing = array_diff($writes, array_keys($mapped))) {
        throw new RuntimeException('Thao tác ghi chưa có biểu mẫu PHP: ' . implode(', ', $missing));
    }
    [$fields, $required] = $contract->fields($mapped['issues.allocate'][2]);
    $body = $contract->body($fields, $required, ['kind' => 'MATERIAL', 'lines' => [5 => [
        'sourceLineId' => '9007199254740992', 'quantity' => '99999999999999.999999',
    ]]]);
    if ($body->lines[0]->sourceLineId !== '9007199254740992' || $body->lines[0]->quantity !== '99999999999999.999999') {
        throw new RuntimeException('Biểu mẫu làm thay đổi mã hoặc số lượng chính xác.');
    }
} finally {
    putenv($rootUrl === false ? 'APP_URL' : 'APP_URL=' . $rootUrl);
}

echo "PASS: View PHP, tài nguyên tĩnh và các route bảo vệ tại /quanLyKho.\n";
