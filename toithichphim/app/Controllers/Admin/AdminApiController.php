<?php

require_once __DIR__ . '/../../../core/Controller.php';

class AdminApiController extends Controller
{
    public function renderApi(string $api): void
    {
        $this->render('app/Admin/Api/' . $api . '.php');
    }
}
