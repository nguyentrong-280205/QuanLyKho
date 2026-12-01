<?php
declare(strict_types=1);

namespace Kho;

use RuntimeException;

final class CauHinh
{
    private static ?array $tep = null;

    public static function lay(string $ten, ?string $macDinh = null): ?string
    {
        $value = getenv($ten);
        if ($value !== false) {
            return $value;
        }
        if (self::$tep === null) {
            $file = KHO_ROOT . '/.env';
            self::$tep = is_file($file) ? (parse_ini_file($file, false, INI_SCANNER_RAW)
                ?: throw new RuntimeException('Không đọc được cấu hình .env.')) : [];
        }
        return self::$tep[$ten] ?? $macDinh;
    }

    public static function duongDanGoc(): string
    {
        $path = rtrim((string) parse_url(self::lay('APP_URL', 'http://localhost:8000'), PHP_URL_PATH), '/');
        if (!preg_match('~^(?:/[a-zA-Z0-9._-]+)*$~D', $path) || preg_match('~/(?:\.|\.\.)(?:/|$)~D', $path)) {
            throw new RuntimeException('Đường dẫn APP_URL không hợp lệ.');
        }
        return $path;
    }
}
