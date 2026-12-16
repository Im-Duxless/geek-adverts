<?php

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\ConsoleOutput;

require __DIR__.'/../vendor/autoload.php';

$app = require __DIR__.'/../bootstrap/app.php';
$kernel = $app->make(Kernel::class);
$kernel->bootstrap();

$connection = DB::connection('mysql');
if ($connection->getDriverName() !== 'mysql' || $connection->getDatabaseName() !== 'geek_adverts_runner') {
    fwrite(STDERR, "The Runner requires the dedicated geek_adverts_runner database.\n");
    exit(1);
}

exit($kernel->handle(
    new ArrayInput([
        'command' => 'migrate:fresh',
        '--database' => 'mysql',
        '--seed' => true,
        '--force' => true,
    ]),
    new ConsoleOutput,
));
