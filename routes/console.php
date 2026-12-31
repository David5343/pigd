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
Schedule::command(ExpireCredentialInsuredsCommand::class)->weekdays()->dailyAt('07:30');
Schedule::command(ExpireCredentialPensionersCommand::class)->weekdays()->dailyAt('07:30');
Schedule::command(FinalizePendingDeactivateCommand::class)->weekdays()->dailyAt('08:00');
// Prueba temporal de espacio: reporte de servicio médico a las 21:00.
Schedule::command(GenerateDailyMedicalProviderReportCommand::class)
    ->weekdays()
    ->dailyAt('21:00')
    ->timezone(config('app.timezone'))
    ->withoutOverlapping();
