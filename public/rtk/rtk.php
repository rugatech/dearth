<?php

declare(strict_types=1);

use Rugatech\Dearth\Auth;
use Rugatech\Dearth\Template;

require_once dirname(__DIR__, 2) . '/config/bootstrap.php';

Auth::startSession();
$user = Auth::requireUser();
if (!Auth::hasPermission($user, Auth::RTKADMIN_READ)) {
    http_response_code(403);
    exit('Access denied.');
}

Template::header('Dynamic Engineering | Right-To-Know', authenticated: true, user: $user);
?>

    <?php Template::rtkNavigation(); ?>
    <main class="container flex-grow-1 py-3 py-md-5">
    </main>

<?php Template::footer(); ?>
