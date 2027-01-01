<?php

/*
 * These represent the default application configuration settings. The
 * environment-specific configuration can override these defaults.
 */

return [
    'name' => 'Chemical Inventory',
    'env' => 'production',
    'debug' => false,
    'timezone' => 'America/New_York',
    'session_name' => 'CHEMICAL_INVENTORY_SESSID',
    'session_idle_timeout' => 1800,
    'session_max_duration' => 28800,
    'records_per_page' => 50,
];
