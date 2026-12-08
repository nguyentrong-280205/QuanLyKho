<?php
declare(strict_types=1);

namespace Kho;

use stdClass;

/** Trang "Hồ sơ của tôi" cho tài khoản khách hàng: nhập họ tên, điện thoại, email, địa chỉ để điền sẵn vào form đơn hàng. */
final class HoSoKhachWebController
{
    public function __construct(private readonly XacThuc $auth)
    {
    }

    public function hienThi(YeuCau $request): PhanHoi
    {
        try {
            $principal = $this->auth->kiemTra($request);
        } catch (LoiHttp $error) {
            if ($error->status === 401 && $request->method !== 'POST') {
                return PhanHoi::chuyenHuong(CauHinh::duongDanGoc() . '/login');
            }
            throw $error;
        }
        XacThuc::requirePermission($principal, 'orders.read');
        if ($principal->customerId === null) {
            throw new LoiHttp(403, 'CUSTOMER_REQUIRED', 'Chỉ tài khoản khách hàng có hồ sơ khách hàng.');
        }
        $request->docDuLieu();
        $ops = new TruyVanGiaoDien();
        $ho_so = $ops->doc('/customers/me', [], $request, $principal);
        $form = ['name' => $ho_so->name, 'phone' => $ho_so->phone, 'email' => $ho_so->email ?? '', 'address' => $ho_so->address, 'version' => $ho_so->version];
        $message = null;
        $fieldErrors = [];
        $status = 200;
        $key = YeuCau::maNgauNhien();
        if ($request->method === 'POST') {
            $this->auth->kiemTraNguon($request);
            $key = self::text($_POST['_key'] ?? null);
            $form = [
                'name' => trim(self::text($_POST['name'] ?? null)), 'phone' => trim(self::text($_POST['phone'] ?? null)),
                'email' => trim(self::text($_POST['email'] ?? null)), 'address' => trim(self::text($_POST['address'] ?? null)),
                'version' => filter_var(self::text($_POST['expectedVersion'] ?? null), FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]),
            ];
            $body = ['expectedVersion' => $form['version'], 'name' => $form['name'], 'phone' => $form['phone'], 'address' => $form['address']];
            if ($form['email'] !== '') {
                $body['email'] = $form['email'];
            }
            try {
                $ops->ghi('PUT', '/customers/me', $request, $principal, [], (object) $body, self::text($_POST['_csrf'] ?? null), $key);
                return PhanHoi::chuyenHuong(CauHinh::duongDanGoc() . '/profile?notice=saved');
            } catch (LoiHttp $error) {
                if (!in_array($error->status, [409, 422], true)) {
                    throw $error;
                }
                $status = $error->status;
                $message = $error->errorCode === 'VALIDATION_FAILED' ? 'Một hoặc nhiều trường chưa hợp lệ.' : $error->getMessage();
                $fieldErrors = $error->details['fieldErrors'] ?? [];
                if ($error->errorCode === 'STALE_VERSION') {
                    $form = ['name' => $ho_so->name, 'phone' => $ho_so->phone, 'email' => $ho_so->email ?? '', 'address' => $ho_so->address, 'version' => $ho_so->version];
                    $key = YeuCau::maNgauNhien();
                }
            }
        }
        $title = 'Hồ sơ của tôi';
        $pagePath = 'profile';
        $logoutKey = YeuCau::maNgauNhien();
        $notice = self::text($request->query['notice'] ?? null) === 'saved' ? 'Đã lưu hồ sơ. Thông tin này sẽ được điền sẵn vào đơn hàng mới.' : null;
        return GiaoDienController::hienThi('profile/ho_so', compact(
            'title', 'pagePath', 'logoutKey', 'principal', 'ho_so', 'form', 'key', 'message', 'fieldErrors', 'notice',
        ), $status);
    }

    private static function text(mixed $value): string
    {
        return is_string($value) ? $value : '';
    }
}
