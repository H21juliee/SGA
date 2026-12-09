<?php

declare(strict_types=1);

namespace App\Services\Docs;

use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Route as RouteFacade;

/**
 * Agrupa las rutas de la aplicación por sección funcional y resuelve permisos y controladores asociados.
 */
class RouteSectionExtractor
{
    public function __construct(
        private readonly PhpAstValidationExtractor $astExtractor,
    ) {
    }

    /**
     * Retorna las rutas agrupadas por clave de sección.
     *
     * @return array<string, array<int, array<string, mixed>>>
     */
    public function extractGroupedBySection(?string $filterSection = null): array
    {
        $grouped = [];
        /** @var array<string, array<int, array<string, mixed>>> $controllerMwCache */
        $controllerMwCache = [];

        /** @var Route $route */
        foreach (RouteFacade::getRoutes() as $route) {
            if ($this->shouldIgnoreRoute($route)) {
                continue;
            }

            $actionName = $route->getActionName();
            if ($actionName === 'Closure') {
                continue;
            }

            [$controllerClass, $methodName] = $this->parseAction($actionName);
            $sectionKey = $this->resolveSectionKey($route);

            if ($filterSection !== null && $filterSection !== '' && $sectionKey !== $filterSection) {
                continue;
            }

            if ($controllerClass !== '' && !isset($controllerMwCache[$controllerClass])) {
                $controllerMwCache[$controllerClass] = $this->astExtractor->extractControllerMiddlewares($controllerClass);
            }

            $permissions = $this->resolvePermissions(
                $route->gatherMiddleware(),
                $controllerMwCache[$controllerClass] ?? [],
                $methodName
            );

            $methods = array_values(array_diff($route->methods(), ['HEAD']));

            $grouped[$sectionKey][] = [
                'methods' => $methods,
                'uri' => '/' . ltrim($route->uri(), '/'),
                'name' => $route->getName() ?? '',
                'controller' => $controllerClass,
                'method' => $methodName,
                'permissions' => $permissions,
            ];
        }

        ksort($grouped);

        return $grouped;
    }

    private function shouldIgnoreRoute(Route $route): bool
    {
        $uri = $route->uri();
        $ignoredPrefixes = ['_ignition', '_dev', 'sanctum', 'up', 'storage'];

        foreach ($ignoredPrefixes as $prefix) {
            if (str_starts_with($uri, $prefix)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return array{0: string, 1: string}
     */
    private function parseAction(string $actionName): array
    {
        if (str_contains($actionName, '@')) {
            [$class, $method] = explode('@', $actionName, 2);

            return [$class, $method];
        }

        if (class_exists($actionName)) {
            return [$actionName, '__invoke'];
        }

        return ['', ''];
    }

    private function resolveSectionKey(Route $route): string
    {
        $name = $route->getName() ?? '';
        if ($name !== '') {
            if (in_array($name, ['admin.students.create', 'admin.students.store', 'admin.students.check-cedula'], true)) {
                return 'admin-students-create';
            }

            $parts = explode('.', $name);
            if ($parts[0] === 'admin' && isset($parts[1])) {
                return 'admin-' . $parts[1];
            }
            if (in_array($parts[0], ['login', 'logout', 'password'], true)) {
                return 'auth';
            }

            return $parts[0];
        }

        $uri = trim($route->uri(), '/');
        if ($uri === '' || $uri === 'dashboard') {
            return 'dashboard';
        }

        $segments = explode('/', $uri);
        if ($segments[0] === 'admin' && isset($segments[1])) {
            return 'admin-' . $segments[1];
        }

        return $segments[0];
    }

    /**
     * @param  array<int, mixed>  $routeMiddlewares
     * @param  array<int, array{middleware: string, only: array<int, string>|null, except: array<int, string>|null}>  $controllerMiddlewares
     * @return array<int, string>
     */
    private function resolvePermissions(array $routeMiddlewares, array $controllerMiddlewares, string $methodName): array
    {
        $permissions = [];

        foreach ($routeMiddlewares as $mw) {
            if (is_string($mw) && (str_starts_with($mw, 'permission:') || str_starts_with($mw, 'role:'))) {
                $permissions[] = $mw;
            }
        }

        foreach ($controllerMiddlewares as $item) {
            if ($item['only'] !== null && !in_array($methodName, $item['only'], true)) {
                continue;
            }
            if ($item['except'] !== null && in_array($methodName, $item['except'], true)) {
                continue;
            }

            $mw = $item['middleware'];
            if (str_starts_with($mw, 'permission:') || str_starts_with($mw, 'role:')) {
                $permissions[] = $mw;
            }
        }

        return array_values(array_unique($permissions));
    }
}
