<?php

declare(strict_types=1);

use Rugatech\Dearth\Auth;
use Rugatech\Dearth\Database;
use Rugatech\Dearth\Template;

require_once dirname(__DIR__, 2) . '/config/bootstrap.php';

Auth::startSession();
$user = Auth::requireUser();
$isNew = ($_GET['new'] ?? null) === '1' && !array_key_exists('id', $_GET);
$canSave = Auth::hasPermission($user, $isNew ? Auth::RTKADMIN_MANUFACTURER_CREATE : Auth::RTKADMIN_MANUFACTURER_UPDATE);
if (!Auth::hasPermission($user, Auth::RTKADMIN_READ) || ($isNew && !$canSave)) {
    http_response_code(403);
    exit('Access denied.');
}

$method = $_SERVER['REQUEST_METHOD'];
if ($method !== 'GET' && $method !== 'POST') {
    header('Allow: GET, POST');
    http_response_code(405);
    exit;
}
if ($method === 'POST' && (!$canSave || !Auth::validCsrfToken($_POST['csrf_token'] ?? null))) {
    http_response_code(403);
    exit('Access denied.');
}

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, [
    'options' => ['min_range' => 1, 'max_range' => 4294967295],
]);
if (!$isNew && !$id) {
    http_response_code(400);
    exit('Invalid manufacturer ID.');
}

$record = [];
try {
    $pdo = Database::getConnection();
    if (!$isNew) {
        $statement = $pdo->prepare(
            'SELECT `manufacturer_name`, `address` FROM `manufacturers`
              WHERE `pkey` = :id AND `deleted_at` IS NULL'
        );
        $statement->execute(['id' => $id]);
        $record = $statement->fetch();
        $statement->closeCursor();
        if (!$record) {
            http_response_code(404);
            exit('Manufacturer not found.');
        }
    }
} catch (Throwable) {
    error_log('Unable to retrieve manufacturer.');
    http_response_code(503);
    exit('Service unavailable.');
}

$error = null;
$listUrl = '/rtk/manfacturers.php';
$search = $_GET['search'] ?? '';
if (is_string($search) && $search !== '' && mb_check_encoding($search, 'UTF-8') && mb_strlen($search, 'UTF-8') <= 255) {
    $listUrl .= '?search=' . rawurlencode($search);
}
$formAction = '/rtk/edit_manufactuer.php' . ($isNew ? '?new=1' : '?id=' . rawurlencode((string) $id));
if (str_contains($listUrl, '?')) {
    $formAction .= '&search=' . rawurlencode($search);
}

if ($method === 'POST') {
    $name = $_POST['manufacturer_name'] ?? null;
    $address = $_POST['address'] ?? '';
    $record = [
        'manufacturer_name' => is_string($name) ? $name : '',
        'address' => is_string($address) ? $address : '',
    ];
    try {
        if (!is_string($name) || !mb_check_encoding($name, 'UTF-8') || trim($name) === '' || mb_strlen(trim($name), 'UTF-8') > 255) {
            throw new InvalidArgumentException('Enter a manufacturer name of up to 255 characters.');
        }
        if (!is_string($address) || !mb_check_encoding($address, 'UTF-8') || strlen($address) > 65535) {
            throw new InvalidArgumentException('The address is invalid or too long.');
        }
        $parameters = [
            'manufacturer_name' => trim($name),
            'address' => trim($address) === '' ? null : trim($address),
            'updated_by' => $user['netid'],
        ];
        if ($isNew) {
            $statement = $pdo->prepare(
                'INSERT INTO `manufacturers` (`manufacturer_name`, `address`, `updated_by`)
                 VALUES (:manufacturer_name, :address, :updated_by)'
            );
        } else {
            $pdo->beginTransaction();
            $statement = $pdo->prepare('SELECT `pkey` FROM `manufacturers` WHERE `pkey` = :id AND `deleted_at` IS NULL FOR UPDATE');
            $statement->execute(['id' => $id]);
            $active = $statement->fetchColumn();
            $statement->closeCursor();
            if ($active === false) {
                throw new InvalidArgumentException('This manufacturer is no longer active.');
            }
            $statement = $pdo->prepare(
                'UPDATE `manufacturers` SET `manufacturer_name` = :manufacturer_name, `address` = :address, `updated_by` = :updated_by
                  WHERE `pkey` = :id AND `deleted_at` IS NULL'
            );
            $parameters['id'] = $id;
        }
        $statement->execute($parameters);
        if ($pdo->inTransaction()) {
            $pdo->commit();
        }
        header('Location: /rtk/manfacturers.php?search=' . rawurlencode(trim($name)), true, 303);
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
            $error = 'That manufacturer name is already in use.';
        } else {
            error_log('Unable to save manufacturer.');
            $error = 'Unable to save the manufacturer. Please try again.';
            http_response_code(503);
        }
    }
}

$heading = $isNew ? 'Add Manufacturer' : ($canSave ? 'Edit Manufacturer' : 'Manufacturer Details');
Template::header('Dynamic Engineering | ' . $heading, authenticated: true, user: $user);
?>

    <?php Template::rtkNavigation(); ?>
    <main class="container flex-grow-1 py-3 py-md-5">
        <h1 class="mb-4"><?= htmlspecialchars($heading, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></h1>
        <?php if ($error !== null): ?>
            <div class="alert alert-danger" role="alert"><?= htmlspecialchars($error, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></div>
        <?php endif; ?>
        <form method="post" action="<?= htmlspecialchars($formAction, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(Auth::csrfToken(), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
            <fieldset<?= $canSave ? '' : ' disabled' ?>>
                <section class="card mb-4 shadow-sm">
                    <h2 class="card-header h5 mb-0 py-3 bg-light">Manufacturer Details</h2>
                    <div class="card-body p-3 p-md-4">
                        <div class="mb-3">
                            <label for="manufacturer_name" class="form-label fw-semibold">Manufacturer Name</label>
                            <input type="text" class="form-control" id="manufacturer_name" name="manufacturer_name" maxlength="255" required value="<?= htmlspecialchars($record['manufacturer_name'] ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
                        </div>
                        <div>
                            <label for="address" class="form-label fw-semibold">Address</label>
                            <textarea class="form-control" id="address" name="address" rows="5"><?= htmlspecialchars($record['address'] ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></textarea>
                        </div>
                    </div>
                </section>
            </fieldset>
            <div class="d-flex flex-wrap gap-2">
                <?php if ($canSave): ?>
                    <button type="submit" class="btn btn-primary"><?= $isNew ? 'Create Manufacturer' : 'Save Changes' ?></button>
                <?php endif; ?>
                <a href="<?= htmlspecialchars($listUrl, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" class="btn btn-outline-secondary"><?= $canSave ? 'Cancel' : 'Back to Manufacturers' ?></a>
            </div>
        </form>
    </main>

<?php Template::footer(); ?>
