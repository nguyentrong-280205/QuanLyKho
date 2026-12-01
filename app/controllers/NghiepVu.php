<?php
declare(strict_types=1);

namespace Kho;

use LogicException;
use stdClass;

final class NghiepVu
{
    private static function dauVao(YeuCau $request, stdClass $principal, array $permissions): stdClass
    {
        return (object) [
            'body' => $request->body === null ? GiaTri::Thieu : TuongThich::nhap($request->body),
            'params' => (object) $request->params,
            'query' => (object) $request->query,
            'principal' => TuongThich::nhap($principal),
            'permissions' => TuongThich::mang($permissions),
            'key' => $request->header('Idempotency-Key') ?? GiaTri::Thieu,
            'correlationId' => $request->correlationId,
        ];
    }

    public static function ghi(YeuCau $request, stdClass $principal, array $permissions, string $operation, callable $callback, int $status = 200): PhanHoi
    {
        $input = self::dauVao($request, $principal, $permissions);
        $result = NguCanhNghiepVu::ghi($input, $operation, static fn (PhienTruyVan $db) =>
            TuongThich::nhap($callback($db->pdo, TuongThich::xuat($input->principal))), $status);
        return PhanHoi::json(TuongThich::xuat($result->body), $result->status);
    }

    public static function handlers(stdClass $contract): array
    {
        $business = CacMoDun::lay('business');
        $handlers = ($business->createBusiness)(null, null, $contract)->handlers;
        return get_object_vars($handlers);
    }

    public static function xuLy(callable $handler, YeuCau $request, stdClass $principal, array $permissions): PhanHoi
    {
        [$data, $status, $headers] = self::ketQua($handler, $request, $principal, $permissions);
        return PhanHoi::json($data, $status, $headers);
    }

    public static function doc(callable $handler, YeuCau $request, stdClass $principal, array $permissions): mixed
    {
        [$data, $status] = self::ketQua($handler, $request, $principal, $permissions);
        if ($status !== 200) {
            throw new LogicException('Thao tác đọc trả trạng thái không hợp lệ.');
        }
        return $data;
    }

    private static function ketQua(callable $handler, YeuCau $request, stdClass $principal, array $permissions): array
    {
        $input = self::dauVao($request, $principal, $permissions);
        $status = 200;
        $response = null;
        $headers = [];
        $output = (object) [
            'locals' => (object) ['principal' => $input->principal, 'correlationId' => $request->correlationId],
        ];
        $output->status = static function (int $code) use (&$status, $output): stdClass {
            $status = $code;
            return $output;
        };
        $output->json = static function (mixed $data) use (&$response, &$status, &$headers): array {
            return $response = [TuongThich::xuat($data), $status, $headers];
        };
        $output->set = static function (string $name, string $value) use (&$headers, $output): stdClass {
            $headers[$name] = $value;
            return $output;
        };
        $handler((object) [
            'body' => $input->body,
            'params' => $input->params,
            'validatedQuery' => $input->query,
            'operationPermissions' => $input->permissions,
            'get' => $request->header(...),
        ], $output);
        return $response ?? throw new LogicException('Thao tác không trả phản hồi.');
    }
}
