<?php
declare(strict_types=1);

namespace Kho;

use RuntimeException;

final class MatKhau
{
    // The salt and digest are fixed zero bytes for unknown-account timing.
    private const BAM_GIA = '$argon2id$v=19$m=65536,t=3,p=1$AAAAAAAAAAAAAAAAAAAAAA$AAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAA';

    public static function tao(string $matKhau): string
    {
        $tuyChon = [
            'memory_cost' => self::thamSo('ARGON2_MEMORY_COST', 65536, 4294967295),
            'time_cost' => self::thamSo('ARGON2_TIME_COST', 3, 4294967295),
            'threads' => self::thamSo('ARGON2_PARALLELISM', 1, 16777215),
        ];
        if ($tuyChon['memory_cost'] < 8 * $tuyChon['threads']) {
            throw new RuntimeException('INVALID_ARGON2_MEMORY_PARALLELISM');
        }
        return password_hash($matKhau, PASSWORD_ARGON2ID, $tuyChon);
    }

    private static function thamSo(string $ten, int $min, int $max): int
    {
        $value = filter_var(CauHinh::lay($ten, (string) $min), FILTER_VALIDATE_INT, [
            'options' => ['min_range' => $min, 'max_range' => $max],
        ]);
        if ($value === false) {
            throw new RuntimeException('INVALID_' . $ten);
        }
        return $value;
    }

    public static function khop(?string $maBam, string $matKhau): bool
    {
        if ($maBam === null || !str_starts_with($maBam, '$argon2id$')) {
            password_verify($matKhau, self::BAM_GIA);
            return false;
        }

        // Node argon2 serializes PHC parameters as m,p,t. PHP's decoder expects m,t,p.
        // Normalize the representation used for verification while preserving the stored string.
        $maBam = preg_replace(
            '/\A(\$argon2id\$v=\d+\$)m=(\d+),p=(\d+),t=(\d+)\$/',
            '\1m=\2,t=\4,p=\3$',
            $maBam,
        );
        return $maBam !== null && password_verify($matKhau, $maBam);
    }
}
