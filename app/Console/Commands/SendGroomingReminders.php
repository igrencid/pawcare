<?php
namespace App\Console\Commands;
use App\Services\SmartReminderService;
use Illuminate\Console\Command;
class SendGroomingReminders extends Command {
    protected $signature = 'pawcare:send-grooming-reminders';
    protected $description = 'Process scheduled PawCare service reminders';
    public function handle(SmartReminderService $service): int {
        if (!config('pawcare_reminders.enabled')) { $this->warn('PAWCARE_REMINDERS_ENABLED is false'); return self::SUCCESS; }
        $this->info(json_encode($service->run())); return self::SUCCESS;
    }
}
