<?php
declare(strict_types=1);

use Kho\KiemTraHopDong;
use Kho\LoiHttp;
use Kho\YeuCau;

require dirname(__DIR__) . '/core/bootstrap.php';

$contract = json_decode(file_get_contents(KHO_ROOT . '/docs/api_contract.yaml'), false, 128, JSON_THROW_ON_ERROR);
$headers = ['HTTP_X_CSRF_TOKEN' => 'csrf', 'HTTP_IDEMPOTENCY_KEY' => 'test-key'];

function xacNhan(bool $dung, string $thongBao): void
{
    if (!$dung) {
        throw new RuntimeException($thongBao);
    }
}

function mongLoi(string $code, callable $goi): array
{
    try {
        $goi();
    } catch (LoiHttp $loi) {
        xacNhan($loi->status === 422 && $loi->errorCode === $code, $code);
        return array_column($loi->details['fieldErrors'] ?? [], 'field');
    }
    throw new RuntimeException("Thiếu 422 $code.");
}

$list = $contract->paths->{'/orders'}->get;
$request = new YeuCau('GET', '/api/v1/orders');
$request->query = ['pageSize' => ' 1e1 ', 'page' => '0x2', 'q' => 'Đơn'];
KiemTraHopDong::kiemTra($request, $list, $contract);
xacNhan($request->query === ['page' => 2, 'pageSize' => 10, 'q' => 'Đơn'], 'Chuẩn hóa truy vấn số nguyên.');
$request->query = ['page' => '9007199254740992'];
xacNhan(mongLoi('VALIDATION_FAILED', fn() => KiemTraHopDong::kiemTra($request, $list, $contract)) === [''], 'Số nguyên an toàn.');
$request->query = ['customerId' => '1'];
mongLoi('QUERY_INVALID', fn() => KiemTraHopDong::kiemTra($request, $list, $contract));
$request->query = ['q' => str_repeat('😀', 51)];
mongLoi('VALIDATION_FAILED', fn() => KiemTraHopDong::kiemTra($request, $list, $contract));

$create = $contract->paths->{'/orders'}->post;
$request = new YeuCau('POST', '/api/v1/orders', $headers);
$line = (object) ['productId' => '18446744073709551615', 'unitId' => '2', 'packagingVersionId' => '3', 'quantity' => '42.000001'];
$request->body = (object) ['dueDate' => '2028-02-29', 'lines' => [$line]];
KiemTraHopDong::kiemTra($request, $create, $contract);
xacNhan($request->body->lines[0]->quantity === '42.000001', 'Giữ DECIMAL dưới dạng chuỗi.');
$request->body->dueDate = '2026-02-29';
$request->body->lines[0]->productId = '18446744073709551616';
$request->body->lines[0]->quantity = 42.25;
$request->body->lines[0]->forged = true;
xacNhan(
    mongLoi('VALIDATION_FAILED', fn() => KiemTraHopDong::kiemTra($request, $create, $contract))
        === ['dueDate', 'lines.0.productId', 'lines.0.quantity', 'lines.0'],
    'Ghi đủ lỗi schema lồng nhau và trường ngoài hợp đồng.',
);

$delete = $contract->paths->{'/orders/{id}'}->delete;
$request = new YeuCau('DELETE', '/api/v1/orders/12', $headers);
$request->params = ['id' => '12'];
$request->body = (object) ['expectedVersion' => 2.0];
KiemTraHopDong::kiemTra($request, $delete, $contract);
xacNhan($request->body->expectedVersion === 2, 'Số nguyên JSON được chuẩn hóa cho kiểm tra phiên bản.');
$request->params['id'] = '02';
mongLoi('VALIDATION_FAILED', fn() => KiemTraHopDong::kiemTra($request, $delete, $contract));

$request = new YeuCau('DELETE', '/api/v1/orders/12', ['HTTP_X_CSRF_TOKEN' => 'csrf']);
$request->params = ['id' => '12'];
$request->body = (object) ['expectedVersion' => 2];
mongLoi('VALIDATION_FAILED', fn() => KiemTraHopDong::kiemTra($request, $delete, $contract));

$renew = $contract->paths->{'/issues/{id}/renew-reservations'}->post;
$request = new YeuCau('POST', '/api/v1/issues/1/renew-reservations', $headers);
$request->params = ['id' => '1'];
$request->body = (object) [
    'expectedVersion' => 1,
    'requestedExpiresAt' => '2026-11-29T15:30:00.125+07:00',
    'reason' => 'Tiếp tục điều phối',
];
KiemTraHopDong::kiemTra($request, $renew, $contract);
$request->body->requestedExpiresAt = '2026-11-29T25:00:00Z';
xacNhan(
    mongLoi('VALIDATION_FAILED', fn() => KiemTraHopDong::kiemTra($request, $renew, $contract)) === ['requestedExpiresAt'],
    'Kiểm tra giờ, múi giờ và đường dẫn trường qua tham chiếu hợp đồng.',
);

fwrite(STDOUT, "PASS hợp đồng PHP kiểm tra body, tham chiếu, đường dẫn, header, Unicode, phiên bản và lọc/phân trang.\n");
