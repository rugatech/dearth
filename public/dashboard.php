<?php

declare(strict_types=1);

use Rugatech\Dearth\Auth;
use Rugatech\Dearth\Template;

require_once dirname(__DIR__) . '/config/bootstrap.php';

Auth::startSession();

$user = Auth::requireUser();

$name = trim(($user['fname'] ?? '') . ' ' . ($user['lname'] ?? ''));
$name = $name === '' ? $user['netid'] : $name;

Template::header('Dynamic Engineering | Dashboard');
?>

    <main class="container flex-grow-1 py-5">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
            <h1 class="mb-0">Welcome, <?= htmlspecialchars($name, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></h1>
            <form action="/logout.php" method="post">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(Auth::csrfToken(), ENT_QUOTES, 'UTF-8') ?>">
                <button class="btn btn-outline-secondary" type="submit">Sign out</button>
            </form>
        </div>
        <div class="card">
            <div class="card-body">
                <h2 class="h5">Your account</h2>
                <dl class="mb-0">
                    <dt>NetID</dt>
                    <dd><?= htmlspecialchars($user['netid'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></dd>
                    <dt>Organization</dt>
                    <dd><?= htmlspecialchars($user['organization_name'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></dd>
                    <dt>Role</dt>
                    <dd><?= htmlspecialchars($user['role_name'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></dd>
                </dl>
            </div>
        </div>
    </main>

<?php Template::footer(); ?>
