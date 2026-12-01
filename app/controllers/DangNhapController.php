<?php
declare(strict_types=1);

namespace Kho;

use stdClass;

final class DangNhapController
{
    private const CAM_CACHE = ['Cache-Control' => 'no-store'];

    public function __construct(private readonly XacThuc $xacThuc)
    {
    }

    public function dangNhap(YeuCau $r): PhanHoi
    {
        $this->xacThuc->kiemTraNguon($r, true);
        $contentType = strtolower(trim(explode(';', $r->header('Content-Type') ?? '', 2)[0]));
        if ($contentType !== 'application/json') {
            throw new LoiHttp(400, 'JSON_REQUIRED', 'JSON body required');
        }
        $ketQua = $this->xacThucTaiKhoan($r, $r->body);
        return PhanHoi::json($ketQua['session'], 200, [
            ...self::CAM_CACHE,
            'Set-Cookie' => BaoMatPhien::tieuDeCookie($ketQua['token']),
        ]);
    }

    public function xacThucTaiKhoan(YeuCau $r, mixed $body): array
    {
        [$taiKhoan, $matKhau] = self::thongTinDangNhap($body);
        return $this->xacThuc->model()->login(
            $taiKhoan,
            $matKhau,
            $r->cookie(BaoMatPhien::TEN_COOKIE),
            $r->correlationId,
        );
    }

    public function phienHienTai(YeuCau $r): PhanHoi
    {
        return PhanHoi::json($this->xacThuc->kiemTra($r), 200, self::CAM_CACHE);
    }

    public function dangXuat(YeuCau $r): PhanHoi
    {
        $this->xacThuc->kiemTraNguon($r);
        $this->xacThuc->model()->logout(
            $r->cookie(BaoMatPhien::TEN_COOKIE),
            $r->header('X-CSRF-Token'),
            $r->header('Idempotency-Key'),
            $r->correlationId,
        );
        return new PhanHoi('', 204, [
            ...self::CAM_CACHE,
            'Set-Cookie' => BaoMatPhien::tieuDeCookie(null),
        ]);
    }

    /** @return array{string, string} */
    private static function thongTinDangNhap(mixed $body): array
    {
        if (!$body instanceof stdClass) {
            throw self::loiDuLieu(['']);
        }

        $taiKhoan = $body->username ?? null;
        $matKhau = $body->password ?? null;
        $loi = [];
        if (is_string($taiKhoan)) {
            $taiKhoan = preg_replace('/\A[\p{Z}\x{0009}-\x{000D}\x{FEFF}]+|[\p{Z}\x{0009}-\x{000D}\x{FEFF}]+\z/u', '', $taiKhoan);
            if ($taiKhoan !== null) {
                $taiKhoan = function_exists('mb_strtolower') ? mb_strtolower($taiKhoan, 'UTF-8') : strtolower($taiKhoan);
            }
        }
        if (!is_string($taiKhoan) || preg_match('/\A[a-z0-9][a-z0-9_.-]{0,99}\z/', $taiKhoan) !== 1) {
            $loi[] = 'username';
        }
        $toiThieu = is_string($taiKhoan) && BaoMatPhien::maTaiKhoanMau($taiKhoan) !== null ? 6 : 12;
        $doDai = is_string($matKhau) ? BaoMatPhien::doDai($matKhau) : 0;
        if ($doDai < $toiThieu || $doDai > 128) {
            $loi[] = 'password';
        }
        if (array_diff(array_keys(get_object_vars($body)), ['username', 'password']) !== []) {
            $loi[] = '';
        }
        if ($loi !== []) {
            throw self::loiDuLieu($loi);
        }
        return [$taiKhoan, $matKhau];
    }

    private static function loiDuLieu(array $cacTruong): LoiHttp
    {
        return new LoiHttp(422, 'VALIDATION_FAILED', 'Invalid request', [
            'fieldErrors' => array_map(
                static fn(string $truong): array => ['field' => $truong, 'message' => 'Invalid value'],
                $cacTruong,
            ),
        ]);
    }
}
