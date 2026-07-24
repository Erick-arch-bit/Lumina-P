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

    public function responseHeaders(?string $trigger = null, ?string $retarget = null, ?string $reselect = null, ?string $swap = null, ?string $pushUrl = null, ?string $redirect = null, ?string $refresh = null, ?array $triggerArray = null): array
    {
        $headers = [];

        if ($trigger !== null) {
            $headers['HX-Trigger'] = $trigger;
        }

        if ($triggerArray !== null) {
            $headers['HX-Trigger'] = json_encode($triggerArray);
        }

        if ($retarget !== null) {
            $headers['HX-Retarget'] = $retarget;
        }

        if ($reselect !== null) {
            $headers['HX-Reselect'] = $reselect;
        }

        if ($swap !== null) {
            $headers['HX-Reswap'] = $swap;
        }

        if ($pushUrl !== null) {
            $headers['HX-Push-Url'] = $pushUrl;
        }

        if ($redirect !== null) {
            $headers['HX-Redirect'] = $redirect;
        }

        if ($refresh !== null) {
            $headers['HX-Refresh'] = $refresh;
        }

        return $headers;
    }
}
