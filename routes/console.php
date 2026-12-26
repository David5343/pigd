<?php

use App\Console\Commands\BackupDatabase;
use App\Console\Commands\FinalizePendingDeactivateCommand;
use App\Console\Commands\ExpireCredentialInsuredsCommand;
use App\Console\Commands\ExpireCredentialPensionersCommand;
use App\Console\Commands\GenerateDailyMedicalProviderReportCommand;
use Illuminate\Support\Facades\Schedule;

// Artisan::command('inspire', function () {
//     $this->comment(Inspiring::quote());
// })->purpose('Display an inspiring quote')->hourly();

//Schedule::command(BackupDatabase::class)->dailyAt('19:00');
Schedule::command(ExpireCredentialInsuredsCommand::class)->dailyAt('07:30');
Schedule::command(ExpireCredentialPensionersCommand::class)->dailyAt('07:30');
Schedule::command(FinalizePendingDeactivateCommand::class)->dailyAt('08:00');
// Generar el reporte del proveedor médico únicamente en días hábiles.
Schedule::command(GenerateDailyMedicalProviderReportCommand::class)
    ->dailyAt('15:45')
    ->weekdays()
    ->timezone(config('app.timezone'))
    ->withoutOverlapping();
