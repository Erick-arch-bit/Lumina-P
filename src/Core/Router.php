<?php

declare(strict_types=1);

namespace Lumina\Core;

use ReflectionClass;
use ReflectionFunction;
use ReflectionMethod;

class Router
{
    private Container $container;
    private array $routes = [];
    private array $namedRoutes = [];
    private array $groupStack = [];
    private array $middlewareRegistry = [];
    private array $controllerDirs = [];

    public function __construct(Container $container)
    {
        $this->container = $container;
    }

    public function get(string $path, mixed $handler): self
    {
        return $this->addRoute('GET', $path, $handler);
    }

    public function post(string $path, mixed $handler): self
    {
        return $this->addRoute('POST', $path, $handler);
    }

    public function put(string $path, mixed $handler): self
    {
        return $this->addRoute('PUT', $path, $handler);
    }

    public function patch(string $path, mixed $handler): self
    {
        return $this->addRoute('PATCH', $path, $handler);
    }

    public function delete(string $path, mixed $handler): self
    {
        return $this->addRoute('DELETE', $path, $handler);
    }

    public function match(array $methods, string $path, mixed $handler): self
    {
        foreach ($methods as $method) {
            $this->addRoute(strtoupper($method), $path, $handler);
        }
        return $this;
    }

    public function any(string $path, mixed $handler): self
    {
        return $this->match(['GET', 'POST', 'PUT', 'PATCH', 'DELETE'], $path, $handler);
    }

    public function name(string $name): self
    {
        if (!empty($this->routes)) {
            $lastKey = array_key_last($this->routes);
            $this->routes[$lastKey]['name'] = $name;
            $this->namedRoutes[$name] = $this->routes[$lastKey];
        }
        return $this;
    }

    public function group(string $prefix, array $middleware, callable $callback): self
    {
        $this->groupStack[] = ['prefix' => $prefix, 'middleware' => $middleware];
        $callback($this);
        array_pop($this->groupStack);
        return $this;
    }

    public function middleware(string $name): self
    {
        if (!empty($this->routes)) {
            $lastKey = array_key_last($this->routes);
            $this->routes[$lastKey]['middleware'][] = $name;
        }
        return $this;
    }

    public function registerMiddleware(string $name, callable|string $handler): self
    {
        $this->middlewareRegistry[$name] = $handler;
        return $this;
    }

    public function addControllerDir(string $dir): self
    {
        $this->controllerDirs[] = rtrim($dir, '/');
        return $this;
    }

    public function autoRoute(): self
    {
        foreach ($this->controllerDirs as $dir) {
            if (!is_dir($dir)) continue;

            $files = glob("{$dir}/*.php");
            foreach ($files as $file) {
                $controllerClass = $this->resolveClassFromFile($file);
                if ($controllerClass === null) continue;

                $this->registerControllerRoutes($controllerClass);
            }
        }

        return $this;
    }

    public function dispatch(Request $request): mixed
    {
        $method = $request->method();
        $uri = $request->uri();

        if ($method === 'OPTIONS') {
            return $this->handleOptions();
        }

        $route = $this->matchRoute($method, $uri);

        if ($route === null) {
            throw new \RuntimeException("Route not found: {$method} {$uri}", 404);
        }

        return $this->runMiddlewareChain($route, $request);
    }

    public function route(?string $name = null, array $params = []): ?string
    {
        if ($name === null) return null;

        $route = $this->namedRoutes[$name] ?? null;
        if ($route === null) return null;

        $path = $route['path'];
        foreach ($params as $key => $value) {
            $path = str_replace("{{$key}}", (string) $value, $path);
        }

        return $path;
    }

    public function getRoutes(): array
    {
        return $this->routes;
    }

    public function hasRoute(string $method, string $path): bool
    {
        foreach ($this->routes as $route) {
            if ($route['method'] === $method && $route['path'] === $path) {
                return true;
            }
        }
        return false;
    }

    private function addRoute(string $method, string $path, mixed $handler): self
    {
        $prefix = '';
        $groupMiddleware = [];

        if (!empty($this->groupStack)) {
            foreach ($this->groupStack as $group) {
                $prefix .= $group['prefix'];
                $groupMiddleware = array_merge($groupMiddleware, $group['middleware']);
            }
        }

        $fullPath = $prefix . $path;

        $this->routes[] = [
            'method' => $method,
            'path' => $fullPath,
            'handler' => $handler,
            'name' => null,
            'middleware' => $groupMiddleware,
            'pattern' => $this->pathToPattern($fullPath),
        ];

        return $this;
    }

    private function pathToPattern(string $path): string
    {
        $pattern = preg_replace('/\{([a-zA-Z_]+)\}/', '(?P<$1>[^/]+)', $path);
        return '#^' . $pattern . '$#';
    }

    private function matchRoute(string $method, string $uri): ?array
    {
        $uri = rtrim($uri, '/') ?: '/';

        foreach ($this->routes as $route) {
            if ($route['method'] !== $method) continue;

            if (preg_match($route['pattern'], $uri, $matches)) {
                $params = array_filter($matches, 'is_string', ARRAY_FILTER_USE_KEY);
                $route['params'] = $params;
                return $route;
            }
        }

        return null;
    }

    private function runMiddlewareChain(array $route, Request $request): mixed
    {
        $middlewareStack = $route['middleware'] ?? [];

        $next = function () use ($route, $request) {
            return $this->resolveHandler($route['handler'], $route['params'] ?? [], $request);
        };

        foreach (array_reverse($middlewareStack) as $mw) {
            $handler = $this->middlewareRegistry[$mw] ?? $mw;
            $currentNext = $next;

            if (is_string($handler)) {
                $handler = $this->container->get($handler);
            }

            $next = function () use ($handler, $currentNext, $request) {
                if (is_callable($handler)) {
                    if ($handler instanceof \Closure) {
                        return $handler($request, $currentNext);
                    }
                    if (is_object($handler) && method_exists($handler, 'handle')) {
                        return $handler->handle($request, $currentNext);
                    }
                }
                return $currentNext();
            };
        }

        return $next();
    }

    private function resolveHandler(mixed $handler, array $params, Request $request): mixed
    {
        if ($handler instanceof \Closure) {
            return $this->callWithDependencies($handler, $params);
        }

        if (is_string($handler)) {
            if (str_contains($handler, '@')) {
                [$class, $method] = explode('@', $handler);
            } else {
                $class = $handler;
                $method = 'handle';
            }

            $class = $this->resolveControllerClass($class);

            if (!class_exists($class)) {
                throw new \RuntimeException("Controller {$class} not found");
            }

            $instance = $this->container->get($class);

            return $this->callWithDependencies(
                [$instance, $method],
                $params
            );
        }

        if (is_array($handler)) {
            [$class, $method] = $handler;
            $class = $this->resolveControllerClass($class);
            $instance = $this->container->get($class);

            return $this->callWithDependencies(
                [$instance, $method],
                $params
            );
        }

        throw new \RuntimeException("Invalid route handler");
    }

    private function callWithDependencies(callable $callable, array $params): mixed
    {
        if (is_array($callable)) {
            $reflection = new ReflectionMethod($callable[0], $callable[1]);
        } else {
            $reflection = new ReflectionFunction($callable);
        }

        $args = [];
        foreach ($reflection->getParameters() as $parameter) {
            $type = $parameter->getType();
            $paramName = $parameter->getName();

            if ($type !== null && !$type->isBuiltin()) {
                $args[] = $this->container->get($type->getName());
            } elseif (array_key_exists($paramName, $params)) {
                $args[] = $params[$paramName];
            } elseif ($parameter->isDefaultValueAvailable()) {
                $args[] = $parameter->getDefaultValue();
            } else {
                $args[] = null;
            }
        }

        return call_user_func_array($callable, $args);
    }

    private function resolveControllerClass(string $class): string
    {
        if (class_exists($class)) return $class;

        $fqcn = "App\\Controllers\\{$class}";
        if (class_exists($fqcn)) return $fqcn;

        $fqcn = "App\\Controllers\\{$class}Controller";
        if (class_exists($fqcn)) return $fqcn;

        return $class;
    }

    private function registerControllerRoutes(string $controllerClass): void
    {
        $reflection = new ReflectionClass($controllerClass);

        if ($reflection->isAbstract()) return;

        $resourceName = $this->getResourceName($controllerClass);
        $methods = $reflection->getMethods(ReflectionMethod::IS_PUBLIC);
        $parentMethods = $reflection->getParentClass() ? $reflection->getParentClass()->getMethods(ReflectionMethod::IS_PUBLIC) : [];

        $parentMethodNames = array_map(fn($m) => $m->getName(), $parentMethods);
        $ownMethods = array_filter($methods, fn($m) => !in_array($m->getName(), $parentMethodNames));

        foreach ($ownMethods as $method) {
            $methodName = $method->getName();
            $handler = "{$controllerClass}@{$methodName}";

            match ($methodName) {
                'index' => $this->get("/{$resourceName}", $handler),
                'create' => $this->get("/{$resourceName}/create", $handler),
                'store' => $this->post("/{$resourceName}", $handler),
                'show' => $this->get("/{$resourceName}/{id}", $handler),
                'edit' => $this->get("/{$resourceName}/{id}/edit", $handler),
                'update' => $this->match(['PUT', 'PATCH'], "/{$resourceName}/{id}", $handler),
                'delete' => $this->delete("/{$resourceName}/{id}", $handler),
                default => $this->match(['GET', 'POST'], "/{$resourceName}/{$methodName}", $handler),
            };
        }
    }

    private function getResourceName(string $controllerClass): string
    {
        $parts = explode('\\', $controllerClass);
        $name = end($parts);

        $name = preg_replace('/Controller$/', '', $name);

        $snake = strtolower(preg_replace('/(?<!^)[A-Z]/', '-$0', $name));

        return strtolower($snake);
    }

    private function resolveClassFromFile(string $file): ?string
    {
        $content = file_get_contents($file);
        if (preg_match('/^namespace\s+([^;]+);/m', $content, $nsMatch)) {
            $namespace = $nsMatch[1];
        } else {
            $namespace = 'App\\Controllers';
        }

        $basename = pathinfo($file, PATHINFO_FILENAME);
        $fqcn = "{$namespace}\\{$basename}";

        if (!class_exists($fqcn)) {
            require_once $file;
        }

        if (!class_exists($fqcn)) return null;

        $reflection = new ReflectionClass($fqcn);
        if (!$reflection->isSubclassOf(Controller::class)) return null;

        return $fqcn;
    }

    private function handleOptions(): Response
    {
        $response = new Response();
        return $response
            ->withHeader('Allow', 'GET, POST, PUT, PATCH, DELETE, OPTIONS')
            ->withHeader('Access-Control-Allow-Methods', 'GET, POST, PUT, PATCH, DELETE, OPTIONS')
            ->withHeader('Access-Control-Allow-Headers', 'Content-Type, HX-Request, HX-Trigger, HX-Trigger-Name, HX-Target, HX-Current-URL, HX-Prompt, HX-Boosted')
            ->withHeader('Access-Control-Allow-Origin', '*')
            ->withHeader('Access-Control-Max-Age', '86400');
    }
}
