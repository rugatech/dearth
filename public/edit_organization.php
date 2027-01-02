<?php

declare(strict_types=1);

use Rugatech\Dearth\Auth;
use Rugatech\Dearth\Database;
use Rugatech\Dearth\OrganizationInput;
use Rugatech\Dearth\Template;

require_once dirname(__DIR__) . '/config/bootstrap.php';

Auth::startSession();
$user = Auth::requireUser();
$isNew = ($_GET['new'] ?? null) === '1' && !array_key_exists('id', $_GET);
if (!Auth::hasPermission($user, $isNew ? Auth::ORGANIZATION_CREATE : Auth::ORGANIZATION_UPDATE)) {
    http_response_code(403);
    exit('Access denied.');
}

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, [
    'options' => ['min_range' => 1, 'max_range' => 4294967295],
]);
if (!$isNew && ($id === false || $id === null)) {
    http_response_code(400);
    exit('Invalid organization ID.');
}

$method = $_SERVER['REQUEST_METHOD'];
if ($method !== 'GET' && $method !== 'POST') {
    header('Allow: GET, POST');
    http_response_code(405);
    exit;
}

try {
    $pdo = Database::getConnection();
    if ($isNew) {
        $record = [];
    } else {
        $statement = $pdo->prepare(
            'SELECT `organization_name`, `contact_fname`, `contact_lname`, `contact_email`,
                    `contact_phone`, `contact_title`, `address`, `city`, `state`, `zip`, `fax`,
                    `njein`, `siccode`, `naics`, `exposed_employees`, `average_employees`,
                    `county_code`, `emergency_phone`, `rtk_type`, `facility_count`, `operations`, `comments`
               FROM `organizations` WHERE `pkey` = :id AND `deleted_at` IS NULL'
        );
        $statement->execute(['id' => $id]);
        $record = $statement->fetch();
        $statement->closeCursor();
        if ($record === false) {
            http_response_code(404);
            exit('Organization not found.');
        }
    }
} catch (Throwable) {
    error_log('Unable to retrieve organization.');
    http_response_code(503);
    exit('Service unavailable.');
}

$error = null;
if ($method === 'POST') {
    if (!Auth::validCsrfToken($_POST['csrf_token'] ?? null)) {
        http_response_code(403);
        exit('Invalid request.');
    }

    foreach (array_merge(array_keys(OrganizationInput::TEXT_LIMITS), OrganizationInput::NUMBER_FIELDS, ['address', 'comments', 'rtk_type']) as $field) {
        if (is_string($_POST[$field] ?? null)) {
            $record[$field] = $_POST[$field];
        }
    }

    try {
        $record = OrganizationInput::validate($_POST);
        $parameters = $record + ['updated_by' => $user['netid']];

        if ($isNew) {
            $statement = $pdo->prepare(
                'INSERT INTO `organizations` (`organization_name`, `contact_fname`, `contact_lname`,
                    `contact_email`, `contact_phone`, `contact_title`, `address`, `city`, `state`, `zip`,
                    `fax`, `njein`, `siccode`, `naics`, `exposed_employees`, `average_employees`,
                    `county_code`, `emergency_phone`, `rtk_type`, `facility_count`, `operations`, `comments`, `updated_by`)
                 VALUES (:organization_name, :contact_fname, :contact_lname, :contact_email, :contact_phone,
                    :contact_title, :address, :city, :state, :zip, :fax, :njein, :siccode, :naics,
                    :exposed_employees, :average_employees, :county_code, :emergency_phone,
                    :rtk_type, :facility_count, :operations, :comments, :updated_by)'
            );
            $statement->execute($parameters);
        } else {
            $pdo->beginTransaction();
            $statement = $pdo->prepare(
                'SELECT `pkey` FROM `organizations` WHERE `pkey` = :id AND `deleted_at` IS NULL FOR UPDATE'
            );
            $statement->execute(['id' => $id]);
            $active = $statement->fetchColumn();
            $statement->closeCursor();
            if ($active === false) {
                throw new InvalidArgumentException('This organization is no longer active.');
            }

            $statement = $pdo->prepare(
                'UPDATE `organizations` SET `organization_name` = :organization_name,
                    `contact_fname` = :contact_fname, `contact_lname` = :contact_lname,
                    `contact_email` = :contact_email, `contact_phone` = :contact_phone,
                    `contact_title` = :contact_title, `address` = :address, `city` = :city,
                    `state` = :state, `zip` = :zip, `fax` = :fax, `njein` = :njein,
                    `siccode` = :siccode, `naics` = :naics, `exposed_employees` = :exposed_employees,
                    `average_employees` = :average_employees, `county_code` = :county_code,
                    `emergency_phone` = :emergency_phone, `rtk_type` = :rtk_type,
                    `facility_count` = :facility_count, `operations` = :operations,
                    `comments` = :comments, `updated_by` = :updated_by
                  WHERE `pkey` = :id AND `deleted_at` IS NULL'
            );
            $statement->execute($parameters + ['id' => $id]);
            $pdo->commit();
        }

        header('Location: /organizations.php', true, 303);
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
            $error = 'That organization name is already in use.';
        } else {
            error_log('Unable to save organization.');
            $error = 'Unable to save the organization. Please try again.';
            http_response_code(503);
        }
    } catch (Throwable) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('Unable to save organization.');
        $error = 'Unable to save the organization. Please try again.';
        http_response_code(503);
    }
}

$heading = $isNew ? 'New Organization' : 'Edit Organization';
$formAction = $isNew ? '/edit_organization.php?new=1' : '/edit_organization.php?id=' . rawurlencode((string) $id);
$fieldGroups = [
    'Organization details' => [
        'organization_name' => 'Organization Name', 'rtk_type' => 'RTK Type', 'njein' => 'NJ EIN',
        'siccode' => 'SIC Code', 'naics' => 'NAICS', 'operations' => 'Operations',
    ],
    'Contact information' => [
        'contact_fname' => 'First Name', 'contact_lname' => 'Last Name', 'contact_title' => 'Title',
        'contact_email' => 'Email', 'contact_phone' => 'Phone', 'fax' => 'Fax', 'emergency_phone' => 'Emergency Phone',
    ],
    'Address' => ['address' => 'Street Address', 'city' => 'City', 'state' => 'State', 'zip' => 'ZIP', 'county_code' => 'County Code'],
    'Employee and facility information' => [
        'exposed_employees' => 'Exposed Employees', 'average_employees' => 'Average Employees', 'facility_count' => 'Facility Count',
    ],
    'Additional information' => ['comments' => 'Comments'],
];

$canViewBuildings = !$isNew && Auth::hasPermission($user, Auth::ORGANIZATION_READ);
$breadcrumbs = [
    ['label' => 'Organizations', 'url' => '/organizations.php'],
    ['label' => $isNew ? 'New Organization' : $record['organization_name'], 'current' => true],
];
if ($canViewBuildings) {
    $breadcrumbs[] = ['label' => 'Buildings', 'url' => '/buildings.php?organization=' . rawurlencode((string) $id)];
}

Template::header('Dynamic Engineering | ' . $heading, authenticated: true, user: $user);
?>

    <main class="container flex-grow-1 py-3 py-md-5">
        <?php Template::breadcrumbs($breadcrumbs); ?>
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
            <h1 class="mb-0"><?= htmlspecialchars($heading, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></h1>
            <?php if ($canViewBuildings): ?>
                <div class="d-flex flex-wrap gap-2">
                    <a class="btn btn-outline-primary" href="/buildings.php?organization=<?= rawurlencode((string) $id) ?>"><i class="fa-solid fa-building me-2" aria-hidden="true"></i>Buildings</a>
                </div>
            <?php endif; ?>
        </div>
        <?php if ($error !== null): ?>
            <div class="alert alert-danger" role="alert"><?= htmlspecialchars($error, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></div>
        <?php endif; ?>
        <form method="post" action="<?= htmlspecialchars($formAction, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(Auth::csrfToken(), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
            <?php foreach ($fieldGroups as $section => $fields): ?>
                <section class="card mb-4 shadow-sm">
                    <h2 class="card-header h5 mb-0 py-3 bg-light"><?= htmlspecialchars($section, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></h2>
                    <div class="card-body p-3 p-md-4">
                        <div class="row g-3">
                            <?php foreach ($fields as $field => $label): ?>
                                <?php $fullWidth = in_array($field, ['organization_name', 'address', 'comments', 'operations'], true); ?>
                                <div class="<?= $fullWidth ? 'col-12' : 'col-md-6 col-lg-4' ?>">
                                    <label for="<?= htmlspecialchars($field, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" class="form-label fw-semibold"><?= htmlspecialchars($label, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></label>
                                    <?php if ($field === 'rtk_type'): ?>
                                        <select class="form-select" id="rtk_type" name="rtk_type" required>
                                            <option value="">Select type</option>
                                            <?php foreach (['Public', 'Private'] as $type): ?>
                                                <option value="<?= htmlspecialchars($type, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"<?= ($record[$field] ?? null) === $type ? ' selected' : '' ?>><?= htmlspecialchars($type, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    <?php elseif (in_array($field, ['address', 'comments'], true)): ?>
                                        <textarea class="form-control" id="<?= htmlspecialchars($field, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" name="<?= htmlspecialchars($field, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" rows="3"><?= htmlspecialchars((string) ($record[$field] ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></textarea>
                                    <?php elseif (in_array($field, OrganizationInput::NUMBER_FIELDS, true)): ?>
                                        <input type="number" class="form-control" id="<?= htmlspecialchars($field, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" name="<?= htmlspecialchars($field, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" value="<?= htmlspecialchars((string) ($record[$field] ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" min="0" max="4294967295" step="1">
                                    <?php else: ?>
                                        <input type="<?= $field === 'contact_email' ? 'email' : 'text' ?>" class="form-control" id="<?= htmlspecialchars($field, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" name="<?= htmlspecialchars($field, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" value="<?= htmlspecialchars((string) ($record[$field] ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" maxlength="<?= OrganizationInput::TEXT_LIMITS[$field] ?>"<?= $field === 'organization_name' ? ' required' : '' ?>>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </section>
            <?php endforeach; ?>
            <div class="d-flex flex-wrap gap-2">
                <button type="submit" class="btn btn-primary"><?= $isNew ? 'Create Organization' : 'Save changes' ?></button>
                <a href="/organizations.php" class="btn btn-outline-secondary">Cancel</a>
            </div>
        </form>
    </main>

<?php Template::footer(); ?>
