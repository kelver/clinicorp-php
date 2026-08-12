<?php

declare(strict_types=1);

$root = dirname(__DIR__);
$directories = [$root.'/src', $root.'/tests', $root.'/tools', $root.'/examples'];
$files = [];

foreach ($directories as $directory) {
    $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($directory));
    foreach ($iterator as $file) {
        if ($file->isFile() && $file->getExtension() === 'php') {
            $files[] = $file->getPathname();
        }
    }
}

sort($files);
foreach ($files as $file) {
    $command = escapeshellarg(PHP_BINARY).' -l '.escapeshellarg($file).' 2>&1';
    exec($command, $output, $status);
    if ($status !== 0) {
        fwrite(STDERR, implode("\n", $output)."\n");
        exit($status);
    }
    $output = [];
}

fwrite(STDOUT, 'Lint OK: '.count($files)." PHP files.\n");
