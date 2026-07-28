<?php

declare(strict_types=1);

namespace App\Controllers;

use Lumina\Core\Controller;
use Lumina\Core\Response;

class UserController extends Controller
{
    public function index(): Response
    {
        $users = [
            ['id' => 1, 'name' => 'Alice'],
            ['id' => 2, 'name' => 'Bob'],
        ];

        if ($this->isHtmx()) {
            return $this->partial('user.list', ['users' => $users]);
        }

        return $this->view('user.index', ['users' => $users], 'layouts.app');
    }

    public function show(string $id): Response
    {
        $user = ['id' => (int) $id, 'name' => 'User ' . $id];

        if ($this->isHtmx()) {
            return $this->response
                ->withContent($this->view->renderPartial('user.detail', ['user' => $user]))
                ->withHeaders($this->htmx->pushUrl('/users/' . $id));
        }

        return $this->json($user);
    }

    public function search(): Response
    {
        $query = $this->request->input('q', '');
        return $this->json(['results' => [], 'query' => $query]);
    }

    public function store(): Response
    {
        $name = $this->request->input('name', '');

        if ($name === '') {
            return $this->htmxTrigger('show-toast', ['message' => 'Name is required', 'type' => 'error']);
        }

        return $this->response
            ->withHeaders($this->htmx->headers(
                $this->htmx->redirect('/users'),
                $this->htmx->triggerEvent('user-created', ['name' => $name])
            ));
    }

    public function delete(string $id): Response
    {
        return $this->response
            ->withHeaders($this->htmx->headers(
                $this->htmx->triggerEvent('user-deleted', ['id' => (int) $id]),
                $this->htmx->stopPolling()
            ));
    }
}
