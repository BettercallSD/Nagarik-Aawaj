<?php

declare(strict_types=1);

namespace App\Core;

use App\Middleware\Auth;
use App\Middleware\Csrf;

/**
 * Each route may list the roles that can use it:
 *   $router->get('/api/admin/staff', [StaffController::class, 'index'], ['admin']);
 * A route without roles is open to everyone.
 */
final class Router
{
    private array $routes = [];

    /**
     * @param array{class-string, string} $handler controller class and method name
     * @param string[] $roles
     */
    public function get(string $path, array $handler, array $roles = []): void
    {
        $this->add('GET', $path, $handler, $roles);
    }

    public function post(string $path, array $handler, array $roles = []): void
    {
        $this->add('POST', $path, $handler, $roles);
    }

    public function patch(string $path, array $handler, array $roles = []): void
    {
        $this->add('PATCH', $path, $handler, $roles);
    }

    private function add(string $method, string $path, array $handler, array $roles): void
    {
        // {id} matches digits only, so /wards/abc is simply "not found".
        $pattern = '#^' . preg_replace('/\{\w+\}/', '(\d{1,9})', $path) . '$#D';
        $this->routes[] = [$method, $pattern, $handler, $roles];
    }

    public function dispatch(Request $request): void
    {
        $allowed = [];

        foreach ($this->routes as [$method, $pattern, [$class, $action], $roles]) {
            if (!preg_match($pattern, $request->path, $matches)) {
                continue;
            }
            if ($method !== $request->method) {
                $allowed[] = $method;
                continue;
            }

            if ($roles !== []) {
                Auth::requireRole($roles);
            }
            // Everything except GET changes data, so it always needs the token.
            if ($method !== 'GET') {
                Csrf::check();
            }

            $ids = array_map('intval', array_slice($matches, 1));
            (new $class())->$action($request, ...$ids);
            return;
        }

        if ($allowed !== []) {
            header('Allow: ' . implode(', ', $allowed));
            throw new HttpException(405, 'method_not_allowed', 'This method is not allowed here.');
        }

        throw new HttpException(404, 'not_found', 'This endpoint does not exist.');
    }
}
