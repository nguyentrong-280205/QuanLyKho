<?php
declare(strict_types=1);

namespace Kho;

use ArrayIterator;
use IteratorAggregate;
use Traversable;

final class MangGiaTri implements IteratorAggregate
{
    public function __construct(private array $duLieu = []) {}

    public function getIterator(): Traversable
    {
        return new ArrayIterator($this->duLieu);
    }

    public function phanTu(): array
    {
        return $this->duLieu;
    }

    public function lay(int $i): mixed
    {
        return array_key_exists($i, $this->duLieu) ? $this->duLieu[$i] : GiaTri::Thieu;
    }

    public function gan(int $i, mixed $value): void
    {
        $this->duLieu[$i] = $value;
    }

    public function at(int $i): mixed
    {
        return $this->lay($i < 0 ? count($this->duLieu) + $i : $i);
    }

    public function map(callable $callback): self
    {
        $result = [];
        foreach ($this->duLieu as $index => $value) {
            $result[] = $callback($value, $index, $this);
        }
        return new self($result);
    }

    public function filter(callable $callback): self
    {
        $result = [];
        foreach ($this->duLieu as $i => $value) {
            if (TuongThich::dung($callback($value, $i, $this))) {
                $result[] = $value;
            }
        }
        return new self($result);
    }

    public function flatMap(callable $callback): self
    {
        $result = [];
        foreach ($this->map($callback) as $value) {
            array_push($result, ...($value instanceof self ? $value->phanTu() : [$value]));
        }
        return new self($result);
    }

    public function find(callable $callback): mixed
    {
        foreach ($this->duLieu as $i => $value) {
            if (TuongThich::dung($callback($value, $i, $this))) {
                return $value;
            }
        }
        return GiaTri::Thieu;
    }

    public function some(callable $callback): bool
    {
        foreach ($this->duLieu as $i => $value) {
            if (TuongThich::dung($callback($value, $i, $this))) {
                return true;
            }
        }
        return false;
    }

    public function every(callable $callback): bool
    {
        return !$this->some(static fn ($value, $i, $array) => !TuongThich::dung($callback($value, $i, $array)));
    }

    public function includes(mixed $value): bool
    {
        return $this->some(static fn ($candidate) => TuongThich::bang($candidate, $value));
    }

    public function reduce(callable $callback, mixed $initial = GiaTri::Thieu): mixed
    {
        $start = 0;
        if ($initial === GiaTri::Thieu) {
            $initial = $this->lay(0);
            $start = 1;
        }
        for ($i = $start; $i < count($this->duLieu); ++$i) {
            $initial = $callback($initial, $this->duLieu[$i], $i, $this);
        }
        return $initial;
    }

    public function push(mixed ...$values): int
    {
        return array_push($this->duLieu, ...$values);
    }

    public function entries(): iterable
    {
        foreach ($this->duLieu as $key => $value) {
            yield new self([$key, $value]);
        }
    }

    public function reverse(): self
    {
        $this->duLieu = array_reverse($this->duLieu);
        return $this;
    }

    public function sort(?callable $callback = null): self
    {
        usort($this->duLieu, $callback
            ? static fn ($a, $b): int => (int) TuongThich::so($callback($a, $b))
            : static fn ($a, $b): int => strcmp(TuongThich::chuoi($a), TuongThich::chuoi($b)));
        return $this;
    }

    public function join(string $separator = ','): string
    {
        return implode($separator, array_map(static fn ($v) => TuongThich::rong($v) ? '' : TuongThich::chuoi($v), $this->duLieu));
    }

    public function slice(int $start, ?int $end = null): self
    {
        $n = count($this->duLieu);
        $start = $start < 0 ? max(0, $n + $start) : min($n, $start);
        $end = $end === null ? $n : ($end < 0 ? max(0, $n + $end) : min($n, $end));
        return new self(array_slice($this->duLieu, $start, max(0, $end - $start)));
    }

    public function fill(mixed $value): self
    {
        $this->duLieu = array_fill(0, count($this->duLieu), $value);
        return $this;
    }
}
