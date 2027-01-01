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

if (!Auth::validCsrfToken($_POST['csrf_token'] ?? null)) {
    http_response_code(403);
    exit('Invalid request.');
}

Auth::logout();
error_log('Signed out.');
header('Location: /index.php', true, 303);
exit;
