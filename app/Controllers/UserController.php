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
        return $this->json(['id' => $id, 'name' => 'User ' . $id]);
    }

    public function search(): Response
    {
        $query = $this->request->input('q', '');
        return $this->json(['results' => [], 'query' => $query]);
    }
}
