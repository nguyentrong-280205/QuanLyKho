<?php
declare(strict_types=1);

namespace Kho;

use Throwable;

final class TrangChuController
{
    public static function taiLieuApi(): PhanHoi
    {
        $contract = json_decode(file_get_contents(KHO_ROOT . '/docs/api_contract.yaml'), false, 256, JSON_THROW_ON_ERROR);
        return GiaoDienController::hienThi('layouts/tai_lieu_api', ['paths' => $contract->paths]);
    }

    public static function sucKhoe(YeuCau $request): PhanHoi
    {
        try {
            $ready = KetNoi::pdo()->query('SELECT COUNT(*) FROM TaiKhoan')->fetchColumn() !== false;
        } catch (Throwable) {
            $ready = false;
        }
        return PhanHoi::json([
            'data' => [
                'status' => $ready ? 'ok' : 'degraded',
                'application' => 'running',
                'database' => $ready ? 'connected' : 'unavailable',
                'service' => 'warehouse-foundation',
            ],
            'meta' => ['correlationId' => $request->correlationId],
        ], $ready ? 200 : 503);
    }
}
