<?php

declare(strict_types=1);

namespace Rugatech\Dearth;

final class Config
{
    private static array $config = [];

    /**
     * Load default and environment-specific configuration.
     */
    public static function load(string $directory): void
    {
        $config = [
            'app' => require $directory . '/app.php',
            'database' => require $directory . '/database.php',
            'dropbox' => require $directory . '/dropbox.php',
        ];

        $localFile = $directory . '/local.php';

        if (!is_readable($localFile))
        {
            throw new \RuntimeException(
                'Local configuration file is missing or unreadable.'
            );
        }

        $local = require $localFile;

        self::$config = array_replace_recursive(
            $config,
            $local
        );
    }

    /**
     * Retrieve a configuration value using dot notation.
     */
    public static function get(
        string $key,
        mixed $default = null
    ): mixed
    {
        $value = self::$config;

        foreach (explode('.', $key) as $segment)
        {
            if (
                !is_array($value) ||
                !array_key_exists($segment, $value)
            ) {
                return $default;
            }

            $value = $value[$segment];
        }

        return $value;
    }
}
