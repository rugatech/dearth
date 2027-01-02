<?php

declare(strict_types=1);

use Rugatech\Dearth\Auth;
use Rugatech\Dearth\Database;
use Rugatech\Dearth\Template;

require_once dirname(__DIR__, 2) . '/config/bootstrap.php';

Auth::startSession();
$user = Auth::requireUser();
if (!Auth::hasPermission($user, Auth::RTKADMIN_READ)) {
    http_response_code(403);
    exit('Access denied.');
}

$search = $_GET['search'] ?? '';
if (!is_string($search) || !mb_check_encoding($search, 'UTF-8') || mb_strlen($search, 'UTF-8') > 255) {
    http_response_code(400);
    exit('Invalid search term.');
}
$search = trim($search);
$manufacturers = [];
$hasMore = false;
if ($search !== '') {
    try {
        $statement = Database::getConnection()->prepare(
            "SELECT `pkey`, `manufacturer_name` FROM `manufacturers`
              WHERE `deleted_at` IS NULL AND `manufacturer_name` LIKE :search ESCAPE '!'
              ORDER BY `manufacturer_name` LIMIT 101"
        );
        $statement->execute(['search' => strtr($search, ['!' => '!!', '%' => '!%', '_' => '!_']) . '%']);
        $manufacturers = $statement->fetchAll();
        $statement->closeCursor();
        $hasMore = count($manufacturers) > 100;
        if ($hasMore) {
            array_pop($manufacturers);
        }
    } catch (Throwable) {
        error_log('Unable to retrieve manufacturers.');
        http_response_code(503);
        exit('Service unavailable.');
    }
}

Template::header('Dynamic Engineering | Manufacturers', authenticated: true, user: $user);
?>

    <?php Template::rtkNavigation(); ?>
    <main class="container flex-grow-1 py-3 py-md-5">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
            <h1 class="mb-0">Manufacturers</h1>
            <?php if (Auth::hasPermission($user, Auth::RTKADMIN_MANUFACTURER_CREATE)): ?>
                <a href="/rtk/edit_manufactuer.php?new=1&amp;search=<?= rawurlencode($search) ?>" class="btn btn-primary"><i class="fa-solid fa-plus me-2" aria-hidden="true"></i>Add Manufacturer</a>
            <?php endif; ?>
        </div>
        <form method="get" action="/rtk/manfacturers.php" class="mb-4">
            <label for="manufacturer-search" class="form-label fw-semibold">Search manufacturers by name</label>
            <div class="input-group records-search">
                <input type="search" class="form-control" id="manufacturer-search" name="search" maxlength="255" placeholder="Enter the beginning of a name" value="<?= htmlspecialchars($search, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" required>
                <button type="submit" class="btn btn-primary"><i class="fa-solid fa-magnifying-glass me-2" aria-hidden="true"></i>Search</button>
                <?php if ($search !== ''): ?>
                    <a href="/rtk/manfacturers.php" class="btn btn-outline-secondary">Clear</a>
                <?php endif; ?>
            </div>
        </form>
        <?php if ($search !== ''): ?>
            <?php if ($hasMore): ?>
                <p class="text-body-secondary">Showing the first 100 matches. Enter a more specific name to narrow your results.</p>
            <?php endif; ?>
            <?php Template::table('manufacturers', [
                'manufacturer_name' => 'Manufacturer',
            ], $manufacturers, defaultSort: 0, rowLink: static fn(array $manufacturer): string => '/rtk/edit_manufactuer.php?id=' . rawurlencode((string) $manufacturer['pkey']) . '&search=' . rawurlencode($search)); ?>
        <?php endif; ?>
    </main>

<?php Template::footer(); ?>
