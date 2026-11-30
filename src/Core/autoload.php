<?php

declare(strict_types=1);

/**
 * Autoload das classes do projeto (sem Composer).
 *
 * App\Core\Router              -> src/Core/Router.php
 * App\Controllers\XController  -> src/Controllers/XController.php
 * App\Models\XModel            -> src/Models/XModel.php
 *
 * Regra para o time: toda classe em src/ usa namespace App\<Pasta>
 * e o nome do arquivo é igual ao nome da classe.
 */
spl_autoload_register(function (string $class): void {
    $prefix = 'App\\';

    if (!str_starts_with($class, $prefix)) {
        return;
    }

    $relative = substr($class, strlen($prefix));
    $file     = dirname(__DIR__) . '/' . str_replace('\\', '/', $relative) . '.php';

    if (is_file($file)) {
        require_once $file;
    }
});
