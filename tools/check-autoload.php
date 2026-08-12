<?php

declare(strict_types=1);

$root = dirname(__DIR__);
require $root.'/tests/bootstrap.php';

$iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root.'/src'));
$loaded = 0;
$failed = [];

foreach ($iterator as $file) {
    if (! $file->isFile() || $file->getExtension() !== 'php') {
        continue;
    }

    $path = str_replace('\\', '/', $file->getPathname());
    $relative = substr($path, strlen(str_replace('\\', '/', $root).'/src/'));

    // Laravel bridge is optional and cannot be loaded when Illuminate is absent.
    if (str_starts_with($relative, 'Laravel/')) {
        continue;
    }

    $class = 'Kelver\\Clinicorp\\'.str_replace('/', '\\', substr($relative, 0, -4));

    if (class_exists($class) || interface_exists($class) || trait_exists($class) || enum_exists($class)) {
        $loaded++;
        continue;
    }

    $failed[] = $class;
}

if ($failed !== []) {
    foreach ($failed as $class) {
        fwrite(STDERR, "PSR-4 symbol failed to load: {$class}\n");
    }
    exit(1);
}

fwrite(STDOUT, "Core PSR-4 gate OK: {$loaded} symbols loaded.\n");
