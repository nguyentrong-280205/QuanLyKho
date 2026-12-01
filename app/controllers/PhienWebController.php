<?php
declare(strict_types=1);

namespace Kho;

final class PhienWebController
{
    public function __construct(private readonly XacThuc $xacThuc)
    {
    }

    public function dangXuat(YeuCau $request): PhanHoi
    {
        $this->xacThuc->kiemTraNguon($request);
        $csrf = $_POST['_csrf'] ?? null;
        $key = $_POST['_key'] ?? null;
        $this->xacThuc->model()->logout(
            $request->cookie(BaoMatPhien::TEN_COOKIE),
            is_string($csrf) ? $csrf : null,
            is_string($key) ? $key : null,
            $request->correlationId,
        );
        $response = PhanHoi::chuyenHuong(CauHinh::duongDanGoc() . '/login');
        $response->headers += ['Cache-Control' => 'no-store', 'Set-Cookie' => BaoMatPhien::tieuDeCookie(null)];
        return $response;
    }

    public function dangNhap(YeuCau $request): PhanHoi
    {
        $base = CauHinh::duongDanGoc();
        if ($request->method !== 'POST' && $request->cookie(BaoMatPhien::TEN_COOKIE) !== null) {
            try {
                $this->xacThuc->kiemTra($request);
                return PhanHoi::chuyenHuong($base . '/');
            } catch (LoiHttp $error) {
                if ($error->status !== 401) {
                    throw $error;
                }
            }
        }

        if (!session_start([
            'name' => 'warehouse_form',
            'use_strict_mode' => 1,
            'use_only_cookies' => 1,
            'cookie_httponly' => true,
            'cookie_secure' => parse_url(CauHinh::lay('APP_URL', 'http://localhost'), PHP_URL_SCHEME) === 'https',
            'cookie_samesite' => 'Lax',
            'cookie_path' => $base . '/',
        ])) {
            throw new LoiHttp(503, 'SESSION_UNAVAILABLE', 'Không thể khởi tạo phiên đăng nhập.');
        }
        $csrf = $_SESSION['login_csrf'] ??= BaoMatPhien::taoMa();
        session_write_close();

        $username = '';
        $remember = false;
        $message = null;
        $status = 200;
        if ($request->method === 'POST') {
            $this->xacThuc->kiemTraNguon($request);
            $token = $_POST['_csrf'] ?? null;
            if (!is_string($token) || !hash_equals($csrf, $token)) {
                throw new LoiHttp(403, 'CSRF_INVALID', 'Phiên biểu mẫu hết hạn. Hãy tải lại trang đăng nhập.');
            }
            $username = is_string($_POST['username'] ?? null) ? $_POST['username'] : '';
            $remember = ($_POST['remember'] ?? null) === '1';
            try {
                $ketQua = (new DangNhapController($this->xacThuc))->xacThucTaiKhoan($request, (object) [
                    'username' => $_POST['username'] ?? null,
                    'password' => $_POST['password'] ?? null,
                ]);
                $response = PhanHoi::chuyenHuong($base . '/');
                $response->headers += [
                    'Cache-Control' => 'no-store',
                    'Set-Cookie' => BaoMatPhien::tieuDeCookie($ketQua['token']),
                ];
                return $response;
            } catch (LoiHttp $error) {
                $status = $error->status;
                $message = match ($status) {
                    401 => $error->getMessage(),
                    422 => 'Kiểm tra tên đăng nhập và độ dài mật khẩu.',
                    429 => 'Đăng nhập tạm khóa. Vui lòng thử lại sau.',
                    default => throw $error,
                };
            }
        }

        $paths = [
            'box' => '<path d="m12 2 9 5v10l-9 5-9-5V7l9-5Z M3 7l9 5 9-5 M12 12v10"/>',
            'boxes' => '<path d="M2 13l5-3 5 3v6l-5 3-5-3Zm10 0 5-3 5 3v6l-5 3-5-3ZM7 10V5l5-3 5 3v5M2 13l5 3 5-3 5 3 5-3M7 16v6m10-6v6M7 5l5 3 5-3m-5 3v5"/>',
            'user' => '<circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/>',
            'lock' => '<rect x="4" y="10" width="16" height="11" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3m-4 5v2"/>',
            'eye' => '<path d="M2 12s4-7 10-7 10 7 10 7-4 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/>',
            'eyeOff' => '<path d="m3 3 18 18M10 5.2c7-1.6 12 6.8 12 6.8a20 20 0 0 1-3 3.6M6.1 6.1A22 22 0 0 0 2 12s4 7 10 7a9 9 0 0 0 4-.9"/>',
            'login' => '<path d="m10 17 5-5-5-5m5 5H3m9-9h7a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-7"/>',
            'info' => '<circle cx="12" cy="12" r="10"/><path d="M12 11v5m0-8h.01"/>',
        ];
        $icons = array_map(static fn (string $path): string =>
            '<svg aria-hidden="true" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">'
            . $path . '</svg>', $paths);
        $response = GiaoDienController::hienThi('auth/dang_nhap', compact('username', 'remember', 'message', 'csrf', 'icons'), $status);
        if (isset($error->details['retryAfter'])) {
            $response->headers['Retry-After'] = (string) $error->details['retryAfter'];
        }
        return $response;
    }
}
