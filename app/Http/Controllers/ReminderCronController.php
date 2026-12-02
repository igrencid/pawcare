<?php
namespace App\Http\Controllers;
use App\Services\SmartReminderService;
use Illuminate\Http\Request;
class ReminderCronController extends Controller {
    public function __invoke(Request $request, SmartReminderService $service) {
        $secret = config('pawcare_reminders.cron_secret');
        abort_unless(is_string($secret) && strlen($secret)>=32 && hash_equals($secret,(string)$request->bearerToken()),401);
        abort_unless(config('pawcare_reminders.enabled'),503);
        return response()->json($service->run()+['outbox'=>app(\App\Services\NotificationOutbox::class)->run(3)])->header('Cache-Control','no-store');
    }
}
