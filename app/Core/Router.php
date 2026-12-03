<?php

declare(strict_types=1);

namespace App\Core;

use Closure;

/**
 * Router buatan sendiri.
 * - Mendukung GET/POST/PUT/DELETE, parameter {id} (angka) dan {nama} (teks).
 * - Group dengan prefix URL dan middleware (mis. semua /admin wajib role kai_admin).
 * - URL cocok tapi method salah -> 405; tidak ada yang cocok -> 404.
 * Route didaftarkan oleh app/Modules/{Modul}/routes.php; dispatch dipanggil App::run().
 */
final class Router
{
    /** @var list<array{method:string, pattern:string, handler:array{0:class-string,1:string}, middleware:list<string>}> */
    private array $routes = [];

    /** @var array<string, Closure(Request):void> */
    private array $middlewareMap = [];

    private string $groupPrefix = '';

    /** @var list<string> */
    private array $groupMiddleware = [];

    /** @param array{0:class-string,1:string} $handler */
    public function get(string $path, array $handler, array $middleware = []): void
    {
        $this->add('GET', $path, $handler, $middleware);
    }

    /** @param array{0:class-string,1:string} $handler */
    public function post(string $path, array $handler, array $middleware = []): void
    {
        $this->add('POST', $path, $handler, $middleware);
    }

    /** @param array{0:class-string,1:string} $handler */
    public function put(string $path, array $handler, array $middleware = []): void
    {
        $this->add('PUT', $path, $handler, $middleware);
    }

    /** @param array{0:class-string,1:string} $handler */
    public function delete(string $path, array $handler, array $middleware = []): void
    {
        $this->add('DELETE', $path, $handler, $middleware);
    }

    /**
     * Kelompokkan route dengan prefix dan middleware yang sama.
     * @param array{prefix?:string, middleware?:list<string>} $options
     */
    public function group(array $options, Closure $routes): void
    {
        $previousPrefix = $this->groupPrefix;
        $previousMiddleware = $this->groupMiddleware;

        $this->groupPrefix .= $options['prefix'] ?? '';
        $this->groupMiddleware = array_merge($this->groupMiddleware, $options['middleware'] ?? []);
        $routes($this);

        $this->groupPrefix = $previousPrefix;
        $this->groupMiddleware = $previousMiddleware;
    }

    /** Daftarkan fungsi middleware, mis. 'auth' => cek sudah login. */
    public function middleware(string $name, Closure $callback): void
    {
        $this->middlewareMap[$name] = $callback;
    }

    public function dispatch(Request $request): void
    {
        $allowedMethods = [];

        foreach ($this->routes as $route) {
            if (!preg_match($route['pattern'], $request->path, $matches)) {
                continue;
            }
            if ($route['method'] !== $request->method) {
                $allowedMethods[] = $route['method'];
                continue;
            }

            // Langkah 1: jalankan middleware berurutan (bisa redirect/abort)
            foreach ($route['middleware'] as $name) {
                if (!isset($this->middlewareMap[$name])) {
                    throw new \RuntimeException("Middleware '{$name}' belum didaftarkan.");
                }
                ($this->middlewareMap[$name])($request);
            }

            // Langkah 2: panggil controller dengan parameter URL
            $params = array_values(array_filter($matches, 'is_string', ARRAY_FILTER_USE_KEY));
            [$class, $method] = $route['handler'];
            $output = (new $class())->$method($request, ...$params);

            if (is_string($output)) {
                echo $output;
            }
            return;
        }

        if ($allowedMethods !== []) {
            header('Allow: ' . implode(', ', array_unique($allowedMethods)));
            throw new HttpException(405);
        }
        throw new HttpException(404);
    }

    /** @param array{0:class-string,1:string} $handler */
    private function add(string $method, string $path, array $handler, array $middleware): void
    {
        $fullPath = '/' . trim($this->groupPrefix . $path, '/');

        // {id} hanya angka agar /karyawan/tambah tidak tertukar dengan /karyawan/{id}
        $pattern = preg_replace_callback('#\{(\w+)\}#', static function (array $m): string {
            $rule = $m[1] === 'id' || str_ends_with($m[1], 'Id') ? '\d+' : '[A-Za-z0-9\-_.]+';
            return '(?P<' . $m[1] . '>' . $rule . ')';
        }, $fullPath);

        $this->routes[] = [
            'method'     => $method,
            'pattern'    => '#^' . $pattern . '$#',
            'handler'    => $handler,
            'middleware' => array_merge($this->groupMiddleware, $middleware),
        ];
    }
}
