<?php

declare(strict_types=1);

namespace Lumina\Core;

class View
{
    private string $viewsPath;
    private string $layoutsPath;

    public function __construct(string $viewsPath, string $layoutsPath = null)
    {
        $this->viewsPath = rtrim($viewsPath, '/');
        $this->layoutsPath = $layoutsPath ? rtrim($layoutsPath, '/') : $this->viewsPath;
    }

    public function render(string $view, array $data = [], string $layout = null): string
    {
        $content = $this->renderPartial($view, $data);

        if ($layout !== null) {
            return $this->renderPartial($layout, array_merge($data, ['content' => $content]));
        }

        return $content;
    }

    public function renderPartial(string $view, array $data = []): string
    {
        $viewPath = $this->resolvePath($view);

        if (!file_exists($viewPath)) {
            throw new \RuntimeException("View not found: {$view}");
        }

        extract($data, EXTR_SKIP);

        ob_start();
        include $viewPath;
        return ob_get_clean();
    }

    public function exists(string $view): bool
    {
        return file_exists($this->resolvePath($view));
    }

    public function addPath(string $path): void
    {
        $this->paths[] = rtrim($path, '/');
    }

    private function resolvePath(string $view): string
    {
        $file = str_replace('.', '/', $view) . '.php';
        return "{$this->viewsPath}/{$file}";
    }
}
