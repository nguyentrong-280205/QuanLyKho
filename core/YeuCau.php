<?php
declare(strict_types=1);

namespace Kho;

use JsonException;
use stdClass;

final class YeuCau
{
    public array $params = [];
    public array $query = [];
    public ?stdClass $body = null;
    public ?string $sessionIdleExpiresAt = null;
    public string $correlationId;

    public function __construct(
        public readonly string $method,
        public readonly string $path,
        private readonly array $mayChu = [],
    ) {
        $incoming = $this->header('X-Request-ID');
        $this->correlationId = $incoming && preg_match('/^[A-Za-z0-9_-]{1,64}$/D', $incoming)
            ? $incoming : self::maNgauNhien();
    }

    public static function maNgauNhien(): string
    {
        $bytes = random_bytes(16);
        $bytes[6] = chr((ord($bytes[6]) & 0x0f) | 0x40);
        $bytes[8] = chr((ord($bytes[8]) & 0x3f) | 0x80);
        return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($bytes), 4));
    }

    public static function tuWeb(string $base): self
    {
        $uri = (string) ($_SERVER['REQUEST_URI'] ?? '/');
        $path = explode('?', $uri, 2)[0];
        $path = $base !== '' && ($path === $base || str_starts_with($path, $base . '/'))
            ? (substr($path, strlen($base)) ?: '/')
            : ($base === '' ? $path : '/__ngoai_ung_dung__');
        return new self($_SERVER['REQUEST_METHOD'] ?? 'GET', $path, $_SERVER);
    }

    public function docDuLieu(): void
    {
        $search = (string) ($this->mayChu['QUERY_STRING'] ?? '');
        foreach (explode('&', $search) as $part) {
            if ($part === '') {
                continue;
            }
            [$key, $value] = array_pad(explode('=', $part, 2), 2, '');
            $key = urldecode($key);
            $value = urldecode($value);
            if (array_key_exists($key, $this->query)) {
                throw new LoiHttp(422, 'QUERY_INVALID', 'Bộ lọc không được hỗ trợ.');
            }
            $this->query[$key] = $value;
        }
        if (!preg_match('~^application/(?:json|[a-z0-9.+-]+\+json)(?:\s*;|$)~i', $this->header('Content-Type') ?? '')) {
            return;
        }
        // Evidence JSON contains base64 plus metadata. Other JSON endpoints keep the standard limit.
        $maxBytes = $this->method === 'POST' && rtrim($this->path, '/') === '/api/v1/evidence'
            ? 700 * 1024 : 100 * 1024;
        $payload = file_get_contents('php://input', false, null, 0, $maxBytes + 1);
        if (strlen($payload) > $maxBytes) {
            throw new LoiHttp(413, 'PAYLOAD_TOO_LARGE', 'Payload too large');
        }
        if ($payload === '') {
            return;
        }
        try {
            $parsed = json_decode($payload, false, 128, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            throw new LoiHttp(400, 'MALFORMED_JSON', 'Malformed JSON');
        }
        if (!$parsed instanceof stdClass) {
            if (is_array($parsed)) {
                throw new LoiHttp(422, 'VALIDATION_FAILED', 'Invalid request', [
                    'fieldErrors' => [['field' => '', 'message' => 'Invalid value']],
                ]);
            }
            throw new LoiHttp(400, 'MALFORMED_JSON', 'Malformed JSON');
        }
        $this->body = $parsed;
    }

    public function header(string $name): ?string
    {
        $key = strtoupper(str_replace('-', '_', $name));
        return $this->mayChu['HTTP_' . $key] ?? $this->mayChu[$key] ?? null;
    }

    public function cookie(string $name): ?string
    {
        $value = $_COOKIE[$name] ?? null;
        return is_string($value) ? $value : null;
    }

    public function server(string $name): ?string
    {
        return isset($this->mayChu[$name]) ? (string) $this->mayChu[$name] : null;
    }
}
