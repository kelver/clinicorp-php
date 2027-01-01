<?php

declare(strict_types=1);

$root = dirname(__DIR__);

$required = [
    'README.md', 'UPGRADE.md', 'CHANGELOG.md', 'SECURITY.md',
    'docs/index.md', 'docs/api-reference.md', 'docs/architecture.md', 'docs/authentication.md', 'docs/error-handling.md', 'docs/laravel.md', 'docs/consumer-review-prompt.md', 'AGENTS.md',
];

$errors = [];
foreach ($required as $relative) {
    if (! file_exists($root.'/'.$relative)) {
        $errors[] = "Missing public documentation artifact: {$relative}";
    }
}

$markdownFiles = [$root.'/README.md', $root.'/UPGRADE.md', $root.'/CHANGELOG.md', $root.'/SECURITY.md'];
$iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root.'/docs'));
foreach ($iterator as $file) {
    if ($file->isFile() && strtolower($file->getExtension()) === 'md') {
        $markdownFiles[] = $file->getPathname();
    }
}
$markdownFiles = array_values(array_unique($markdownFiles));

foreach ($markdownFiles as $file) {
    if (! is_file($file)) {
        continue;
    }
    $contents = file_get_contents($file);
    if ($contents === false) {
        $errors[] = 'Unable to read '.substr($file, strlen($root) + 1);
        continue;
    }

    preg_match_all('/!?\[[^\]]*\]\(([^)]+)\)/', $contents, $matches);
    foreach ($matches[1] ?? [] as $target) {
        $target = trim((string) $target);
        if ($target === '' || str_starts_with($target, '#') || preg_match('/^[a-z][a-z0-9+.-]*:/i', $target) === 1) {
            continue;
        }

        $target = preg_replace('/\s+["\'][^"\']*["\']$/', '', $target) ?? $target;
        $target = explode('#', $target, 2)[0];
        $target = explode('?', $target, 2)[0];
        if ($target === '') {
            continue;
        }

        $resolved = dirname($file).'/'.rawurldecode($target);
        if (! file_exists($resolved)) {
            $errors[] = substr($file, strlen($root) + 1)." links to missing relative target: {$target}";
        }
    }
}

if ($errors !== []) {
    foreach ($errors as $error) {
        fwrite(STDERR, $error."\n");
    }
    exit(1);
}

fwrite(STDOUT, 'Documentation gate OK: '.count($required).' required files and relative links.'."\n");
