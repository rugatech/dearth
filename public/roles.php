<?php

declare(strict_types=1);

use Rugatech\Dearth\Auth;
use Rugatech\Dearth\Database;
use Rugatech\Dearth\Template;

require_once dirname(__DIR__) . '/config/bootstrap.php';

Auth::startSession();
$user = Auth::requireUser();
$permissions = Auth::rolePermissions($user);

if (!$permissions['read']) {
    http_response_code(403);
    exit('Access denied.');
}

try {
    $statement = Database::getConnection()->prepare(
        'SELECT `pkey`, `role_name`, `description`
           FROM `roles`
          WHERE `deleted_at` IS NULL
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

$archivedRole = $_SESSION['role_archive_success'] ?? null;
unset($_SESSION['role_archive_success']);

Template::header('Dynamic Engineering | Roles', authenticated: true, user: $user);
?>

    <main class="container flex-grow-1 py-3 py-md-5">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
            <h1 class="mb-0">Roles</h1>
            <?php if ($permissions['create']): ?>
                <a class="btn btn-primary" href="/edit_role.php?new=1"><i class="fa-solid fa-plus me-2" aria-hidden="true"></i>New Role</a>
            <?php endif; ?>
        </div>
        <?php Template::table('roles', [
            'pkey' => 'Role ID',
            'role_name' => 'Role name',
            'description' => 'Description',
        ], $roles, defaultSort: 1, rowLink: $permissions['update'] ? static fn(array $role): string => '/edit_role.php?id=' . rawurlencode((string) $role['pkey']) : null); ?>
    </main>

    <?php if (is_string($archivedRole)): ?>
        <?php Template::successModal('Role Archived', $archivedRole . ' was successfully archived.'); ?>
    <?php endif; ?>

<?php Template::footer(); ?>
