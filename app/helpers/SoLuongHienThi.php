<?php
declare(strict_types=1);

namespace Kho;

final class SoLuongHienThi
{
    public static function dinhDang(string $value): string
    {
        if (!preg_match('~^(-?\d+)(?:\.(\d+))?$~D', $value, $number)) {
            return $value;
        }
        $whole = preg_replace('~\B(?=(\d{3})+(?!\d))~', '.', $number[1]);
        $fraction = rtrim($number[2] ?? '', '0');
        return $whole . ($fraction === '' ? '' : ',' . $fraction);
    }
}
