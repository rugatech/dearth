<?php

declare(strict_types=1);

use Rugatech\Dearth\Auth;
use Rugatech\Dearth\Database;
use Rugatech\Dearth\Template;

require_once dirname(__DIR__) . '/config/bootstrap.php';

Auth::startSession();
$user = Auth::requireUser();
$permissions = Auth::userPermissions($user);
if (!$permissions['read']) {
    http_response_code(403);
    exit('Access denied.');
}

try {
    $statement = Database::getConnection()->prepare(
        'SELECT `u`.`netid`, `u`.`fname`, `u`.`lname`, `u`.`email`,
                `o`.`organization_name`, `r`.`role_name`
           FROM `users` AS `u`
           INNER JOIN `organizations` AS `o` ON `o`.`pkey` = `u`.`organization`
           INNER JOIN `roles` AS `r` ON `r`.`pkey` = `u`.`role`
          WHERE `u`.`deleted_at` IS NULL
            AND `o`.`deleted_at` IS NULL
            AND `r`.`deleted_at` IS NULL
          ORDER BY `u`.`lname`, `u`.`fname`, `u`.`netid`'
    );
    $statement->execute();
    $users = $statement->fetchAll();
    $statement->closeCursor();
} catch (Throwable) {
    error_log('Unable to retrieve users.');
    http_response_code(503);
    exit('Service unavailable.');
}

$archivedUser = $_SESSION['user_archive_success'] ?? null;
unset($_SESSION['user_archive_success']);

Template::header('Dynamic Engineering | Users', authenticated: true, user: $user);
?>

    <main class="container flex-grow-1 py-3 py-md-5">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
            <h1 class="mb-0">Users</h1>
            <?php if ($permissions['create']): ?>
                <a class="btn btn-primary" href="/edit_user.php?new=1"><i class="fa-solid fa-plus me-2" aria-hidden="true"></i>New User</a>
            <?php endif; ?>
        </div>
        <?php Template::table('users', [
            'netid' => 'NetID',
            'fname' => 'First name',
            'lname' => 'Last name',
            'email' => 'Email',
            'organization_name' => 'Organization',
            'role_name' => 'Role',
        ], $users, defaultSort: 2, rowLink: $permissions['update'] ? static fn(array $record): string => '/edit_user.php?netid=' . rawurlencode((string) $record['netid']) : null); ?>
    </main>

    <?php if (is_string($archivedUser)): ?>
        <?php Template::successModal('User Archived', $archivedUser . ' was successfully archived.'); ?>
    <?php endif; ?>

<?php Template::footer(); ?>
