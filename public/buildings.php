<?php

declare(strict_types=1);

use Rugatech\Dearth\Auth;
use Rugatech\Dearth\Database;
use Rugatech\Dearth\Template;

require_once dirname(__DIR__) . '/config/bootstrap.php';

Auth::startSession();
$user = Auth::requireUser();
if (!Auth::hasPermission($user, Auth::ORGANIZATION_READ)) {
    http_response_code(403);
    exit('Access denied.');
}

$organizationId = filter_input(INPUT_GET, 'organization', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 4294967295]]);
if ($organizationId === false || $organizationId === null) {
    http_response_code(400);
    exit('Invalid organization ID.');
}

try {
    $pdo = Database::getConnection();
    $statement = $pdo->prepare(
        'SELECT `pkey`, `organization_name` FROM `organizations` WHERE `pkey` = :id AND `deleted_at` IS NULL'
    );
    $statement->execute(['id' => $organizationId]);
    $organization = $statement->fetch();
    $statement->closeCursor();
    if (!$organization) {
        http_response_code(404);
        exit('Organization not found.');
    }

    $statement = $pdo->prepare(
        'SELECT `b`.`pkey`, `b`.`building_name`, `b`.`address`, `b`.`city`, `b`.`state`,
                (SELECT COUNT(`r`.`pkey`) FROM `rooms` AS `r`
                  WHERE `r`.`building` = `b`.`pkey` AND `r`.`deleted_at` IS NULL) AS `room_count`
           FROM `buildings` AS `b`
           INNER JOIN `organizations` AS `o` ON `o`.`pkey` = `b`.`organization`
          WHERE `b`.`organization` = :organization AND `b`.`deleted_at` IS NULL AND `o`.`deleted_at` IS NULL
          ORDER BY `b`.`building_name`, `b`.`pkey`'
    );
    $statement->execute(['organization' => $organizationId]);
    $buildings = $statement->fetchAll();
    $statement->closeCursor();
} catch (Throwable) {
    error_log('Unable to retrieve buildings.');
    http_response_code(503);
    exit('Service unavailable.');
}

$organizationCrumb = ['label' => $organization['organization_name']];
if (Auth::hasPermission($user, Auth::ORGANIZATION_UPDATE)) {
    $organizationCrumb['url'] = '/edit_organization.php?id=' . rawurlencode((string) $organizationId);
}

Template::header('Dynamic Engineering | Buildings', authenticated: true, user: $user);
?>

    <main class="container flex-grow-1 py-3 py-md-5">
        <?php Template::breadcrumbs([['label' => 'Organizations', 'url' => '/organizations.php'], $organizationCrumb, ['label' => 'Buildings']]); ?>
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
            <h1 class="mb-0">Buildings</h1>
            <?php if (Auth::hasPermission($user, Auth::BUILDING_CREATE)): ?>
                <a class="btn btn-primary" href="/edit_building.php?organization=<?= rawurlencode((string) $organizationId) ?>&amp;new=1"><i class="fa-solid fa-plus me-2" aria-hidden="true"></i>Add Building</a>
            <?php endif; ?>
        </div>
        <?php Template::table('buildings', [
            'building_name' => 'Building', 'address' => 'Address', 'city' => 'City',
            'state' => 'State', 'room_count' => 'Rooms',
        ], $buildings, defaultSort: 0, rowLink: static fn(array $building): string => '/edit_building.php?organization=' . rawurlencode((string) $organizationId) . '&id=' . rawurlencode((string) $building['pkey'])); ?>
    </main>

<?php Template::footer(); ?>
