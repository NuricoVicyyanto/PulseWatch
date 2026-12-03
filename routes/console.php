<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('monitors:dispatch')
    ->everyMinute()
    ->withoutOverlapping()
    ->onOneServer();

Schedule::command('monitors:scan-ssl')
    ->hourly()
    ->withoutOverlapping()
    ->onOneServer();

Schedule::command('monitors:prune')
    ->dailyAt('02:15')
    ->withoutOverlapping()
    ->onOneServer();
