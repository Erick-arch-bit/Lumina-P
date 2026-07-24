<?php

declare(strict_types=1);

namespace Lumina\Core;

class Response
{
    private mixed $content;
    private int $status;
    private array $headers;
    private bool $sent = false;

    public function __construct(mixed $content = '', int $status = 200, array $headers = [])
    {
        $this->content = $content;
        $this->status = $status;
        $this->headers = array_merge([
            'Content-Type' => 'text/html; charset=utf-8',
        ], $headers);
    }

    public function withHeader(string $name, string $value): self
    {
        $this->headers[$name] = $value;
        return $this;
    }

    public function withHeaders(array $headers): self
    {
        foreach ($headers as $name => $value) {
            $this->headers[$name] = $value;
        }
        return $this;
    }

    public function withStatus(int $code): self
    {
        $this->status = $code;
        return $this;
    }

    public function withContent(mixed $content): self
    {
        $this->content = $content;
        return $this;
    }

    public function json(mixed $data, int $status = 200): self
    {
        $this->content = json_encode($data, JSON_UNESCAPED_UNICODE);
        $this->status = $status;
        $this->headers['Content-Type'] = 'application/json; charset=utf-8';
        return $this;
    }

    public function redirect(string $url, int $status = 302): self
    {
        $this->status = $status;
        $this->headers['Location'] = $url;
        $this->content = '';
        return $this;
    }

    public function back(): self
    {
        $referer = $_SERVER['HTTP_REFERER'] ?? '/';
        return $this->redirect($referer);
    }

    public function send(): void
    {
        if ($this->sent) return;
        $this->sent = true;

        http_response_code($this->status);

        foreach ($this->headers as $name => $value) {
            header("{$name}: {$value}");
        }

        if ($this->content !== null && $this->content !== '') {
            echo is_string($this->content) ? $this->content : (string) $this->content;
        }
    }

    public function getContent(): mixed
    {
        return $this->content;
    }

    public function getStatus(): int
    {
        return $this->status;
    }

    public function getHeaders(): array
    {
        return $this->headers;
    }
}
