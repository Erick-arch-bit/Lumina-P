<?php

declare(strict_types=1);

require_once __DIR__ . '/../vendor/autoload.php';

$app = new \Lumina\Core\Application(__DIR__ . '/../config');

$app->run();
