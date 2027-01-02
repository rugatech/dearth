<?php

declare(strict_types=1);

use Rugatech\Dearth\Auth;
use Rugatech\Dearth\Database;
use Rugatech\Dearth\ProductInput;
use Rugatech\Dearth\Template;

require_once dirname(__DIR__, 2) . '/config/bootstrap.php';

Auth::startSession();
$user = Auth::requireUser();
$isNew = ($_GET['new'] ?? null) === '1' && !array_key_exists('id', $_GET);
$canSave = Auth::hasPermission($user, $isNew ? Auth::RTKADMIN_PRODUCT_CREATE : Auth::RTKADMIN_PRODUCT_UPDATE);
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

// Return a bounded manufacturer lookup for the product form.
if ($method === 'GET' && array_key_exists('manufacturer_search', $_GET)) {
    $term = $_GET['manufacturer_search'];
    if (!is_string($term) || !mb_check_encoding($term, 'UTF-8') || mb_strlen($term, 'UTF-8') > 255) {
        http_response_code(400);
        exit('Invalid search term.');
    }
    header('Content-Type: application/json; charset=UTF-8');
    try {
        $matches = [];
        if (trim($term) !== '') {
            $statement = Database::getConnection()->prepare(
                "SELECT `pkey`, `manufacturer_name` FROM `manufacturers`
                  WHERE `deleted_at` IS NULL AND `manufacturer_name` LIKE :search ESCAPE '!'
                  ORDER BY `manufacturer_name` LIMIT 100"
            );
            $statement->execute(['search' => strtr(trim($term), ['!' => '!!', '%' => '!%', '_' => '!_']) . '%']);
            $matches = $statement->fetchAll();
            $statement->closeCursor();
        }
        echo json_encode($matches, JSON_THROW_ON_ERROR);
    } catch (Throwable) {
        error_log('Unable to search manufacturers for product.');
        http_response_code(503);
        echo '[]';
    }
    exit;
}

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 4294967295]]);
if (!$isNew && !$id) {
    http_response_code(400);
    exit('Invalid product ID.');
}
$record = [];
try {
    $pdo = Database::getConnection();
    if (!$isNew) {
        $statement = $pdo->prepare(
            'SELECT `p`.`product_name`, `p`.`manufacturer`, `p`.`no_msds`, `p`.`non_hazardous`,
                    `p`.`msds`, `p`.`msds_update_year`, `p`.`use_code`, `p`.`sds`, `p`.`msds_found`, `p`.`sds_found`,
                    `m`.`manufacturer_name`
               FROM `products` AS `p`
               LEFT JOIN `manufacturers` AS `m` ON `m`.`pkey` = `p`.`manufacturer` AND `m`.`deleted_at` IS NULL
              WHERE `p`.`pkey` = :id AND `p`.`deleted_at` IS NULL'
        );
        $statement->execute(['id' => $id]);
        $record = $statement->fetch();
        $statement->closeCursor();
        if (!$record) {
            http_response_code(404);
            exit('Product not found.');
        }
    }
    $statement = $pdo->prepare('SELECT `pkey`, `reason` FROM `no_msds` ORDER BY `pkey`');
    $statement->execute();
    $reasons = $statement->fetchAll();
    $statement->closeCursor();
    $statement = $pdo->prepare('SELECT `pkey`, `use_text` FROM `rtk_uses` ORDER BY `use_text`, `pkey`');
    $statement->execute();
    $uses = $statement->fetchAll();
    $statement->closeCursor();
} catch (Throwable) {
    error_log('Unable to retrieve product or product choices.');
    http_response_code(503);
    exit('Service unavailable.');
}

$listUrl = '/rtk/products.php';
$formAction = '/rtk/edit_product.php' . ($isNew ? '?new=1' : '?id=' . rawurlencode((string) $id));
$search = $_GET['search'] ?? '';
if (is_string($search) && $search !== '' && mb_check_encoding($search, 'UTF-8') && mb_strlen($search, 'UTF-8') <= 255) {
    $listUrl .= '?search=' . rawurlencode($search);
    $formAction .= '&search=' . rawurlencode($search);
}
$error = null;

if ($method === 'POST') {
    foreach (array_merge(ProductInput::TEXT_FIELDS, ProductInput::FLAG_FIELDS, ['manufacturer', 'no_msds', 'use_code', 'msds_update_year']) as $field) {
        if (is_string($_POST[$field] ?? null)) {
            $record[$field] = $_POST[$field];
        }
    }
    // Reload the selected manufacturer's label if validation fails.
    $record['manufacturer_name'] = null;
    try {
        $manufacturer = filter_var($record['manufacturer'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 4294967295]]);
        if ($manufacturer !== false) {
            $statement = $pdo->prepare('SELECT `manufacturer_name` FROM `manufacturers` WHERE `pkey` = :id AND `deleted_at` IS NULL');
            $statement->execute(['id' => $manufacturer]);
            $record['manufacturer_name'] = $statement->fetchColumn() ?: null;
            $statement->closeCursor();
        }
        $parameters = ProductInput::validate($_POST);
        if (!in_array((string) $parameters['no_msds'], array_map('strval', array_column($reasons, 'pkey')), true)
            || !in_array((string) $parameters['use_code'], array_map('strval', array_column($uses, 'pkey')), true)) {
            throw new InvalidArgumentException('Select an available MSDS reason and use code.');
        }
        $pdo->beginTransaction();
        $statement = $pdo->prepare('SELECT `pkey` FROM `manufacturers` WHERE `pkey` = :id AND `deleted_at` IS NULL FOR UPDATE');
        $statement->execute(['id' => $parameters['manufacturer']]);
        $active = $statement->fetchColumn();
        $statement->closeCursor();
        if ($active === false) {
            throw new InvalidArgumentException('Select an active manufacturer.');
        }
        if ($isNew) {
            $statement = $pdo->prepare(
                'INSERT INTO `products` (`product_name`, `manufacturer`, `no_msds`, `non_hazardous`, `msds`, `msds_update_year`, `use_code`, `sds`, `msds_found`, `sds_found`, `updated_by`)
                 VALUES (:product_name, :manufacturer, :no_msds, :non_hazardous, :msds, :msds_update_year, :use_code, :sds, :msds_found, :sds_found, :updated_by)'
            );
        } else {
            $statement = $pdo->prepare('SELECT `pkey` FROM `products` WHERE `pkey` = :id AND `deleted_at` IS NULL FOR UPDATE');
            $statement->execute(['id' => $id]);
            $active = $statement->fetchColumn();
            $statement->closeCursor();
            if ($active === false) {
                throw new InvalidArgumentException('This product is no longer active.');
            }
            $statement = $pdo->prepare(
                'UPDATE `products` SET `product_name` = :product_name, `manufacturer` = :manufacturer,
                    `no_msds` = :no_msds, `non_hazardous` = :non_hazardous, `msds` = :msds,
                    `msds_update_year` = :msds_update_year, `use_code` = :use_code, `sds` = :sds,
                    `msds_found` = :msds_found, `sds_found` = :sds_found, `updated_by` = :updated_by
                  WHERE `pkey` = :id AND `deleted_at` IS NULL'
            );
            $parameters['id'] = $id;
        }
        $statement->execute($parameters + ['updated_by' => $user['netid']]);
        $pdo->commit();
        header('Location: /rtk/products.php?search=' . rawurlencode($parameters['product_name']), true, 303);
        exit;
    } catch (InvalidArgumentException $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $error = $exception->getMessage();
    } catch (Throwable) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('Unable to save product.');
        $error = 'Unable to save the product. Please try again.';
        http_response_code(503);
    }
}

$heading = $isNew ? 'Add Product' : ($canSave ? 'Edit Product' : 'Product Details');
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
                    <h2 class="card-header h5 mb-0 py-3 bg-light">Product Details</h2>
                    <div class="card-body p-3 p-md-4">
                        <div class="row g-3">
                            <div class="col-12">
                                <label for="product_name" class="form-label fw-semibold">Product Name</label>
                                <input class="form-control" type="text" id="product_name" name="product_name" maxlength="255" required value="<?= htmlspecialchars($record['product_name'] ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
                            </div>
                            <div class="col-md-6">
                                <label for="manufacturer" class="form-label fw-semibold">Manufacturer</label>
                                <?php if ($canSave): ?>
                                    <div class="input-group mb-2">
                                        <input type="search" id="manufacturer-lookup" class="form-control" maxlength="255" placeholder="Search manufacturer names" aria-label="Search manufacturer names">
                                        <button type="button" id="manufacturer-lookup-button" class="btn btn-outline-primary">Search</button>
                                    </div>
                                    <div class="form-text mb-2" id="manufacturer-lookup-status" role="status"></div>
                                <?php endif; ?>
                                <select class="form-select" id="manufacturer" name="manufacturer" required>
                                    <option value="">Select a manufacturer</option>
                                    <?php if (!empty($record['manufacturer_name'])): ?>
                                        <option value="<?= htmlspecialchars((string) $record['manufacturer'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" selected><?= htmlspecialchars($record['manufacturer_name'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></option>
                                    <?php endif; ?>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label for="use_code" class="form-label fw-semibold">Use Code</label>
                                <select class="form-select" id="use_code" name="use_code" required>
                                    <option value="">Select a use code</option>
                                    <?php foreach ($uses as $use): ?>
                                        <option value="<?= htmlspecialchars((string) $use['pkey'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"<?= (string) ($record['use_code'] ?? '') === (string) $use['pkey'] ? ' selected' : '' ?>><?= htmlspecialchars($use['use_text'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label for="non_hazardous" class="form-label fw-semibold">Non-Hazardous</label>
                                <select class="form-select" id="non_hazardous" name="non_hazardous">
                                    <option value="N"<?= ($record['non_hazardous'] ?? 'N') === 'N' ? ' selected' : '' ?>>No</option>
                                    <option value="Y"<?= ($record['non_hazardous'] ?? 'N') === 'Y' ? ' selected' : '' ?>>Yes</option>
                                </select>
                            </div>
                        </div>
                    </div>
                </section>
                <section class="card mb-4 shadow-sm">
                    <h2 class="card-header h5 mb-0 py-3 bg-light">Safety Data Sheets</h2>
                    <div class="card-body p-3 p-md-4">
                        <div class="row g-3">
                            <?php foreach (['sds' => 'SDS', 'msds' => 'MSDS'] as $field => $label): ?>
                                <div class="col-md-6">
                                    <label for="<?= htmlspecialchars($field, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" class="form-label fw-semibold"><?= htmlspecialchars($label, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></label>
                                    <input type="text" class="form-control" id="<?= htmlspecialchars($field, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" name="<?= htmlspecialchars($field, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" maxlength="255" value="<?= htmlspecialchars($record[$field] ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
                                </div>
                            <?php endforeach; ?>
                            <div class="col-md-4">
                                <label for="no_msds" class="form-label fw-semibold">No MSDS Reason</label>
                                <select class="form-select" id="no_msds" name="no_msds" required>
                                    <option value="">Select a reason</option>
                                    <?php foreach ($reasons as $reason): ?>
                                        <option value="<?= htmlspecialchars((string) $reason['pkey'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"<?= (string) ($record['no_msds'] ?? '') === (string) $reason['pkey'] ? ' selected' : '' ?>><?= htmlspecialchars($reason['reason'] ?? (string) $reason['pkey'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label for="msds_update_year" class="form-label fw-semibold">MSDS Update Year</label>
                                <input type="number" class="form-control" id="msds_update_year" name="msds_update_year" min="0" max="16777215" step="1" value="<?= htmlspecialchars((string) ($record['msds_update_year'] ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
                            </div>
                            <?php foreach (['sds_found' => 'SDS Found', 'msds_found' => 'MSDS Found'] as $field => $label): ?>
                                <div class="col-md-4">
                                    <label for="<?= htmlspecialchars($field, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" class="form-label fw-semibold"><?= htmlspecialchars($label, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></label>
                                    <select class="form-select" id="<?= htmlspecialchars($field, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" name="<?= htmlspecialchars($field, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
                                        <option value="N"<?= ($record[$field] ?? 'N') === 'N' ? ' selected' : '' ?>>No</option>
                                        <option value="Y"<?= ($record[$field] ?? 'N') === 'Y' ? ' selected' : '' ?>>Yes</option>
                                    </select>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </section>
            </fieldset>
            <div class="d-flex flex-wrap gap-2">
                <?php if ($canSave): ?>
                    <button type="submit" class="btn btn-primary"><?= $isNew ? 'Create Product' : 'Save Changes' ?></button>
                <?php endif; ?>
                <a href="<?= htmlspecialchars($listUrl, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" class="btn btn-outline-secondary"><?= $canSave ? 'Cancel' : 'Back to Products' ?></a>
            </div>
        </form>
    </main>
    <?php if ($canSave): ?>
        <script src="/js/product-manufacturer-lookup.js" defer></script>
    <?php endif; ?>

<?php Template::footer(); ?>
