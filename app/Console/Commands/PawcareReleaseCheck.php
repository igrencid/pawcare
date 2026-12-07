<?php
namespace App\Console\Commands;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\{DB,Schema};
class PawcareReleaseCheck extends Command {
    protected $signature = 'pawcare:release-check {--production : Require production configuration}';
    protected $description = 'Check release prerequisites without displaying secrets or sending messages';
    public function handle(): int {
        $checks=[];
        try { DB::connection()->getPdo(); $checks['Database connection']=true;
            $checks['Photo table']=Schema::hasTable('monitoring_photos');
            $checks['Notification outbox']=Schema::hasTable('notification_outbox');
            $checks['Payment events table']=Schema::hasTable('payment_events');
            $checks['V9 operation tables']=Schema::hasTable('business_settings') && Schema::hasTable('booking_audit_events') && Schema::hasTable('service_reviews');
            $checks['V17 business tables']=Schema::hasTable('facilities') && Schema::hasTable('facility_service') && Schema::hasTable('business_audit_events') && Schema::hasColumn('services','package_capabilities') && Schema::hasColumn('bookings','package_snapshot');
            $checks['Personal reminders table']=Schema::hasTable('personal_reminders');
            $checks['Email tracking tables']=Schema::hasTable('email_delivery_records') && Schema::hasTable('email_provider_events');
            $checks['V19 refund and tasks tables']=Schema::hasTable('refund_requests') && Schema::hasTable('refund_transactions') && Schema::hasTable('booking_tasks') && Schema::hasColumn('facilities','feature_key') && Schema::hasColumn('refund_requests','approved_amount');
            $migrator = app('migrator');
            $files = $migrator->getMigrationFiles(database_path('migrations'));
            $checks['All application migrations applied']=Schema::hasTable('migrations') && count(array_diff(array_keys($files), DB::table('migrations')->pluck('migration')->all()))===0;
        } catch (\Throwable) { $checks['Database connection']=false; }
        $checks['Debug disabled']=!config('app.debug');
        $checks['Application key present']=filled(config('app.key'));
        if ($this->option('production')) {
            $ids=config('pawcare_access.staff_manager_ids', []);
            try {
                $checks['Staff manager IDs configured']=count($ids)>0 && count(array_unique($ids))===count($ids) && collect($ids)->every(fn($id)=>ctype_digit((string)$id) && (int)$id>0) && \App\Models\User::where('role','admin')->whereIn('id',$ids)->count()===count($ids);
            } catch (\Throwable) { $checks['Staff manager IDs configured']=false; }
            $finance=config('pawcare_access.finance_manager_ids',[]);
            try {$checks['Finance manager IDs configured']=count($finance)>0 && count(array_unique($finance))===count($finance) && collect($finance)->every(fn($id)=>ctype_digit((string)$id) && (int)$id>0) && \App\Models\User::where('role','admin')->whereIn('id',$finance)->count()===count($finance);} catch (\Throwable) {$checks['Finance manager IDs configured']=false;}
            $checks['Production environment']=app()->environment('production');
            $checks['MySQL connection']=DB::getDefaultConnection()==='mysql';
            $checks['HTTPS URL']=parse_url((string)config('app.url'),PHP_URL_SCHEME)==='https';
            $checks['Secure session cookie']=config('session.secure')===true;
            $checks['Database-backed sessions']=config('session.driver')==='database';
            $checks['Database-backed cache']=config('cache.default')==='database';
            $checks['Durable monitoring backend']=config('filesystems.monitoring_disk')==='database';
            $checks['Cron secret present']=strlen((string)config('pawcare_reminders.cron_secret'))>=32;
            $checks['Midtrans keys present']=filled(config('midtrans.server_key'))&&filled(config('midtrans.client_key'))&&filled(config('midtrans.signature_key'));
            $checks['Mail transport configured']=match(config('mail.default')) {
                'resend'=>filled(config('services.resend.key')),
                'smtp'=>filled(config('mail.mailers.smtp.host'))&&filled(config('mail.mailers.smtp.username'))&&filled(config('mail.mailers.smtp.password')),
                default=>false,
            };
            $checks['Immediate operational notifications enabled']=config('services.resend.immediate')===true;
            $checks['Sender configured']=filter_var(config('mail.from.address'),FILTER_VALIDATE_EMAIL)!==false && !str_ends_with((string)config('mail.from.address'),'@example.com');
        }
        foreach($checks as $name=>$ok) $this->line(($ok?'PASS':'FAIL').' '.$name);
        $this->line('Configuration checks only; no external delivery, migration or load test performed.');
        return in_array(false,$checks,true)?self::FAILURE:self::SUCCESS;
    }
}
