<?php

declare(strict_types=1);

namespace Rugatech\Dearth;

use RuntimeException;

final class Auth
{
    public const USER_CREATE = 1;    
    public const USER_READ = 2;
    public const USER_UPDATE = 3;
    public const USER_ARCHIVE = 4;
    public const ROLE_CREATE = 5;
    public const ROLE_READ = 6;
    public const ROLE_UPDATE = 7;
    public const ROLE_ARCHIVE = 8;
    public const ORGANIZATION_CREATE = 9;
    public const ORGANIZATION_READ = 10;
    public const ORGANIZATION_UPDATE = 11;
    public const ORGANIZATION_ARCHIVE = 12;
    public const SDS_READ = 13;
    public const RTKINV_READ = 14;
    public const DOCS_CREATE = 15;
    public const DOCS_DELETE = 16;
    public const DOCS_READ = 17;
    public const CAN_RESET_PASSWORD = 18;
    public const BUILDING_CREATE = 20;
    public const BUILDING_UPDATE = 21;
    public const BUILDING_ARCHIVE = 22;
    public const ROOM_CREATE = 23;
    public const ROOM_UPDATE = 24;
    public const ROOM_ARCHIVE = 25;
    public const RTKADMIN_READ = 26;
    public const RTKADMIN_INVENTORY_CREATE = 30;
    public const RTKADMIN_INVENTORY_UPDATE = 31;
    public const RTKADMIN_INVENTORY_DELETE = 32;
    public const RTKADMIN_PRODUCT_CREATE = 33;
    public const RTKADMIN_PRODUCT_UPDATE = 34;
    public const RTKADMIN_PRODUCT_DELETE = 35;
    public const RTKADMIN_MANUFACTURER_CREATE = 36;
    public const RTKADMIN_MANUFACTURER_UPDATE = 37;
    public const RTKADMIN_MANUFACTURER_DELETE = 38;
    public const SDS_LOCATION_READ = 39;
    public const RTKADMIN_REPORT_READ = 40;
    public const GENERATE_LABELS = 41;
    public const PARS_SETTINGS = 42;
    public const CAN_MASQUERADE = 43;
    public const RTKADMIN_LABELS = 44;
    public const LINKS_BUTTON = 50;
    public const CONTACT_US_BUTTON = 51;
    public const REPORT_NEW_SUBSTANCE_BUTTON = 52;
    public const PROCESS_NEW_SUBSTANCE = 53;
    public const REINVENTORY = 54;
    public const PUBLIC_REPORT = 55;
    public const NEW_TAB = 56;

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
               INNER JOIN `roles` AS `r` ON `r`.`pkey` = `u`.`role`
              WHERE `u`.`netid` = :netid
                AND `u`.`deleted_at` IS NULL
                AND `o`.`deleted_at` IS NULL
                AND `r`.`deleted_at` IS NULL'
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
                AND `o`.`deleted_at` IS NULL
                AND `r`.`deleted_at` IS NULL'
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

    public static function hasPermission(array $user, int $permission): bool
    {
        if (!is_string($user['permissions'] ?? null)) {
            return false;
        }

        try {
            $ids = array_map('strval', RolePermissions::decode($user['permissions']));
        } catch (\JsonException | \InvalidArgumentException) {
            return false;
        }

        if (!in_array((string) $permission, $ids, true)) {
            return false;
        }

        try {
            $statement = Database::getConnection()->prepare(
                'SELECT `pkey` FROM `permissions`
                  WHERE `pkey` = :permission AND `deleted_at` IS NULL'
            );
            $statement->execute(['permission' => $permission]);
            $active = $statement->fetchColumn() !== false;
            $statement->closeCursor();
            return $active;
        } catch (\Throwable) {
            error_log('Unable to validate role permission.');
            return false;
        }
    }

    public static function requireUser(?int $requiredPermission = null): array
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

        if ($requiredPermission !== null && !self::hasPermission($user, $requiredPermission)) {
            http_response_code(403);
            exit('Access denied.');
        }

        return $user;
    }

    public static function requireEditorAccess(
        array $user,
        ?int $readPermission,
        int $createPermission,
        int $updatePermission,
        bool $requireReadForSave = true,
        string $idParameter = 'id'
    ): array {
        $isNew = ($_GET['new'] ?? null) === '1' && !array_key_exists($idParameter, $_GET);
        $canSave = self::hasPermission($user, $isNew ? $createPermission : $updatePermission);
        $canRead = $readPermission === null ? $canSave : self::hasPermission($user, $readPermission);
        if (($isNew && !$canSave) || (!$canRead && ($requireReadForSave || !$canSave))) {
            http_response_code(403);
            exit('Access denied.');
        }

        $allowed = ['GET', 'POST'];
        $method = $_SERVER['REQUEST_METHOD'] ?? '';
        if (!in_array($method, $allowed, true)) {
            header('Allow: ' . implode(', ', $allowed));
            http_response_code(405);
            exit;
        }
       
        if ($method === 'POST' && (!$canSave || !self::validCsrfToken($_POST['csrf_token'] ?? null))) {
            http_response_code(403);
            exit('Access denied.');
        }

        return ['isNew' => $isNew, 'canSave' => $canSave, 'canRead' => $canRead, 'method' => $method];
    }

    public static function rolePermissions(array $user): array
    {
        return [
            'create' => self::hasPermission($user, self::ROLE_CREATE),
            'read' => self::hasPermission($user, self::ROLE_READ),
            'update' => self::hasPermission($user, self::ROLE_UPDATE),
            'archive' => self::hasPermission($user, self::ROLE_ARCHIVE),
        ];
    }

    public static function userPermissions(array $user): array
    {
        return [
            'create' => self::hasPermission($user, self::USER_CREATE),
            'read' => self::hasPermission($user, self::USER_READ),
            'update' => self::hasPermission($user, self::USER_UPDATE),
            'archive' => self::hasPermission($user, self::USER_ARCHIVE),
        ];
    }

    public static function organizationPermissions(array $user): array
    {
        return [
            'create' => self::hasPermission($user, self::ORGANIZATION_CREATE),
            'read' => self::hasPermission($user, self::ORGANIZATION_READ),
            'update' => self::hasPermission($user, self::ORGANIZATION_UPDATE),
            'archive' => self::hasPermission($user, self::ORGANIZATION_ARCHIVE),
        ];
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
