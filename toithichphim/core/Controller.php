<?php

abstract class Controller
{
    protected function render(string $path, array $data = array()): void
    {
        if (!empty($data)) {
            extract($data);
        }
        require __DIR__ . '/../' . ltrim($path, '/');
    }
}
