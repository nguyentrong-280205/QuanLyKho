<?php
declare(strict_types=1);

namespace Kho;

use stdClass;

/** Bộ xử lý API hồ sơ khách hàng: customers.profile, customers.updateProfile. */
final class HoSoKhachHangController
{
    public static function handlers(): stdClass
    {
        $nguCanh = TuongThich::lay(CacMoDun::lay('modules/warehouse/controller'), 'requestContext');
        return (object) [
            'customers.profile' => static fn ($req, $res) => ($res->json)(HoSoKhachHang::doc($nguCanh($req, $res))),
            'customers.updateProfile' => static function ($req, $res) use ($nguCanh) {
                $ketQua = HoSoKhachHang::capNhat($nguCanh($req, $res));
                return ($res->json)($ketQua->body);
            },
        ];
    }
}
