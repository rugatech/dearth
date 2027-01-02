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

$idOptions = ['options' => ['min_range' => 1, 'max_range' => 4294967295]];
$organizationId = filter_input(INPUT_GET, 'organization', FILTER_VALIDATE_INT, $idOptions);
$buildingId = filter_input(INPUT_GET, 'building', FILTER_VALIDATE_INT, $idOptions);
if ($organizationId === false || $organizationId === null || $buildingId === false || $buildingId === null) {
    http_response_code(400);
    exit('Invalid organization or building ID.');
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
        'SELECT `pkey`, `building_name` FROM `buildings`
          WHERE `pkey` = :building AND `organization` = :organization AND `deleted_at` IS NULL'
    );
    $statement->execute(['building' => $buildingId, 'organization' => $organizationId]);
    $building = $statement->fetch();
    $statement->closeCursor();
    if (!$building) {
        http_response_code(404);
        exit('Building not found.');
    }

    $statement = $pdo->prepare(
        'SELECT `r`.`pkey`, `r`.`room_name`, `r`.`room_comments`
              FROM `rooms` AS `r`
              INNER JOIN `buildings` AS `b` ON `b`.`pkey` = `r`.`building`
              INNER JOIN `organizations` AS `o` ON `o`.`pkey` = `b`.`organization`
             WHERE `b`.`organization` = :organization AND `b`.`pkey` = :building
               AND `r`.`deleted_at` IS NULL AND `b`.`deleted_at` IS NULL AND `o`.`deleted_at` IS NULL
             ORDER BY `r`.`room_name`, `r`.`pkey`'
    );
    $statement->execute(['organization' => $organizationId, 'building' => $buildingId]);
    $rooms = $statement->fetchAll();
    $statement->closeCursor();
} catch (Throwable) {
    error_log('Unable to retrieve rooms.');
    http_response_code(503);
    exit('Service unavailable.');
}

$organizationCrumb = ['label' => $organization['organization_name']];
if (Auth::hasPermission($user, Auth::ORGANIZATION_UPDATE)) {
    $organizationCrumb['url'] = '/edit_organization.php?id=' . rawurlencode((string) $organizationId);
}
$breadcrumbs = [
    ['label' => 'Organizations', 'url' => '/organizations.php'],
    $organizationCrumb,
    ['label' => 'Buildings', 'url' => '/buildings.php?organization=' . rawurlencode((string) $organizationId)],
    ['label' => $building['building_name'], 'url' => '/edit_building.php?organization=' . rawurlencode((string) $organizationId) . '&id=' . rawurlencode((string) $buildingId)],
    ['label' => 'Rooms'],
];

Template::header('Dynamic Engineering | Rooms', authenticated: true, user: $user);
?>

    <main class="container flex-grow-1 py-3 py-md-5">
        <?php Template::breadcrumbs($breadcrumbs); ?>
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
            <h1 class="mb-0">Rooms</h1>
            <?php if (Auth::hasPermission($user, Auth::ROOM_CREATE)): ?>
                <a class="btn btn-primary" href="/edit_room.php?organization=<?= rawurlencode((string) $organizationId) ?>&amp;building=<?= rawurlencode((string) $buildingId) ?>&amp;new=1"><i class="fa-solid fa-plus me-2" aria-hidden="true"></i>Add Room</a>
            <?php endif; ?>
        </div>
        <?php Template::table('rooms', [
            'room_name' => 'Room', 'room_comments' => 'Comments',
        ], $rooms, defaultSort: 0, rowLink: static fn(array $room): string => '/edit_room.php?organization=' . rawurlencode((string) $organizationId) . '&building=' . rawurlencode((string) $buildingId) . '&id=' . rawurlencode((string) $room['pkey'])); ?>
    </main>

<?php Template::footer(); ?>
