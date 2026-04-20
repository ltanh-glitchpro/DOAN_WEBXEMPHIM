<?php
require_once __DIR__ . '/app/Controllers/AuthController.php';

$controller = new AuthController();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $controller->register();
    return;
}

$controller->showRegister();
