<?php

declare(strict_types=1);

use Rugatech\Dearth\Auth;
use Rugatech\Dearth\BuildingInput;
use Rugatech\Dearth\Database;
use Rugatech\Dearth\Template;

require_once dirname(__DIR__) . '/config/bootstrap.php';

Auth::startSession();
$user = Auth::requireUser();
$isNew = ($_GET['new'] ?? null) === '1' && !array_key_exists('id', $_GET);
$canRead = Auth::hasPermission($user, Auth::ORGANIZATION_READ);
$canSave = Auth::hasPermission($user, $isNew ? Auth::BUILDING_CREATE : Auth::BUILDING_UPDATE);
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
$buildingId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, $idOptions);
if (!$organizationId || (!$isNew && !$buildingId)) {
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

    $record = [];
    if (!$isNew) {
        $statement = $pdo->prepare(
            'SELECT `building_name`, `contact_fname`, `contact_lname`, `contact_email`, `contact_phone`,
                    `contact_title`, `address`, `city`, `state`, `zip`, `fax`, `njein`, `siccode`, `naics`,
                    `exposed_employees`, `average_employees`, `facility_id`, `county_code`,
                    `emergency_phone`, `operations`, `comments`
               FROM `buildings` WHERE `pkey` = :id AND `organization` = :organization AND `deleted_at` IS NULL'
        );
        $statement->execute(['id' => $buildingId, 'organization' => $organizationId]);
        $record = $statement->fetch();
        $statement->closeCursor();
        if (!$record) {
            http_response_code(404);
            exit('Building not found.');
        }
    }
} catch (Throwable) {
    error_log('Unable to retrieve building organization.');
    http_response_code(503);
    exit('Service unavailable.');
}

$error = null;
$listUrl = '/buildings.php?organization=' . rawurlencode((string) $organizationId);
$formAction = '/edit_building.php?organization=' . rawurlencode((string) $organizationId)
    . ($isNew ? '&new=1' : '&id=' . rawurlencode((string) $buildingId));

if ($method === 'POST') {
    if (!Auth::validCsrfToken($_POST['csrf_token'] ?? null)) {
        http_response_code(403);
        exit('Invalid request.');
    }

    foreach (array_merge(array_keys(BuildingInput::TEXT_LIMITS), BuildingInput::NUMBER_FIELDS, BuildingInput::LONG_TEXT_FIELDS) as $field) {
        if (is_string($_POST[$field] ?? null)) {
            $record[$field] = $_POST[$field];
        }
    }

    try {
        $record = BuildingInput::validate($_POST);
        $pdo->beginTransaction();
        $statement = $pdo->prepare('SELECT `pkey` FROM `organizations` WHERE `pkey` = :id AND `deleted_at` IS NULL FOR UPDATE');
        $statement->execute(['id' => $organizationId]);
        $active = $statement->fetchColumn();
        $statement->closeCursor();
        if ($active === false) {
            throw new InvalidArgumentException('This organization is no longer active.');
        }

        if ($isNew) {
            $statement = $pdo->prepare(
                'INSERT INTO `buildings` (`organization`, `building_name`, `contact_fname`, `contact_lname`,
                    `contact_email`, `contact_phone`, `contact_title`, `address`, `city`, `state`, `zip`, `fax`,
                    `njein`, `siccode`, `naics`, `exposed_employees`, `average_employees`, `facility_id`,
                    `county_code`, `emergency_phone`, `operations`, `comments`, `updated_by`)
                 VALUES (:organization, :building_name, :contact_fname, :contact_lname, :contact_email,
                    :contact_phone, :contact_title, :address, :city, :state, :zip, :fax, :njein, :siccode,
                    :naics, :exposed_employees, :average_employees, :facility_id, :county_code,
                    :emergency_phone, :operations, :comments, :updated_by)'
            );
            $statement->execute($record + ['organization' => $organizationId, 'updated_by' => $user['netid']]);
        } else {
            $statement = $pdo->prepare(
                'SELECT `pkey` FROM `buildings` WHERE `pkey` = :id AND `organization` = :organization AND `deleted_at` IS NULL FOR UPDATE'
            );
            $statement->execute(['id' => $buildingId, 'organization' => $organizationId]);
            $activeBuilding = $statement->fetchColumn();
            $statement->closeCursor();
            if ($activeBuilding === false) {
                throw new InvalidArgumentException('This building is no longer active.');
            }
            $statement = $pdo->prepare(
                'UPDATE `buildings` SET `building_name` = :building_name, `contact_fname` = :contact_fname,
                    `contact_lname` = :contact_lname, `contact_email` = :contact_email, `contact_phone` = :contact_phone,
                    `contact_title` = :contact_title, `address` = :address, `city` = :city, `state` = :state,
                    `zip` = :zip, `fax` = :fax, `njein` = :njein, `siccode` = :siccode, `naics` = :naics,
                    `exposed_employees` = :exposed_employees, `average_employees` = :average_employees,
                    `facility_id` = :facility_id, `county_code` = :county_code, `emergency_phone` = :emergency_phone,
                    `operations` = :operations, `comments` = :comments, `updated_by` = :updated_by
                  WHERE `pkey` = :id AND `organization` = :organization AND `deleted_at` IS NULL'
            );
            $statement->execute($record + ['organization' => $organizationId, 'id' => $buildingId, 'updated_by' => $user['netid']]);
        }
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
            $error = 'That building name is already in use for this organization.';
        } else {
            error_log('Unable to save building.');
            $error = 'Unable to save the building. Please try again.';
            http_response_code(503);
        }
    }
}

$organizationCrumb = ['label' => $organization['organization_name']];
if (Auth::hasPermission($user, Auth::ORGANIZATION_UPDATE)) {
    $organizationCrumb['url'] = '/edit_organization.php?id=' . rawurlencode((string) $organizationId);
}
$fieldGroups = [
    'Building Details' => ['building_name' => 'Building Name', 'facility_id' => 'Facility ID', 'njein' => 'NJ EIN', 'siccode' => 'SIC Code', 'naics' => 'NAICS', 'operations' => 'Operations'],
    'Contact Information' => ['contact_fname' => 'First Name', 'contact_lname' => 'Last Name', 'contact_title' => 'Title', 'contact_email' => 'Email', 'contact_phone' => 'Phone', 'fax' => 'Fax', 'emergency_phone' => 'Emergency Phone'],
    'Address' => ['address' => 'Street Address', 'city' => 'City', 'state' => 'State', 'zip' => 'ZIP', 'county_code' => 'County Code'],
    'Employee Information' => ['exposed_employees' => 'Exposed Employees', 'average_employees' => 'Average Employees'],
    'Additional Information' => ['comments' => 'Comments'],
];

$heading = $isNew ? 'Add Building' : ($canSave ? 'Edit Building' : 'Building Details');
Template::header('Dynamic Engineering | ' . $heading, authenticated: true, user: $user);
?>

    <main class="container flex-grow-1 py-3 py-md-5">
        <?php Template::breadcrumbs([['label' => 'Organizations', 'url' => '/organizations.php'], $organizationCrumb, ['label' => 'Buildings', 'url' => $listUrl], ['label' => $isNew ? $heading : $record['building_name']]]); ?>
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
            <h1 class="mb-0"><?= htmlspecialchars($heading, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></h1>
            <?php if (!$isNew && $canRead): ?>
                <a class="btn btn-outline-primary" href="/rooms.php?organization=<?= rawurlencode((string) $organizationId) ?>&amp;building=<?= rawurlencode((string) $buildingId) ?>"><i class="fa-solid fa-door-open me-2" aria-hidden="true"></i>Rooms</a>
            <?php endif; ?>
        </div>
        <?php if ($error !== null): ?>
            <div class="alert alert-danger" role="alert"><?= htmlspecialchars($error, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></div>
        <?php endif; ?>
        <form method="post" action="<?= htmlspecialchars($formAction, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(Auth::csrfToken(), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
            <fieldset<?= $canSave ? '' : ' disabled' ?>>
            <?php foreach ($fieldGroups as $section => $fields): ?>
                <section class="card mb-4 shadow-sm">
                    <h2 class="card-header h5 mb-0 py-3 bg-light"><?= htmlspecialchars($section, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></h2>
                    <div class="card-body p-3 p-md-4">
                        <div class="row g-3">
                            <?php foreach ($fields as $field => $label): ?>
                                <?php $isLongText = in_array($field, BuildingInput::LONG_TEXT_FIELDS, true); ?>
                                <div class="<?= $isLongText || $field === 'building_name' ? 'col-12' : 'col-md-6 col-lg-4' ?>">
                                    <label for="<?= htmlspecialchars($field, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" class="form-label fw-semibold"><?= htmlspecialchars($label, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></label>
                                    <?php if ($isLongText): ?>
                                        <textarea class="form-control" id="<?= htmlspecialchars($field, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" name="<?= htmlspecialchars($field, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" rows="3"><?= htmlspecialchars((string) ($record[$field] ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></textarea>
                                    <?php elseif (in_array($field, BuildingInput::NUMBER_FIELDS, true)): ?>
                                        <input type="number" class="form-control" id="<?= htmlspecialchars($field, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" name="<?= htmlspecialchars($field, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" value="<?= htmlspecialchars((string) ($record[$field] ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" min="0" max="4294967295" step="1">
                                    <?php else: ?>
                                        <input type="<?= $field === 'contact_email' ? 'email' : 'text' ?>" class="form-control" id="<?= htmlspecialchars($field, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" name="<?= htmlspecialchars($field, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" value="<?= htmlspecialchars((string) ($record[$field] ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" maxlength="<?= BuildingInput::TEXT_LIMITS[$field] ?>"<?= $field === 'building_name' ? ' required' : '' ?>>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </section>
            <?php endforeach; ?>
            </fieldset>
            <div class="d-flex flex-wrap gap-2">
                <?php if ($canSave): ?>
                    <button type="submit" class="btn btn-primary"><?= $isNew ? 'Create Building' : 'Save changes' ?></button>
                <?php endif; ?>
                <a href="<?= htmlspecialchars($listUrl, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" class="btn btn-outline-secondary"><?= $canSave ? 'Cancel' : 'Back to Buildings' ?></a>
            </div>
        </form>
    </main>

<?php Template::footer(); ?>
