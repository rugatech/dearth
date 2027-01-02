<?php

declare(strict_types=1);

namespace Rugatech\Dearth;

final class Template
{
    public static function header(string $pageTitle, bool $authenticated = false, ?array $user = null): void
    {
        require dirname(__DIR__) . '/templates/header.php';
    }

    public static function footer(): void
    {
        require dirname(__DIR__) . '/templates/footer.php';
    }

    public static function rtkNavigation(): void
    {
        require dirname(__DIR__) . '/templates/rtk-navigation.php';
    }

    public static function table(string $label, array $columns, array $records, int $defaultSort, ?\Closure $rowLink = null): void
    {
        require dirname(__DIR__) . '/templates/table.php';
    }

    public static function successModal(string $title, string $message): void
    {
        require dirname(__DIR__) . '/templates/success-modal.php';
    }

    public static function breadcrumbs(array $items): void
    {
        require dirname(__DIR__) . '/templates/breadcrumbs.php';
    }
}
