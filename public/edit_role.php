<?php

declare(strict_types=1);

use Rugatech\Dearth\Auth;
use Rugatech\Dearth\Database;
use Rugatech\Dearth\Template;

require_once dirname(__DIR__) . '/config/bootstrap.php';

Auth::startSession();
$user = Auth::requireUser(requiredRole: 1);

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, [
    'options' => ['min_range' => 1, 'max_range' => 4294967295],
]);
if ($id === false || $id === null) {
    http_response_code(400);
    exit('Invalid role ID.');
}

$method = $_SERVER['REQUEST_METHOD'];
if ($method !== 'GET' && $method !== 'POST') {
    header('Allow: GET, POST');
    http_response_code(405);
    exit;
}

try {
    $pdo = Database::getConnection();
    $statement = $pdo->prepare(
        'SELECT `pkey`, `role_name`, `description` FROM `roles` WHERE `pkey` = :id'
    );
    $statement->execute(['id' => $id]);
    $role = $statement->fetch();
    $statement->closeCursor();

    $statement = $pdo->prepare(
        'SELECT `pkey`, `description`
           FROM `permissions`
          WHERE `deleted_at` IS NULL
          ORDER BY `description`, `pkey`'
    );
    $statement->execute();
    $permissions = $statement->fetchAll();
    $statement->closeCursor();
} catch (Throwable) {
    error_log('Unable to retrieve role.');
    http_response_code(503);
    exit('Service unavailable.');
}

if (!$role) {
    http_response_code(404);
    exit('Role not found.');
}

$roleName = $role['role_name'];
$description = $role['description'] ?? '';
$error = null;

if ($method === 'POST') {
    if (!Auth::validCsrfToken($_POST['csrf_token'] ?? null)) {
        http_response_code(403);
        exit('Invalid request.');
    }

    $submittedName = $_POST['role_name'] ?? null;
    $submittedDescription = $_POST['description'] ?? null;
    if (!is_string($submittedName) || !is_string($submittedDescription)
        || !mb_check_encoding($submittedName, 'UTF-8') || !mb_check_encoding($submittedDescription, 'UTF-8')) {
        $error = 'Enter a valid role name and description.';
    } else {
        $roleName = trim($submittedName);
        $description = trim($submittedDescription);
        if ($roleName === '' || mb_strlen($roleName, 'UTF-8') > 50 || mb_strlen($description, 'UTF-8') > 255) {
            $error = 'Enter a role name of up to 50 characters and a description of up to 255 characters.';
        } else {
            try {
                $statement = $pdo->prepare(
                    'UPDATE `roles`
                        SET `role_name` = :role_name, `description` = :description,
                            `updated_by` = :updated_by
                      WHERE `pkey` = :id'
                );
                $statement->execute([
                    'role_name' => $roleName,
                    'description' => $description === '' ? null : $description,
                    'updated_by' => $user['netid'],
                    'id' => $id,
                ]);
                header('Location: /roles.php', true, 303);
                exit;
            } catch (PDOException $exception) {
                if ((int) ($exception->errorInfo[1] ?? 0) === 1062) {
                    $error = 'That role name is already in use.';
                } else {
                    error_log('Unable to update role.');
                    $error = 'Unable to save the role. Please try again.';
                    http_response_code(503);
                }
            }
        }
    }
}

Template::header('Dynamic Engineering | Edit Role', authenticated: true, user: $user);
?>

    <main class="container flex-grow-1 py-3 py-md-5">
        <a class="support-link d-inline-block mb-3" href="/roles.php"><i class="fa-solid fa-arrow-left me-2" aria-hidden="true"></i>Back to Roles</a>
        <h1 class="mb-4">Edit Role</h1>
        <div class="card">
            <div class="card-body p-3 p-md-4">
                <?php if ($error !== null): ?>
                    <div class="alert alert-danger" role="alert"><?= htmlspecialchars($error, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></div>
                <?php endif; ?>
                <form method="post" action="/edit_role.php?id=<?= rawurlencode((string) $id) ?>">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(Auth::csrfToken(), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
                    <div class="row g-3 mb-4">
                        <div class="col-sm-3">
                            <label for="role-id" class="form-label">Role ID</label>
                            <input type="text" class="form-control" id="role-id" value="<?= htmlspecialchars((string) $role['pkey'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" readonly>
                        </div>
                        <div class="col-sm-9">
                            <label for="role-name" class="form-label fw-semibold">Role Name</label>
                            <input class="form-control" id="role-name" name="role_name" value="<?= htmlspecialchars($roleName, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" maxlength="50" required>
                        </div>
                        <div class="col-12">
                            <label for="description" class="form-label fw-semibold">Description</label>
                            <textarea class="form-control" id="description" name="description" rows="4" maxlength="255"><?= htmlspecialchars($description, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></textarea>
                        </div>
                    </div>
                    <fieldset class="mb-4">
                        <legend class="h5 mb-3">Permissions</legend>
                        <p class="small text-body-secondary"><?= count($permissions) ?> active permissions available. Permission selections are not saved yet.</p>
                        <div class="row row-cols-1 row-cols-sm-2 row-cols-lg-3 row-cols-xl-4 g-3">
                            <?php foreach ($permissions as $permission): ?>
                                <?php $permissionId = (string) $permission['pkey']; ?>
                                <div class="col">
                                    <div class="form-check h-100">
                                        <input class="form-check-input" type="checkbox" id="permission-<?= htmlspecialchars($permissionId, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" value="<?= htmlspecialchars($permissionId, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
                                        <label class="form-check-label fw-semibold" for="permission-<?= htmlspecialchars($permissionId, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
                                            <?= htmlspecialchars($permission['description'] ?: 'Permission ' . $permissionId, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
                                        </label>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        <?php if ($permissions === []): ?>
                            <p class="text-body-secondary">No active permissions found.</p>
                        <?php endif; ?>
                    </fieldset>
                    <div class="d-flex flex-wrap gap-2">
                        <button type="submit" class="btn btn-primary">Save changes</button>
                        <a href="/roles.php" class="btn btn-outline-secondary">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </main>

<?php Template::footer(); ?>
