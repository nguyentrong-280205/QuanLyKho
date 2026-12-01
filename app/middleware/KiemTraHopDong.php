<?php
declare(strict_types=1);

namespace Kho;

use RuntimeException;
use stdClass;

final class KiemTraHopDong
{
    private const SO_NGUYEN_AN_TOAN = 9007199254740991;
    private const BIGINT_KHONG_DAU = '18446744073709551615';

    public static function kiemTra(YeuCau $request, stdClass $operation, stdClass $contract): void
    {
        $bodySchema = $operation->requestBody->content->{'application/json'}->schema ?? null;
        if ($bodySchema !== null) {
            $request->body = self::giaTriHopLe($request->body, $bodySchema, $contract);
        }

        $querySchemas = [];
        foreach ($operation->parameters ?? [] as $parameter) {
            $name = $parameter->name;
            switch ($parameter->in) {
                case 'path':
                    self::giaTriHopLe($request->params[$name] ?? null, $parameter->schema, $contract);
                    break;
                case 'header':
                    if ($parameter->required ?? false) {
                        self::giaTriHopLe($request->header($name), $parameter->schema, $contract);
                    }
                    break;
                case 'query':
                    $querySchemas[$name] = $parameter->schema;
                    break;
            }
        }

        $query = [];
        foreach ($querySchemas as $name => $schema) {
            // Services own context-specific checks for absent filters and their defaults.
            if (!array_key_exists($name, $request->query)) {
                continue;
            }
            $value = $request->query[$name];
            if (($schema->type ?? null) === 'integer' && is_string($value)) {
                $value = self::soTruyVan($value);
            }
            $query[$name] = self::giaTriHopLe($value, $schema, $contract);
        }
        if (array_diff_key($request->query, $querySchemas) !== []) {
            throw new LoiHttp(422, 'QUERY_INVALID', 'Bộ lọc không được hỗ trợ.');
        }
        $request->query = $query;
    }

    private static function giaTriHopLe(mixed $value, stdClass $schema, stdClass $contract): mixed
    {
        $loi = [];
        $value = self::kiemTraGiaTri($value, $schema, $contract, '', $loi);
        if ($loi !== []) {
            throw new LoiHttp(422, 'VALIDATION_FAILED', 'Invalid request', ['fieldErrors' => $loi]);
        }
        return $value;
    }

    private static function kiemTraGiaTri(
        mixed $value, stdClass $schema, stdClass $contract, string $path, array &$loi,
    ): mixed {
        if ($value === null && ($schema->nullable ?? false)) {
            return null;
        }
        if (isset($schema->{'$ref'})) {
            return self::kiemTraGiaTri($value, self::thamChieu($schema->{'$ref'}, $contract), $contract, $path, $loi);
        }
        if (isset($schema->enum)) {
            if (!in_array($value, $schema->enum, true)) {
                self::themLoi($loi, $path);
            }
            return $value;
        }

        $type = $schema->type ?? 'string';
        switch ($type) {
            case 'object':
                if (!$value instanceof stdClass) {
                    self::themLoi($loi, $path);
                    return $value;
                }
                $properties = (array) ($schema->properties ?? []);
                foreach ($properties as $name => $child) {
                    $childPath = self::noiDuongDan($path, (string) $name);
                    if (property_exists($value, (string) $name)) {
                        $value->$name = self::kiemTraGiaTri($value->$name, $child, $contract, $childPath, $loi);
                    } elseif (in_array($name, $schema->required ?? [], true)) {
                        self::themLoi($loi, $childPath);
                    }
                }
                if (($schema->additionalProperties ?? true) === false && array_diff_key((array) $value, $properties)) {
                    self::themLoi($loi, $path);
                }
                break;
            case 'array':
                if (!is_array($value) || !array_is_list($value)) {
                    self::themLoi($loi, $path);
                    return $value;
                }
                if (count($value) < ($schema->minItems ?? 0) || count($value) > ($schema->maxItems ?? PHP_INT_MAX)) {
                    self::themLoi($loi, $path);
                }
                foreach ($value as $index => $item) {
                    $value[$index] = self::kiemTraGiaTri(
                        $item, $schema->items, $contract, self::noiDuongDan($path, (string) $index), $loi,
                    );
                }
                break;
            case 'boolean':
                if (!is_bool($value)) {
                    self::themLoi($loi, $path);
                }
                break;
            case 'integer':
            case 'number':
                if (
                    (!is_int($value) && !is_float($value))
                    || !is_finite((float) $value)
                    || ($type === 'integer' && (floor((float) $value) != $value || abs($value) > self::SO_NGUYEN_AN_TOAN))
                    || $value < ($schema->minimum ?? -INF)
                    || $value > ($schema->maximum ?? INF)
                ) {
                    self::themLoi($loi, $path);
                } elseif ($type === 'integer') {
                    return (int) $value;
                }
                break;
            default:
                if (!is_string($value)) {
                    self::themLoi($loi, $path);
                    break;
                }
                self::kiemTraChuoi($value, $schema, $path, $loi);
        }
        return $value;
    }

    private static function kiemTraChuoi(string $value, stdClass $schema, string $path, array &$loi): void
    {
        $length = preg_match_all('/./us', $value);
        if ($length === false) {
            self::themLoi($loi, $path);
            return;
        }
        $length += preg_match_all('/[\x{10000}-\x{10FFFF}]/u', $value);
        if ($length < ($schema->minLength ?? 0) || $length > ($schema->maxLength ?? PHP_INT_MAX)) {
            self::themLoi($loi, $path);
        }
        if (isset($schema->pattern)) {
            $match = preg_match('~' . str_replace('~', '\~', $schema->pattern) . '~D', $value);
            if ($match !== 1) {
                self::themLoi($loi, $path);
            }
            if ($schema->pattern === '^[1-9][0-9]*$') {
                if ($length > 20) {
                    self::themLoi($loi, $path);
                }
                if ($match !== 1 || $length > 20 || ($length === 20 && strcmp($value, self::BIGINT_KHONG_DAU) > 0)) {
                    self::themLoi($loi, $path);
                }
            }
        }
        $format = $schema->format ?? null;
        if (
            ($format === 'date' && !self::ngayHopLe($value))
            || ($format === 'date-time' && !self::ngayGioHopLe($value))
        ) {
            self::themLoi($loi, $path);
        }
    }

    private static function ngayHopLe(string $value): bool
    {
        return preg_match('/\A([0-9]{4})-([0-9]{2})-([0-9]{2})\z/', $value, $matches) === 1
            && checkdate((int) $matches[2], (int) $matches[3], (int) $matches[1] ?: 400);
    }

    private static function ngayGioHopLe(string $value): bool
    {
        return preg_match('/\A([0-9]{4}-[0-9]{2}-[0-9]{2})T(?:[01]\d|2[0-3]):[0-5]\d(?::[0-5]\d(?:\.\d+)?)?(?:Z|[+-]\d{2}:?\d{2})\z/', $value, $matches) === 1
            && self::ngayHopLe($matches[1]);
    }

    private static function soTruyVan(string $value): int|float
    {
        $value = preg_replace('/\A[\p{Z}\x{0009}-\x{000D}\x{FEFF}]+|[\p{Z}\x{0009}-\x{000D}\x{FEFF}]+\z/u', '', $value);
        if ($value === '') {
            return 0;
        }
        if ($value !== null && is_numeric($value)) {
            return (float) $value;
        }
        if ($value !== null && preg_match('/\A0([xX][0-9a-fA-F]+|[bB][01]+|[oO][0-7]+)\z/', $value)) {
            $base = ['x' => 16, 'b' => 2, 'o' => 8][strtolower($value[1])];
            return intval(substr($value, 2), $base);
        }
        return NAN;
    }

    private static function thamChieu(string $ref, stdClass $contract): stdClass
    {
        if (!str_starts_with($ref, '#/')) {
            throw new RuntimeException('Tham chiếu hợp đồng ngoài tài liệu.');
        }
        $schema = $contract;
        foreach (explode('/', substr($ref, 2)) as $part) {
            $key = strtr($part, ['~1' => '/', '~0' => '~']);
            $schema = $schema->$key ?? null;
            if (!$schema instanceof stdClass) {
                throw new RuntimeException('Thiếu schema trong hợp đồng API.');
            }
        }
        return $schema;
    }

    private static function noiDuongDan(string $path, string $key): string
    {
        return $path === '' ? $key : "$path.$key";
    }

    private static function themLoi(array &$loi, string $path): void
    {
        $loi[] = ['field' => $path, 'message' => 'Invalid value'];
    }
}
