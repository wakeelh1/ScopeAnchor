<?php

/*
| Runs during the hosted build (Wasmer). It copies the build environment
| variables into a .env file, so Laravel can read them when the app runs.
| On your own computer it does nothing, because you already have a .env file
| and these variables are not set in your system.
*/

$root = dirname(__DIR__);
$target = $root.'/.env';

// Not a hosted build, or a .env already exists: do nothing.
if (getenv('APP_KEY') === false || getenv('DB_HOST') === false || file_exists($target)) {
    exit(0);
}

$keys = [
    'APP_NAME', 'APP_ENV', 'APP_KEY', 'APP_DEBUG', 'APP_URL',
    'LOG_CHANNEL', 'LOG_LEVEL',
    'DB_CONNECTION', 'DB_HOST', 'DB_PORT', 'DB_DATABASE', 'DB_USERNAME', 'DB_PASSWORD',
    'SESSION_DRIVER', 'CACHE_STORE', 'QUEUE_CONNECTION',
    'GEMINI_API_KEY', 'SCOPE_AI_PROVIDER', 'SCOPE_AI_MODEL', 'SCOPE_AI_FALLBACK_MODEL', 'SCOPE_AI_TIMEOUT',
    'MAIL_MAILER', 'MAIL_HOST', 'MAIL_PORT', 'MAIL_USERNAME', 'MAIL_PASSWORD',
    'MAIL_FROM_ADDRESS', 'MAIL_FROM_NAME',
];

$lines = [];

foreach ($keys as $key) {
    $value = getenv($key);

    if ($value === false) {
        continue;
    }

    $lines[] = $key.'="'.addcslashes($value, "\"\\$").'"';
}

file_put_contents($target, implode("\n", $lines)."\n");

// Print only how many values were written, never the values.
echo 'write-env: wrote '.count($lines)." values to .env\n";
