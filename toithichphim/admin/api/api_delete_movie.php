<?php
require_once __DIR__ . '/../../app/Controllers/Admin/AdminApiController.php';

$controller = new AdminApiController();
$controller->renderApi('api_delete_movie');
