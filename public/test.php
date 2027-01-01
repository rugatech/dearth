<?php

declare(strict_types=1);

use Rugatech\Dearth\Template;

require_once dirname(__DIR__) . '/config/bootstrap.php';

$icons = [
    'fa-solid fa-spinner fa-spin',
    'fa-solid fa-heart fa-beat',
    'fa-solid fa-bell fa-shake',
    'fa-solid fa-rocket fa-bounce',
    'fa-solid fa-star fa-fade',
    'fa-solid fa-gear fa-spin',
    'fa-solid fa-circle-notch fa-spin',
    'fa-solid fa-hourglass-half fa-flip',
    'fa-solid fa-wifi fa-beat-fade',
    'fa-solid fa-arrow-rotate-right fa-spin',
    'fa-light fa-flask',
    'fa-regular fa-file-pdf',
    'fa-duotone fa-folder-open',
    'fa-sharp fa-solid fa-compass',
    'fa-thin fa-camera',
    'fa-solid fa-mountain',
    'fa-solid fa-tree',
    'fa-solid fa-sun',
    'fa-regular fa-moon',
    'fa-solid fa-cloud',
    'fa-solid fa-umbrella',
    'fa-solid fa-bicycle',
    'fa-solid fa-car',
    'fa-solid fa-plane',
    'fa-solid fa-ship',
    'fa-solid fa-train',
    'fa-solid fa-map',
    'fa-solid fa-location-dot',
    'fa-solid fa-binoculars',
    'fa-solid fa-book',
    'fa-solid fa-coffee',
    'fa-solid fa-gift',
    'fa-solid fa-music',
    'fa-solid fa-headphones',
    'fa-solid fa-palette',
    'fa-solid fa-paintbrush',
    'fa-solid fa-hammer',
    'fa-solid fa-wrench',
    'fa-solid fa-shield',
    'fa-solid fa-key',
    'fa-solid fa-lock',
    'fa-solid fa-lightbulb',
    'fa-solid fa-bolt',
    'fa-solid fa-leaf',
    'fa-solid fa-fish',
    'fa-solid fa-paw',
    'fa-solid fa-globe',
    'fa-brands fa-github',
    'fa-brands fa-windows',
    'fa-brands fa-dropbox',
];

Template::header('Dynamic Engineering | Test Page');
?>

    <main class="container flex-grow-1 py-5">
        <h1 class="mb-4">Sample Page</h1>
        <p class="lead">A new day brings fresh ideas and opportunities to explore.</p>
        <p>Imagine a quiet woodland trail winding past a clear stream, with sunlight filtering through the trees. A small wooden bridge leads to an open meadow filled with wildflowers.</p>
        <h2 class="h4 mt-4">Things to explore</h2>
        <ul>
            <li>Discover a new walking trail.</li>
            <li>Read a book in a quiet corner.</li>
            <li>Plan a weekend adventure.</li>
        </ul>

        <h2 class="h4 mt-5 mb-3">Font Awesome Icon Gallery</h2>
        <div class="row row-cols-2 row-cols-sm-3 row-cols-md-4 row-cols-lg-5 g-3">
            <?php foreach ($icons as $icon): ?>
                <div class="col">
                    <div class="bg-white border rounded text-center p-3 h-100">
                        <i class="<?= htmlspecialchars($icon, ENT_QUOTES, 'UTF-8') ?> fa-2x text-primary my-3" aria-hidden="true"></i>
                        <div class="small text-body-secondary text-break"><?= htmlspecialchars($icon, ENT_QUOTES, 'UTF-8') ?></div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </main>

<?php Template::footer(); ?>
