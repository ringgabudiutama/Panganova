<?php
declare(strict_types=1);

final class Router
{
    private array $routes = [];

    public function get(string $path, callable $h): void { $this->add('GET', $path, $h); }
    public function post(string $path, callable $h): void { $this->add('POST', $path, $h); }

    private function add(string $m, string $path, callable $h): void
    {
        $re = '#^' . preg_replace('#\{(\w+)\}#', '(?P<$1>[^/]+)', rtrim($path, '/') ?: '/') . '$#';
        $this->routes[] = [$m, $re, $h];
    }

    public function dispatch(string $method, string $uri): void
    {
        $path = rawurldecode(parse_url($uri, PHP_URL_PATH) ?: '/');
        $path = $path !== '/' ? rtrim($path, '/') : '/';
        $allowed = false;
        foreach ($this->routes as [$m, $re, $h]) {
            if (!preg_match($re, $path, $mt)) continue;
            $allowed = true;
            if ($m !== $method) continue;
            if ($method === 'POST') verify_csrf();
            $args = array_filter($mt, 'is_string', ARRAY_FILTER_USE_KEY);
            $h(...array_values($args));
            return;
        }
        abort($allowed ? 405 : 404);
    }
}
