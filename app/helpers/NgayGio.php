<?php
declare(strict_types=1);

namespace Kho;

use DateTimeImmutable;
use DateTimeZone;
use Throwable;

final class NgayGio
{
    private ?DateTimeImmutable $value = null;

    public function __construct(mixed $input = null)
    {
        try {
            $zone = new DateTimeZone('UTC');
            if (is_numeric($input) && !is_string($input)) {
                $this->value = DateTimeImmutable::createFromFormat('U.u', sprintf('%.6f', $input / 1000)) ?: null;
            } else {
                $this->value = new DateTimeImmutable($input ?? 'now', $zone);
            }
            $this->value = $this->value?->setTimezone($zone);
        } catch (Throwable) {
            $this->value = null;
        }
    }

    public function getTime(): int|float
    {
        return $this->value ? $this->value->getTimestamp() * 1000 + (int) $this->value->format('v') : NAN;
    }

    public function toISOString(): string
    {
        return $this->value?->format('Y-m-d\TH:i:s.v\Z') ?? throw new \RuntimeException('Ngày không hợp lệ.');
    }

    public function getUTCDate(): int
    {
        return (int) $this->value?->format('j');
    }

    public function getUTCFullYear(): int
    {
        return (int) $this->value?->format('Y');
    }

    public function setUTCDate(int $day): int|float
    {
        if ($this->value !== null) {
            $this->value = $this->value->setDate((int) $this->value->format('Y'), (int) $this->value->format('m'), $day);
        }
        return $this->getTime();
    }
}
