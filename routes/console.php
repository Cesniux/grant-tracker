<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('reminders:send')
    ->dailyAt('07:00')
    ->timezone('Europe/Vilnius')
    ->withoutOverlapping()
    ->skip(fn (): bool => config('app.demo_mode'));

Schedule::command('demo:reset')
    ->dailyAt('03:00')
    ->timezone('Europe/Vilnius')
    ->when(fn (): bool => config('app.demo_mode'));
