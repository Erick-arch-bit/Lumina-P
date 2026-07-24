<?php

declare(strict_types=1);

return [
    'name' => 'Lumina',
    'env' => getenv('APP_ENV') ?: 'production',
    'debug' => (bool) (getenv('APP_DEBUG') ?: false),
    'url' => getenv('APP_URL') ?: 'http://localhost:8000',
    'base_path' => dirname(__DIR__),
    'timezone' => 'UTC',
    'locale' => 'es',
];
