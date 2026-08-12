<?php

declare(strict_types=1);

$vendorAutoload = dirname(__DIR__).'/vendor/autoload.php';
if (is_file($vendorAutoload)) {
    require $vendorAutoload;
    return;
}

spl_autoload_register(static function (string $class): void {
    $prefixes = [
        'Kelver\\Clinicorp\\Tests\\' => __DIR__.'/',
        'Kelver\\Clinicorp\\' => dirname(__DIR__).'/src/',
    ];

    foreach ($prefixes as $prefix => $baseDir) {
        if (! str_starts_with($class, $prefix)) {
            continue;
        }

        $relative = substr($class, strlen($prefix));
        $path = $baseDir.str_replace('\\', '/', $relative).'.php';
        if (is_file($path)) {
            require $path;
        }
    }
});
