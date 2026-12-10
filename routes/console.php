<?php
use Illuminate\Support\Facades\Schedule;
Schedule::command('cgr:generar-avisos')->dailyAt('08:00')->timezone('America/Santiago')->withoutOverlapping();

Schedule::command('cgr:avisos-derivaciones')->dailyAt('08:00')->timezone('America/Santiago')->withoutOverlapping();
Schedule::command('cgr:enviar-correos')->everyMinute()->withoutOverlapping();
