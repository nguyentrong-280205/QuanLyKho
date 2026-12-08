<?php
declare(strict_types=1);

namespace Kho;

use stdClass;

/** Hồ sơ khách hàng của tài khoản hiện hành: xem và tự cập nhật họ tên, điện thoại, email, địa chỉ giao mặc định. */
final class HoSoKhachHang
{
    public static function doc(stdClass $req): stdClass
    {
        $db = new PhienTruyVan(KetNoi::pdo());
        return self::dto(self::khach($db, $req->principal));
    }

    public static function capNhat(stdClass $req): stdClass
    {
        return NguCanhNghiepVu::ghi($req, 'customers.updateProfile', static function (PhienTruyVan $db) use ($req): stdClass {
            $khach = self::khach($db, $req->principal, true);
            $body = $req->body;
            $version = TuongThich::lay($body, 'expectedVersion');
            if (!is_int($version) || (int) $khach->version !== $version) {
                NguCanhNghiepVu::fail(409, 'STALE_VERSION', 'Dữ liệu đã thay đổi. Hãy tải lại.');
            }
            $chuoi = static function (string $key) use ($body): ?string {
                $value = TuongThich::lay($body, $key);
                $value = is_string($value) ? trim($value) : '';
                return $value === '' ? null : $value;
            };
            $moi = (object) [
                'name' => $chuoi('name'), 'phone' => $chuoi('phone'), 'email' => $chuoi('email'), 'address' => $chuoi('address'),
            ];
            if ($moi->name === null || $moi->phone === null || $moi->address === null) {
                NguCanhNghiepVu::fail(422, 'VALIDATION_FAILED', 'Họ tên, điện thoại và địa chỉ là bắt buộc.');
            }
            DuLieuNghiepVu::update($db, 'KhachHang', (object) ['id' => $khach->id], (object) [
                'name' => $moi->name, 'phone' => $moi->phone, 'email' => $moi->email, 'address' => $moi->address,
                'version' => (int) $khach->version + 1, 'updated_at' => NguCanhNghiepVu::now(),
            ]);
            $sau = NguCanhNghiepVu::requireRow(DuLieuNghiepVu::one($db, 'KhachHang', (object) ['id' => $khach->id]));
            DuLieuNghiepVu::audit($db, $req->principal, 'customers.updateProfile', 'KhachHang', $khach->id, $khach, $sau, $req->correlationId);
            return self::dto($sau);
        });
    }

    private static function khach(PhienTruyVan $db, stdClass $principal, bool $khoa = false): stdClass
    {
        $id = $principal->customerId ?? null;
        if (!$id) {
            NguCanhNghiepVu::fail(403, 'CUSTOMER_REQUIRED', 'Chức năng này yêu cầu tài khoản khách hàng.');
        }
        $khach = NguCanhNghiepVu::requireRow(DuLieuNghiepVu::one($db, 'KhachHang', (object) ['id' => $id], $khoa ? (object) ['lock' => true] : null));
        if ($khach->status !== 'ACTIVE') {
            NguCanhNghiepVu::fail(403, 'CUSTOMER_LOCKED', 'Hồ sơ khách hàng đã khóa.');
        }
        return $khach;
    }

    private static function dto(stdClass $khach): stdClass
    {
        return (object) [
            'id' => (string) $khach->id, 'code' => $khach->code, 'name' => $khach->name, 'phone' => (string) ($khach->phone ?? ''),
            'email' => $khach->email ?? null, 'address' => (string) ($khach->address ?? ''), 'version' => (int) $khach->version,
        ];
    }
}
