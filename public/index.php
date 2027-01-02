<?php

declare(strict_types=1);

use Rugatech\Dearth\Auth;
use Rugatech\Dearth\Template;

require_once dirname(__DIR__) . '/config/bootstrap.php';

Auth::startSession();

if (isset($_SESSION['netid'])) {
    try {
        if (Auth::currentUser() !== null) {
            header('Location: /dashboard.php', true, 303);
            exit;
        }
    } catch (Throwable) {
        error_log('Unable to validate authenticated session.');
        http_response_code(503);
        exit('Service unavailable.');
    }

    Auth::startSession();
}

$error = $_SESSION['login_error'] ?? null;
unset($_SESSION['login_error']);
$selfArchived = $_SESSION['self_archive_success'] ?? false;
unset($_SESSION['self_archive_success']);

Template::header('Dynamic Engineering | Login');
?>

    <main class="flex-grow-1 d-flex align-items-stretch">
        <div class="container-fluid p-0 d-flex">
            <div class="row g-0 flex-grow-1">
                <section class="hero col-lg-6 d-flex align-items-center px-4 px-md-5 py-5" aria-labelledby="welcome-heading">
                    <div class="mx-auto w-100" style="max-width: 520px;">
                        <div class="accent mb-4" aria-hidden="true"></div>
                        <p class="text-uppercase small fw-semibold mb-3" style="letter-spacing: .14em;">Dynamic Engineering Consultants</p>
                        <h1 id="welcome-heading" class="display-4 fw-bold mb-4">Welcome to the<br class="d-none d-md-block"> Dynamic portal.</h1>
                        <p class="hero-copy lead mb-4">Comprehensive land development expertise across our family of companies.</p>
                        <ul class="service-list list-unstyled mb-0 mt-4">
                            <li><span class="fw-semibold">Dynamic Engineering</span> <span class="d-block small hero-copy">Land development</span></li>
                            <li><span class="fw-semibold">Dynamic Earth</span> <span class="d-block small hero-copy">Geotechnical and environmental services</span></li>
                            <li><span class="fw-semibold">Dynamic Survey</span> <span class="d-block small hero-copy">Land and marine surveying</span></li>
                            <li><span class="fw-semibold">Dynamic Traffic</span> <span class="d-block small hero-copy">Transportation engineering</span></li>
                        </ul>
                    </div>
                </section>

                <section class="col-lg-6 d-flex align-items-center justify-content-center px-4 px-md-5 py-5" aria-labelledby="login-heading">
                    <div class="login-card bg-white border rounded-4 shadow-sm p-4 p-sm-5">
                        <h2 id="login-heading" class="h2 fw-bold mb-2">Sign in</h2>
                        <p class="text-body-secondary mb-4">Enter your credentials to access your account.</p>

                        <?php if ($error !== null): ?>
                            <div class="alert alert-danger" role="alert"><?= htmlspecialchars($error, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></div>
                        <?php endif; ?>

                        <form action="/login.php" method="post">
                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(Auth::csrfToken(), ENT_QUOTES, 'UTF-8') ?>">
                            <div class="mb-3">
                                <label for="netid" class="form-label fw-semibold">NetID</label>
                                <input type="text" class="form-control form-control-lg" id="netid" name="netid" maxlength="25" autocomplete="username" required value="ntaylor">
                            </div>
                            <div class="mb-4">
                                <label for="password" class="form-label fw-semibold">Password</label>
                                <input type="password" class="form-control form-control-lg" id="password" name="password" autocomplete="current-password" required value="123456Gt">
                            </div>
                            <button type="submit" class="btn btn-primary btn-lg w-100 fw-semibold">Sign in</button>
                        </form>

                        <hr class="my-4">
                        <p class="small text-body-secondary mb-0 text-center">Need help accessing your account? <a class="support-link fw-semibold" href="https://www.dynamicec.com/contact/">Contact us</a>.</p>
                    </div>
                </section>
            </div>
        </div>
    </main>

    <?php if ($selfArchived): ?>
        <?php Template::successModal('User Archived', 'Your account was successfully archived and you have been signed out.'); ?>
    <?php endif; ?>

<?php Template::footer(); ?>
