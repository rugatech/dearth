<?php

declare(strict_types=1);

use Rugatech\Dearth\Auth;
use Rugatech\Dearth\Database;
use Rugatech\Dearth\Template;
use Rugatech\Dearth\UserInput;

require_once dirname(__DIR__) . '/config/bootstrap.php';

Auth::startSession();
$user = Auth::requireUser();
$isNew = ($_GET['new'] ?? null) === '1' && !array_key_exists('netid', $_GET);
$requiredPermission = $isNew ? Auth::USER_CREATE : Auth::USER_UPDATE;
if (!Auth::hasPermission($user, $requiredPermission)) {
    http_response_code(403);
    exit('Access denied.');
}
$canArchiveUser = !$isNew && Auth::hasPermission($user, Auth::USER_ARCHIVE);

$netid = $_GET['netid'] ?? null;
if (!$isNew && (!is_string($netid) || $netid === '' || !mb_check_encoding($netid, 'UTF-8') || mb_strlen($netid, 'UTF-8') > 25)) {
    http_response_code(400);
    exit('Invalid NetID.');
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
        $record = ['netid' => '', 'fname' => '', 'lname' => '', 'email' => '', 'contact_us' => '', 'api_token' => null, 'comments' => '', 'role' => null, 'organization' => null];
    } else {
        $statement = $pdo->prepare(
            'SELECT `u`.`pid`, `u`.`netid`, `u`.`fname`, `u`.`lname`, `u`.`email`,
                    `u`.`contact_us`, `u`.`api_token`, `u`.`comments`, `u`.`role`, `u`.`organization`
               FROM `users` AS `u`
               INNER JOIN `organizations` AS `o` ON `o`.`pkey` = `u`.`organization`
               INNER JOIN `roles` AS `r` ON `r`.`pkey` = `u`.`role`
              WHERE `u`.`netid` = :netid AND `u`.`deleted_at` IS NULL
                AND `o`.`deleted_at` IS NULL AND `r`.`deleted_at` IS NULL'
        );
        $statement->execute(['netid' => $netid]);
        $record = $statement->fetch();
        $statement->closeCursor();
    }

    $statement = $pdo->prepare('SELECT `pkey`, `role_name` FROM `roles` WHERE `deleted_at` IS NULL ORDER BY `role_name`');
    $statement->execute();
    $roles = $statement->fetchAll();
    $statement->closeCursor();

    $statement = $pdo->prepare(
        'SELECT `pkey`, `organization_name` FROM `organizations`
          WHERE `deleted_at` IS NULL ORDER BY `organization_name`'
    );
    $statement->execute();
    $organizations = $statement->fetchAll();
    $statement->closeCursor();
} catch (Throwable) {
    error_log('Unable to load user editor.');
    http_response_code(503);
    exit('Service unavailable.');
}

if (!$record) {
    http_response_code(404);
    exit('User not found.');
}

$error = null;
$heading = $isNew ? 'New User' : 'Edit User';
$formAction = $isNew ? '/edit_user.php?new=1' : '/edit_user.php?netid=' . rawurlencode($record['netid']);

if ($method === 'POST' && ($_POST['action'] ?? '') === 'archive') {
    if (!$canArchiveUser || !Auth::validCsrfToken($_POST['csrf_token'] ?? null)) {
        http_response_code(403);
        exit('Access denied.');
    }

    try {
        $statement = $pdo->prepare(
            'UPDATE `users` SET `deleted_at` = CURRENT_TIMESTAMP, `updated_by` = :updated_by
              WHERE `netid` = :netid AND `pid` = :pid AND `deleted_at` IS NULL'
        );
        $statement->execute(['netid' => $record['netid'], 'pid' => $record['pid'], 'updated_by' => $user['netid']]);
        if ($statement->rowCount() !== 1) {
            http_response_code(409);
            $error = 'This user is no longer available for archiving.';
        } else {
            if ($record['netid'] === $user['netid']) {
                Auth::logout();
                Auth::startSession();
                $_SESSION['self_archive_success'] = true;
                header('Location: /index.php', true, 303);
                exit;
            }

            $_SESSION['user_archive_success'] = $record['netid'];
            header('Location: /users.php', true, 303);
            exit;
        }
    } catch (Throwable) {
        error_log('Unable to archive user.');
        $error = 'Unable to archive the user. Please try again.';
        http_response_code(503);
    }
} elseif ($method === 'POST') {
    if (!Auth::validCsrfToken($_POST['csrf_token'] ?? null)) {
        http_response_code(403);
        exit('Invalid request.');
    }

    try {
        $input = $_POST;
        if (!$isNew) {
            $input['netid'] = $record['netid'];
        }
        $profile = UserInput::profile($input);
        $record = array_replace($record, $profile);
        if (!in_array((string) $profile['role'], array_map('strval', array_column($roles, 'pkey')), true)
            || !in_array((string) $profile['organization'], array_map('strval', array_column($organizations, 'pkey')), true)) {
            throw new InvalidArgumentException('Select an existing role and active organization.');
        }

        $hash = UserInput::passwordHash($_POST['password'] ?? null, $_POST['password_confirmation'] ?? null, $isNew);
        $submittedApiToken = $_POST['api_token'] ?? '';
        $apiToken = $submittedApiToken === ($record['api_token'] ?? '')
            ? null : UserInput::apiToken($submittedApiToken);
        $parameters = $profile + ['updated_by' => $user['netid'], 'api_token' => $apiToken];

        $pdo->beginTransaction();
        $statement = $pdo->prepare(
            'SELECT `pkey` FROM `roles` WHERE `pkey` = :role AND `deleted_at` IS NULL FOR UPDATE'
        );
        $statement->execute(['role' => $profile['role']]);
        $activeRole = $statement->fetchColumn();
        $statement->closeCursor();
        if ($activeRole === false) {
            throw new InvalidArgumentException('The selected role is no longer active.');
        }

        $statement = $pdo->prepare(
            'SELECT `pkey` FROM `organizations` WHERE `pkey` = :organization AND `deleted_at` IS NULL FOR UPDATE'
        );
        $statement->execute(['organization' => $profile['organization']]);
        $activeOrganization = $statement->fetchColumn();
        $statement->closeCursor();
        if ($activeOrganization === false) {
            throw new InvalidArgumentException('The selected organization is no longer active.');
        }

        if ($isNew) {
            $statement = $pdo->prepare(
                'INSERT INTO `users` (`pid`, `netid`, `fname`, `lname`, `email`, `contact_us`, `comments`,
                                      `role`, `organization`, `password`, `api_token`, `updated_by`)
                 VALUES (:pid, :netid, :fname, :lname, :email, :contact_us, :comments,
                         :role, :organization, :password, :api_token, :updated_by)'
            );
            for ($attempt = 0; $attempt < 3; $attempt++) {
                try {
                    $statement->execute($parameters + ['pid' => bin2hex(random_bytes(5)), 'password' => $hash]);
                    break;
                } catch (PDOException $exception) {
                    if ($attempt === 2 || (int) ($exception->errorInfo[1] ?? 0) !== 1062
                        || !str_contains($exception->errorInfo[2] ?? '', 'users_pid_unique')) {
                        throw $exception;
                    }
                }
            }
        } else {
            $statement = $pdo->prepare(
                'SELECT `u`.`pid` FROM `users` AS `u`
                   INNER JOIN `organizations` AS `o` ON `o`.`pkey` = `u`.`organization`
                  WHERE `u`.`netid` = :netid AND `u`.`deleted_at` IS NULL
                    AND `o`.`deleted_at` IS NULL FOR UPDATE'
            );
            $statement->execute(['netid' => $profile['netid']]);
            $currentPid = $statement->fetchColumn();
            $statement->closeCursor();
            if ($currentPid !== $record['pid']) {
                throw new InvalidArgumentException('The user is no longer available for editing.');
            }

            $statement = $pdo->prepare(
                'UPDATE `users`
                    SET `fname` = :fname, `lname` = :lname, `email` = :email, `contact_us` = :contact_us,
                        `comments` = :comments, `role` = :role, `organization` = :organization,
                        `password` = COALESCE(:password, `password`),
                        `api_token` = COALESCE(:api_token, `api_token`), `updated_by` = :updated_by
                  WHERE `netid` = :netid AND `pid` = :pid AND `deleted_at` IS NULL'
            );
            $statement->execute($parameters + ['pid' => $record['pid'], 'password' => $hash]);
        }

        $pdo->commit();
        header('Location: /users.php', true, 303);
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
            $error = 'That NetID or user identifier is already in use.';
        } else {
            error_log('Unable to save user.');
            $error = 'Unable to save the user. Please try again.';
            http_response_code(503);
        }
    } catch (Throwable) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('Unable to save user.');
        $error = 'Unable to save the user. Please try again.';
        http_response_code(503);
    }
}

Template::header('Dynamic Engineering | ' . $heading, authenticated: true, user: $user);
?>

    <main class="container flex-grow-1 py-3 py-md-5">
        <a class="support-link d-inline-block mb-3" href="/users.php"><i class="fa-solid fa-arrow-left me-2" aria-hidden="true"></i>Back to Users</a>
        <h1 class="mb-4"><?= htmlspecialchars($heading, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></h1>
        <div class="card">
            <div class="card-body p-3 p-md-4">
                <?php if ($error !== null): ?>
                    <div class="alert alert-danger" role="alert"><?= htmlspecialchars($error, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></div>
                <?php endif; ?>
                <form method="post" action="<?= htmlspecialchars($formAction, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(Auth::csrfToken(), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
                    <div class="row g-3 mb-4">
                        <div class="col-md-6">
                            <label for="netid" class="form-label fw-semibold">NetID</label>
                            <input type="text" class="form-control" id="netid" name="netid" value="<?= htmlspecialchars($record['netid'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" maxlength="25" autocomplete="username" required<?= $isNew ? '' : ' readonly' ?>>
                        </div>
                        <div class="col-md-6">
                            <label for="email" class="form-label fw-semibold">Email</label>
                            <input type="email" class="form-control" id="email" name="email" value="<?= htmlspecialchars($record['email'] ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" maxlength="244" autocomplete="email" aria-describedby="email-help">
                            <div id="email-help" class="form-text">Enter a valid email address, such as name@example.com.</div>
                        </div>
                        <div class="col-md-6">
                            <label for="fname" class="form-label fw-semibold">First name</label>
                            <input class="form-control" id="fname" name="fname" value="<?= htmlspecialchars($record['fname'] ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" maxlength="100" autocomplete="given-name">
                        </div>
                        <div class="col-md-6">
                            <label for="lname" class="form-label fw-semibold">Last name</label>
                            <input class="form-control" id="lname" name="lname" value="<?= htmlspecialchars($record['lname'] ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" maxlength="100" autocomplete="family-name">
                        </div>
                        <div class="col-md-6">
                            <label for="role" class="form-label fw-semibold">Role</label>
                            <select class="form-select" id="role" name="role" required>
                                <option value="">Select role</option>
                                <?php foreach ($roles as $role): ?>
                                    <option value="<?= htmlspecialchars((string) $role['pkey'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"<?= (string) $record['role'] === (string) $role['pkey'] ? ' selected' : '' ?>><?= htmlspecialchars($role['role_name'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label for="organization" class="form-label fw-semibold">Organization</label>
                            <select class="form-select" id="organization" name="organization" required>
                                <option value="">Select organization</option>
                                <?php foreach ($organizations as $organization): ?>
                                    <option value="<?= htmlspecialchars((string) $organization['pkey'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"<?= (string) $record['organization'] === (string) $organization['pkey'] ? ' selected' : '' ?>><?= htmlspecialchars($organization['organization_name'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-12">
                            <label for="contact-us" class="form-label fw-semibold">Contact Us</label>
                            <input class="form-control" id="contact-us" name="contact_us" maxlength="255" value="<?= htmlspecialchars($record['contact_us'] ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
                        </div>
                        <div class="col-12">
                            <label for="api-token" class="form-label fw-semibold">API Token</label>
                            <div class="input-group">
                                <input type="text" class="form-control" id="api-token" name="api_token" value="<?= htmlspecialchars($record['api_token'] ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" minlength="32" maxlength="32" pattern="[A-Za-z0-9]{32}" autocomplete="off" spellcheck="false" aria-describedby="api-token-help">
                                <button type="button" class="btn btn-outline-secondary" id="generate-api-token"><i class="fa-solid fa-arrows-rotate me-2" aria-hidden="true"></i>Generate</button>
                            </div>
                            <div id="api-token-help" class="form-text">Optional 32-character token using letters and numbers. Save changes to store the token.</div>
                        </div>
                        <div class="col-12">
                            <label for="comments" class="form-label fw-semibold">Comments</label>
                            <textarea class="form-control" id="comments" name="comments" rows="3"><?= htmlspecialchars($record['comments'] ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></textarea>
                        </div>
                    </div>
                    <fieldset class="mb-4">
                        <legend class="h5 mb-3"><?= $isNew ? 'Password' : 'Change password' ?></legend>
                        <p id="password-requirements" class="small text-body-secondary">At least 8 characters, including a number, an uppercase letter and a lowercase letter.</p>
                        <?php if (!$isNew): ?>
                            <p class="small text-body-secondary">Leave both password fields blank to keep the existing password.</p>
                        <?php endif; ?>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label for="password" class="form-label fw-semibold">Password</label>
                                <input class="form-control" type="password" id="password" name="password" autocomplete="new-password" minlength="8" pattern="(?=.*[0-9])(?=.*[A-Z])(?=.*[a-z]).{8,}" aria-describedby="password-requirements"<?= $isNew ? ' required' : '' ?>>
                            </div>
                            <div class="col-md-6">
                                <label for="password-confirmation" class="form-label fw-semibold">Confirm password</label>
                                <input class="form-control" type="password" id="password-confirmation" name="password_confirmation" autocomplete="new-password"<?= $isNew ? ' required' : '' ?>>
                            </div>
                        </div>
                    </fieldset>
                    <div class="d-flex flex-wrap gap-2">
                        <button type="submit" class="btn btn-primary"><?= $isNew ? 'Create User' : 'Save changes' ?></button>
                        <a href="/users.php" class="btn btn-outline-secondary">Cancel</a>
                        <?php if ($canArchiveUser): ?>
                            <button type="button" class="btn btn-outline-danger ms-md-auto" data-archive-open aria-haspopup="dialog" aria-controls="archive-user-modal"><i class="fa-solid fa-box-archive me-2" aria-hidden="true"></i>Archive User</button>
                        <?php endif; ?>
                    </div>
                </form>
            </div>
        </div>
    </main>
    <script src="/js/api-token.js" defer></script>

    <?php if ($canArchiveUser): ?>
        <dialog class="app-modal" id="archive-user-modal" data-archive-modal aria-labelledby="archive-user-title" aria-describedby="archive-user-description">
            <div class="modal-content shadow">
                <div class="modal-header">
                    <h2 class="modal-title fs-5" id="archive-user-title"><i class="fa-solid fa-box-archive text-danger me-2" aria-hidden="true"></i>Archive User</h2>
                </div>
                <div class="modal-body" id="archive-user-description">
                    <p>Archive <strong><?= htmlspecialchars($record['netid'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></strong>?</p>
                    <p class="text-body-secondary mb-0">Archived users are removed from active user lists and can no longer sign in.<?= $record['netid'] === $user['netid'] ? ' Archiving your own account will sign you out.' : '' ?></p>
                </div>
                <form method="post" action="<?= htmlspecialchars($formAction, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" class="modal-footer">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(Auth::csrfToken(), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
                    <input type="hidden" name="action" value="archive">
                    <button type="button" class="btn btn-secondary" data-archive-cancel autofocus>Cancel</button>
                    <button type="submit" class="btn btn-danger">Archive User</button>
                </form>
            </div>
        </dialog>
        <script src="/js/archive-confirmation.js" defer></script>
    <?php endif; ?>

<?php Template::footer(); ?>
