<?php

declare(strict_types=1);

namespace Rugatech\Dearth;

final class Request
{
    public static function requireMethod(string ...$allowed): string
    {
        $method = $_SERVER['REQUEST_METHOD'] ?? '';

        if (!in_array($method, $allowed, true)) {
            header('Allow: ' . implode(', ', $allowed));
            http_response_code(405);
            exit;
        }

        return $method;
    }
}
