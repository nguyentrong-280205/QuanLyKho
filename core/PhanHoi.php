<?php
declare(strict_types=1);

namespace Kho;

final class PhanHoi
{
    public function __construct(
        public readonly string $body,
        public readonly int $status = 200,
        public array $headers = [],
    ) {}

    public static function json(mixed $data, int $status = 200, array $headers = []): self
    {
        return new self(json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR),
            $status, $headers + ['Content-Type' => 'application/json; charset=utf-8']);
    }

    public static function html(string $html, int $status = 200): self
    {
        return new self($html, $status, ['Content-Type' => 'text/html; charset=utf-8']);
    }

    public static function chuyenHuong(string $location, int $status = 303): self
    {
        return new self('', $status, ['Location' => $location]);
    }

    public function gui(bool $head = false): void
    {
        http_response_code($this->status);
        foreach ($this->headers as $name => $value) {
            header($name . ': ' . $value);
        }
        if (!$head && $this->status !== 204 && $this->status !== 304) {
            echo $this->body;
        }
    }
}
