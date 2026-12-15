<?php

/*
 * Build-time fix for 32-bit PHP (used by the free Wasmer host).
 *
 * The Laravel AI SDK measures time with hrtime(true). On 64-bit PHP that is an int.
 * On 32-bit PHP it is a float, and the SDK's "int $startedAt" types then throw a TypeError,
 * so every AI call fails. This script widens those types to "int|float".
 *
 * It only touches the "$startedAt" type hints inside vendor/laravel/ai/src.
 * It is safe to run many times and never stops the build.
 */

$dir = __DIR__.'/../vendor/laravel/ai/src';

if (! is_dir($dir)) {
    echo "patch-ai-sdk: SDK folder not found, nothing to do\n";
    exit(0);
}

$patched = 0;

$files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS));

foreach ($files as $file) {
    if ($file->getExtension() !== 'php') {
        continue;
    }

    $path = $file->getPathname();
    $code = file_get_contents($path);

    if ($code === false || ! str_contains($code, '$startedAt')) {
        continue;
    }

    // ?int $startedAt  ->  int|float|null $startedAt
    $new = preg_replace('/\?int(\s+\$startedAt)\b/', 'int|float|null$1', $code);

    // int $startedAt  ->  int|float $startedAt  (not part of an existing union)
    $new = preg_replace('/(?<![?\w|])int(\s+\$startedAt)\b/', 'int|float$1', (string) $new);

    if ($new !== null && $new !== $code) {
        file_put_contents($path, $new);
        $patched++;
    }
}

echo $patched > 0
    ? "patch-ai-sdk: patched {$patched} file(s)\n"
    : "patch-ai-sdk: nothing to patch\n";

exit(0);
