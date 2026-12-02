<?php
declare(strict_types=1);

namespace Kho;

use DateTimeImmutable;
use DateTimeZone;
use RuntimeException;

final class BaoMatPhien
{
    public const TEN_COOKIE = 'warehouse_session';
    public const HET_HAN_RANH = 30 * 60_000;
    public const HET_HAN_TUYET_DOI = 8 * 60 * 60_000;
    public const CUA_SO_THAT_BAI = 15 * 60_000;
    public const THOI_GIAN_KHOA = 15 * 60_000;
    public const SO_LAN_THAT_BAI = 5;

    private const TAI_KHOAN_MAU = [
        'khach01' => 'LOCAL_SIMPLE_khach01',
        'kehoach01' => 'LOCAL_SIMPLE_kehoach01',
        'muahang01' => 'LOCAL_SIMPLE_muahang01',
        'giamdoc01' => 'LOCAL_SIMPLE_giamdoc01',
        'quanlykho01' => 'LOCAL_SIMPLE_quanlykho01',
        'nhanvienkho01' => 'LOCAL_SIMPLE_nhanvienkho01',
        'qc01' => 'LOCAL_SIMPLE_qc01',
        'xuong01' => 'LOCAL_SIMPLE_xuong01',
        'kiemke01' => 'LOCAL_SIMPLE_kiemke01',
        'xuong_ngk' => 'LOCAL_SIMPLE_xuong_ngk',
        'xuong_tra' => 'LOCAL_SIMPLE_xuong_tra',
        'xuong_nuoc' => 'LOCAL_SIMPLE_xuong_nuoc',
        'uc01.staff' => 'UC01_DEMO_staff',
        'nguyentrong' => 'STAFF_20261028_nguyentrong',
        'vuthinh' => 'STAFF_20261028_vuthinh',
        'truongthinh' => 'STAFF_20261028_truongthinh',
        'demo.customer' => 'PHP_DEMO_customer',
        'demo.planner' => 'PHP_DEMO_planner',
        'demo.purchasing' => 'PHP_DEMO_purchasing',
        'demo.board' => 'PHP_DEMO_board',
        'demo.warehouse' => 'PHP_DEMO_warehouse',
        'demo.staff' => 'PHP_DEMO_staff',
        'demo.qc' => 'PHP_DEMO_qc',
        'demo.workshop' => 'PHP_DEMO_workshop',
        'demo.council' => 'PHP_DEMO_council',
        'demo.council2' => 'PHP_DEMO_council2',
    ];

    public static function maTaiKhoanMau(string $taiKhoan): ?string
    {
        $database = CauHinh::lay('DB_DATABASE', 'kho');
        // Database demo cục bộ: SQL Server HTTT01/kho (cũ), MySQL/MariaDB kho_xampp (XAMPP) hoặc kho_docker (Docker) sau chuyển đổi 30/11/2026.
        $mysql = CauHinh::lay('DB_DRIVER') === 'mysql';
        $demoDatabase = ($database === 'kho' && strcasecmp(CauHinh::lay('DB_SQLSERVER_INSTANCE', ''), 'HTTT01') === 0)
            || ($mysql && in_array($database, ['kho_xampp', 'kho_docker', 'quan_ly_kho_demo'], true));
        // Trong Compose, MySQL là service nội bộ "db" (không publish ra ngoài loopback); chỉ chấp nhận khi đi cùng kho_docker.
        $dbHost = CauHinh::lay('DB_HOST', '127.0.0.1');
        $dbCucBo = self::mayCucBo($dbHost) || ($mysql && in_array($database, ['kho_docker', 'quan_ly_kho_demo'], true) && $dbHost === 'db');
        if (
            CauHinh::lay('AUTH_ALLOW_SIMPLE_DEMO') !== 'true'
            || CauHinh::lay('APP_ENV', 'development') !== 'development'
            || !$demoDatabase
            || !$dbCucBo
        ) {
            return null;
        }

        foreach (self::nguonChoPhep() as $nguon) {
            if (!self::mayCucBo(parse_url($nguon, PHP_URL_HOST))) {
                return null;
            }
        }

        return self::TAI_KHOAN_MAU[$taiKhoan] ?? null;
    }

    private static function mayCucBo(mixed $may): bool
    {
        return in_array($may, ['localhost', '127.0.0.1', '::1', '[::1]'], true);
    }

    public static function nguonChoPhep(): array
    {
        $url = parse_url(CauHinh::lay('APP_URL', 'http://localhost:8000'));
        $scheme = strtolower($url['scheme'] ?? '');
        $host = strtolower($url['host'] ?? '');
        $port = $url['port'] ?? null;
        if (!in_array($scheme, ['http', 'https'], true) || $host === '') {
            throw new RuntimeException('APP_URL_INVALID');
        }

        $origin = $scheme . '://' . $host;
        if ($port !== null && $port !== ($scheme === 'https' ? 443 : 80)) {
            $origin .= ':' . $port;
        }

        $nguon = array_map('trim', explode(',', CauHinh::lay('CORS_ORIGINS', '')));
        return array_values(array_unique([$origin, ...array_filter($nguon, 'strlen')]));
    }

    public static function maHopLe(?string $maPhien): bool
    {
        return $maPhien !== null && preg_match('/\A[A-Za-z0-9_-]{43}\z/', $maPhien) === 1;
    }

    public static function taoMa(): string
    {
        return rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '=');
    }

    public static function bam(string $giaTri): string
    {
        return hash('sha256', $giaTri);
    }

    public static function csrf(string $maPhien): string
    {
        $khoa = CauHinh::lay('CSRF_SECRET');
        if ($khoa === null || strlen($khoa) < 32) {
            throw new RuntimeException('CSRF_SECRET_REQUIRED');
        }

        return hash_hmac('sha256', "warehouse-csrf\0" . $maPhien, $khoa);
    }

    public static function csrfHopLe(?string $maCsrf): bool
    {
        return $maCsrf !== null && preg_match('/\A[a-f0-9]{64}\z/', $maCsrf) === 1;
    }

    public static function thoiGianDb(int $miliGiay): string
    {
        return gmdate('Y-m-d H:i:s', intdiv($miliGiay, 1000)) . sprintf('.%03d', $miliGiay % 1000);
    }

    public static function msTuDb(string $thoiGian): int
    {
        return (int) (new DateTimeImmutable($thoiGian, new DateTimeZone('UTC')))->format('Uv');
    }

    public static function thoiGianJson(int $miliGiay): string
    {
        return str_replace(' ', 'T', self::thoiGianDb($miliGiay)) . 'Z';
    }

    public static function doDai(string $giaTri): int
    {
        return (int) preg_match_all('/./us', $giaTri);
    }

    public static function khoaIdempotencyHopLe(?string $khoa): bool
    {
        if ($khoa === null || $khoa === '') {
            return false;
        }

        $doDaiUtf16 = self::doDai($khoa) + preg_match_all('/[\x{10000}-\x{10FFFF}]/u', $khoa);
        return $doDaiUtf16 > 0 && $doDaiUtf16 <= 128;
    }

    public static function tieuDeCookie(?string $maPhien): string
    {
        $url = CauHinh::lay('APP_URL', 'http://localhost:8000');
        $duongDan = CauHinh::duongDanGoc() ?: '/';

        $anToan = CauHinh::lay('AUTH_COOKIE_SECURE', 'false') === 'true'
            || CauHinh::lay('APP_ENV', 'development') === 'production'
            || strtolower((string) parse_url($url, PHP_URL_SCHEME)) === 'https';

        $maxAge = $maPhien === null ? 0 : intdiv(self::HET_HAN_TUYET_DOI, 1000);
        $expires = gmdate('D, d M Y H:i:s', $maPhien === null ? 0 : time() + $maxAge) . ' GMT';
        return self::TEN_COOKIE . '=' . ($maPhien ?? '') . '; Path=' . $duongDan
            . '; Expires=' . $expires . '; Max-Age=' . $maxAge . '; HttpOnly; SameSite=Lax'
            . ($anToan ? '; Secure' : '');
    }
}
