<?php
declare(strict_types=1);

namespace Kho;

final class GiaoDienController
{
    public static function hienThi(string $view, array $data, int $status = 200): PhanHoi
    {
        $render = static function (string $__file, array $__data): void {
            $base = CauHinh::duongDanGoc();
            $e = static fn (mixed $value): string => htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            $url = static fn (string $path): string => $e($base . '/' . ltrim($path, '/'));
            extract($__data, EXTR_SKIP);
            require $__file;
        };
        $depth = ob_get_level();
        ob_start();
        try {
            $render(KHO_ROOT . '/app/views/' . $view . '.php', $data);
            $response = PhanHoi::html((string) ob_get_contents(), $status);
            $response->headers['Cache-Control'] = 'no-store';
            return $response;
        } finally {
            while (ob_get_level() > $depth) {
                ob_end_clean();
            }
        }
    }
}
