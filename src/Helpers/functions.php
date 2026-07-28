<?php

declare(strict_types=1);

use Lumina\Core\Application;

if (!function_exists('app')) {
    function app(?string $abstract = null): mixed
    {
        $instance = Application::getInstance();
        return $abstract ? $instance->container->get($abstract) : $instance;
    }
}

if (!function_exists('view')) {
    function view(string $view, array $data = [], string $layout = null): string
    {
        return app()->view->render($view, $data, $layout);
    }
}

if (!function_exists('dd')) {
    function dd(mixed ...$vars): void
    {
        foreach ($vars as $var) {
            var_dump($var);
        }
        exit(0);
    }
}

if (!function_exists('e')) {
    function e(?string $value): string
    {
        return htmlspecialchars($value ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}

if (!function_exists('route')) {
    function route(string $name, array $params = []): string
    {
        return app()->router->route($name, $params);
    }
}

if (!function_exists('asset')) {
    function asset(string $path): string
    {
        $base = rtrim(app()->config('app.url', ''), '/');
        return $base . '/' . ltrim($path, '/');
    }
}

if (!function_exists('old')) {
    function old(string $key, mixed $default = null): mixed
    {
        return app()->request->old($key, $default);
    }
}

if (!function_exists('config')) {
    function config(string $key, mixed $default = null): mixed
    {
        return app()->config($key, $default);
    }
}

if (!function_exists('response')) {
    function response(mixed $content = '', int $status = 200, array $headers = []): \Lumina\Core\Response
    {
        return new \Lumina\Core\Response($content, $status, $headers);
    }
}

if (!function_exists('cache')) {
    function cache(): \Lumina\Core\Cache\FileCache
    {
        return app(\Lumina\Core\Cache\FileCache::class);
    }
}

if (!function_exists('logger')) {
    function logger(): \Lumina\Logging\Logger
    {
        return app(\Lumina\Logging\Logger::class);
    }
}

if (!function_exists('queue')) {
    function queue(): \Lumina\Queue\SimpleQueue
    {
        return app(\Lumina\Queue\SimpleQueue::class);
    }
}

if (!function_exists('validator')) {
    function validator(): \Lumina\Core\Validation\Validator
    {
        return new \Lumina\Core\Validation\Validator(app(\Lumina\Core\Database::class));
    }
}

if (!function_exists('mail_to')) {
    function mail_to(): \Lumina\Mail\SimpleMailer
    {
        return new \Lumina\Mail\SimpleMailer();
    }
}
