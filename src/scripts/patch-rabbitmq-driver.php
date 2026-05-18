<?php

declare(strict_types=1);

// Временный адаптер совместимости Laravel 13 для vladimir-yuldashev/laravel-queue-rabbitmq.
// В текущем релизе пакета Consumer::$currentJob объявлен как protected, а
// Illuminate\Queue\Worker в Laravel 13 ожидает public. Из-за этого падают
// package discovery и queue worker.
$consumerPath = __DIR__ . '/../vendor/vladimir-yuldashev/laravel-queue-rabbitmq/src/Consumer.php';

if (! file_exists($consumerPath)) {
    return;
}

$contents = file_get_contents($consumerPath);

if ($contents === false || str_contains($contents, 'public $currentJob;')) {
    return;
}

$patched = str_replace('    protected $currentJob;', '    public $currentJob;', $contents);

if ($patched !== $contents) {
    file_put_contents($consumerPath, $patched);
}
