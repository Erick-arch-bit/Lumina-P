<?php

declare(strict_types=1);

namespace Lumina\Queue;

class SimpleQueue
{
    private string $directory;

    public function __construct(?string $directory = null)
    {
        $this->directory = $directory ?? sys_get_temp_dir() . '/lumina-queue';

        if (!is_dir($this->directory)) {
            mkdir($this->directory, 0755, true);
        }
    }

    public function dispatch(string $jobClass, array $payload = []): string
    {
        $id = bin2hex(random_bytes(16));

        $data = [
            'id' => $id,
            'job' => $jobClass,
            'payload' => $payload,
            'created_at' => (new \DateTimeImmutable())->format('Y-m-d\TH:i:s.vP'),
            'attempts' => 0,
        ];

        file_put_contents(
            $this->directory . '/' . $id . '.job',
            json_encode($data, JSON_UNESCAPED_UNICODE),
            LOCK_EX
        );

        return $id;
    }

    public function processNext(int $limit = 5): int
    {
        $files = glob($this->directory . '/*.job');
        $processed = 0;

        shuffle($files);

        foreach (array_slice($files, 0, $limit) as $file) {
            $data = json_decode(file_get_contents($file), true);

            if (!is_array($data) || !isset($data['job'], $data['payload'])) {
                unlink($file);
                continue;
            }

            try {
                $reflection = new \ReflectionClass($data['job']);

                if (!$reflection->isInstantiable()) {
                    unlink($file);
                    continue;
                }

                $instance = $reflection->newInstance();

                if (!method_exists($instance, 'handle')) {
                    unlink($file);
                    continue;
                }

                $instance->handle($data['payload']);
                unlink($file);
                $processed++;
            } catch (\Throwable) {
                $data['attempts'] = ($data['attempts'] ?? 0) + 1;
                file_put_contents($file, json_encode($data, JSON_UNESCAPED_UNICODE), LOCK_EX);
            }
        }

        return $processed;
    }
}
