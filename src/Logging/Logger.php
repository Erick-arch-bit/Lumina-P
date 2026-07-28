<?php

declare(strict_types=1);

namespace Lumina\Logging;

use Lumina\Core\Application;

class Logger
{
    private string $directory;
    private string $environment;

    public function __construct(?string $directory = null)
    {
        $this->directory = $directory ?? sys_get_temp_dir() . '/lumina-logs';

        if (!is_dir($this->directory)) {
            mkdir($this->directory, 0755, true);
        }

        $app = Application::getInstance();
        $this->environment = $app ? $app->environment() : 'production';
    }

    private function write(LogLevel $level, string $message, array $context = []): void
    {
        if ($level === LogLevel::Debug && $this->environment === 'production') {
            return;
        }

        $date = (new \DateTimeImmutable())->format('Y-m-d\TH:i:s.vP');
        $contextJson = json_encode($context, JSON_UNESCAPED_UNICODE);
        $line = "[{$date}] [{$level->value}] {$message} {$contextJson}" . PHP_EOL;

        $filename = $this->directory . '/' . date('Y-m-d') . '.log';

        file_put_contents($filename, $line, FILE_APPEND | LOCK_EX);
    }

    public function debug(string $message, array $context = []): void
    {
        $this->write(LogLevel::Debug, $message, $context);
    }

    public function info(string $message, array $context = []): void
    {
        $this->write(LogLevel::Info, $message, $context);
    }

    public function warning(string $message, array $context = []): void
    {
        $this->write(LogLevel::Warning, $message, $context);
    }

    public function error(string $message, array $context = []): void
    {
        $this->write(LogLevel::Error, $message, $context);
    }

    public function critical(string $message, array $context = []): void
    {
        $this->write(LogLevel::Critical, $message, $context);
    }
}
