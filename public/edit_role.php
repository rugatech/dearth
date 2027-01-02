<?php

declare(strict_types=1);

use Rugatech\Dearth\Auth;
use Rugatech\Dearth\Database;
use Rugatech\Dearth\RolePermissions;
use Rugatech\Dearth\Template;

require_once dirname(__DIR__) . '/config/bootstrap.php';

Auth::startSession();
$isNew = ($_GET['new'] ?? null) === '1' && !array_key_exists('id', $_GET);
$user = Auth::requireUser();
$requiredPermission = $isNew ? Auth::ROLE_CREATE : Auth::ROLE_UPDATE;
if (!Auth::hasPermission($user, $requiredPermission)) {
    http_response_code(403);
    exit('Access denied.');
}
$canArchiveRole = !$isNew && Auth::hasPermission($user, Auth::ROLE_ARCHIVE);
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, [
    'options' => ['min_range' => 1, 'max_range' => 4294967295],
]);
if (!$isNew && ($id === false || $id === null)) {
    http_response_code(400);
    exit('Invalid role ID.');
}

$method = $_SERVER['REQUEST_METHOD'];
if ($method !== 'GET' && $method !== 'POST') {
    header('Allow: GET, POST');
    http_response_code(405);
    exit;
}

$assignedUsers = [];
try {
    $pdo = Database::getConnection();
    if ($isNew) {
        $role = ['role_name' => '', 'description' => '', 'permissions' => '[]'];
    } else {
        $statement = $pdo->prepare(
            'SELECT `pkey`, `role_name`, `description`, `permissions` FROM `roles` WHERE `pkey` = :id AND `deleted_at` IS NULL'
        );
        $statement->execute(['id' => $id]);
        $role = $statement->fetch();
        $statement->closeCursor();
    }

    if ($canArchiveRole && $role) {
        $statement = $pdo->prepare(
            'SELECT `netid`, `fname`, `lname` FROM `users`
              WHERE `role` = :id AND `deleted_at` IS NULL
              ORDER BY `lname`, `fname`, `netid`'
        );
        $statement->execute(['id' => $id]);
        $assignedUsers = $statement->fetchAll();
        $statement->closeCursor();
    }

    $statement = $pdo->prepare(
        'SELECT `pkey`, `checkbox_label`, `description`, `card_header`, `sub_card_header`
           FROM `permissions`
          WHERE `card_header` IN (:dearth_header, :client_header, :individual_header, :rtk_admin_header)
            AND `deleted_at` IS NULL
          ORDER BY `location` IS NULL, `location`, `pkey`'
    );
    $statement->execute([
        'dearth_header' => 'Dearth Permissions',
        'client_header' => 'Client Permissions',
        'individual_header' => 'Individual Permissions',
        'rtk_admin_header' => 'RTK Admin Permissions',
    ]);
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
$storedPermissions = null;
try {
    $storedPermissions = RolePermissions::decode($role['permissions']);
    $selectedPermissionIds = array_map('strval', $storedPermissions);
} catch (JsonException | InvalidArgumentException) {
    error_log('Invalid stored role permissions.');
    $selectedPermissionIds = [];
    $error = 'Unable to read the existing permission assignments.';
}
$availablePermissionIds = array_column($permissions, 'pkey');
$permissionVersion = hash('sha256', $role['permissions'] . json_encode($availablePermissionIds, JSON_THROW_ON_ERROR));
$permissionCards = [
    'Dearth Permissions' => [],
    'Client Permissions' => [],
    'Individual Permissions' => [],
    'RTK Admin Permissions' => [],
];
foreach ($permissions as $permission) {
    $cardHeader = match (strtolower(trim($permission['card_header']))) {
        'dearth permissions' => 'Dearth Permissions',
        'client permissions' => 'Client Permissions',
        'individual permissions' => 'Individual Permissions',
        'rtk admin permissions' => 'RTK Admin Permissions',
    };
    $group = trim($permission['sub_card_header'] ?? '');
    $group = in_array($cardHeader, ['Dearth Permissions', 'RTK Admin Permissions'], true)
        ? ($group === '' ? 'Other' : $group) : '';
    $permissionCards[$cardHeader][$group][] = $permission;
}
$permissionColumns = [
    ['Dearth Permissions'],
    ['Client Permissions', 'Individual Permissions'],
    ['RTK Admin Permissions'],
];

if ($method === 'POST' && ($_POST['action'] ?? '') === 'archive') {
    if (!$canArchiveRole || !Auth::validCsrfToken($_POST['csrf_token'] ?? null)) {
        http_response_code(403);
        exit('Access denied.');
    }

    try {
        $pdo->beginTransaction();
        $statement = $pdo->prepare(
            'SELECT `pkey` FROM `roles` WHERE `pkey` = :id AND `deleted_at` IS NULL FOR UPDATE'
        );
        $statement->execute(['id' => $id]);
        $activeRole = $statement->fetchColumn();
        $statement->closeCursor();
        if ($activeRole === false) {
            throw new RuntimeException('This role is no longer available.');
        }

        $statement = $pdo->prepare(
            'SELECT `netid`, `fname`, `lname` FROM `users`
              WHERE `role` = :id AND `deleted_at` IS NULL
              ORDER BY `lname`, `fname`, `netid` FOR UPDATE'
        );
        $statement->execute(['id' => $id]);
        $assignedUsers = $statement->fetchAll();
        $statement->closeCursor();
        if ($assignedUsers !== []) {
            throw new RuntimeException('Reassign active users before archiving this role.');
        }

        $statement = $pdo->prepare(
            'UPDATE `roles` SET `deleted_at` = CURRENT_TIMESTAMP, `updated_by` = :updated_by
              WHERE `pkey` = :id AND `deleted_at` IS NULL'
        );
        $statement->execute(['id' => $id, 'updated_by' => $user['netid']]);
        $pdo->commit();
        $_SESSION['role_archive_success'] = $role['role_name'];
        header('Location: /roles.php', true, 303);
        exit;
    } catch (PDOException) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('Unable to archive role.');
        $error = 'Unable to archive the role. Please try again.';
    } catch (RuntimeException $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $error = $exception->getMessage();
    }
} elseif ($method === 'POST') {
    if (!Auth::validCsrfToken($_POST['csrf_token'] ?? null)) {
        http_response_code(403);
        exit('Invalid request.');
    }

    $submittedName = $_POST['role_name'] ?? null;
    $submittedDescription = $_POST['description'] ?? null;
    $submittedVersion = $_POST['permission_version'] ?? null;
    if ($storedPermissions !== null) {
        try {
            if (($_POST['permissions_complete'] ?? null) !== '1') {
                throw new InvalidArgumentException('Incomplete permission selection.');
            }
            if (!is_string($submittedVersion) || !hash_equals($permissionVersion, $submittedVersion)) {
                throw new InvalidArgumentException('Permission assignments have changed. Review the current selections and try again.');
            }
            $updatedPermissions = RolePermissions::update(
                $storedPermissions,
                $availablePermissionIds,
                $_POST['permissions'] ?? []
            );
            $selectedPermissionIds = array_map('strval', $updatedPermissions);
        } catch (InvalidArgumentException $exception) {
            $error = $exception->getMessage();
        }
    }
    if (!is_string($submittedName) || !is_string($submittedDescription)
        || !mb_check_encoding($submittedName, 'UTF-8') || !mb_check_encoding($submittedDescription, 'UTF-8')) {
        $error = 'Enter a valid role name and description.';
    } else {
        $roleName = trim($submittedName);
        $description = trim($submittedDescription);
        if ($roleName === '' || mb_strlen($roleName, 'UTF-8') > 50 || mb_strlen($description, 'UTF-8') > 255) {
            $error = 'Enter a role name of up to 50 characters and a description of up to 255 characters.';
        } elseif ($error === null) {
            try {
                $parameters = [
                    'role_name' => $roleName,
                    'description' => $description === '' ? null : $description,
                    'permissions' => json_encode($updatedPermissions, JSON_THROW_ON_ERROR),
                    'updated_by' => $user['netid'],
                ];

                if ($isNew) {
                    $statement = $pdo->prepare(
                        'INSERT INTO `roles` (`role_name`, `description`, `permissions`, `updated_by`)
                         VALUES (:role_name, :description, :permissions, :updated_by)'
                    );
                    $statement->execute($parameters);
                } else {
                    $pdo->beginTransaction();
                    $statement = $pdo->prepare(
                        'SELECT `permissions` FROM `roles` WHERE `pkey` = :id AND `deleted_at` IS NULL FOR UPDATE'
                    );
                    $statement->execute(['id' => $id]);
                    $currentPermissions = $statement->fetchColumn();
                    $statement->closeCursor();
                    if ($currentPermissions !== $role['permissions']) {
                        throw new RuntimeException('Permission assignments have changed. Reload the page and try again.');
                    }

                    $statement = $pdo->prepare(
                        'UPDATE `roles`
                            SET `role_name` = :role_name, `description` = :description,
                                `permissions` = :permissions, `updated_by` = :updated_by
                          WHERE `pkey` = :id AND `deleted_at` IS NULL'
                    );
                    $statement->execute($parameters + ['id' => $id]);
                    $pdo->commit();
                }
                header('Location: /roles.php', true, 303);
                exit;
            } catch (PDOException $exception) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                if ((int) ($exception->errorInfo[1] ?? 0) === 1062) {
                    $error = 'That role name is already in use.';
                } else {
                    error_log('Unable to update role.');
                    $error = 'Unable to save the role. Please try again.';
                    http_response_code(503);
                }
            } catch (RuntimeException $exception) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                $error = $exception->getMessage();
                http_response_code(409);
            }
        }
    }
}

$heading = $isNew ? 'New Role' : 'Edit Role';
$formAction = $isNew ? '/edit_role.php?new=1' : '/edit_role.php?id=' . rawurlencode((string) $id);
Template::header('Dynamic Engineering | ' . $heading, authenticated: true, user: $user);
?>

    <main class="container flex-grow-1 py-3 py-md-5">
        <a class="support-link d-inline-block mb-3" href="/roles.php"><i class="fa-solid fa-arrow-left me-2" aria-hidden="true"></i>Back to Roles</a>
        <h1 class="mb-4"><?= htmlspecialchars($heading, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></h1>
        <div class="card">
            <div class="card-body p-3 p-md-4">
                <?php if ($error !== null): ?>
                    <div class="alert alert-danger" role="alert"><?= htmlspecialchars($error, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></div>
                <?php endif; ?>
                <form method="post" action="<?= htmlspecialchars($formAction, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(Auth::csrfToken(), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
                    <input type="hidden" name="permission_version" value="<?= htmlspecialchars($permissionVersion, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
                    <div class="row g-3 mb-4">
                        <div class="col-12">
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
                        <div class="row row-cols-1 row-cols-md-3 g-3">
                            <?php foreach ($permissionColumns as $column): ?>
                            <div class="col">
                                <?php foreach ($column as $cardIndex => $cardHeader): ?>
                                <?php $groupedCard = in_array($cardHeader, ['Dearth Permissions', 'RTK Admin Permissions'], true); ?>
                                <div class="card<?= $cardIndex > 0 ? ' mt-3' : '' ?>">
                                    <h2 class="card-header h6 mb-0"><?= htmlspecialchars($cardHeader, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></h2>
                                    <div class="card-body pb-2">
                                        <?php foreach ($permissionCards[$cardHeader] as $group => $groupPermissions): ?>
                                            <section class="<?= $group === array_key_last($permissionCards[$cardHeader]) ? 'mb-0' : 'mb-3' ?>">
                                                <?php if ($group !== ''): ?>
                                                    <h3 class="h6 border-bottom pb-2 mb-2"><?= htmlspecialchars((string) $group, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></h3>
                                                <?php endif; ?>
                                                <?php foreach ($groupPermissions as $permission): ?>
                                                    <?php $permissionId = (string) $permission['pkey']; ?>
                                                    <div class="form-check<?= $groupedCard ? ' form-check-inline' : '' ?> mb-2">
                                                        <input class="form-check-input" type="checkbox" name="permissions[]" id="permission-<?= htmlspecialchars($permissionId, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" value="<?= htmlspecialchars($permissionId, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"<?= in_array($permissionId, $selectedPermissionIds, true) ? ' checked' : '' ?>>
                                                        <label class="form-check-label" for="permission-<?= htmlspecialchars($permissionId, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
                                                            <?= htmlspecialchars($permission[$groupedCard ? 'checkbox_label' : 'description'] ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
                                                        </label>
                                                    </div>
                                                <?php endforeach; ?>
                                            </section>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </fieldset>
                    <input type="hidden" name="permissions_complete" value="1">
                    <div class="d-flex flex-wrap gap-2">
                        <button type="submit" class="btn btn-primary"<?= $storedPermissions === null ? ' disabled' : '' ?>><?= $isNew ? 'Create Role' : 'Save changes' ?></button>
                        <a href="/roles.php" class="btn btn-outline-secondary">Cancel</a>
                        <?php if ($canArchiveRole): ?>
                            <button type="button" class="btn btn-outline-danger ms-md-auto" data-archive-open aria-haspopup="dialog" aria-controls="archive-role-modal"><i class="fa-solid fa-box-archive me-2" aria-hidden="true"></i>Archive Role</button>
                        <?php endif; ?>
                    </div>
                </form>
            </div>
        </div>
    </main>

    <?php if ($canArchiveRole): ?>
        <dialog class="app-modal" id="archive-role-modal" data-archive-modal aria-labelledby="archive-role-title" aria-describedby="archive-role-description">
            <div class="modal-content shadow">
                <div class="modal-header">
                    <h2 class="modal-title fs-5" id="archive-role-title"><i class="fa-solid fa-box-archive text-danger me-2" aria-hidden="true"></i>Archive Role</h2>
                </div>
                <div class="modal-body" id="archive-role-description">
                    <?php if ($assignedUsers !== []): ?>
                        <div class="alert alert-warning" role="alert">
                            <strong><?= count($assignedUsers) ?> active <?= count($assignedUsers) === 1 ? 'user is' : 'users are' ?> assigned to this role.</strong>
                            Reassign these users before archiving.
                        </div>
                        <ul class="list-group" style="max-height: 16rem; overflow-y: auto;">
                            <?php foreach ($assignedUsers as $assignedUser): ?>
                                <?php $assignedName = trim(($assignedUser['fname'] ?? '') . ' ' . ($assignedUser['lname'] ?? '')); ?>
                                <li class="list-group-item">
                                    <span class="fw-semibold"><?= htmlspecialchars($assignedUser['netid'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></span>
                                    <?php if ($assignedName !== ''): ?>
                                        <span class="text-body-secondary d-block small"><?= htmlspecialchars($assignedName, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></span>
                                    <?php endif; ?>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php else: ?>
                        <p>Archive <strong><?= htmlspecialchars($role['role_name'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></strong>?</p>
                        <p class="text-body-secondary mb-0">No active users are assigned to this role. Archived roles are removed from active role lists.</p>
                    <?php endif; ?>
                </div>
                <form method="post" action="<?= htmlspecialchars($formAction, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" class="modal-footer">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(Auth::csrfToken(), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
                    <input type="hidden" name="action" value="archive">
                    <button type="button" class="btn btn-secondary" data-archive-cancel autofocus>Cancel</button>
                    <button type="submit" class="btn btn-danger"<?= $assignedUsers !== [] ? ' disabled' : '' ?>>Archive Role</button>
                </form>
            </div>
        </dialog>
        <script src="/js/archive-confirmation.js" defer></script>
    <?php endif; ?>

<?php Template::footer(); ?>
