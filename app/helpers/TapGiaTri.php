<?php
declare(strict_types=1);

namespace Kho;

use IteratorAggregate;
use Traversable;

final class TapGiaTri implements IteratorAggregate
{
    private BangGiaTri $map;

    public function __construct(mixed $values = null)
    {
        $this->map = new BangGiaTri();
        foreach (TuongThich::lap($values ?? []) as $value) {
            $this->add($value);
        }
    }

    public function add(mixed $value): self
    {
        $this->map->set($value, $value);
        return $this;
    }

    public function has(mixed $value): bool
    {
        return $this->map->has($value);
    }

    public function size(): int
    {
        return $this->map->size();
    }

    public function getIterator(): Traversable
    {
        return $this->map->values()->getIterator();
    }
}
