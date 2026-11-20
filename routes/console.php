<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('taller:chequear-cumplimiento')
    ->everyFifteenMinutes()
    ->withoutOverlapping()
    ->environments(['local', 'production'])
    ->description('Avisos de cuotas vencidas y comprobantes pendientes');
