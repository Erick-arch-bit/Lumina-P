<?php

declare(strict_types=1);

namespace Lumina\Core;

class Htmx
{
    private Request $request;

    public function __construct(Request $request)
    {
        $this->request = $request;
    }

    public function isHtmx(): bool
    {
        return $this->request->header('HX-Request') !== null;
    }

    public function isBoosted(): bool
    {
        return $this->request->header('HX-Boosted') !== null;
    }

    public function isHistoryRestoreRequest(): bool
    {
        return $this->request->header('HX-History-Restore-Request') !== null;
    }

    public function getPrompt(): ?string
    {
        return $this->request->header('HX-Prompt');
    }

    public function getTarget(): ?string
    {
        return $this->request->header('HX-Target');
    }

    public function getTrigger(): ?string
    {
        return $this->request->header('HX-Trigger');
    }

    public function getTriggerName(): ?string
    {
        return $this->request->header('HX-Trigger-Name');
    }

    public function getCurrentUrl(): ?string
    {
        return $this->request->header('HX-Current-URL');
    }

    public function pushUrl(string $url): array
    {
        return ['HX-Push-Url' => $url];
    }

    public function replaceUrl(string $url): array
    {
        return ['HX-Replace-Url' => $url];
    }

    public function redirect(string $url): array
    {
        return ['HX-Redirect' => $url];
    }

    public function refresh(): array
    {
        return ['HX-Refresh' => 'true'];
    }

    public function stopPolling(): array
    {
        return ['HX-StopPolling' => 'true'];
    }

    public function location(string $path, ?array $context = null): array
    {
        if ($context !== null) {
            return ['HX-Location' => json_encode(array_merge(['path' => $path], $context), JSON_UNESCAPED_UNICODE)];
        }
        return ['HX-Location' => $path];
    }

    public function retarget(string $cssSelector): array
    {
        return ['HX-Retarget' => $cssSelector];
    }

    public function reselect(string $cssSelector): array
    {
        return ['HX-Reselect' => $cssSelector];
    }

    public function swap(string $option): array
    {
        return ['HX-Reswap' => $option];
    }

    public function trigger(string $event): array
    {
        return ['HX-Trigger' => $event];
    }

    public function triggerAfterSwap(string $event): array
    {
        return ['HX-Trigger-After-Swap' => $event];
    }

    public function triggerAfterSettle(string $event): array
    {
        return ['HX-Trigger-After-Settle' => $event];
    }

    public function triggerEvent(string $event, mixed $detail = null): array
    {
        if ($detail === null) {
            return $this->trigger($event);
        }
        return ['HX-Trigger' => json_encode([$event => $detail], JSON_UNESCAPED_UNICODE)];
    }

    public function triggerEventAfterSwap(string $event, mixed $detail = null): array
    {
        if ($detail === null) {
            return $this->triggerAfterSwap($event);
        }
        return ['HX-Trigger-After-Swap' => json_encode([$event => $detail], JSON_UNESCAPED_UNICODE)];
    }

    public function triggerEventAfterSettle(string $event, mixed $detail = null): array
    {
        if ($detail === null) {
            return $this->triggerAfterSettle($event);
        }
        return ['HX-Trigger-After-Settle' => json_encode([$event => $detail], JSON_UNESCAPED_UNICODE)];
    }

    public function headers(array ...$headerSets): array
    {
        return array_merge(...$headerSets);
    }
}
