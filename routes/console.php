<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('pawcare:send-grooming-reminders')->dailyAt('09:00')->timezone(config('app.timezone', 'Asia/Jakarta'))->withoutOverlapping();

\Illuminate\Support\Facades\Artisan::command('pawcare:deliver-notifications',function(){ $this->line(json_encode(app(\App\Services\NotificationOutbox::class)->run())); });
Schedule::command('pawcare:deliver-notifications')->everyFiveMinutes()->withoutOverlapping();
