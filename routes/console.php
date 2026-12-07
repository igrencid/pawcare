<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('pawcare:send-grooming-reminders')->dailyAt('09:00')->timezone(config('app.timezone', 'Asia/Jakarta'))->withoutOverlapping();

\Illuminate\Support\Facades\Artisan::command('pawcare:deliver-notifications',function(){ $this->line(json_encode(app(\App\Services\NotificationOutbox::class)->run())); });
Schedule::command('pawcare:deliver-notifications')->everyMinute()->withoutOverlapping();

\Illuminate\Support\Facades\Artisan::command('pawcare:personal-reminders',function(){app(\App\Services\PersonalReminderDelivery::class)->run();});
Schedule::command('pawcare:personal-reminders')->everyMinute()->withoutOverlapping();

\Illuminate\Support\Facades\Artisan::command('pawcare:worker-heartbeat',function(){\Illuminate\Support\Facades\Cache::put('pawcare:v8:worker-heartbeat',now()->toIso8601String(),180);$this->line('PawCare V9 scheduler heartbeat');});
Schedule::command('pawcare:worker-heartbeat')->everyMinute();

\Illuminate\Support\Facades\Artisan::command('pawcare:reconcile-holds',function(){ $this->line(json_encode(app(\App\Services\ReservationHoldService::class)->run())); });
Schedule::command('pawcare:reconcile-holds')->everyFiveMinutes()->withoutOverlapping();

\Illuminate\Support\Facades\Artisan::command('pawcare:booking-tasks',function(){ $this->line((string)app(\App\Services\BookingTasks::class)->run()); });
Schedule::command('pawcare:booking-tasks')->everyFiveMinutes()->withoutOverlapping();
