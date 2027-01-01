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
        'SELECT `u`.`netid`, `u`.`fname`, `u`.`lname`, `u`.`email`,
                `o`.`organization_name`, `r`.`role_name`
           FROM `users` AS `u`
           INNER JOIN `organizations` AS `o` ON `o`.`pkey` = `u`.`organization`
           INNER JOIN `roles` AS `r` ON `r`.`pkey` = `u`.`role`
          WHERE `u`.`deleted_at` IS NULL
            AND `o`.`deleted_at` IS NULL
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

Template::header('Dynamic Engineering | Users', authenticated: true, user: $user);
?>

    <main class="container flex-grow-1 py-3 py-md-5">
        <h1 class="mb-4">Users</h1>
        <?php Template::table('users', [
            'netid' => 'NetID',
            'fname' => 'First name',
            'lname' => 'Last name',
            'email' => 'Email',
            'organization_name' => 'Organization',
            'role_name' => 'Role',
        ], $users, defaultSort: 2); ?>
    </main>

<?php Template::footer(); ?>
