<?php
declare(strict_types=1);

namespace Kho;

use ArrayIterator;
use IteratorAggregate;
use Traversable;

final class BangGiaTri implements IteratorAggregate
{
    private array $map = [];

    public function __construct(mixed $pairs = null)
    {
        foreach (TuongThich::lap($pairs ?? []) as $pair) {
            $this->set(TuongThich::lay($pair, 0), TuongThich::lay($pair, 1));
        }
    }

    private function khoa(mixed $key): string
    {
        return TuongThich::kieu($key) . ':' . TuongThich::chuoi($key);
    }

    public function set(mixed $key, mixed $value): self
    {
        $this->map[$this->khoa($key)] = [$key, $value];
        return $this;
    }

    public function get(mixed $key): mixed
    {
        return $this->has($key) ? $this->map[$this->khoa($key)][1] : GiaTri::Thieu;
    }

    public function has(mixed $key): bool
    {
        return isset($this->map[$this->khoa($key)]);
    }

    public function keys(): MangGiaTri
    {
        return new MangGiaTri(array_column($this->map, 0));
    }

    public function values(): MangGiaTri
    {
        return new MangGiaTri(array_column($this->map, 1));
    }

    public function size(): int
    {
        return count($this->map);
    }

    public function getIterator(): Traversable
    {
        return new ArrayIterator(array_map(static fn ($entry) => new MangGiaTri($entry), array_values($this->map)));
    }
}
