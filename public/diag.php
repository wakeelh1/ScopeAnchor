<?php
// TEMPORARY diagnostic page. Delete this file after use.
// It never prints secret values, only "set" or "MISSING".

if (($_GET['k'] ?? '') !== 'sa-diag-7f3k9q') {
    http_response_code(404);
    exit;
}

header('Content-Type: text/plain; charset=utf-8');
ini_set('display_errors', '1');
error_reporting(E_ALL);

function envv(string $key): string
{
    $v = getenv($key);
    if ($v === false || $v === '') {
        $v = $_SERVER[$key] ?? ($_ENV[$key] ?? '');
    }

    return (string) $v;
}

function yn($value): string
{
    return $value ? 'yes' : 'NO';
}

$secrets = array_filter([envv('DB_PASSWORD'), envv('GEMINI_API_KEY'), envv('APP_KEY'), envv('DB_USERNAME')]);
function clean(string $text): string
{
    global $secrets;
    foreach ($secrets as $s) {
        $text = str_replace($s, '***', $text);
    }

    return $text;
}

$root = dirname(__DIR__);

echo "== PHP ==\n";
echo 'version: '.PHP_VERSION."\n";
echo 'int size (bytes): '.PHP_INT_SIZE."\n";
echo 'sapi: '.PHP_SAPI."\n";
foreach (['pdo', 'pdo_mysql', 'mbstring', 'openssl', 'tokenizer', 'ctype', 'json', 'fileinfo', 'xml', 'dom', 'curl', 'bcmath'] as $ext) {
    echo "ext $ext: ".yn(extension_loaded($ext))."\n";
}

echo "\n== Environment as the app sees it ==\n";
foreach (['APP_ENV', 'APP_DEBUG', 'APP_URL', 'DB_CONNECTION', 'DB_HOST', 'DB_PORT', 'DB_DATABASE', 'SESSION_DRIVER', 'CACHE_STORE', 'LOG_CHANNEL'] as $k) {
    $v = envv($k);
    echo "$k: ".($v === '' ? 'MISSING' : $v)."\n";
}
foreach (['APP_KEY', 'DB_USERNAME', 'DB_PASSWORD', 'GEMINI_API_KEY'] as $k) {
    echo "$k: ".(envv($k) === '' ? 'MISSING' : 'set')."\n";
}
echo 'file .env exists: '.yn(file_exists($root.'/.env'))."\n";

echo "\n== Files and folders ==\n";
echo 'vendor/autoload.php: '.yn(file_exists($root.'/vendor/autoload.php'))."\n";
echo 'public/build/manifest.json: '.yn(file_exists($root.'/public/build/manifest.json'))."\n";
foreach (['storage', 'storage/framework', 'storage/framework/views', 'storage/framework/sessions', 'storage/framework/cache', 'storage/logs', 'bootstrap/cache'] as $dir) {
    $path = $root.'/'.$dir;
    echo $dir.': exists='.yn(is_dir($path)).' writable='.yn(is_writable($path))."\n";
}

echo "\n== Database (plain PDO) ==\n";
try {
    $dsn = 'mysql:host='.envv('DB_HOST').';port='.envv('DB_PORT').';dbname='.envv('DB_DATABASE');
    $pdo = new PDO($dsn, envv('DB_USERNAME'), envv('DB_PASSWORD'), [
        PDO::ATTR_TIMEOUT => 5,
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    ]);
    $tables = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
    echo 'connect: OK, tables: '.count($tables)."\n";
    echo implode(', ', $tables)."\n";
} catch (Throwable $e) {
    echo 'connect: FAILED '.get_class($e).' code '.$e->getCode()."\n";
    echo clean($e->getMessage())."\n";
}

echo "\n== Laravel request test (GET /login) ==\n";
try {
    require $root.'/vendor/autoload.php';
    $app = require $root.'/bootstrap/app.php';

    $found = null;
    $handler = $app->make(Illuminate\Contracts\Debug\ExceptionHandler::class);
    $handler->reportable(function (Throwable $e) use (&$found) {
        if ($found === null) {
            $found = $e;
        }

        return false;
    });

    $kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);
    $request = Illuminate\Http\Request::create('/login', 'GET');
    $response = $kernel->handle($request);

    echo 'status: '.$response->getStatusCode()."\n";
    echo 'config app.debug: '.var_export(config('app.debug'), true)."\n";
    echo 'config app.key set: '.yn(config('app.key'))."\n";
    echo 'config session.driver: '.config('session.driver')."\n";
    echo 'config database.default: '.config('database.default')."\n";

    if ($found) {
        echo "\nFIRST EXCEPTION: ".get_class($found)."\n";
        echo clean($found->getMessage())."\n";
        echo 'at '.str_replace($root, '', $found->getFile()).':'.$found->getLine()."\n";
        foreach (array_slice($found->getTrace(), 0, 8) as $i => $frame) {
            echo '  #'.$i.' '.str_replace($root, '', $frame['file'] ?? '[internal]').':'.($frame['line'] ?? '?').' '.($frame['class'] ?? '').($frame['type'] ?? '').($frame['function'] ?? '')."\n";
        }
    } else {
        echo "no exception was reported\n";
    }

    $kernel->terminate($request, $response);
} catch (Throwable $e) {
    echo 'BOOT FAILED: '.get_class($e)."\n".clean($e->getMessage())."\n";
    echo 'at '.str_replace($root, '', $e->getFile()).':'.$e->getLine()."\n";
}
