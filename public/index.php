<?php

declare(strict_types=1);

require dirname(__DIR__) . '/src/bootstrap.php';

$router = new App\Core\Router();
require SRC_PATH . '/routes.php';

$router->dispatch($_SERVER['REQUEST_METHOD'] ?? 'GET', (string) ($_SERVER['REQUEST_URI'] ?? '/'));
