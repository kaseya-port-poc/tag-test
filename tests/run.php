<?php

declare(strict_types=1);

require_once __DIR__ . '/../src/Health.php';

$health = new Health();
$status = $health->status();

if ($status !== 'ok') {
    fwrite(STDERR, "Expected status 'ok', got '{$status}'" . PHP_EOL);
    exit(1);
}

fwrite(STDOUT, "All tests passed." . PHP_EOL);
