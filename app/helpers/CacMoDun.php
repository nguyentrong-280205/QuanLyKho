<?php
declare(strict_types=1);

namespace Kho;

use LogicException;
use stdClass;

final class CacMoDun
{
    private static array $loaded = [];

    public static function lay(string $key): stdClass
    {
        static $paths;
        if (isset(self::$loaded[$key])) {
            return self::$loaded[$key];
        }
        $native = match ($key) {
            'shared/business-context' => NguCanhNghiepVu::ham(),
            'shared/business-repository' => DuLieuNghiepVu::ham(),
            'shared/decimal' => SoThapPhan::ham(),
            default => null,
        };
        if ($native !== null) {
            return self::$loaded[$key] = $native;
        }
        $paths ??= require __DIR__ . '/ban_do_nghiep_vu.php';
        if (!isset($paths[$key])) {
            throw new LogicException('Mô-đun nghiệp vụ chưa đăng ký.');
        }
        return self::$loaded[$key] = (static fn (string $file) => require $file)(KHO_ROOT . '/' . $paths[$key]);
    }
}
