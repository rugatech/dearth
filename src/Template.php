<?php

declare(strict_types=1);

namespace Rugatech\Dearth;

final class Template
{
    public static function header(string $pageTitle): void
    {
        require dirname(__DIR__) . '/templates/header.php';
    }

    public static function footer(): void
    {
        require dirname(__DIR__) . '/templates/footer.php';
    }
}
