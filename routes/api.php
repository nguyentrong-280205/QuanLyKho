<?php
declare(strict_types=1);

use Kho\BangChungController;
use Kho\DinhTuyen;
use Kho\KiemTraHopDong;
use Kho\LoiHttp;
use Kho\NghiepVu;
use Kho\PhanHoi;
use Kho\XacThuc;
use Kho\YeuCau;

return static function (DinhTuyen $router, XacThuc $auth): void {
    $contract = json_decode(file_get_contents(KHO_ROOT . '/docs/api_contract.yaml'), false, 256, JSON_THROW_ON_ERROR);
    $evidence = BangChungController::handlers();
    $operations = NghiepVu::handlers($contract);

    $router->them('GET', '/api/v1/openapi.json', static function () use ($contract, $operations, $evidence): PhanHoi {
        $runtime = json_decode(file_get_contents(KHO_ROOT . '/docs/runtime_api.json'), false, 256, JSON_THROW_ON_ERROR);
        $runtime->info->title = 'Warehouse API · PHP MVC';
        $runtime->info->description = 'API PHP MVC cho hệ thống quản lý kho.';
        foreach ($contract->paths as $path => $definition) {
            foreach ($definition as $verb => $operation) {
                if (!isset($operations[$operation->operationId]) && !isset($evidence[$operation->operationId])) {
                    continue;
                }
                $runtimePath = '/api/v1' . $path;
                $runtime->paths->$runtimePath ??= new stdClass();
                $runtime->paths->$runtimePath->$verb = $operation;
            }
        }
        foreach ($contract->components as $group => $values) {
            $runtime->components->$group = (object) [
                ...(array) ($runtime->components->$group ?? []),
                ...(array) $values,
            ];
        }
        $runtime->servers = [(object) ['url' => Kho\CauHinh::duongDanGoc() ?: '/']];
        return PhanHoi::json($runtime);
    });

    foreach ($contract->paths as $path => $definition) {
        foreach ($definition as $verb => $operation) {
            $id = $operation->operationId ?? null;
            if (!isset($operations[$id]) && !isset($evidence[$id])) {
                continue;
            }
            $router->them($verb, '/api/v1' . $path,
                static function (YeuCau $request) use ($auth, $contract, $operation, $id, $operations, $evidence): PhanHoi {
                    $auth->kiemTraCsrf($request);
                    $principal = $auth->kiemTra($request);
                    $permissions = $operation->{'x-permissions'} ?? [];
                    if (!array_intersect($permissions, $principal->permissions)) {
                        throw new LoiHttp(403, 'FORBIDDEN', 'Không có quyền thực hiện chức năng.');
                    }
                    KiemTraHopDong::kiemTra($request, $operation, $contract);
                    return isset($evidence[$id])
                        ? $evidence[$id]($request, $principal)
                        : NghiepVu::xuLy($operations[$id], $request, $principal, $permissions);
                });
        }
    }
};
