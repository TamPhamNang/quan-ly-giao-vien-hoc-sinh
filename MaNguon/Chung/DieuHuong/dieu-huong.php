<?php
declare(strict_types=1);

namespace SongKEdu\QuanTriTaiKhoan\Core;

final class Router
{
    private array $routes = [];

    public function add(string $method, string $path, callable $handler, array $middleware = []): void
    {
        $pattern = str_replace('{id}', '([1-9][0-9]{0,17})', preg_quote($path, '~'));
        $pattern = str_replace('\\{id\\}', '([1-9][0-9]{0,17})', $pattern);
        $this->routes[] = [$method, '~^' . $pattern . '$~D', $handler, $middleware];
    }

    public function dispatch(string $method, string $path): void
    {
        $allowed = [];
        foreach ($this->routes as [$verb, $pattern, $handler, $middleware]) {
            if (!preg_match($pattern, $path, $matches)) {
                continue;
            }
            if ($verb !== $method) {
                $allowed[] = $verb;
                continue;
            }
            foreach ($middleware as $check) {
                $check();
            }
            $handler(...array_map('intval', array_slice($matches, 1)));
            return;
        }
        if ($allowed) {
            header('Allow: ' . implode(', ', array_unique($allowed)));
            throw new HttpException('Phương thức không được hỗ trợ.', 405);
        }
        throw new HttpException('Không tìm thấy trang.', 404);
    }
}
