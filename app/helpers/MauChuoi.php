<?php
declare(strict_types=1);

namespace Kho;

final class MauChuoi
{
    private readonly string $regex;
    private readonly int $limit;

    public function __construct(string $pattern, string $flags)
    {
        $pattern = preg_replace_callback('/\\\\u([0-9a-f]{4})/i', static fn ($m) => '\\x{' . $m[1] . '}', $pattern);
        $this->regex = '~' . str_replace('~', '\\~', $pattern) . '~uD' . preg_replace('/[^ims]/', '', $flags);
        $this->limit = str_contains($flags, 'g') ? -1 : 1;
    }

    public function test(mixed $value): bool
    {
        return preg_match($this->regex, TuongThich::chuoi($value)) === 1;
    }

    public function replace(string $input, string|callable $replacement): string
    {
        return preg_replace_callback($this->regex, static function (array $matches) use ($replacement): string {
            if (!is_string($replacement)) {
                return $replacement(...$matches);
            }
            return preg_replace_callback('/\$(\d+|&)/', static fn (array $m): string => $matches[$m[1] === '&' ? 0 : (int) $m[1]] ?? '', $replacement);
        }, $input, $this->limit) ?? throw new \RuntimeException('Mẫu tìm kiếm không hợp lệ.');
    }
}
