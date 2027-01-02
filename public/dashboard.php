<?php

declare(strict_types=1);

use Rugatech\Dearth\Auth;
use Rugatech\Dearth\Template;

require_once dirname(__DIR__) . '/config/bootstrap.php';

Auth::startSession();

$user = Auth::requireUser();

$buttons = [
    'Right-To-Know' => 'fa-flask',
    'Document Repository' => 'fa-folder-open',
    'SDS Search' => 'fa-file-magnifying-glass',
    'Report New Substance' => 'fa-file-circle-plus',
    'SDS by Location' => 'fa-map-location-dot',
    'Process New Substance' => 'fa-clipboard-check',
    'Links' => 'fa-link',
    'Labels' => 'fa-tags',
];

if (!Auth::hasPermission($user, Auth::RTKADMIN_READ)) {
    unset($buttons['Right-To-Know']);
}
if (!Auth::hasPermission($user, Auth::DOCS_READ)) {
    unset($buttons['Document Repository']);
}
if (!Auth::hasPermission($user, Auth::SDS_READ)) {
    unset($buttons['SDS Search']);
}
if (!Auth::hasPermission($user, Auth::SDS_LOCATION_READ)) {
    unset($buttons['SDS by Location']);
}
if (!Auth::hasPermission($user, Auth::REPORT_NEW_SUBSTANCE_BUTTON)) {
    unset($buttons['Report New Substance']);
}
if (!Auth::hasPermission($user, Auth::PROCESS_NEW_SUBSTANCE)) {
    unset($buttons['Process New Substance']);
}
if (!Auth::hasPermission($user, Auth::GENERATE_LABELS)) {
    unset($buttons['Labels']);
}

Template::header('Dynamic Engineering | Dashboard', authenticated: true, user: $user);
?>

    <main class="container flex-grow-1 py-5">
        <h1 class="mb-4">Home</h1>
        <div class="row row-cols-1 row-cols-md-2 g-3">
            <?php foreach ($buttons as $label => $icon): ?>
                <div class="col">
                    <?php if ($label === 'Right-To-Know'): ?>
                        <a href="/rtk/rtk.php" class="btn btn-primary btn-lg w-100 h-100 py-3 fw-semibold">
                            <i class="fa-solid fa-flask fa-fw me-2" aria-hidden="true"></i>Right-To-Know
                        </a>
                    <?php elseif ($label === 'Links'): ?>
                        <a href="/links.php" class="btn btn-primary btn-lg w-100 h-100 py-3 fw-semibold">
                            <i class="fa-solid fa-link fa-fw me-2" aria-hidden="true"></i>Links
                        </a>
                    <?php else: ?>
                    <button type="button" class="btn btn-primary btn-lg w-100 h-100 py-3 fw-semibold">
                        <i class="fa-solid <?= htmlspecialchars($icon, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?> fa-fw me-2" aria-hidden="true"></i><?= htmlspecialchars($label, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
                    </button>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
    </main>

<?php Template::footer(); ?>
