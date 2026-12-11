
<?php

use App\Services\DemoSandbox;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());

})->purpose('Display an inspiring quote');

/*
|--------------------------------------------------------------------------
| Demo Sandbox Cleanup
|--------------------------------------------------------------------------
*/

Artisan::command('demo:prune', function () {

    $deleted = app(DemoSandbox::class)->pruneExpired();

    $this->info(
        "Berhasil membersihkan {$deleted} database simulasi."
    );

})->purpose('Membersihkan database demo yang sudah kedaluwarsa');

/*
|--------------------------------------------------------------------------
| Task Scheduler
|--------------------------------------------------------------------------
*/

Schedule::command('demo:prune')
    ->hourly()
    ->withoutOverlapping();
