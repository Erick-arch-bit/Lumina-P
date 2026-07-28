<?php

declare(strict_types=1);

namespace Lumina\Core;

abstract class Controller
{
    protected Request $request;
    protected Response $response;
    protected Htmx $htmx;
    protected View $view;

    public function __construct(Request $request, Response $response, Htmx $htmx, View $view)
    {
        $this->request = $request;
        $this->response = $response;
        $this->htmx = $htmx;
        $this->view = $view;
    }

    protected function view(string $view, array $data = [], string $layout = null): Response
    {
        $content = $this->view->render($view, $data, $layout);
        return $this->response->withContent($content);
    }

    protected function partial(string $view, array $data = []): Response
    {
        $content = $this->view->renderPartial($view, $data);
        return $this->response->withContent($content);
    }

    protected function json(mixed $data, int $status = 200): Response
    {
        return $this->response->json($data, $status);
    }

    protected function redirect(string $url, int $status = 302): Response
    {
        return $this->response->redirect($url, $status);
    }

    protected function back(): Response
    {
        return $this->response->back();
    }

    protected function htmxResponse(): Response
    {
        return $this->response;
    }

    protected function isHtmx(): bool
    {
        return $this->htmx->isHtmx();
    }

    protected function htmxRedirect(string $url): Response
    {
        return $this->response->withHeaders($this->htmx->redirect($url));
    }

    protected function htmxRefresh(): Response
    {
        return $this->response->withHeaders($this->htmx->refresh());
    }

    protected function htmxTrigger(string $event, mixed $detail = null): Response
    {
        return $this->response->withHeaders($this->htmx->triggerEvent($event, $detail));
    }

    protected function notFound(string $message = 'Not found'): Response
    {
        return $this->response->withStatus(404)->withContent($this->view->renderPartial('errors.404', ['message' => $message]));
    }

    protected function serverError(string $message = 'Server error'): Response
    {
        return $this->response->withStatus(500)->withContent($message);
    }
}
