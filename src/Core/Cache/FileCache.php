<?php

declare(strict_types=1);

namespace Lumina\Core\Cache;

class FileCache
{
    private string $directory;

    public function __construct(?string $directory = null)
    {
        $this->directory = $directory ?? sys_get_temp_dir() . '/lumina-cache';

        if (!is_dir($this->directory)) {
            mkdir($this->directory, 0755, true);
        }
    }

    private function path(string $key): string
    {
        return $this->directory . '/' . md5($key) . '.json';
    }

    public function get(string $key, mixed $default = null): mixed
    {
        $path = $this->path($key);

        if (!file_exists($path)) {
            return $default;
        }

        $data = json_decode(file_get_contents($path), true);

        if (!is_array($data) || !isset($data['expires_at'], $data['value'])) {
            return $default;
        }

        if ($data['expires_at'] < time()) {
            unlink($path);
            return $default;
        }

        return $data['value'];
    }

    public function set(string $key, mixed $value, int $ttl = 3600): self
    {
        $data = [
            'expires_at' => time() + $ttl,
            'value' => $value,
        ];

        file_put_contents($this->path($key), json_encode($data, JSON_UNESCAPED_UNICODE), LOCK_EX);

        return $this;
    }

    public function forget(string $key): self
    {
        $path = $this->path($key);

        if (file_exists($path)) {
            unlink($path);
        }

        return $this;
    }

    public function flush(): self
    {
        $files = glob($this->directory . '/*.json');

        foreach ($files as $file) {
            unlink($file);
        }

        return $this;
    }

    public function has(string $key): bool
    {
        return $this->get($key, $this) !== $this;
    }
}
