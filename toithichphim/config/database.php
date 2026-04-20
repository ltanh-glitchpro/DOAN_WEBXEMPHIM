<?php

$envPassword = getenv('DB_PASSWORD');

return [
    'host' => getenv('DB_HOST') ?: 'localhost',
    'database' => getenv('DB_NAME') ?: 'xemphim',
    'username' => getenv('DB_USER') ?: 'root',
    'password' => $envPassword !== false ? $envPassword : '',
    'charset' => getenv('DB_CHARSET') ?: 'utf8mb4',
];
