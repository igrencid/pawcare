<?php
namespace App\Http\Controllers;
use App\Services\{SmartReminderService,NotificationOutbox};
use Illuminate\Http\Request;
class ReminderCronController extends Controller {
    private function authorizeCron(Request $request): void {
        $secret = config('pawcare_reminders.cron_secret');
        abort_unless(is_string($secret) && strlen($secret)>=32 && hash_equals($secret,(string)$request->bearerToken()),401);
    }
    public function __invoke(Request $request, SmartReminderService $service) {
        $this->authorizeCron($request);
        // Process payment/pickup mail even if optional grooming reminders are disabled.
        $outbox = app(NotificationOutbox::class)->run(3);
        $reminders = config('pawcare_reminders.enabled') ? $service->run() : ['disabled'=>true];
        return response()->json($reminders+['outbox'=>$outbox])->header('Cache-Control','no-store');
    }
    public function deliver(Request $request, NotificationOutbox $outbox) {
        $this->authorizeCron($request);
        // Existing authenticated worker endpoint; never expose scheduler publicly.
        $tasks=app(\App\Services\BookingTasks::class)->run(10);
        $holds=app(\App\Services\ReservationHoldService::class)->run(1);
        return response()->json($outbox->run(3)+['tasks_generated_for'=>$tasks,'holds'=>$holds])->header('Cache-Control','no-store');
    }
}
