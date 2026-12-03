<?php
declare(strict_types=1);

use Kho\CauHinh;
use Kho\DinhTuyen;
use Kho\LoiHttp;
use Kho\PhanHoi;
use Kho\GiaoDienController;
use Kho\XacThuc;
use Kho\YeuCau;

require_once dirname(__DIR__) . '/core/bootstrap.php';

$request = new YeuCau('GET', '/');
$origin = null;
try {
    $base = CauHinh::duongDanGoc();
    $request = YeuCau::tuWeb($base);
    $auth = new XacThuc();
    if (str_starts_with($request->path, '/api/')) {
        $auth->kiemTraNguon($request);
        $origin = $request->header('Origin');
        $request->docDuLieu();
    }
    $router = new DinhTuyen();
    (require KHO_ROOT . '/routes/web.php')($router, $base, $auth);
    (require KHO_ROOT . '/routes/auth.php')($router, $auth);
    (require KHO_ROOT . '/routes/api.php')($router, $auth);
    $response = $origin !== null && $request->method === 'OPTIONS'
        ? new PhanHoi('', 204, [
            'Access-Control-Allow-Methods' => 'GET,HEAD,POST,PUT,PATCH,DELETE,OPTIONS',
            'Access-Control-Allow-Headers' => 'Content-Type, X-CSRF-Token, Idempotency-Key, X-Request-ID',
        ])
        : $router->xuLy($request);
} catch (Throwable $error) {
    $status = $error instanceof LoiHttp ? $error->status : 500;
    $code = $error instanceof LoiHttp ? $error->errorCode : 'INTERNAL_ERROR';
    $message = $error instanceof LoiHttp ? $error->getMessage() : 'Internal server error';
    $details = $error instanceof LoiHttp ? $error->details : [];
    if ($error instanceof PDOException) {
        [$status, $code, $message] = match ((int) ($error->errorInfo[1] ?? 0)) {
            1062, 2601, 2627 => [409, 'DUPLICATE_CODE', 'Mã hoặc phiên bản đã tồn tại.'],
            547 => stripos($error->errorInfo[2] ?? '', 'CHECK constraint') !== false
                ? [422, 'CONSTRAINT_INVALID', 'Dữ liệu vi phạm ràng buộc nghiệp vụ.']
                : [409, 'REFERENCE_INVALID', 'Dữ liệu tham chiếu không hợp lệ hoặc đang được sử dụng.'],
            1451, 1452 => [409, 'REFERENCE_INVALID', 'Dữ liệu tham chiếu không hợp lệ hoặc đang được sử dụng.'],
            515, 1048, 1364, 1644, 3819, 4025 => [422, 'CONSTRAINT_INVALID', 'Dữ liệu vi phạm ràng buộc nghiệp vụ.'],
            241, 242, 245, 1264, 1292, 1366, 1406, 2628, 8114, 8115, 8152 => [422, 'VALUE_OUT_OF_RANGE', 'Giá trị vượt kiểu dữ liệu hoặc độ chính xác cho phép.'],
            1205, 1213, 1222 => [409, 'CONCURRENT_UPDATE', 'Tải lại dữ liệu và gửi lại với cùng Idempotency-Key.'],
            1044, 1045, 1049, 2002, 2003, 2006, 4060, 18456 => [503, 'DATABASE_UNAVAILABLE', 'Cơ sở dữ liệu chưa sẵn sàng.'],
            208, 1146 => [503, 'MIGRATION_REQUIRED', 'Cần khởi tạo cấu trúc cơ sở dữ liệu trước khi sử dụng.'],
            default => str_starts_with((string) $error->getCode(), '08')
                ? [503, 'DATABASE_UNAVAILABLE', 'Cơ sở dữ liệu chưa sẵn sàng.']
                : [$status, $code, $message],
        };
    }
    if ($status >= 500) {
        error_log(sprintf(
            '[warehouse] %s %s %s:%d',
            $request->correlationId,
            $code,
            basename($error->getFile()),
            $error->getLine()
        ));
    }
    if (str_starts_with($request->path, '/api/')) {
        $response = PhanHoi::json(['error' => [
            'code' => $code,
            'message' => $message,
            'correlationId' => $request->correlationId,
        ] + array_intersect_key($details, ['fieldErrors' => true])], $status);
    } else {
        $response = GiaoDienController::hienThi('errors/thong_bao', [
            'statusCode' => $status,
            'displayMessage' => $message === 'Internal server error' ? 'Hệ thống gặp lỗi khi xử lý yêu cầu. Vui lòng thử lại.' : $message,
        ], $status);
    }
    foreach (['allow' => 'Allow', 'retryAfter' => 'Retry-After'] as $key => $header) {
        if (isset($details[$key])) {
            $response->headers[$header] = (string) $details[$key];
        }
    }
}
$response->headers['X-Request-ID'] = $request->correlationId;
$response->headers['X-Content-Type-Options'] = 'nosniff';
$response->headers['Referrer-Policy'] = 'same-origin';
if ($request->sessionIdleExpiresAt !== null) {
    $response->headers['X-Session-Idle-Expires-At'] = $request->sessionIdleExpiresAt;
}
if (str_starts_with($request->path, '/api/')) {
    $response->headers['Cache-Control'] ??= 'no-store';
    $response->headers['Vary'] = 'Origin';
    if ($origin !== null) {
        $response->headers['Access-Control-Allow-Origin'] = $origin;
        $response->headers['Access-Control-Allow-Credentials'] = 'true';
        $response->headers['Access-Control-Expose-Headers'] = 'X-Session-Idle-Expires-At';
    }
}
$response->gui($request->method === 'HEAD');
