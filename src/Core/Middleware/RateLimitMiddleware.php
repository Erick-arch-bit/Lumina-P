<?php

declare(strict_types=1);

namespace Lumina\Core\Middleware;

use Lumina\Core\Request;
use Lumina\Core\Cache\FileCache;

class RateLimitMiddleware
{
    private FileCache $cache;
    private int $maxAttempts;
    private int $decaySeconds;

    public function __construct(FileCache $cache, int $maxAttempts = 60, int $decaySeconds = 60)
    {
        $this->cache = $cache;
        $this->maxAttempts = $maxAttempts;
        $this->decaySeconds = $decaySeconds;
    }

    public function handle(Request $request): bool
    {
        $ip = $request->ip();
        $key = "rate_limit:{$ip}";

        $attempts = $this->cache->get($key, 0);

        if ($attempts >= $this->maxAttempts) {
            http_response_code(429);
            header('Retry-After: ' . $this->decaySeconds);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['error' => 'Too many requests']);
            return false;
        }

        if ($attempts === 0) {
            $this->cache->set($key, 1, $this->decaySeconds);
        } else {
            $this->cache->set($key, $attempts + 1, $this->decaySeconds);
        }

        return true;
    }
}
