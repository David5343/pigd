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
// Horario temporal diario para probar la generación durante el fin de semana.
// El lunes debe restablecerse a días hábiles con ->weekdays().
Schedule::command(GenerateDailyMedicalProviderReportCommand::class)
    ->dailyAt('17:05')
    ->timezone(config('app.timezone'))
    ->withoutOverlapping();
