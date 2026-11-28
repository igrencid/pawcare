<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('pawcare:send-grooming-reminders')->dailyAt('09:00')->timezone(config('app.timezone', 'Asia/Jakarta'))->withoutOverlapping();
