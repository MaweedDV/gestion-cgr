<?php
use Illuminate\Support\Facades\Schedule;
Schedule::command('cgr:generar-avisos')->dailyAt('08:00')->withoutOverlapping();
