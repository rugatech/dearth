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
$roomId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, $idOptions);
if (!$organizationId || !$buildingId || !$roomId) {
    http_response_code(400);
    exit('Invalid room hierarchy.');
}

try {
    $statement = Database::getConnection()->prepare(
        'SELECT `r`.`room_name`, `r`.`room_comments`, `b`.`building_name`, `o`.`organization_name`
           FROM `rooms` AS `r`
           INNER JOIN `buildings` AS `b` ON `b`.`pkey` = `r`.`building`
           INNER JOIN `organizations` AS `o` ON `o`.`pkey` = `b`.`organization`
          WHERE `r`.`pkey` = :room AND `b`.`pkey` = :building AND `o`.`pkey` = :organization
            AND `r`.`deleted_at` IS NULL AND `b`.`deleted_at` IS NULL AND `o`.`deleted_at` IS NULL'
    );
    $statement->execute(['room' => $roomId, 'building' => $buildingId, 'organization' => $organizationId]);
    $room = $statement->fetch();
    $statement->closeCursor();
} catch (Throwable) {
    error_log('Unable to retrieve room.');
    http_response_code(503);
    exit('Service unavailable.');
}

if (!$room) {
    http_response_code(404);
    exit('Room not found.');
}

$organizationCrumb = ['label' => $room['organization_name']];
if (Auth::hasPermission($user, Auth::ORGANIZATION_UPDATE)) {
    $organizationCrumb['url'] = '/edit_organization.php?id=' . rawurlencode((string) $organizationId);
}

Template::header('Dynamic Engineering | Room', authenticated: true, user: $user);
?>

    <main class="container flex-grow-1 py-3 py-md-5">
        <?php Template::breadcrumbs([
            ['label' => 'Organizations', 'url' => '/organizations.php'],
            $organizationCrumb,
            ['label' => 'Buildings', 'url' => '/buildings.php?organization=' . rawurlencode((string) $organizationId)],
            ['label' => $room['building_name'], 'url' => '/edit_building.php?organization=' . rawurlencode((string) $organizationId) . '&id=' . rawurlencode((string) $buildingId)],
            ['label' => 'Rooms', 'url' => '/rooms.php?organization=' . rawurlencode((string) $organizationId) . '&building=' . rawurlencode((string) $buildingId)],
            ['label' => $room['room_name']],
        ]); ?>
        <h1 class="mb-4"><?= htmlspecialchars($room['room_name'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></h1>
        <div class="card">
            <h2 class="card-header h5 mb-0">Room Details</h2>
            <div class="card-body">
                <dl class="mb-0">
                    <dt>Building</dt>
                    <dd><?= htmlspecialchars($room['building_name'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></dd>
                    <dt>Comments</dt>
                    <dd class="mb-0" style="white-space: pre-wrap;"><?= htmlspecialchars($room['room_comments'] ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></dd>
                </dl>
            </div>
        </div>
    </main>

<?php Template::footer(); ?>
