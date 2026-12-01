<?php
declare(strict_types=1);

namespace Kho;

use stdClass;

final class SoThapPhan
{
    private static function loi(): never
    {
        throw new LoiHttp(422, 'DECIMAL_INVALID', 'Số thập phân không hợp lệ hoặc vượt độ chính xác cho phép.');
    }

    public static function parse(mixed $value, int $scale = 6, int $precision = 20, bool $signed = false): SoNguyenLon
    {
        if (!is_string($value) || !preg_match($signed ? '/^-?\d+(?:\.\d+)?$/D' : '/^\d+(?:\.\d+)?$/D', $value)) {
            self::loi();
        }
        $negative = str_starts_with($value, '-');
        [$whole, $fraction] = array_pad(explode('.', ltrim($value, '-'), 2), 2, '');
        if (strlen($fraction) > $scale || strlen(ltrim($whole, '0')) > $precision - $scale) {
            self::loi();
        }
        $scaled = ltrim($whole . str_pad($fraction, $scale, '0'), '0') ?: '0';
        return SoNguyenLon::tao(($negative ? '-' : '') . $scaled);
    }

    public static function format(SoNguyenLon $value, int $scale = 6): string
    {
        $negative = str_starts_with($value->giaTri, '-');
        $digits = str_pad(ltrim($value->giaTri, '-'), $scale + 1, '0', STR_PAD_LEFT);
        $text = $scale ? substr($digits, 0, -$scale) . '.' . substr($digits, -$scale) : $digits;
        return ($negative ? '-' : '') . $text;
    }

    public static function positive(mixed $value, int $scale = 6): SoNguyenLon
    {
        $number = self::parse($value, $scale);
        if ($number->giaTri === '0') {
            self::loi();
        }
        return $number;
    }

    private static function ten(int $scale): SoNguyenLon
    {
        return SoNguyenLon::tao('1' . str_repeat('0', $scale));
    }

    private static function ceilDivide(SoNguyenLon $a, SoNguyenLon $b): SoNguyenLon
    {
        if (bccomp($a->giaTri, '0', 0) < 0 || bccomp($b->giaTri, '0', 0) <= 0) {
            self::loi();
        }
        return SoNguyenLon::tao(bcdiv(bcsub(bcadd($a->giaTri, $b->giaTri, 0), '1', 0), $b->giaTri, 0));
    }

    public static function money(mixed $quantity, mixed $price): string
    {
        $raw = bcmul(self::positive($quantity)->giaTri, self::parse($price)->giaTri, 0);
        $amount = bcdiv(bcadd($raw, '500000000000', 0), '1000000000000', 0);
        if (strlen($amount) > 20) {
            self::loi();
        }
        return $amount;
    }

    public static function convert(mixed $quantity, mixed $factor, bool $discrete = false): string
    {
        $raw = bcmul(self::positive($quantity)->giaTri, self::positive($factor, 9)->giaTri, 0);
        $base = '1000000000';
        if (bcmod($raw, $base, 0) !== '0') {
            self::loi();
        }
        $result = bcdiv($raw, $base, 0);
        if (strlen($result) > 20 || ($discrete && bcmod($result, '1000000', 0) !== '0')) {
            self::loi();
        }
        return self::format(SoNguyenLon::tao($result));
    }

    public static function demand(mixed $output, mixed $perBatch, mixed $batchOutput, bool $discrete): string
    {
        $raw = SoNguyenLon::tao(bcmul(self::positive($output)->giaTri, self::positive($perBatch)->giaTri, 0));
        $quantum = $discrete ? '1000000' : '1';
        $denominator = SoNguyenLon::tao(bcmul(self::positive($batchOutput)->giaTri, $quantum, 0));
        $quantity = bcmul(self::ceilDivide($raw, $denominator)->giaTri, $quantum, 0);
        if (strlen($quantity) > 20) {
            self::loi();
        }
        return self::format(SoNguyenLon::tao($quantity));
    }

    public static function ham(): stdClass
    {
        return (object) [
            'parse' => self::parse(...), 'format' => self::format(...), 'positive' => self::positive(...),
            'money' => self::money(...), 'convert' => self::convert(...), 'demand' => self::demand(...),
            'ten' => self::ten(...), 'ceilDivide' => self::ceilDivide(...),
        ];
    }
}
