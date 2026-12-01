<?php
declare(strict_types=1);

use Kho\BaoMatPhien;
use Kho\CauHinh;
use Kho\DinhTuyen;
use Kho\KetNoi;
use Kho\LoiHttp;
use Kho\MatKhau;
use Kho\NguoiDung;
use Kho\PhienTruyVan;
use Kho\XacThuc;
use Kho\YeuCau;

require dirname(__DIR__) . '/core/bootstrap.php';

function xacNhan(bool $dung, string $thongBao): void
{
    if (!$dung) {
        throw new RuntimeException($thongBao);
    }
}

function mongLoi(int $status, string $code, callable $goi): LoiHttp
{
    try {
        $goi();
    } catch (LoiHttp $loi) {
        xacNhan($loi->status === $status && $loi->errorCode === $code, "$status $code");
        return $loi;
    }
    throw new RuntimeException("Thiếu phản hồi $status $code.");
}

function yeuCauDangNhap(?string $nguon, ?string $kieu, ?stdClass $body): YeuCau
{
    $headers = array_filter(['HTTP_ORIGIN' => $nguon, 'CONTENT_TYPE' => $kieu], 'is_string');
    $yeuCau = new YeuCau('POST', '/api/v1/auth/login', $headers);
    $yeuCau->body = $body;
    return $yeuCau;
}

putenv('APP_URL=http://localhost:8000/kho');
putenv('CORS_ORIGINS=');
putenv('CSRF_SECRET=' . bin2hex(random_bytes(32)));
putenv('AUTH_ALLOW_SIMPLE_DEMO=false');
putenv('AUTH_COOKIE_SECURE=false');
putenv('ARGON2_MEMORY_COST=65536');
putenv('ARGON2_TIME_COST=3');
putenv('ARGON2_PARALLELISM=1');
$matKhau = BaoMatPhien::taoMa();
$hash = MatKhau::tao($matKhau);
$saiMatKhau = BaoMatPhien::taoMa();
xacNhan(MatKhau::khop($hash, $matKhau), 'Xác minh Argon2id.');
$maBamCu = str_replace('m=65536,t=3,p=1', 'm=65536,p=1,t=3', $hash);
xacNhan($maBamCu !== $hash && MatKhau::khop($maBamCu, $matKhau), 'Xác minh thứ tự PHC do Node argon2 sinh.');
xacNhan(!MatKhau::khop($hash, $saiMatKhau), 'Từ chối mật khẩu sai.');
xacNhan(!MatKhau::khop(null, $matKhau), 'Từ chối tài khoản không có hash.');
xacNhan(BaoMatPhien::doDai('chữ😀') === 4, 'Đếm điểm mã Unicode của mật khẩu.');
xacNhan(BaoMatPhien::khoaIdempotencyHopLe(str_repeat('😀', 64)), 'Chấp nhận 128 đơn vị UTF-16.');
xacNhan(!BaoMatPhien::khoaIdempotencyHopLe(str_repeat('😀', 65)), 'Từ chối quá 128 đơn vị UTF-16.');
xacNhan(
    BaoMatPhien::msTuDb(BaoMatPhien::thoiGianDb(1795939200123)) === 1795939200123,
    'Giữ mili giây UTC.',
);

$maPhien = BaoMatPhien::taoMa();
xacNhan(strlen($maPhien) === 43 && BaoMatPhien::maHopLe($maPhien), 'Định dạng mã phiên.');
xacNhan(
    BaoMatPhien::csrf($maPhien) === hash_hmac('sha256', "warehouse-csrf\0" . $maPhien, (string) getenv('CSRF_SECRET')),
    'HMAC CSRF tương thích phiên cũ.',
);
$cookie = BaoMatPhien::tieuDeCookie($maPhien);
xacNhan(str_contains($cookie, '; HttpOnly; SameSite=Lax'), 'Thuộc tính cookie.');
xacNhan(str_contains($cookie, '; Path=/kho;'), 'Cookie hoạt động trong thư mục con.');
xacNhan(str_contains($cookie, '; Max-Age=28800;'), 'Thời gian sống của cookie.');
xacNhan(str_starts_with(BaoMatPhien::tieuDeCookie(null), 'warehouse_session=;'), 'Đăng xuất xóa cookie.');

$router = new DinhTuyen();
(require KHO_ROOT . '/routes/auth.php')($router, new XacThuc());
$body = (object) ['username' => 'khach01', 'password' => $matKhau];
mongLoi(403, 'ORIGIN_FORBIDDEN', fn() => $router->xuLy(yeuCauDangNhap(null, 'application/json', $body)));
mongLoi(403, 'ORIGIN_FORBIDDEN', fn() => $router->xuLy(yeuCauDangNhap('https://example.invalid', 'application/json', $body)));
mongLoi(400, 'JSON_REQUIRED', fn() => $router->xuLy(yeuCauDangNhap('http://localhost:8000', 'text/plain', $body)));
$body->customerId = '1';
$loi = mongLoi(422, 'VALIDATION_FAILED', fn() => $router->xuLy(yeuCauDangNhap('http://localhost:8000', 'application/json', $body)));
xacNhan($loi->details['fieldErrors'][0]['field'] === '', 'Từ chối trường ngoài hợp đồng.');
mongLoi(401, 'SESSION_INVALID', fn() => $router->xuLy(new YeuCau('GET', '/api/v1/auth/me')));
mongLoi(401, 'SESSION_INVALID', fn() => $router->xuLy(new YeuCau('POST', '/api/v1/auth/logout')));

$xacThuc = new XacThuc();
$_COOKIE[BaoMatPhien::TEN_COOKIE] = $maPhien;
$xacThuc->kiemTraCsrf(new YeuCau('POST', '/api/v1/orders', ['HTTP_X_CSRF_TOKEN' => BaoMatPhien::csrf($maPhien)]));
mongLoi(403, 'CSRF_INVALID', fn() => $xacThuc->kiemTraCsrf(new YeuCau('POST', '/api/v1/orders')));
unset($_COOKIE[BaoMatPhien::TEN_COOKIE]);
xacNhan(BaoMatPhien::maTaiKhoanMau('khach01') === null, 'Mật khẩu mẫu ngắn yêu cầu bật cờ môi trường.');
fwrite(STDOUT, "PASS xác thực PHP, cookie, HMAC, kiểm tra đăng nhập và route không cần DB.\n");

$drivers = array_intersect(['--mysql', '--sqlsrv'], $argv);
if (!$drivers) {
    fwrite(STDOUT, "NOT RUN xác thực tích hợp. Dùng --mysql hoặc --sqlsrv với cơ sở dữ liệu kiểm thử đã xác minh.\n");
    exit(0);
}

if (CauHinh::lay('APP_ENV') !== 'test' || count($drivers) !== 1 || reset($drivers) !== '--' . KetNoi::loai()) {
    throw new RuntimeException('Chỉ chạy thử xác thực với đúng DB_DRIVER, APP_ENV=test và marker của cơ sở dữ liệu test.');
}

$prefix = 'T_AUTH_PHP_' . strtoupper(bin2hex(random_bytes(5)));
$username = strtolower($prefix);
$fixture = KetNoi::giaoDich(static function (PDO $db) use ($prefix, $username, $hash): array {
    $customer = PhienTruyVan::them($db,
        'INSERT INTO KhachHang(code,name,updated_at) OUTPUT INSERTED.id AS id VALUES (?,?,SYSUTCDATETIME())',
        [$prefix, 'Khach hang kiem thu']);
    $role = PhienTruyVan::them($db, 'INSERT INTO VaiTroQuyen(code,name) OUTPUT INSERTED.id AS id VALUES (?,?)',
        [$prefix, 'Vai tro kiem thu']);
    $permission = PhienTruyVan::them($db, 'INSERT INTO Quyen(code) OUTPUT INSERTED.id AS id VALUES (?)', [$prefix]);
    $db->prepare('INSERT INTO VaiTro_Quyen(role_id,permission_id) VALUES (?,?)')->execute([$role, $permission]);
    $account = PhienTruyVan::them($db,
        'INSERT INTO TaiKhoan(code,login,password_hash,display_name,role_id,customer_id,updated_at)
         OUTPUT INSERTED.id AS id VALUES (?,?,?,?,?,?,SYSUTCDATETIME())',
        [$prefix, $username, $hash, 'Tai khoan kiem thu', $role, $customer]);
    return ['account' => $account, 'customer' => $customer, 'role' => $role, 'permission' => $permission];
});

try {
    $now = (int) floor(microtime(true) * 1000);
    $dongHo = static function () use (&$now): int {
        return $now;
    };
    $model = new NguoiDung($dongHo);
    $router = new DinhTuyen();
    (require KHO_ROOT . '/routes/auth.php')($router, new XacThuc($model));

    $login = static fn() => $router->xuLy(yeuCauDangNhap(
        'http://localhost:8000',
        'application/json; charset=UTF-8',
        (object) ['username' => ' ' . $prefix . ' ', 'password' => $matKhau],
    ));
    $response = $login();
    $session = json_decode($response->body, false, 16, JSON_THROW_ON_ERROR);
    xacNhan($response->status === 200 && $session->accountId === $fixture['account'], 'Đăng nhập và chuẩn hóa username.');
    xacNhan($session->customerId === $fixture['customer'] && $session->permissions === [$prefix], 'Hợp đồng phạm vi và quyền.');
    XacThuc::assertCustomerScope($session, $fixture['customer']);
    XacThuc::requirePermission($session, $prefix);
    mongLoi(403, 'FORBIDDEN', fn() => XacThuc::requirePermission($session, 'unknown.read'));
    $first = explode('=', explode(';', $response->headers['Set-Cookie'], 2)[0], 2)[1];

    $second = $model->login($username, $matKhau, $first, YeuCau::maNgauNhien());
    mongLoi(401, 'SESSION_INVALID', fn() => $model->me($first));
    xacNhan($model->me($second['token'])->accountId === $fixture['account'], 'Đọc và gia hạn phiên mới.');
    mongLoi(403, 'CSRF_INVALID', fn() => $model->logout($second['token'], null, 'php-test-logout', YeuCau::maNgauNhien()));
    mongLoi(422, 'IDEMPOTENCY_KEY_REQUIRED', fn() => $model->logout($second['token'], $second['session']->csrfToken, null, YeuCau::maNgauNhien()));
    $model->logout($second['token'], $second['session']->csrfToken, 'php-test-logout', YeuCau::maNgauNhien());
    mongLoi(401, 'SESSION_INVALID', fn() => $model->me($second['token']));
    $third = $model->login($username, $matKhau, null, YeuCau::maNgauNhien());
    mongLoi(409, 'IDEMPOTENCY_CONFLICT', fn() => $model->logout($third['token'], $third['session']->csrfToken, 'php-test-logout', YeuCau::maNgauNhien()));
    $now += BaoMatPhien::HET_HAN_RANH;
    mongLoi(401, 'SESSION_INVALID', fn() => $model->me($third['token']));

    $response = $login();
    $token = explode('=', explode(';', $response->headers['Set-Cookie'], 2)[0], 2)[1];
    $hard = json_decode($response->body, false, 16, JSON_THROW_ON_ERROR)->absoluteExpiresAt;
    for ($i = 1; $i <= 16; $i++) {
        $now += 29 * 60_000;
        $giaHan = $model->me($token);
        xacNhan($giaHan->idleExpiresAt <= $hard && $giaHan->absoluteExpiresAt === $hard, 'Giới hạn tuyệt đối khi gia hạn.');
    }
    $now = BaoMatPhien::msTuDb($hard);
    mongLoi(401, 'SESSION_INVALID', fn() => $model->me($token));

    $sai = fn() => $model->login($username, $saiMatKhau, null, YeuCau::maNgauNhien());
    for ($i = 1; $i < BaoMatPhien::SO_LAN_THAT_BAI; $i++) {
        mongLoi(401, 'AUTHENTICATION_FAILED', $sai);
    }
    $loi = mongLoi(429, 'LOGIN_TEMPORARILY_LOCKED', $sai);
    xacNhan($loi->details['retryAfter'] === 900, 'Khóa đúng 15 phút sau năm lần sai.');
    mongLoi(429, 'LOGIN_TEMPORARILY_LOCKED', $login);
    $now += BaoMatPhien::THOI_GIAN_KHOA;
    xacNhan($login()->status === 200, 'Tự mở đăng nhập khi hết khóa tạm.');

    KetNoi::giaoDich(static function (PDO $db) use ($fixture): void {
        $db->prepare('DELETE FROM VaiTro_Quyen WHERE role_id=? AND permission_id=?')->execute([$fixture['role'], $fixture['permission']]);
    });
    $response = $login();
    $token = explode('=', explode(';', $response->headers['Set-Cookie'], 2)[0], 2)[1];
    xacNhan($model->me($token)->permissions === [], 'Nạp lại quyền hiện hành.');
    KetNoi::giaoDich(static function (PDO $db) use ($fixture): void {
        $db->prepare("UPDATE TaiKhoan SET status='LOCKED' WHERE id=?")->execute([$fixture['account']]);
        $kiemTra = $db->prepare('SELECT COUNT(*) FROM AuditLog WHERE actor_id=? AND action=?');
        $kiemTra->execute([$fixture['account'], 'auth.logout']);
        xacNhan((int) $kiemTra->fetchColumn() === 1, 'Nhật ký đăng xuất duy nhất.');
    });
    mongLoi(401, 'AUTHENTICATION_FAILED', $login);
    mongLoi(401, 'SESSION_INVALID', fn() => $model->me($token));
    fwrite(STDOUT, "PASS đăng nhập, phân quyền, xoay phiên, khóa tạm, thời hạn, CSRF và thu hồi.\n");
} finally {
    KetNoi::giaoDich(static function (PDO $db) use ($fixture): void {
        foreach (['AuditLog' => 'actor_id', 'PhienDangNhap' => 'account_id', 'IdempotencyRequest' => 'account_id'] as $table => $column) {
            $db->prepare("DELETE FROM $table WHERE $column=?")->execute([$fixture['account']]);
        }
        $db->prepare('DELETE FROM TaiKhoan WHERE id=?')->execute([$fixture['account']]);
        $db->prepare('DELETE FROM VaiTro_Quyen WHERE role_id=? AND permission_id=?')->execute([$fixture['role'], $fixture['permission']]);
        $db->prepare('DELETE FROM Quyen WHERE id=?')->execute([$fixture['permission']]);
        $db->prepare('DELETE FROM VaiTroQuyen WHERE id=?')->execute([$fixture['role']]);
        $db->prepare('DELETE FROM KhachHang WHERE id=?')->execute([$fixture['customer']]);
    });
}
