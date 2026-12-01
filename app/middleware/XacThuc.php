<?php
declare(strict_types=1);

namespace Kho;

use stdClass;

final class XacThuc
{
    public function __construct(private readonly NguoiDung $nguoiDung = new NguoiDung())
    {
    }

    public function kiemTra(YeuCau $r, bool $ghiHoatDong = true): stdClass
    {
        $chuThe = $this->nguoiDung->me($r->cookie(BaoMatPhien::TEN_COOKIE), $ghiHoatDong);
        $r->sessionIdleExpiresAt = $chuThe->idleExpiresAt;
        return $chuThe;
    }

    public function model(): NguoiDung
    {
        return $this->nguoiDung;
    }

    public function kiemTraNguon(YeuCau $r, bool $batBuoc = false): void
    {
        $nguon = $r->header('Origin');
        if ($nguon === null && !$batBuoc) {
            return;
        }
        if (!in_array($nguon, BaoMatPhien::nguonChoPhep(), true)) {
            throw new LoiHttp(
                403,
                'ORIGIN_FORBIDDEN',
                $batBuoc ? 'Origin required and must be allowed' : 'Origin not allowed',
            );
        }
    }

    public function kiemTraCsrf(YeuCau $r): void
    {
        if (in_array($r->method, ['GET', 'HEAD', 'OPTIONS'], true)) {
            return;
        }
        $phien = $r->cookie(BaoMatPhien::TEN_COOKIE);
        if ($phien === null || $phien === '') {
            return;
        }

        $csrf = $r->header('X-CSRF-Token');
        if (!BaoMatPhien::csrfHopLe($csrf) || !hash_equals(BaoMatPhien::csrf($phien), $csrf)) {
            throw new LoiHttp(403, 'CSRF_INVALID', 'Invalid CSRF token');
        }
    }

    public static function requirePermission(?stdClass $chuThe, string $quyen): void
    {
        if ($chuThe === null) {
            throw new LoiHttp(401, 'AUTHENTICATION_REQUIRED', 'Authentication required');
        }
        if (!in_array($quyen, $chuThe->permissions, true)) {
            throw new LoiHttp(403, 'FORBIDDEN', 'Permission denied');
        }
    }

    public static function assertCustomerScope(stdClass $chuThe, string $customerId): void
    {
        if ($chuThe->customerId !== $customerId) {
            throw new LoiHttp(403, 'FORBIDDEN', 'Customer scope denied');
        }
    }
}
