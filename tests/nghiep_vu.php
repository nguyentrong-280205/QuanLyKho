<?php
declare(strict_types=1);

use Kho\BaoMatPhien;
use Kho\CauHinh;
use Kho\DinhTuyen;
use Kho\KetNoi;
use Kho\LoiHttp;
use Kho\XacThuc;
use Kho\YeuCau;

require dirname(__DIR__) . '/core/bootstrap.php';

function kiemTra(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

$router = new DinhTuyen();
$auth = new XacThuc();
(require KHO_ROOT . '/routes/web.php')($router, CauHinh::duongDanGoc(), $auth);
(require KHO_ROOT . '/routes/auth.php')($router, $auth);
(require KHO_ROOT . '/routes/api.php')($router, $auth);

$contract = json_decode(file_get_contents(KHO_ROOT . '/docs/api_contract.yaml'), false, 256, JSON_THROW_ON_ERROR);
$openApi = $router->xuLy(new YeuCau('GET', '/api/v1/openapi.json'));
$served = json_decode($openApi->body, false, 256, JSON_THROW_ON_ERROR);
$registered = 0;
foreach ($contract->paths as $path => $operations) {
    foreach ($operations as $verb => $operation) {
        $fullPath = '/api/v1' . $path;
        kiemTra(($served->paths->$fullPath->$verb->operationId ?? null) === $operation->operationId,
            'Thiếu thao tác ' . $operation->operationId);
        $registered++;
    }
}
printf("PASS đăng ký %d thao tác API cùng contract nguồn.\n", $registered);

if (!in_array('--mysql', $argv, true) && !in_array('--sqlsrv', $argv, true)) {
    exit;
}
kiemTra(CauHinh::lay('APP_ENV') === 'test', 'Chạy test ghi với APP_ENV=test.');
$password = getenv('WMS_TEST_DEMO_PASSWORD');
kiemTra(is_string($password) && $password !== '', 'Đặt WMS_TEST_DEMO_PASSWORD từ hướng dẫn fixture test.');
KetNoi::giaoDich(static fn (PDO $db) => $db->query('SELECT 1')->fetchColumn());
$csrf = null;
$cookie = null;
$principal = null;

$call = static function (string $verb, string $path, ?array $body = null, ?string $key = null) use ($router, &$csrf, &$cookie) {
    $headers = [
        'CONTENT_TYPE' => 'application/json',
        'HTTP_ORIGIN' => BaoMatPhien::nguonChoPhep()[0],
        'HTTP_IDEMPOTENCY_KEY' => $key ?? YeuCau::maNgauNhien(),
    ];
    if ($cookie !== null && $csrf !== null) {
        $_COOKIE[BaoMatPhien::TEN_COOKIE] = $cookie;
        $headers['HTTP_X_CSRF_TOKEN'] = $csrf;
    } else {
        unset($_COOKIE[BaoMatPhien::TEN_COOKIE]);
    }
    $request = new YeuCau($verb, '/api/v1' . $path, $headers);
    if ($body !== null) {
        $request->body = json_decode(json_encode($body, JSON_THROW_ON_ERROR), false, 128, JSON_THROW_ON_ERROR);
    }
    return $router->xuLy($request);
};

$login = $call('POST', '/auth/login', ['username' => (getenv('WMS_TEST_CUSTOMER_LOGIN') ?: 'demo.customer'), 'password' => $password]);
$principal = json_decode($login->body, false, 32, JSON_THROW_ON_ERROR);
$cookie = explode('=', explode(';', $login->headers['Set-Cookie'], 2)[0], 2)[1];
$csrf = $principal->csrfToken;
kiemTra($login->status === 200 && in_array('orders.create', $principal->permissions, true), 'Tài khoản test thiếu quyền lập đơn.');
$catalog = json_decode($call('GET', '/lookups/products')->body, false, 128, JSON_THROW_ON_ERROR)->data;
$productCode = getenv('WMS_TEST_PRODUCT_CODE') ?: 'DEMO-PET';
$product = array_values(array_filter($catalog, static fn (stdClass $row) => $row->code === $productCode))[0] ?? null;
kiemTra($product instanceof stdClass && count($product->packaging) >= 1, 'Thiếu sản phẩm/phiên bản đóng gói fixture.');
$pack = $product->packaging[0];
$line = ['productId' => $product->id, 'unitId' => $pack->unitId, 'packagingVersionId' => $pack->id, 'quantity' => '10'];
$today = new DateTimeImmutable('now', new DateTimeZone('Asia/Ho_Chi_Minh'));
$draftBody = [
    'dueDate' => $today->modify('+10 days')->format('Y-m-d'),
    'deliveryAddress' => 'Địa chỉ kiểm thử',
    'recipient' => 'Khách kiểm thử',
    'recipientPhone' => '0901234567',
    'lines' => [$line],
];
$key = YeuCau::maNgauNhien();
try {
    $call('POST', '/orders', [...$draftBody, 'lines' => [$line, [...$line, 'quantity' => '0']]], $key);
    throw new RuntimeException('Chấp nhận dòng số lượng bằng không.');
} catch (LoiHttp $error) {
    kiemTra($error->errorCode === 'DECIMAL_INVALID', 'Lỗi validation nghiệp vụ khác mong đợi.');
}
$created = $call('POST', '/orders', $draftBody, $key);
kiemTra($created->status === 201, 'Tạo đơn nháp không thành công.');
$draft = json_decode($created->body, false, 128, JSON_THROW_ON_ERROR);
$again = $call('POST', '/orders', $draftBody, $key);
$replay = json_decode($again->body, false, 128, JSON_THROW_ON_ERROR);
kiemTra($replay->id === $draft->id && count($draft->lines) === 1 && $draft->pricingStatus === 'ESTIMATED',
    'Kiểm tra rollback sau dòng lỗi, idempotency hoặc chốt giá tạm tính thất bại.');
try {
    $call('POST', '/orders', [...$draftBody, 'recipient' => 'Người nhận khác'], $key);
    throw new RuntimeException('Chấp nhận dùng lại key cho body khác.');
} catch (LoiHttp $error) {
    kiemTra($error->errorCode === 'IDEMPOTENCY_CONFLICT', 'Mã lỗi xung đột idempotency không đúng.');
}
$call('DELETE', '/orders/' . $draft->id, ['expectedVersion' => $draft->version]);
kiemTra($call('POST', '/auth/logout')->status === 204, 'Thu hồi phiên thử thất bại.');
echo "PASS MySQL rollback, idempotency, giá nháp, xóa đúng bản nháp và đăng xuất.\n";
