<?php

declare(strict_types=1);

namespace Rugatech\Dearth;

use RuntimeException;

final class Auth
{
    public static function startSession(): void
    {
        header('Cache-Control: no-store');

        $https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
        if (Config::get('app.env') === 'production' && !$https) {
            http_response_code(403);
            exit('HTTPS is required.');
        }

        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }

        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        ini_set('session.gc_maxlifetime', (string) Config::get('app.session_max_duration'));
        session_name(Config::get('app.session_name'));
        session_set_cookie_params([
            'lifetime' => 0,
            'path' => '/',
            'secure' => $https,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);

        if (!session_start()) {
            throw new RuntimeException('Unable to start session.');
        }
    }

    public static function csrfToken(): string
    {
        return $_SESSION['csrf_token'] ??= bin2hex(random_bytes(32));
    }

    public static function validCsrfToken(mixed $token): bool
    {
        return is_string($token)
            && isset($_SESSION['csrf_token'])
            && hash_equals($_SESSION['csrf_token'], $token);
    }

    public static function login(string $netid, string $password): bool
    {
        $statement = Database::getConnection()->prepare(
            'SELECT `u`.`netid`, `u`.`pid`, `u`.`password`
               FROM `users` AS `u`
               INNER JOIN `organizations` AS `o` ON `o`.`pkey` = `u`.`organization`
              WHERE `u`.`netid` = :netid
                AND `u`.`deleted_at` IS NULL
                AND `o`.`deleted_at` IS NULL'
        );
        $statement->execute(['netid' => $netid]);
        $user = $statement->fetch();
        $statement->closeCursor();

        // Perform bcrypt verification even when the account cannot be found.
        $hash = $user['password'] ?? '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2uheWG/igi.';
        $verified = password_verify($password, $hash);
        if (!$user || !$verified) {
            return false;
        }

        if (!session_regenerate_id(true)) {
            throw new RuntimeException('Unable to regenerate session ID.');
        }

        $_SESSION = [
            'netid' => $user['netid'],
            'pid' => $user['pid'],
            'authenticated_at' => time(),
            'last_activity' => time(),
        ];

        return true;
    }

    public static function currentUser(): ?array
    {
        if (!isset($_SESSION['netid'], $_SESSION['pid'], $_SESSION['authenticated_at'], $_SESSION['last_activity'])) {
            return null;
        }

        $now = time();
        if ($now - $_SESSION['last_activity'] >= Config::get('app.session_idle_timeout')
            || $now - $_SESSION['authenticated_at'] >= Config::get('app.session_max_duration')) {
            self::logout();
            return null;
        }

        $statement = Database::getConnection()->prepare(
            'SELECT `u`.`netid`, `u`.`fname`, `u`.`lname`, `u`.`organization`, `u`.`role`,
                    `o`.`organization_name`, `r`.`role_name`, `r`.`permissions`
               FROM `users` AS `u`
               INNER JOIN `organizations` AS `o` ON `o`.`pkey` = `u`.`organization`
               INNER JOIN `roles` AS `r` ON `r`.`pkey` = `u`.`role`
              WHERE `u`.`netid` = :netid AND `u`.`pid` = :pid
                AND `u`.`deleted_at` IS NULL
                AND `o`.`deleted_at` IS NULL'
        );
        $statement->execute(['netid' => $_SESSION['netid'], 'pid' => $_SESSION['pid']]);
        $user = $statement->fetch();
        $statement->closeCursor();

        if (!$user) {
            self::logout();
            return null;
        }

        $_SESSION['last_activity'] = $now;
        return $user;
    }

    public static function hasRole(array $user, int $role): bool
    {
        return ($user['role'] ?? null) === $role
            || ($user['role'] ?? null) === (string) $role;
    }

    public static function requireUser(?int $requiredRole = null): array
    {
        try {
            $user = self::currentUser();
        } catch (\Throwable) {
            error_log('Unable to validate authenticated session.');
            http_response_code(503);
            exit('Service unavailable.');
        }

        if ($user === null) {
            header('Location: /index.php', true, 303);
            exit;
        }

        if ($requiredRole !== null && !self::hasRole($user, $requiredRole)) {
            http_response_code(403);
            exit('Access denied.');
        }

        return $user;
    }

    public static function logout(): void
    {
        $_SESSION = [];
        $cookie = session_get_cookie_params();
        setcookie(session_name(), '', [
            'expires' => time() - 3600,
            'path' => $cookie['path'],
            'domain' => $cookie['domain'],
            'secure' => $cookie['secure'],
            'httponly' => $cookie['httponly'],
            'samesite' => $cookie['samesite'],
        ]);
        session_destroy();
    }
}
