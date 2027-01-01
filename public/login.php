<?php

declare(strict_types=1);

use Rugatech\Dearth\Auth;

require_once dirname(__DIR__) . '/config/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    http_response_code(405);
    exit;
}

Auth::startSession();

$netid = $_POST['netid'] ?? null;
$password = $_POST['password'] ?? null;
$valid = Auth::validCsrfToken($_POST['csrf_token'] ?? null)
    && is_string($netid)
    && mb_check_encoding($netid, 'UTF-8')
    && trim($netid) !== ''
    && mb_strlen(trim($netid), 'UTF-8') <= 25
    && is_string($password)
    && $password !== ''
    && strlen($password) <= 4096;

if ($valid) {
    try {
        if (Auth::login(trim($netid), $password)) {
            error_log('Successful sign-in.');
            header('Location: /dashboard.php', true, 303);
            exit;
        }
    } catch (PDOException $exception) {
        $sqlState = $exception->errorInfo[0] ?? $exception->getCode();
        $driverCode = $exception->errorInfo[1] ?? null;
        $sqlState = preg_match('/^[A-Z0-9]{5}$/D', (string) $sqlState) ? $sqlState : 'unknown';
        error_log(sprintf(
            'Authentication database error. SQLSTATE: %s; driver code: %s.',
            $sqlState,
            is_int($driverCode) ? (string) $driverCode : 'unknown'
        ));
        $_SESSION['login_error'] = 'The sign-in service is temporarily unavailable. Please try again later.';
        header('Location: /index.php', true, 303);
        exit;
    } catch (Throwable $exception) {
        error_log('Authentication service error: ' . get_class($exception) . '.');
        $_SESSION['login_error'] = 'The sign-in service is temporarily unavailable. Please try again later.';
        header('Location: /index.php', true, 303);
        exit;
    }
}

error_log('Failed sign-in.');
$_SESSION['login_error'] = 'Unable to sign in. Please check your credentials and try again.';
header('Location: /index.php', true, 303);
exit;
