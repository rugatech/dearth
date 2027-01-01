<?php

declare(strict_types=1);

use Rugatech\Dearth\Auth;
use Rugatech\Dearth\Database;
use Rugatech\Dearth\Template;

require_once dirname(__DIR__) . '/config/bootstrap.php';

Auth::startSession();
$user = Auth::requireUser(requiredRole: 1);

try {
    $statement = Database::getConnection()->prepare(
        'SELECT `pkey`, `role_name`, `description`
           FROM `roles`
          ORDER BY `role_name`'
    );
    $statement->execute();
    $roles = $statement->fetchAll();
    $statement->closeCursor();
} catch (Throwable) {
    error_log('Unable to retrieve roles.');
    http_response_code(503);
    exit('Service unavailable.');
}

Template::header('Dynamic Engineering | Roles', authenticated: true, user: $user);
?>

    <main class="container flex-grow-1 py-3 py-md-5">
        <h1 class="mb-4">Roles</h1>
        <?php Template::table('roles', [
            'pkey' => 'Role ID',
            'role_name' => 'Role name',
            'description' => 'Description',
        ], $roles, defaultSort: 1, rowLink: static fn(array $role): string => '/edit_role.php?id=' . rawurlencode((string) $role['pkey'])); ?>
    </main>

<?php Template::footer(); ?>
