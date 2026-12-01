<?php
declare(strict_types=1);

namespace Kho;

final class DinhTuyen
{
    private array $routes = [];

    public function them(string $method, string $path, callable $handler): void
    {
        $parts = explode('/', trim($path, '/'));
        $pattern = array_map(static function (string $part): string {
            return preg_match('/^\{([A-Za-z][A-Za-z0-9_]*)\}$/D', $part, $m)
                ? '(?P<' . $m[1] . '>[^/]+)' : preg_quote($part, '~');
        }, $parts);
        $this->routes[] = [strtoupper($method), '~^/' . implode('/', $pattern) . '/?$~D', $handler];
    }

    public function xuLy(YeuCau $request): PhanHoi
    {
        $allowed = [];
        foreach ($this->routes as [$method, $pattern, $handler]) {
            if (!preg_match($pattern, $request->path, $captures)) {
                continue;
            }
            $allowed[] = $method;
            if ($method === 'GET') {
                $allowed[] = 'HEAD';
            }
            if ($method !== $request->method && !($method === 'GET' && $request->method === 'HEAD')) {
                continue;
            }
            $request->params = array_map('rawurldecode', array_filter($captures, 'is_string', ARRAY_FILTER_USE_KEY));
            return $handler($request);
        }
        if ($allowed) {
            throw new LoiHttp(405, 'METHOD_NOT_ALLOWED', 'Method not allowed', ['allow' => implode(', ', array_unique($allowed))]);
        }
        throw new LoiHttp(404, 'NOT_FOUND', 'Route not found');
    }
}
