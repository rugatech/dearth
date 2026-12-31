<?php

declare(strict_types=1);

use Rugatech\Dearth\Config;

require_once dirname(__DIR__) . '/vendor/autoload.php';

Config::load(__DIR__);

date_default_timezone_set(
    Config::get('app.timezone')
);

error_reporting(E_ALL);

ini_set(
    'display_errors',
    Config::get('app.env') === 'development'
        && Config::get('app.debug') ? '1' : '0'
);

ini_set('log_errors', '1');
ini_set('error_log', dirname(__DIR__) . '/logs/error.log');
