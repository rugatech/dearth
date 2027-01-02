<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= htmlspecialchars($pageTitle, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <link href="/fontawesome/fontawesome/css/all.min.css" rel="stylesheet">
    <link href="/css/site.css" rel="stylesheet">
</head>
<body class="d-flex flex-column min-vh-100">
    <header class="bg-white border-bottom">
        <nav class="container d-flex align-items-center justify-content-between gap-3 py-3" aria-label="Main navigation">
            <a class="brand" href="https://www.dynamicec.com/" aria-label="Dynamic Engineering Consultants home">
                <img src="/images/Logo.png" class="brand-logo" alt="Dynamic Engineering, Earth, Survey and Traffic">
            </a>
            <a class="support-link small fw-semibold text-nowrap" href="https://www.dynamicec.com/">Company website &rarr;</a>
        </nav>
    </header>
    <?php if ($authenticated): ?>
        <nav class="portal-nav" aria-label="Portal navigation">
            <div class="container py-2">
                <button class="btn btn-outline-light d-lg-none" type="button" id="portal-nav-toggle" aria-controls="portal-nav-links" aria-expanded="false" aria-label="Toggle navigation">
                    <i class="fa-solid fa-bars fa-fw" aria-hidden="true"></i>
                </button>
                <div class="portal-nav-links d-none d-lg-flex flex-column flex-lg-row align-items-lg-center gap-1" id="portal-nav-links">
                <a class="nav-link px-3 py-2" href="/dashboard.php"><i class="fa-solid fa-house fa-fw me-2" aria-hidden="true"></i>Home</a>
                <?php if ($user !== null && \Rugatech\Dearth\Auth::hasPermission($user, \Rugatech\Dearth\Auth::USER_READ)): ?>
                    <a class="nav-link px-3 py-2" href="/users.php"><i class="fa-solid fa-users fa-fw me-2" aria-hidden="true"></i>Users</a>
                <?php endif; ?>
                <?php if ($user !== null && \Rugatech\Dearth\Auth::hasPermission($user, \Rugatech\Dearth\Auth::ROLE_READ)): ?>
                    <a class="nav-link px-3 py-2" href="/roles.php"><i class="fa-solid fa-user-shield fa-fw me-2" aria-hidden="true"></i>Roles</a>
                <?php endif; ?>
                <?php if ($user !== null && \Rugatech\Dearth\Auth::hasPermission($user, \Rugatech\Dearth\Auth::ORGANIZATION_READ)): ?>
                    <a class="nav-link px-3 py-2" href="/organizations.php"><i class="fa-solid fa-building fa-fw me-2" aria-hidden="true"></i>Organizations</a>
                <?php endif; ?>
                <?php if ($user !== null && \Rugatech\Dearth\Auth::hasPermission($user, \Rugatech\Dearth\Auth::PARS_SETTINGS)): ?>
                    <a class="nav-link px-3 py-2" href="/settings.php"><i class="fa-solid fa-gear fa-fw me-2" aria-hidden="true"></i>Settings</a>
                <?php endif; ?>
                <form action="/logout.php" method="post" class="ms-lg-auto mb-0">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(\Rugatech\Dearth\Auth::csrfToken(), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
                    <button class="nav-link px-3 py-2" type="submit"><i class="fa-solid fa-right-from-bracket fa-fw me-2" aria-hidden="true"></i>Logout</button>
                </form>
                </div>
            </div>
        </nav>
        <script src="/js/navigation.js" defer></script>
    <?php endif; ?>
