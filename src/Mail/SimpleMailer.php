<?php

declare(strict_types=1);

namespace Lumina\Mail;

class SimpleMailer
{
    private string $to = '';
    private string $subject = '';
    private string $body = '';
    private bool $isHtml = false;

    public function to(string $email): self
    {
        $this->to = $email;
        return $this;
    }

    public function subject(string $subject): self
    {
        $this->subject = $subject;
        return $this;
    }

    public function body(string $body): self
    {
        $this->body = $body;
        return $this;
    }

    public function html(string $html): self
    {
        $this->body = $html;
        $this->isHtml = true;
        return $this;
    }

    public function send(): bool
    {
        $headers = [
            'MIME-Version: 1.0',
            $this->isHtml
                ? 'Content-Type: text/html; charset=utf-8'
                : 'Content-Type: text/plain; charset=utf-8',
        ];

        return mail($this->to, $this->subject, $this->body, implode("\r\n", $headers));
    }
}
