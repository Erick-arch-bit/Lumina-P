<?php

declare(strict_types=1);

namespace Lumina\Core;

use Throwable;

class ErrorHandler
{
    private bool $debug;
    private View $view;

    public function __construct(bool $debug = false, ?View $view = null)
    {
        $this->debug = $debug;
        $this->view = $view;
    }

    public function register(): void
    {
        set_error_handler([$this, 'handleError']);
        set_exception_handler([$this, 'handleException']);
        register_shutdown_function([$this, 'handleShutdown']);
    }

    public function handleError(int $level, string $message, string $file = '', int $line = 0): bool
    {
        if (!(error_reporting() & $level)) return false;

        throw new \ErrorException($message, 0, $level, $file, $line);
    }

    public function handleException(Throwable $e): void
    {
        if (ob_get_level() > 0) {
            ob_end_clean();
        }

        http_response_code($this->getHttpCode($e));

        $contentType = $this->isJsonRequest() ? 'application/json' : 'text/html';

        if ($contentType === 'application/json') {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode([
                'error' => true,
                'message' => $this->debug ? $e->getMessage() : 'Internal Server Error',
                'file' => $this->debug ? $e->getFile() : null,
                'line' => $this->debug ? $e->getLine() : null,
                'trace' => $this->debug ? $e->getTraceAsString() : null,
            ], JSON_UNESCAPED_UNICODE);
        } else {
            header('Content-Type: text/html; charset=utf-8');

            if ($this->debug) {
                echo $this->renderDebugPage($e);
            } else {
                echo $this->renderProductionPage($e);
            }
        }

        exit(1);
    }

    public function handleShutdown(): void
    {
        $error = error_get_last();
        if ($error !== null && in_array($error['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR])) {
            $this->handleException(new \ErrorException($error['message'], 0, $error['type'], $error['file'], $error['line']));
        }
    }

    private function getHttpCode(Throwable $e): int
    {
        return match (true) {
            $e instanceof \InvalidArgumentException => 400,
            $e instanceof \RuntimeException && str_contains($e->getMessage(), 'not found') => 404,
            default => 500,
        };
    }

    private function isJsonRequest(): bool
    {
        return (isset($_SERVER['HTTP_ACCEPT']) && str_contains($_SERVER['HTTP_ACCEPT'], 'application/json'))
            || (isset($_SERVER['CONTENT_TYPE']) && str_contains($_SERVER['CONTENT_TYPE'], 'application/json'))
            || (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && $_SERVER['HTTP_X_REQUESTED_WITH'] === 'XMLHttpRequest');
    }

    private function renderDebugPage(Throwable $e): string
    {
        $message = e($e->getMessage());
        $file = e($e->getFile());
        $line = $e->getLine();
        $class = e(get_class($e));
        $trace = e($e->getTraceAsString());

        return <<<HTML
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<title>Error - {$class}</title>
<style>
    * { margin:0; padding:0; box-sizing:border-box; }
    body { font-family:-apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,sans-serif; background:#f8f9fa; color:#333; padding:20px; }
    .container { max-width:900px; margin:0 auto; }
    .header { background:#e74c3c; color:#fff; padding:20px; border-radius:8px 8px 0 0; }
    .header h1 { font-size:24px; }
    .header .class { font-size:14px; opacity:0.9; margin-top:5px; }
    .body { background:#fff; padding:20px; border-radius:0 0 8px 8px; box-shadow:0 2px 4px rgba(0,0,0,0.1); }
    .body p { margin-bottom:10px; }
    .body .label { font-weight:600; color:#555; }
    .body .value { color:#e74c3c; }
    .trace { margin-top:20px; }
    .trace h3 { margin-bottom:10px; color:#555; }
    .trace pre { background:#f4f4f4; padding:15px; border-radius:4px; font-size:13px; overflow-x:auto; }
</style>
</head>
<body>
<div class="container">
    <div class="header">
        <h1>Error</h1>
        <div class="class">{$class} in {$file}:{$line}</div>
    </div>
    <div class="body">
        <p><span class="label">Message:</span> <span class="value">{$message}</span></p>
        <p><span class="label">File:</span> {$file}</p>
        <p><span class="label">Line:</span> {$line}</p>
        <div class="trace">
            <h3>Stack Trace</h3>
            <pre>{$trace}</pre>
        </div>
    </div>
</div>
</body>
</html>
HTML;
    }

    private function renderProductionPage(Throwable $e): string
    {
        $code = $this->getHttpCode($e);

        $message = match ($code) {
            400 => 'Bad Request',
            404 => 'Page Not Found',
            500 => 'Internal Server Error',
            default => 'An error occurred',
        };

        $description = match ($code) {
            404 => 'The page you are looking for does not exist.',
            500 => 'Something went wrong on our end. Please try again later.',
            default => 'An unexpected error occurred.',
        };

        return <<<HTML
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>{$code} - {$message}</title>
<style>
    * { margin:0; padding:0; box-sizing:border-box; }
    body { font-family:-apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,sans-serif; background:#f8f9fa; color:#333; display:flex; align-items:center; justify-content:center; height:100vh; }
    .container { text-align:center; }
    .code { font-size:120px; font-weight:700; color:#e74c3c; line-height:1; }
    .message { font-size:24px; margin:20px 0; color:#555; }
    .description { color:#888; margin-bottom:30px; }
    a { color:#3498db; text-decoration:none; font-size:16px; }
    a:hover { text-decoration:underline; }
</style>
</head>
<body>
<div class="container">
    <div class="code">{$code}</div>
    <div class="message">{$message}</div>
    <div class="description">{$description}</div>
    <a href="/">Go Home</a>
</div>
</body>
</html>
HTML;
    }
}
