<?php

declare(strict_types=1);

use Rugatech\Dearth\Auth;
use Rugatech\Dearth\Database;
use Rugatech\Dearth\Template;

require_once dirname(__DIR__) . '/config/bootstrap.php';

Auth::startSession();
$user = Auth::requireUser();

try {
    $statement = Database::getConnection()->prepare(
        'SELECT `html_link`, `link_text` FROM `links` ORDER BY `pkey`'
    );
    $statement->execute();
    $links = $statement->fetchAll();
    $statement->closeCursor();
} catch (Throwable) {
    error_log('Unable to retrieve links.');
    http_response_code(503);
    exit('Service unavailable.');
}

Template::header('Dynamic Engineering | Links', authenticated: true, user: $user);
?>

    <main class="container flex-grow-1 py-3 py-md-5">
        <h1 class="mb-4">Links</h1>
        <div class="card shadow-sm">
            <ul class="list-group list-group-flush">
                <?php foreach ($links as $link): ?>
                    <?php
                    $url = trim((string) ($link['html_link'] ?? ''));
                    $label = trim((string) ($link['link_text'] ?? ''));
                    $label = $label === '' ? ($url === '' ? 'Unnamed link' : $url) : $label;
                    $validUrl = filter_var($url, FILTER_VALIDATE_URL) !== false
                        && in_array(strtolower((string) parse_url($url, PHP_URL_SCHEME)), ['http', 'https'], true);
                    ?>
                    <li class="list-group-item p-3">
                        <?php if ($validUrl): ?>
                            <a href="<?= htmlspecialchars($url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer" class="d-flex align-items-center gap-2 fw-semibold">
                                <i class="fa-solid fa-arrow-up-right-from-square fa-fw" aria-hidden="true"></i>
                                <?= htmlspecialchars($label, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
                            </a>
                        <?php else: ?>
                            <span><?= htmlspecialchars($label, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></span>
                            <span class="text-secondary small ms-2">Link unavailable</span>
                        <?php endif; ?>
                    </li>
                <?php endforeach; ?>
                <?php if ($links === []): ?>
                    <li class="list-group-item p-3 text-secondary">No links available.</li>
                <?php endif; ?>
            </ul>
        </div>
    </main>

<?php Template::footer(); ?>
