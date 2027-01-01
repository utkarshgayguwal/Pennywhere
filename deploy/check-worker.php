<?php

/**
 * Gives the worker of this version a small job and waits until it is done. release.sh sends this file to the API
 * container, so it also works with versions that were made before this check.
 */

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Console\QueuedCommand;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;

require getcwd().'/vendor/autoload.php';
(require getcwd().'/bootstrap/app.php')->make(Kernel::class)->bootstrap();

$failures = fn (): int => DB::table('failed_jobs')->where('payload', 'like', '%QueuedCommand%')->count();
$before = $failures();

// "env" only prints the name of the environment.
$id = Queue::push(new QueuedCommand(['env']));

for ($waited = 0; $waited < 20; $waited++) {
    sleep(1);
    if (! DB::table('jobs')->where('id', $id)->exists()) {
        exit($failures() > $before ? 1 : 0);
    }
}

DB::table('jobs')->where('id', $id)->delete();
exit(1);
