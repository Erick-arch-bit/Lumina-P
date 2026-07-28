<?php

declare(strict_types=1);

namespace Lumina\Core\Middleware;

use Lumina\Core\Request;

class CsrfMiddleware
{
    public function handle(Request $request): bool
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        if (!isset($_SESSION['_csrf_token'])) {
            $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));
        }

        if (!in_array($request->method(), ['POST', 'PUT', 'PATCH', 'DELETE'], true)) {
            return true;
        }

        $token = $request->input('_token');

        if ($token === null || !isset($_SESSION['_csrf_token'])) {
            http_response_code(419);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['error' => 'CSRF token missing']);
            return false;
        }

        if (!hash_equals($_SESSION['_csrf_token'], $token)) {
            http_response_code(419);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['error' => 'CSRF token mismatch']);
            return false;
        }

        return true;
    }
}
