<?php

declare(strict_types=1);

use Rugatech\Dearth\Auth;
use Rugatech\Dearth\Database;
use Rugatech\Dearth\Template;

require_once dirname(__DIR__) . '/config/bootstrap.php';

Auth::startSession();
$user = Auth::requireUser();
$isNew = ($_GET['new'] ?? null) === '1' && !array_key_exists('id', $_GET);
$canRead = Auth::hasPermission($user, Auth::ORGANIZATION_READ);
$canSave = Auth::hasPermission($user, $isNew ? Auth::ROOM_CREATE : Auth::ROOM_UPDATE);
if (($isNew && !$canSave) || (!$isNew && !$canRead && !$canSave)) {
    http_response_code(403);
    exit('Access denied.');
}

$method = $_SERVER['REQUEST_METHOD'];
if ($method !== 'GET' && $method !== 'POST') {
    header('Allow: GET, POST');
    http_response_code(405);
    exit;
}
if ($method === 'POST' && !$canSave) {
    http_response_code(403);
    exit('Access denied.');
}

$idOptions = ['options' => ['min_range' => 1, 'max_range' => 4294967295]];
$organizationId = filter_input(INPUT_GET, 'organization', FILTER_VALIDATE_INT, $idOptions);
$buildingId = filter_input(INPUT_GET, 'building', FILTER_VALIDATE_INT, $idOptions);
$roomId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, $idOptions);
if (!$organizationId || !$buildingId || (!$isNew && !$roomId)) {
    http_response_code(400);
    exit('Invalid room hierarchy.');
}

try {
    $pdo = Database::getConnection();
    $statement = $pdo->prepare(
        'SELECT `b`.`building_name`, `o`.`organization_name` FROM `buildings` AS `b`
         INNER JOIN `organizations` AS `o` ON `o`.`pkey` = `b`.`organization`
         WHERE `b`.`pkey` = :building AND `o`.`pkey` = :organization
           AND `b`.`deleted_at` IS NULL AND `o`.`deleted_at` IS NULL'
    );
    $statement->execute(['building' => $buildingId, 'organization' => $organizationId]);
    $building = $statement->fetch();
    $statement->closeCursor();
    if (!$building) {
        http_response_code(404);
        exit('Building not found.');
    }

    $record = [];
    if (!$isNew) {
        $statement = $pdo->prepare(
            'SELECT `room_name`, `room_comments` FROM `rooms`
             WHERE `pkey` = :id AND `building` = :building AND `deleted_at` IS NULL'
        );
        $statement->execute(['id' => $roomId, 'building' => $buildingId]);
        $record = $statement->fetch();
        $statement->closeCursor();
        if (!$record) {
            http_response_code(404);
            exit('Room not found.');
        }
    }
} catch (Throwable) {
    error_log('Unable to retrieve room.');
    http_response_code(503);
    exit('Service unavailable.');
}

$listUrl = '/rooms.php?organization=' . rawurlencode((string) $organizationId) . '&building=' . rawurlencode((string) $buildingId);
$formAction = '/edit_room.php?organization=' . rawurlencode((string) $organizationId)
    . '&building=' . rawurlencode((string) $buildingId)
    . ($isNew ? '&new=1' : '&id=' . rawurlencode((string) $roomId));
$error = null;

if ($method === 'POST') {
    if (!Auth::validCsrfToken($_POST['csrf_token'] ?? null)) {
        http_response_code(403);
        exit('Invalid request.');
    }
    $name = $_POST['room_name'] ?? null;
    $comments = $_POST['room_comments'] ?? '';
    $record = [
        'room_name' => is_string($name) ? $name : '',
        'room_comments' => is_string($comments) ? $comments : '',
    ];
    try {
        if (!is_string($name) || !mb_check_encoding($name, 'UTF-8') || trim($name) === '' || mb_strlen(trim($name), 'UTF-8') > 255) {
            throw new InvalidArgumentException('Enter a room name of up to 255 characters.');
        }
        if (!is_string($comments) || !mb_check_encoding($comments, 'UTF-8') || strlen($comments) > 65535) {
            throw new InvalidArgumentException('Room comments are invalid or too long.');
        }
        $pdo->beginTransaction();
        $statement = $pdo->prepare('SELECT `pkey` FROM `organizations` WHERE `pkey` = :id AND `deleted_at` IS NULL FOR UPDATE');
        $statement->execute(['id' => $organizationId]);
        $active = $statement->fetchColumn();
        $statement->closeCursor();
        if ($active === false) {
            throw new InvalidArgumentException('This organization is no longer active.');
        }
        $statement = $pdo->prepare(
            'SELECT `pkey` FROM `buildings` WHERE `pkey` = :building AND `organization` = :organization AND `deleted_at` IS NULL FOR UPDATE'
        );
        $statement->execute(['building' => $buildingId, 'organization' => $organizationId]);
        $active = $statement->fetchColumn();
        $statement->closeCursor();
        if ($active === false) {
            throw new InvalidArgumentException('This building is no longer active.');
        }
        $parameters = [
            'building' => $buildingId,
            'room_name' => trim($name),
            'room_comments' => trim($comments) === '' ? null : trim($comments),
            'updated_by' => $user['netid'],
        ];
        if ($isNew) {
            $statement = $pdo->prepare(
                'INSERT INTO `rooms` (`building`, `room_name`, `room_comments`, `updated_by`)
                 VALUES (:building, :room_name, :room_comments, :updated_by)'
            );
        } else {
            $statement = $pdo->prepare(
                'SELECT `pkey` FROM `rooms` WHERE `pkey` = :id AND `building` = :building AND `deleted_at` IS NULL FOR UPDATE'
            );
            $statement->execute(['id' => $roomId, 'building' => $buildingId]);
            $active = $statement->fetchColumn();
            $statement->closeCursor();
            if ($active === false) {
                throw new InvalidArgumentException('This room is no longer active.');
            }
            $statement = $pdo->prepare(
                'UPDATE `rooms` SET `room_name` = :room_name, `room_comments` = :room_comments, `updated_by` = :updated_by
                 WHERE `pkey` = :id AND `building` = :building AND `deleted_at` IS NULL'
            );
            $parameters['id'] = $roomId;
        }
        $statement->execute($parameters);
        $pdo->commit();
        header('Location: ' . $listUrl, true, 303);
        exit;
    } catch (InvalidArgumentException $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $error = $exception->getMessage();
    } catch (PDOException $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        if ((int) ($exception->errorInfo[1] ?? 0) === 1062) {
            $error = 'That room name is already in use for this building.';
        } else {
            error_log('Unable to save room.');
            $error = 'Unable to save the room. Please try again.';
            http_response_code(503);
        }
    }
}

$organizationCrumb = ['label' => $building['organization_name']];
if (Auth::hasPermission($user, Auth::ORGANIZATION_UPDATE)) {
    $organizationCrumb['url'] = '/edit_organization.php?id=' . rawurlencode((string) $organizationId);
}
$heading = $isNew ? 'Add Room' : ($canSave ? 'Edit Room' : 'Room Details');
Template::header('Dynamic Engineering | ' . $heading, authenticated: true, user: $user);
?>

    <main class="container flex-grow-1 py-3 py-md-5">
        <?php Template::breadcrumbs([
            ['label' => 'Organizations', 'url' => '/organizations.php'],
            $organizationCrumb,
            ['label' => 'Buildings', 'url' => '/buildings.php?organization=' . rawurlencode((string) $organizationId)],
            ['label' => $building['building_name'], 'url' => '/edit_building.php?organization=' . rawurlencode((string) $organizationId) . '&id=' . rawurlencode((string) $buildingId)],
            ['label' => 'Rooms', 'url' => $listUrl],
            ['label' => $heading],
        ]); ?>
        <h1 class="mb-4"><?= htmlspecialchars($heading, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></h1>
        <?php if ($error !== null): ?>
            <div class="alert alert-danger" role="alert"><?= htmlspecialchars($error, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></div>
        <?php endif; ?>
        <form method="post" action="<?= htmlspecialchars($formAction, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(Auth::csrfToken(), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
            <fieldset<?= $canSave ? '' : ' disabled' ?>>
                <section class="card mb-4 shadow-sm">
                    <h2 class="card-header h5 mb-0 py-3 bg-light">Room Details</h2>
                    <div class="card-body p-3 p-md-4">
                        <div class="mb-3">
                            <label for="room_name" class="form-label fw-semibold">Room Name</label>
                            <input type="text" class="form-control" id="room_name" name="room_name" maxlength="255" required value="<?= htmlspecialchars($record['room_name'] ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
                        </div>
                        <div>
                            <label for="room_comments" class="form-label fw-semibold">Comments</label>
                            <textarea class="form-control" id="room_comments" name="room_comments" rows="5"><?= htmlspecialchars($record['room_comments'] ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></textarea>
                        </div>
                    </div>
                </section>
            </fieldset>
            <div class="d-flex flex-wrap gap-2">
                <?php if ($canSave): ?>
                    <button type="submit" class="btn btn-primary"><?= $isNew ? 'Create Room' : 'Save changes' ?></button>
                <?php endif; ?>
                <a href="<?= htmlspecialchars($listUrl, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" class="btn btn-outline-secondary"><?= $canSave ? 'Cancel' : 'Back to Rooms' ?></a>
            </div>
        </form>
    </main>

<?php Template::footer(); ?>
