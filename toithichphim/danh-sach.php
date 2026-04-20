<?php
require_once __DIR__ . '/app/Controllers/MovieController.php';

$controller = new MovieController();
$controller->listing();
