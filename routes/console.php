<?php

use Illuminate\Support\Facades\Schedule;

// RF-A03: importación diaria desde el Sistema de Matrículas (en el hosting, un cron ejecuta «schedule:run» cada minuto).
Schedule::command('academico:sincronizar')->dailyAt('05:30')->withoutOverlapping()->onOneServer();

// RA-06: las actas aprobadas que no se pudieron enviar (Matrícula caída, sin red) se reintentan solas.
Schedule::command('academico:reenviar-actas')->everyFifteenMinutes()->withoutOverlapping()->onOneServer();
