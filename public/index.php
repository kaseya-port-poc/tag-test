<?php

declare(strict_types=1);

require_once __DIR__ . '/../src/Health.php';

$health = new Health();

header('Content-Type: application/json');
echo json_encode($health->info(), JSON_PRETTY_PRINT);
