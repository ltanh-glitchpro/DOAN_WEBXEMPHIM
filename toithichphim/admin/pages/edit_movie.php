<?php
require_once __DIR__ . '/../../app/Controllers/Admin/AdminPageController.php';

$controller = new AdminPageController();
$controller->renderPage('edit_movie');
