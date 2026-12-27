<?php

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require dirname(__DIR__, 3).'/vendor/autoload.php';
$app = require dirname(__DIR__, 3).'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
set_exception_handler(static function (Throwable $error): never {
    fwrite(STDERR, 'FAIL '.basename($error->getFile()).':'.$error->getLine().' '.$error->getMessage()."\n");
    exit(1);
});
config(['cache.default' => 'array', 'permission.cache.store' => 'array']);

function verify(bool $valid, string $label): void
{
    if (!$valid) {
        throw new RuntimeException($label);
    }
    echo "PASS $label\n";
}

function requireTestDatabase(): void
{
    $connection = DB::connection();
    if (!app()->environment(['local', 'testing']) || $connection->getConfig('url')
        || !preg_match('/^knw_test_[a-z0-9_]+$/D', $connection->getDatabaseName())) {
        throw new RuntimeException('Cần DB local dùng một lần, tên knw_test_*, không dùng DB_URL.');
    }
}
