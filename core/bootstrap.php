<?php
declare(strict_types=1);

define('KHO_ROOT', dirname(__DIR__));

spl_autoload_register(static function (string $class): void {
    if (!preg_match('/^Kho\\\\([A-Za-z][A-Za-z0-9_]*)$/D', $class, $match)) {
        return;
    }
    foreach (['core', 'app/controllers', 'app/models', 'app/middleware', 'app/helpers', 'app/services'] as $directory) {
        $file = KHO_ROOT . '/' . $directory . '/' . $match[1] . '.php';
        if (is_file($file)) {
            require $file;
            return;
        }
    }
});

date_default_timezone_set('UTC');
ini_set('display_errors', '0');
ini_set('log_errors', '1');
