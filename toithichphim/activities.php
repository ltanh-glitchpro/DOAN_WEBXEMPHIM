<?php
require_once __DIR__ . '/app/Controllers/ProfileController.php';

$controller = new ProfileController();
$controller->favorites();
