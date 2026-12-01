<?php
declare(strict_types=1);

namespace Kho;

use InvalidArgumentException;

final class SoNguyenLon
{
    private function __construct(public readonly string $giaTri) {}

    public static function tao(string|int|float|self $input): self
    {
        if ($input instanceof self) {
            return $input;
        }
        $text = trim((string) $input);
        if (!preg_match('/^[+-]?\d+$/D', $text)) {
            throw new InvalidArgumentException('Giá trị số nguyên không hợp lệ.');
        }
        return new self(bcadd($text, '0', 0));
    }

    public function __toString(): string
    {
        return $this->giaTri;
    }
}
