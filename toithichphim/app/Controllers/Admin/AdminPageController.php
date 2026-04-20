<?php

require_once __DIR__ . '/../../../core/Controller.php';

class AdminPageController extends Controller
{
    public function renderPage(string $page): void
    {
        $this->render('app/Admin/Pages/' . $page . '.php');
    }
}
