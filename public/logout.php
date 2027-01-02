<?php

declare(strict_types=1);

use Rugatech\Dearth\Auth;
use Rugatech\Dearth\Request;

require_once dirname(__DIR__) . '/config/bootstrap.php';

Request::requireMethod('POST');

Auth::startSession();

if (!Auth::validCsrfToken($_POST['csrf_token'] ?? null)) {
    http_response_code(403);
    exit('Invalid request.');
}

Auth::logout();
error_log('Signed out.');
header('Location: /index.php', true, 303);
exit;
