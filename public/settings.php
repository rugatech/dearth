<?php

declare(strict_types=1);

use Rugatech\Dearth\Auth;
use Rugatech\Dearth\Database;
use Rugatech\Dearth\SettingsInput;
use Rugatech\Dearth\Template;

require_once dirname(__DIR__) . '/config/bootstrap.php';

Auth::startSession();
$user = Auth::requireUser();
if (!Auth::hasPermission($user, Auth::PARS_SETTINGS)) {
    http_response_code(403);
    exit('Access denied.');
}

$method = $_SERVER['REQUEST_METHOD'];
if ($method !== 'GET' && $method !== 'POST') {
    header('Allow: GET, POST');
    http_response_code(405);
    exit;
}
if ($method === 'POST' && !Auth::validCsrfToken($_POST['csrf_token'] ?? null)) {
    http_response_code(403);
    exit('Invalid request.');
}

$error = null;
$record = [];
$canSave = false;
try {
    $pdo = Database::getConnection();
    if ($method === 'POST') {
        $pdo->beginTransaction();
    }
    $statement = $pdo->prepare(
        'SELECT `pkey`, `contact_name`, `contact_phone`, `contact_email`, `doh_start_date`,
                `doh_end_date`, `state_rtk_user`, `state_rtk_password`, `state_rtk_year`
           FROM `settings` ORDER BY `pkey` LIMIT 2' . ($method === 'POST' ? ' FOR UPDATE' : '')
    );
    $statement->execute();
    $records = $statement->fetchAll();
    $statement->closeCursor();
    if (count($records) !== 1) {
        throw new RuntimeException('The settings table must contain exactly one record.');
    }
    $record = $records[0];
    $canSave = true;

    if ($method === 'POST') {
        $id = $record['pkey'];
        foreach (array_merge(array_keys(SettingsInput::TEXT_LIMITS), ['doh_start_date', 'doh_end_date', 'state_rtk_password', 'state_rtk_year']) as $field) {
            if (is_string($_POST[$field] ?? null)) {
                $record[$field] = $_POST[$field];
            }
        }
        $parameters = SettingsInput::validate($_POST);
        $statement = $pdo->prepare(
            'UPDATE `settings` SET `contact_name` = :contact_name, `contact_phone` = :contact_phone,
                `contact_email` = :contact_email, `doh_start_date` = :doh_start_date,
                `doh_end_date` = :doh_end_date, `state_rtk_user` = :state_rtk_user,
                `state_rtk_password` = :state_rtk_password,
                `state_rtk_year` = :state_rtk_year, `updated_by` = :updated_by
              WHERE `pkey` = :id'
        );
        $statement->execute($parameters + ['id' => $id, 'updated_by' => $user['netid']]);
        $pdo->commit();
        $_SESSION['settings_saved'] = true;
        header('Location: /settings.php', true, 303);
        exit;
    }
} catch (InvalidArgumentException $exception) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    $error = $exception->getMessage();
} catch (Throwable) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('Unable to load or save settings. Verify that exactly one settings record exists.');
    $error = 'Unable to load or save settings. Please verify that the settings record exists.';
    http_response_code(503);
}

$saved = ($_SESSION['settings_saved'] ?? false) === true;
unset($_SESSION['settings_saved']);
$sections = [
    'Contact Information' => ['contact_name' => 'Contact Name', 'contact_phone' => 'Phone', 'contact_email' => 'Email'],
    'DOH Reporting Period' => ['doh_start_date' => 'Start Date', 'doh_end_date' => 'End Date'],
    'State RTK' => ['state_rtk_user' => 'Username', 'state_rtk_password' => 'Password', 'state_rtk_year' => 'Year'],
];
Template::header('Dynamic Engineering | Settings', authenticated: true, user: $user);
?>

    <main class="container flex-grow-1 py-3 py-md-5">
        <h1 class="mb-4">Settings</h1>
        <?php if ($error !== null): ?>
            <div class="alert alert-danger" role="alert"><?= htmlspecialchars($error, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></div>
        <?php endif; ?>
        <?php if ($saved): ?>
            <?php Template::successModal('Settings Saved', 'The settings were successfully updated.'); ?>
        <?php endif; ?>
        <?php if ($canSave): ?>
            <form method="post" action="/settings.php">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(Auth::csrfToken(), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
                <?php foreach ($sections as $section => $fields): ?>
                    <section class="card mb-4 shadow-sm">
                        <h2 class="card-header h5 mb-0 py-3 bg-light"><?= htmlspecialchars($section, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></h2>
                        <div class="card-body p-3 p-md-4">
                            <div class="row g-3">
                                <?php foreach ($fields as $field => $label): ?>
                                    <div class="col-md-6 col-lg-4">
                                        <label class="form-label fw-semibold" for="<?= htmlspecialchars($field, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"><?= htmlspecialchars($label, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></label>
                                        <?php if ($field === 'state_rtk_password'): ?>
                                            <input class="form-control" type="text" id="state_rtk_password" name="state_rtk_password" maxlength="50" autocomplete="off" value="<?= htmlspecialchars((string) ($record[$field] ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
                                        <?php elseif ($field === 'state_rtk_year'): ?>
                                            <input class="form-control" type="number" id="state_rtk_year" name="state_rtk_year" min="1000" max="9999" step="1" value="<?= htmlspecialchars((string) ($record[$field] ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
                                        <?php elseif (str_starts_with($field, 'doh_')): ?>
                                            <input class="form-control" type="date" id="<?= htmlspecialchars($field, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" name="<?= htmlspecialchars($field, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" value="<?= htmlspecialchars((string) ($record[$field] ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
                                        <?php else: ?>
                                            <input class="form-control" type="<?= $field === 'contact_email' ? 'email' : ($field === 'contact_phone' ? 'tel' : 'text') ?>" id="<?= htmlspecialchars($field, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" name="<?= htmlspecialchars($field, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" maxlength="<?= SettingsInput::TEXT_LIMITS[$field] ?>" value="<?= htmlspecialchars((string) ($record[$field] ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
                                        <?php endif; ?>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </section>
                <?php endforeach; ?>
                <button type="submit" class="btn btn-primary">Save Changes</button>
                <a href="/dashboard.php" class="btn btn-outline-secondary">Cancel</a>
            </form>
        <?php endif; ?>
    </main>

<?php Template::footer(); ?>
