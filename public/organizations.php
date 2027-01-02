<?php

declare(strict_types=1);

use Rugatech\Dearth\Auth;
use Rugatech\Dearth\Database;
use Rugatech\Dearth\Template;

require_once dirname(__DIR__) . '/config/bootstrap.php';

Auth::startSession();
$user = Auth::requireUser();
$permissions = Auth::organizationPermissions($user);
if (!$permissions['read']) {
    http_response_code(403);
    exit('Access denied.');
}

try {
    $statement = Database::getConnection()->prepare(
        'SELECT `pkey`, `organization_name`,
                CONCAT_WS(\' \', `contact_fname`, `contact_lname`) AS `contact_name`,
                `contact_email`, `contact_phone`, `city`, `state`, `rtk_type`
           FROM `organizations`
          WHERE `deleted_at` IS NULL
          ORDER BY `organization_name`'
    );
    $statement->execute();
    $organizations = $statement->fetchAll();
    $statement->closeCursor();
} catch (Throwable) {
    error_log('Unable to retrieve organizations.');
    http_response_code(503);
    exit('Service unavailable.');
}

Template::header('Dynamic Engineering | Organizations', authenticated: true, user: $user);
?>

    <main class="container flex-grow-1 py-3 py-md-5">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
            <h1 class="mb-0">Organizations</h1>
            <?php if ($permissions['create']): ?>
                <a class="btn btn-primary" href="/edit_organization.php?new=1"><i class="fa-solid fa-plus me-2" aria-hidden="true"></i>New Organization</a>
            <?php endif; ?>
        </div>
        <?php Template::table('organizations', [
            'organization_name' => 'Organization',
            'contact_name' => 'Contact',
            'contact_email' => 'Email',
            'contact_phone' => 'Phone',
            'city' => 'City',
            'state' => 'State',
            'rtk_type' => 'RTK Type',
        ], $organizations, defaultSort: 0, rowLink: $permissions['update'] ? static fn(array $record): string => '/edit_organization.php?id=' . rawurlencode((string) $record['pkey']) : null); ?>
    </main>

<?php Template::footer(); ?>
