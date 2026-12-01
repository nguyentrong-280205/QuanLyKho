<?php
declare(strict_types=1);

namespace Kho;

use Closure;
use DateTimeImmutable;
use DateTimeZone;
use LogicException;
use stdClass;
use Traversable;

/**
 * Semantics shared by the translated business rules. IDs and fixed-point
 * values retain their source string representation at the HTTP/SQL boundary.
 */
final class TuongThich
{
    public static function nhap(mixed $value): mixed
    {
        if (is_array($value)) {
            return new MangGiaTri(array_map(self::nhap(...), $value));
        }
        if ($value instanceof stdClass) {
            return (object) array_map(self::nhap(...), get_object_vars($value));
        }
        return $value;
    }

    public static function xuat(mixed $value): mixed
    {
        if ($value instanceof MangGiaTri) {
            return array_map(self::xuat(...), $value->phanTu());
        }
        if ($value instanceof stdClass) {
            return (object) array_map(self::xuat(...), self::thuocTinh($value));
        }
        if ($value instanceof SoNguyenLon) {
            throw new LogicException('Định dạng số nguyên lớn trước khi trả JSON.');
        }
        return $value === GiaTri::Thieu ? null : $value;
    }

    public static function mang(array $items = []): MangGiaTri
    {
        return new MangGiaTri($items);
    }

    public static function lap(mixed $value): iterable
    {
        if (is_iterable($value)) {
            return $value;
        }
        if (is_string($value)) {
            return mb_str_split($value, 1, 'UTF-8');
        }
        throw new LogicException('Giá trị không thể lặp.');
    }

    public static function phanTu(mixed $value): array
    {
        $items = self::lap($value);
        return is_array($items) ? array_values($items) : iterator_to_array($items, false);
    }

    public static function thuocTinh(mixed $value): array
    {
        $fields = match (true) {
            $value instanceof stdClass => get_object_vars($value),
            $value instanceof MangGiaTri => $value->phanTu(),
            is_array($value) => $value,
            is_string($value) => mb_str_split($value, 1, 'UTF-8'),
            default => [],
        };
        return array_filter($fields, static fn ($v) => $v !== GiaTri::Thieu);
    }

    public static function lay(mixed $object, mixed $key): mixed
    {
        $key = self::chuoi($key);
        if ($object instanceof LoiHttp && $key === 'code') {
            return $object->errorCode;
        }
        if ($key === 'length') {
            if ($object instanceof MangGiaTri) {
                return count($object->phanTu());
            }
            if (is_string($object)) {
                return mb_strlen($object, 'UTF-8');
            }
        }
        if ($key === 'size' && ($object instanceof BangGiaTri || $object instanceof TapGiaTri)) {
            return $object->size();
        }
        if ($object instanceof MangGiaTri && ctype_digit($key)) {
            return $object->lay((int) $key);
        }
        if (is_array($object) && array_key_exists($key, $object)) {
            return $object[$key];
        }
        if (is_string($object) && ctype_digit($key) && (int) $key < mb_strlen($object, 'UTF-8')) {
            return mb_substr($object, (int) $key, 1, 'UTF-8');
        }
        if (is_object($object)) {
            $fields = get_object_vars($object);
            if (array_key_exists($key, $fields)) {
                return $fields[$key];
            }
        }
        return GiaTri::Thieu;
    }

    public static function gan(mixed $object, mixed $key, mixed $value): mixed
    {
        $key = self::chuoi($key);
        if ($object instanceof MangGiaTri && ctype_digit($key)) {
            $object->gan((int) $key, $value);
        } elseif ($object instanceof stdClass) {
            $object->$key = $value;
        } else {
            throw new LogicException('Không thể gán thuộc tính.');
        }
        return $value;
    }

    public static function rong(mixed $value): bool
    {
        return $value === null || $value === GiaTri::Thieu;
    }

    public static function dung(mixed $value): bool
    {
        return match (true) {
            self::rong($value), $value === false, $value === '' => false,
            $value instanceof SoNguyenLon => $value->giaTri !== '0',
            is_float($value), is_int($value) => $value != 0 && !is_nan((float) $value),
            default => true,
        };
    }

    public static function kieu(mixed $value): string
    {
        return match (true) {
            $value === GiaTri::Thieu => 'undefined',
            is_string($value) => 'string',
            is_bool($value) => 'boolean',
            is_int($value), is_float($value) => 'number',
            $value instanceof SoNguyenLon => 'bigint',
            $value instanceof Closure => 'function',
            default => 'object',
        };
    }

    public static function so(mixed $value): int|float
    {
        return match (true) {
            is_int($value), is_float($value) => $value,
            $value === null, $value === false => 0,
            $value === true => 1,
            is_string($value) && trim($value) === '' => 0,
            is_numeric($value) || $value instanceof SoNguyenLon => self::chuoi($value) + 0,
            default => NAN,
        };
    }

    public static function chuoi(mixed $value): string
    {
        return match (true) {
            $value === null => 'null',
            $value === GiaTri::Thieu => 'undefined',
            $value === true => 'true',
            $value === false => 'false',
            $value instanceof MangGiaTri => $value->join(),
            $value instanceof SoNguyenLon => $value->giaTri,
            is_float($value) && is_nan($value) => 'NaN',
            is_int($value), is_float($value), is_string($value) => (string) $value,
            default => '[object Object]',
        };
    }

    public static function bang(mixed $a, mixed $b): bool
    {
        if ($a instanceof SoNguyenLon && $b instanceof SoNguyenLon) {
            return $a->giaTri === $b->giaTri;
        }
        if ((is_int($a) || is_float($a)) && (is_int($b) || is_float($b))) {
            return $a == $b;
        }
        return $a === $b;
    }

    public static function am(mixed $a): mixed
    {
        return $a instanceof SoNguyenLon ? SoNguyenLon::tao(bcsub('0', $a->giaTri, 0)) : -self::so($a);
    }

    public static function toan(string $op, mixed $a, mixed $b): mixed
    {
        if ($op === '+' && (is_string($a) || is_string($b))) {
            return self::chuoi($a) . self::chuoi($b);
        }
        if (in_array($op, ['<', '<=', '>', '>='], true)) {
            if (is_string($a) && is_string($b)) {
                $cmp = strcmp($a, $b);
            } elseif ($a instanceof SoNguyenLon || $b instanceof SoNguyenLon) {
                $cmp = bccomp(self::chuoi($a), self::chuoi($b), 0);
            } else {
                $left = self::so($a);
                $right = self::so($b);
                if (is_nan((float) $left) || is_nan((float) $right)) {
                    return false;
                }
                $cmp = $left <=> $right;
            }
            return match ($op) { '<' => $cmp < 0, '<=' => $cmp <= 0, '>' => $cmp > 0, '>=' => $cmp >= 0 };
        }
        if ($a instanceof SoNguyenLon && $b instanceof SoNguyenLon) {
            return SoNguyenLon::tao((match ($op) {
                '+' => bcadd(...), '-' => bcsub(...), '*' => bcmul(...),
                '/' => bcdiv(...), '%' => bcmod(...), '**' => bcpow(...),
                default => throw new LogicException('Phép tính số nguyên không hợp lệ.'),
            })($a->giaTri, $b->giaTri, 0));
        }
        $a = self::so($a);
        $b = self::so($b);
        return match ($op) {
            '+' => $a + $b, '-' => $a - $b, '*' => $a * $b,
            '/' => fdiv($a, $b), '%' => fmod($a, $b), '**' => $a ** $b,
            default => throw new LogicException('Phép tính không hợp lệ.'),
        };
    }

    public static function mau(string $pattern, string $flags): MauChuoi
    {
        return new MauChuoi($pattern, $flags);
    }

    public static function chuyen(string $name, array $args): mixed
    {
        $value = array_key_exists(0, $args) ? $args[0] : GiaTri::Thieu;
        return match ($name) {
            'String' => self::chuoi($value),
            'Number' => self::so($value),
            'Boolean' => self::dung($value),
            'BigInt' => SoNguyenLon::tao($value),
            'Array' => self::mang(array_fill(0, (int) $value, GiaTri::Thieu)),
            'Error' => new \RuntimeException(self::chuoi($value)),
            default => throw new LogicException('Chuyển kiểu không hợp lệ.'),
        };
    }

    public static function toanCuc(string $name): mixed
    {
        return match ($name) {
            'Object' => (object) [
                'keys' => static fn ($value) => self::mang(array_map('strval', array_keys(self::thuocTinh($value)))),
                'values' => static fn ($value) => self::mang(array_values(self::thuocTinh($value))),
                'entries' => static function ($value) {
                    $result = [];
                    foreach (self::thuocTinh($value) as $key => $item) {
                        $result[] = self::mang([(string) $key, $item]);
                    }
                    return self::mang($result);
                },
                'fromEntries' => static function ($items) {
                    $result = new stdClass();
                    foreach (self::lap($items) as $pair) {
                        $result->{self::chuoi(self::lay($pair, 0))} = self::lay($pair, 1);
                    }
                    return $result;
                },
                'freeze' => static fn ($value) => $value,
            ],
            'Array' => (object) ['isArray' => static fn ($v) => $v instanceof MangGiaTri],
            'Number' => (object) [
                'isInteger' => static fn ($v) => is_int($v) || (is_float($v) && is_finite($v) && floor($v) === $v),
                'isSafeInteger' => static fn ($v) => (is_int($v) || (is_float($v) && floor($v) === $v)) && abs($v) <= 9007199254740991,
                'isFinite' => static fn ($v) => (is_int($v) || is_float($v)) && is_finite($v),
            ],
            'Date' => (object) [
                'now' => static fn () => (int) floor(microtime(true) * 1000),
                'parse' => static fn ($value) => (new NgayGio($value))->getTime(),
            ],
            'Math' => (object) ['floor' => static fn ($value) => (int) floor(self::so($value))],
            'JSON' => (object) [
                'parse' => static fn ($value) => self::nhap(json_decode($value, false, 128, JSON_THROW_ON_ERROR)),
                'stringify' => self::json(...),
            ],
            'String' => self::chuoi(...),
            'Boolean' => self::dung(...),
            'BigInt' => SoNguyenLon::tao(...),
            'Promise' => (object) ['all' => static fn ($results) => $results],
            default => throw new LogicException('Hàm dùng chung không hợp lệ.'),
        };
    }

    public static function json(mixed $value): string
    {
        return json_encode(self::xuat($value), JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_LINE_TERMINATORS);
    }

    public static function goi(mixed $object, mixed $method, array $args, bool $optional = false): mixed
    {
        $method = self::chuoi($method);
        if (is_object($object) && method_exists($object, $method)) {
            return $object->$method(...$args);
        }
        $fn = self::lay($object, $method);
        if ($fn instanceof Closure) {
            return $fn(...$args);
        }
        if ($optional && self::rong($object)) {
            return GiaTri::Thieu;
        }
        if (is_string($object)) {
            return self::chuoiGoi($object, $method, $args);
        }
        if ($method === 'toString' && ($object instanceof SoNguyenLon || is_numeric($object))) {
            return self::chuoi($object);
        }
        if ($optional && $fn === GiaTri::Thieu) {
            return GiaTri::Thieu;
        }
        throw new LogicException('Không tìm thấy phương thức nghiệp vụ ' . $method . '.');
    }

    private static function chuoiGoi(string $value, string $method, array $args): mixed
    {
        $arg = $args[0] ?? null;
        return match ($method) {
            'toString' => $value,
            'trim' => trim($value),
            'toLowerCase' => mb_strtolower($value, 'UTF-8'),
            'toUpperCase' => mb_strtoupper($value, 'UTF-8'),
            'startsWith' => str_starts_with($value, self::chuoi($arg)),
            'endsWith' => str_ends_with($value, self::chuoi($arg)),
            'includes' => str_contains($value, self::chuoi($arg)),
            'split' => self::mang($arg === '' ? mb_str_split($value) : explode($arg, $value)),
            'slice' => self::catChuoi($value, (int) $arg, isset($args[1]) ? (int) $args[1] : null),
            'replace' => $arg instanceof MauChuoi ? $arg->replace($value, $args[1])
                : (($at = strpos($value, (string) $arg)) === false ? $value : substr_replace($value, $args[1], $at, strlen($arg))),
            'localeCompare' => strcmp($value, self::chuoi($arg)),
            'padStart' => str_pad($value, (int) $arg, $args[1] ?? ' ', STR_PAD_LEFT),
            'padEnd' => str_pad($value, (int) $arg, $args[1] ?? ' ', STR_PAD_RIGHT),
            'normalize' => self::boDau($value),
            default => throw new LogicException('Không hỗ trợ thao tác chuỗi ' . $method . '.'),
        };
    }

    private static function catChuoi(string $value, int $start, ?int $end): string
    {
        $n = mb_strlen($value, 'UTF-8');
        $start = $start < 0 ? max(0, $n + $start) : min($n, $start);
        $end = $end === null ? $n : ($end < 0 ? max(0, $n + $end) : min($n, $end));
        return mb_substr($value, $start, max(0, $end - $start), 'UTF-8');
    }

    private static function boDau(string $value): string
    {
        if (class_exists(\Normalizer::class)) {
            return \Normalizer::normalize($value, \Normalizer::FORM_D) ?: $value;
        }
        $groups = [
            'A' => 'ÀÁẠẢÃÂẦẤẬẨẪĂẰẮẶẲẴ', 'E' => 'ÈÉẸẺẼÊỀẾỆỂỄ', 'I' => 'ÌÍỊỈĨ',
            'O' => 'ÒÓỌỎÕÔỒỐỘỔỖƠỜỚỢỞỠ', 'U' => 'ÙÚỤỦŨƯỪỨỰỬỮ', 'Y' => 'ỲÝỴỶỸ',
        ];
        $replace = [];
        foreach ($groups as $ascii => $accents) {
            foreach (mb_str_split($accents, 1, 'UTF-8') as $letter) {
                $replace[$letter] = $ascii;
                $replace[mb_strtolower($letter, 'UTF-8')] = strtolower($ascii);
            }
        }
        return strtr($value, $replace);
    }

    public static function crypto(): stdClass
    {
        return (object) ['randomUUID' => YeuCau::maNgauNhien(...)];
    }
}
