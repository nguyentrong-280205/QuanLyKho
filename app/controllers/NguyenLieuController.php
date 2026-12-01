<?php
declare(strict_types=1);

namespace Kho;

use stdClass;

final class NguyenLieuController
{
    private const PATH = 'materials/catalog';

    public function __construct(private readonly XacThuc $xacThuc)
    {
    }

    public function hienThi(YeuCau $request): PhanHoi
    {
        try {
            $principal = $this->xacThuc->kiemTra($request);
        } catch (LoiHttp $error) {
            if ($error->status === 401 && $request->method !== 'POST') {
                return PhanHoi::chuyenHuong(CauHinh::duongDanGoc() . '/login');
            }
            throw $error;
        }
        XacThuc::requirePermission($principal, 'materials.read');
        $request->docDuLieu();
        if (isset($request->query['q'])) {
            $request->query['q'] = trim($request->query['q']);
        }
        return $this->danhMuc($request, $principal);
    }

    private function danhMuc(YeuCau $request, stdClass $principal): PhanHoi
    {
        $ops = new TruyVanGiaoDien();
        $id = $request->params['id'] ?? null;
        $mode = $request->params['action'] ?? ($request->path === '/' . self::PATH . '/them' ? 'them' : ($id === null ? 'danh_sach' : 'chi_tiet'));
        if (!in_array($mode, ['danh_sach', 'chi_tiet', 'them', 'sua', 'khoa', 'mo_khoa'], true)
            || ($id !== null && $mode === 'them') || (isset($request->params['action']) && in_array($mode, ['danh_sach', 'chi_tiet'], true))) {
            throw new LoiHttp(404, 'NOT_FOUND', 'Không tìm thấy trang.');
        }

        $canWrite = in_array('materials.write', $principal->permissions, true);
        $base = CauHinh::duongDanGoc() . '/' . self::PATH;
        $units = $ops->doc('/lookups/units', [], $request, $principal)->data;
        $record = $id === null ? null : $ops->doc('/materials/{id}', [], $request, $principal, ['id' => $id]);
        $title = 'Danh mục nguyên liệu';
        $pagePath = self::PATH;
        $logoutKey = YeuCau::maNgauNhien();
        $context = compact('title', 'pagePath', 'principal', 'logoutKey', 'units', 'record', 'canWrite');
        if ($mode === 'danh_sach') {
            $page = $request->query['page'] ?? '1';
            $filters = array_filter(array_intersect_key($request->query, ['q' => true, 'status' => true]), static fn ($value) => $value !== '');
            $query = ['page' => $page, 'pageSize' => '20'] + $filters;
            $result = $ops->doc('/materials', $query, $request, $principal);
            return GiaoDienController::hienThi('materials/danh_sach', $context + [
                'rows' => $result->data, 'page' => (int) $page,
                'last' => max(1, (int) ceil($result->meta->total / 20)),
                'total' => $result->meta->total,
                'filters' => $filters,
            ]);
        }
        if ($mode === 'chi_tiet') {
            return GiaoDienController::hienThi('materials/chi_tiet', $context);
        }
        XacThuc::requirePermission($principal, 'materials.write');
        $form = (array) $record;
        $message = null;
        $status = 200;
        $key = YeuCau::maNgauNhien();
        if ($request->method === 'POST') {
            $this->xacThuc->kiemTraNguon($request);
            $csrf = self::giaTriForm('_csrf');
            $key = self::giaTriForm('_key');
            $form = [
                'code' => trim(self::giaTriForm('code')), 'name' => trim(self::giaTriForm('name')),
                'baseUnitId' => self::giaTriForm('baseUnitId'), 'requiresExpiry' => self::giaTriForm('requiresExpiry') === '1',
                'storageCondition' => trim(self::giaTriForm('storageCondition')),
                'reason' => trim(self::giaTriForm('reason')),
            ];
            $version = filter_var(self::giaTriForm('expectedVersion'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
            $form['version'] = $version;
            $params = $record === null ? [] : ['id' => $record->id];
            [$verb, $path, $fields] = match ($mode) {
                'them' => ['POST', '/materials', array_diff_key($form, ['reason' => true, 'version' => true])],
                'sua' => ['PUT', '/materials/{id}', array_diff_key($form, ['reason' => true, 'version' => true]) + ['expectedVersion' => $version]],
                'khoa', 'mo_khoa' => ['POST', '/materials/{id}/' . ($mode === 'khoa' ? 'lock' : 'unlock'), [
                    'expectedVersion' => $version, 'reason' => $form['reason'],
                ]],
            };
            try {
                $ops->ghi($verb, $path, $request, $principal, $params, (object) $fields, $csrf, $key);
                return PhanHoi::chuyenHuong($record === null ? $base : $base . '/' . $record->id);
            } catch (LoiHttp $error) {
                if (!in_array($error->status, [409, 422], true)) {
                    throw $error;
                }
                $status = $error->status;
                $message = $error->errorCode === 'VALIDATION_FAILED' ? 'Một hoặc nhiều trường chưa hợp lệ.' : $error->getMessage();
                if ($error->errorCode === 'STALE_VERSION') {
                    $form = (array) $record;
                    $key = YeuCau::maNgauNhien();
                }
            }
        }
        return GiaoDienController::hienThi('materials/bieu_mau', $context + compact('form', 'mode', 'key', 'message'), $status);
    }

    private static function giaTriForm(string $field): string
    {
        return is_string($_POST[$field] ?? null) ? $_POST[$field] : '';
    }
}
