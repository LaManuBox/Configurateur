<?php

// Charge automatiquement les classes du projet, sans avoir à écrire de require.

declare(strict_types=1);

// App\Service\ServiceConfigurateur -> src/Service/ServiceConfigurateur.php
spl_autoload_register(function (string $className): void {
    $prefix = 'App\\';
    if (!str_starts_with($className, $prefix)) {
        return;
    }
    $path = __DIR__ . '/' . str_replace('\\', '/', substr($className, strlen($prefix))) . '.php';
    if (is_file($path)) {
        require $path;
    }
});

require __DIR__ . '/aide.php';
